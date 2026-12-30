<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Models\DeliveryNote;
use App\Models\DocumentReprintRequest;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\TaxRate;
use App\Models\Warehouse;
use App\Models\WarrantyPlan;
use App\Services\InventoryService;
use App\Services\SalesService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function __construct(
        protected SalesService $salesService,
        protected InventoryService $inventoryService
    ) {}

    // =========================================================================
    // 1. SALES ORDERS
    // =========================================================================

    public function ordersIndex(Request $request): View
    {
        $query = SalesOrder::with(['customer', 'items.product'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('so_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('sales.orders.index', compact('orders'));
    }

    public function ordersCreate(): View
    {
        abort_unless(auth()->user()->can('sales.order.create'), 403, 'Unauthorized to create sales orders.');

        $customers = Partner::whereIn('type', [PartnerType::CUSTOMER->value, PartnerType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $sellableProducts = Product::where('is_active', true)
            ->with(['unitOfMeasure', 'defaultWarrantyPlan'])
            ->orderBy('name')
            ->get();
        $products = $sellableProducts;

        $warrantyPlans = WarrantyPlan::where('is_active', true)
            ->orderBy('duration_months')
            ->get();

        $taxRates = TaxRate::where('is_active', true)
            ->orderBy('rate')
            ->get();

        return view('sales.orders.create', compact('customers', 'sellableProducts', 'products', 'warrantyPlans', 'taxRates'));
    }

    public function ordersStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('sales.order.create'), 403, 'Unauthorized to create sales orders.');

        $validated = $request->validate([
            'so_number' => ['required', 'string', 'max:64', 'unique:sales_orders,so_number'],
            'customer_id' => ['required', 'exists:partners,id'],
            'order_date' => ['required', 'date'],
            'delivery_due_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.warranty_plan_id' => ['nullable', 'exists:warranty_plans,id'],
            'items.*.tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'items.*.ordered_quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'services' => ['nullable', 'array'],
            'services.*.service_name' => ['required', 'string', 'max:255'],
            'services.*.charge_amount' => ['required', 'numeric', 'min:0'],
            'services.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $customer = Partner::findOrFail($validated['customer_id']);

            $order = $this->salesService->createSalesOrder(
                $customer,
                [
                    'so_number' => $validated['so_number'],
                    'order_date' => $validated['order_date'],
                    'delivery_due_date' => $validated['delivery_due_date'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ],
                $validated['items'],
                $validated['services'] ?? []
            );

            return redirect()->route('sales.orders.show', $order->id)
                ->with('success', "Sales Order [{$order->so_number}] created in Draft.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function ordersShow(int $id): View
    {
        $order = SalesOrder::with([
            'customer',
            'items.product.unitOfMeasure',
            'items.warrantyPlan',
            'items.taxRate',
            'services',
            'deliveryNotes.warehouse',
            'deliveryNotes.items.product',
            'invoices.payments',
        ])->findOrFail($id);

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $customers = Partner::whereIn('type', [PartnerType::CUSTOMER->value, PartnerType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Calculate available stock per item across warehouses for allocation preview
        $stockMap = [];
        foreach ($order->items as $item) {
            foreach ($warehouses as $wh) {
                $stockMap[$item->product_id][$wh->id] = $this->inventoryService->getAvailableQuantity($item->product, $wh);
            }
        }

        $products = Product::where('is_active', true)
            ->with(['unitOfMeasure', 'taxRate', 'defaultWarrantyPlan'])
            ->orderBy('name')
            ->get();

        $warrantyPlans = WarrantyPlan::where('is_active', true)
            ->orderBy('duration_months')
            ->get();

        $taxRates = TaxRate::where('is_active', true)
            ->orderBy('rate')
            ->get();

        return view('sales.orders.show', compact('order', 'warehouses', 'stockMap', 'customers', 'products', 'warrantyPlans', 'taxRates'));
    }

    /**
     * Append product line items directly to an order and recalculate totals.
     */
    public function addItems(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('sales.order.edit') || auth()->user()->isAdmin(), 403, 'Unauthorized to edit sales orders.');

        $order = SalesOrder::findOrFail($id);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.warranty_plan_id' => ['nullable', 'exists:warranty_plans,id'],
            'items.*.tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'items.*.ordered_quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            foreach ($validated['items'] as $itemData) {
                $qty = (float) $itemData['ordered_quantity'];
                $unitPrice = (float) $itemData['unit_price'];
                $lineSubtotal = round($qty * $unitPrice, 4);

                // Determine applicable tax
                $taxRateId = $itemData['tax_rate_id'] ?? null;
                $taxPercent = 18.00;

                if ($taxRateId) {
                    $tr = TaxRate::find($taxRateId);
                    if ($tr) {
                        $taxPercent = (float) $tr->rate;
                    }
                } else {
                    $prod = Product::find($itemData['product_id']);
                    if ($prod?->tax_rate_id) {
                        $taxRateId = $prod->tax_rate_id;
                        $taxPercent = (float) ($prod->taxRate?->rate ?? 18.00);
                    } else {
                        $defaultTax = TaxRate::getDefault();
                        if ($defaultTax) {
                            $taxRateId = $defaultTax->id;
                            $taxPercent = (float) $defaultTax->rate;
                        }
                    }
                }

                $taxAmount = round($lineSubtotal * ($taxPercent / 100), 4);
                $lineTotal = round($lineSubtotal + $taxAmount, 4);

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'warranty_plan_id' => $itemData['warranty_plan_id'] ?? null,
                    'tax_rate_id' => $taxRateId,
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'line_subtotal' => $lineSubtotal,
                    'line_total' => $lineTotal,
                    'ordered_quantity' => $qty,
                    'reserved_quantity' => 0.0000,
                    'delivered_quantity' => 0.0000,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineSubtotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            // Recalculate subtotal and total
            $order->load(['items', 'services']);
            $itemsTotal = (float) $order->items->sum('total_price');
            $servicesTotal = (float) $order->services->sum('charge_amount');
            $order->update([
                'total_amount' => $itemsTotal + $servicesTotal,
            ]);
        });

        return redirect()->route('sales.orders.show', $order->id)
            ->with('success', 'Products successfully added to Sales Order.');
    }

    public function ordersConfirm(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('sales.order.confirm') || auth()->user()->isAdmin(), 403, 'Unauthorized to confirm sales orders.');

        $order = SalesOrder::findOrFail($id);

        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        try {
            $result = $this->salesService->confirmOrder($order, $warehouse);
            $reservedTotal = $result['allocations']->sum('reserved_quantity');
            $shortageTotal = $result['allocations']->sum('production_requirement');

            return back()->with('success', "Order confirmed against {$warehouse->code}. Allocated: {$reservedTotal} units. Production Shortage: {$shortageTotal} units.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // 2. DELIVERY NOTES (Physical Stock Dispatch)
    // =========================================================================

    public function deliveriesCreate(int $id): View
    {
        abort_unless(auth()->user()->can('deliveries.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create delivery notes.');

        $order = SalesOrder::with(['customer', 'items.product.unitOfMeasure'])->findOrFail($id);

        if (! $order->status->canDeliver()) {
            abort(400, "Order [{$order->so_number}] cannot dispatch deliveries in status [{$order->status->value}].");
        }

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('sales.deliveries.create', compact('order', 'warehouses'));
    }

    public function deliveriesStore(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('deliveries.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create delivery notes.');

        $order = SalesOrder::findOrFail($id);

        $validated = $request->validate([
            'delivery_number' => ['required', 'string', 'max:64', 'unique:delivery_notes,delivery_number'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'delivery_date' => ['required', 'date'],
            'shipping_carrier' => ['nullable', 'string', 'max:128'],
            'tracking_number' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sales_order_item_id' => ['required', 'exists:sales_order_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        $itemsToDispatch = array_filter($validated['items'], fn ($i) => (float) $i['quantity'] > 0);

        if (empty($itemsToDispatch)) {
            return back()->withInput()->with('error', 'Please specify a quantity greater than zero for at least one item.');
        }

        try {
            $delivery = $this->salesService->createDeliveryNote(
                order: $order,
                warehouse: $warehouse,
                header: [
                    'delivery_number' => $validated['delivery_number'],
                    'delivery_date' => $validated['delivery_date'],
                    'shipping_carrier' => $validated['shipping_carrier'] ?? null,
                    'tracking_number' => $validated['tracking_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ],
                items: $itemsToDispatch
            );

            return redirect()->route('sales.deliveries.show', $delivery->id)
                ->with('success', "Delivery Note [{$delivery->delivery_number}] dispatched. Stock deducted from {$warehouse->code}.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deliveriesIndex(Request $request): View
    {
        $query = DeliveryNote::with(['salesOrder.customer', 'warehouse', 'items.product'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('delivery_number', 'like', "%{$search}%")
                  ->orWhere('tracking_number', 'like', "%{$search}%")
                  ->orWhereHas('salesOrder.customer', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $deliveries = $query->paginate(20)->withQueryString();

        return view('sales.deliveries.index', compact('deliveries'));
    }

    public function deliveriesShow(int $id): View
    {
        $delivery = DeliveryNote::with([
            'salesOrder.customer',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.salesOrderItem',
            'items.warehouseLocation',
            'reprintRequests.requestedBy',
            'reprintRequests.approvedBy',
            'gateGuard',
        ])->findOrFail($id);

        return view('sales.deliveries.show', compact('delivery'));
    }

    /**
     * Authorize and timestamp physical vehicle exit at security gate.
     */
    public function verifyGatePass(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('deliveries.gate_pass.verify') || auth()->user()->isAdmin(), 403, 'Unauthorized: You lack the deliveries.gate_pass.verify permission to clear factory gate passes.');
        $user = auth()->user();

        $delivery = DeliveryNote::findOrFail($id);

        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:128'],
            'driver_phone' => ['nullable', 'string', 'max:32'],
            'vehicle_number' => ['nullable', 'string', 'max:32'],
            'container_seal_number' => ['nullable', 'string', 'max:64'],
            'gate_security_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($delivery->gate_pass_number)) {
            $prefix = 'GP-' . date('Ym') . '-';
            $latest = DeliveryNote::where('gate_pass_number', 'like', "{$prefix}%")
                ->orderBy('id', 'desc')
                ->value('gate_pass_number');
            if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
                $seq = str_pad((int) $matches[1] + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $seq = '0001';
            }
            $delivery->gate_pass_number = $prefix . $seq;
        }

        $delivery->gate_exited_at = now();
        $delivery->gate_guard_id = $user->id;
        $delivery->driver_name = $validated['driver_name'];
        if (!empty($validated['driver_phone'])) {
            $delivery->driver_phone = $validated['driver_phone'];
        }
        if (!empty($validated['vehicle_number'])) {
            $delivery->vehicle_number = $validated['vehicle_number'];
        }
        if (!empty($validated['container_seal_number'])) {
            $delivery->container_seal_number = $validated['container_seal_number'];
        }
        if (!empty($validated['gate_security_notes'])) {
            $delivery->gate_security_notes = $validated['gate_security_notes'];
        }

        $delivery->save();

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))
                ->with('success', "Security Gate Pass [{$delivery->gate_pass_number}] verified! Factory exit authorized at " . $delivery->gate_exited_at->format('d M Y, H:i'));
        }

        return redirect()->route('sales.deliveries.show', $delivery->id)
            ->with('success', "Security Gate Pass [{$delivery->gate_pass_number}] verified! Factory exit authorized at " . $delivery->gate_exited_at->format('d M Y, H:i'));
    }

    public function pickList(int $id): View
    {
        $delivery = DeliveryNote::with([
            'salesOrder.customer',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.salesOrderItem',
            'items.warehouseLocation',
        ])->findOrFail($id);

        $sortedItems = $delivery->items->sortBy(function ($item) {
            return $item->warehouseLocation?->code ?? 'ZZZZZ';
        });

        return view('sales.deliveries.pick-list', compact('delivery', 'sortedItems'));
    }

    // =========================================================================
    // 3. INVOICES & PAYMENTS
    // =========================================================================

    public function invoicesCreate(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('invoices.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create invoices.');

        $order = SalesOrder::findOrFail($id);

        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'max:64', 'unique:invoices,invoice_number'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
        ]);

        $taxRate = !empty($validated['tax_rate_id']) ? TaxRate::find($validated['tax_rate_id']) : null;

        try {
            $invoice = $this->salesService->createInvoice(
                order: $order,
                invoiceNumber: $validated['invoice_number'],
                invoiceDate: $validated['invoice_date'],
                dueDate: $validated['due_date'] ?? null,
                taxRate: $taxRate
            );

            return redirect()->route('sales.invoices.show', $invoice->id)
                ->with('success', "Commercial Invoice [{$invoice->invoice_number}] generated.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function invoicesShow(int $id): View
    {
        $invoice = Invoice::with([
            'salesOrder.items.product',
            'customer',
            'payments',
            'taxRate',
            'reprintRequests.requestedBy',
            'reprintRequests.approvedBy',
        ])->findOrFail($id);
        $company = \App\Models\CompanySetting::first();
        $currencySymbol = $company->currency_symbol ?? '$';

        return view('sales.invoices.show', compact('invoice', 'currencySymbol'));
    }

    public function invoicesPay(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('invoices.pay') || auth()->user()->isAdmin(), 403, 'Unauthorized to record invoice payments.');

        $invoice = Invoice::findOrFail($id);

        if ($invoice->isCancelled()) {
            return back()->with('error', 'Cannot record payment: This invoice has been officially cancelled.');
        }

        $maxPayable = round($invoice->balance_due, 4) + 0.0001;

        $validated = $request->validate([
            'payment_number' => ['required', 'string', 'max:64', 'unique:payments,payment_number'],
            'amount' => ['required', 'numeric', 'min:0.01', "max:{$maxPayable}"],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:64'],
            'reference_number' => ['nullable', 'string', 'max:128'],
        ]);

        try {
            $payment = $this->salesService->recordPayment(
                invoice: $invoice,
                paymentNumber: $validated['payment_number'],
                amount: (float) $validated['amount'],
                paymentDate: $validated['payment_date'],
                method: $validated['payment_method'],
                reference: $validated['reference_number'] ?? null
            );

            return back()->with('success', 'Payment of $'.number_format($payment->amount, 2).' recorded.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function generateEInvoice(Request $request, int $id, \App\Services\Compliance\EInvoiceService $service): RedirectResponse
    {
        abort_unless(auth()->user()->can('invoices.einvoice.generate') || auth()->user()->isAdmin(), 403, 'Unauthorized to generate E-Invoices.');

        $invoice = Invoice::findOrFail($id);

        try {
            $result = $service->generateEInvoice($invoice);

            if ($result['success']) {
                $msg = "Govt E-Invoice IRN [{$result['irn']}] generated successfully.";
                if (!empty($result['ewb'])) {
                    $msg .= " E-Way Bill [{$result['ewb']}] generated.";
                }
                return back()->with('success', $msg);
            }

            return back()->with('error', 'E-Invoice generation failed: ' . ($result['message'] ?? 'IRP rejected payload.'));
        } catch (\Throwable $e) {
            return back()->with('error', 'E-Invoice Error: ' . $e->getMessage());
        }
    }

    public function cancelEInvoice(Request $request, int $id, \App\Services\Compliance\EInvoiceService $service): RedirectResponse
    {
        abort_unless(auth()->user()->can('invoices.einvoice.cancel') || auth()->user()->isAdmin(), 403, 'Unauthorized to cancel E-Invoices.');

        $invoice = Invoice::findOrFail($id);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'in:1,2,3,4'],
            'remarks' => ['required', 'string', 'max:100'],
        ]);

        try {
            $result = $service->cancelEInvoice($invoice, $validated['reason'], $validated['remarks']);

            if ($result['success']) {
                return back()->with('success', 'Govt E-Invoice IRN successfully cancelled.');
            }

            return back()->with('error', 'IRN Cancellation Failed: ' . ($result['message'] ?? 'Government portal rejected cancellation.'));
        } catch (\Throwable $e) {
            return back()->with('error', 'IRN Cancellation Error: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 5. REPRINT GOVERNANCE & APPROVAL WORKFLOW
    // =========================================================================

    public function reprintRequest(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('deliveries.reprint.request') || auth()->user()->isAdmin(), 403, 'Unauthorized to request reprints.');

        $delivery = DeliveryNote::findOrFail($id);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($delivery->reprintRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'A reprint request is already pending approval for this Delivery Note.');
        }

        DocumentReprintRequest::create([
            'document_type' => 'delivery_note',
            'document_id' => $delivery->id,
            'document_number' => $delivery->delivery_number,
            'requested_by_id' => auth()->id(),
            'reason' => $validated['reason'],
            'status' => 'pending',
            'reprint_count' => 0,
        ]);

        return back()->with('success', 'Reprint request submitted for manager approval.');
    }

    public function invoiceReprintRequest(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('deliveries.reprint.request') || auth()->user()->isAdmin(), 403, 'Unauthorized to request reprints.');

        $invoice = Invoice::findOrFail($id);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($invoice->reprintRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'A reprint request is already pending approval for this Invoice.');
        }

        DocumentReprintRequest::create([
            'document_type' => 'invoice',
            'document_id' => $invoice->id,
            'document_number' => $invoice->invoice_number,
            'requested_by_id' => auth()->id(),
            'reason' => $validated['reason'],
            'status' => 'pending',
            'reprint_count' => 0,
        ]);

        return back()->with('success', 'Invoice reprint request submitted for manager approval.');
    }

    public function approveReprint(Request $request, int $id): RedirectResponse
    {
        if (!auth()->user()->can('deliveries.reprint.approve') && !auth()->user()->isAdmin()) {
            abort(403, 'Unauthorized: You do not have permission to approve document reprints.');
        }

        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $reprint = DocumentReprintRequest::findOrFail($id);
        $reprint->update([
            'status' => 'approved',
            'approved_by_id' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'] ?? null,
        ]);

        return back()->with('success', "Reprint request for document [{$reprint->document_number}] approved. Duplicate issue watermark authorized.");
    }

    public function rejectReprint(Request $request, int $id): RedirectResponse
    {
        if (!auth()->user()->can('deliveries.reprint.approve') && !auth()->user()->isAdmin()) {
            abort(403, 'Unauthorized: You do not have permission to reject document reprints.');
        }

        $validated = $request->validate([
            'approval_notes' => ['required', 'string', 'max:1000'],
        ]);

        $reprint = DocumentReprintRequest::findOrFail($id);
        $reprint->update([
            'status' => 'rejected',
            'approved_by_id' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'],
        ]);

        return back()->with('success', "Reprint request for document [{$reprint->document_number}] rejected.");
    }

    /**
     * Central Document Reprint Approval Dashboard
     */
    public function reprintsIndex(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = DocumentReprintRequest::with(['requestedBy', 'approvedBy'])->latest();

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $status);
        }

        $reprints = $query->paginate(20)->withQueryString();

        $pendingCount = DocumentReprintRequest::where('status', 'pending')->count();
        $approvedCount = DocumentReprintRequest::where('status', 'approved')->count();
        $rejectedCount = DocumentReprintRequest::where('status', 'rejected')->count();
        $totalCount = DocumentReprintRequest::count();

        return view('sales.reprints.index', compact(
            'reprints',
            'status',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'totalCount'
        ));
    }
}
