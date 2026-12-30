<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Models\GoodsReceipt;
use App\Models\MaterialRequest;
use App\Models\Partner;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\TaxRate;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchasingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchasingController extends Controller
{
    public function __construct(
        protected PurchasingService $purchasingService,
        protected InventoryService $inventoryService
    ) {}

    // =========================================================================
    // 1. MATERIAL REQUISITIONS (MRP Shortage Inbox)
    // =========================================================================

    public function requestsIndex(Request $request): View
    {
        $query = MaterialRequest::with(['productionPlan.product', 'items.product.unitOfMeasure'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhereHas('productionPlan', fn ($pq) => $pq->where('plan_number', 'like', "%{$search}%")->orWhereHas('product', fn ($prq) => $prq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
                    ->orWhereHas('items.product', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $requests = $query->paginate(12)->withQueryString();

        return view('purchasing.requests.index', compact('requests'));
    }

    public function requestsShow(int $id): View
    {
        $request = MaterialRequest::with(['productionPlan.product', 'items.product.unitOfMeasure'])->findOrFail($id);

        return view('purchasing.requests.show', compact('request'));
    }

    // =========================================================================
    // 2. PURCHASE ORDERS (PO)
    // =========================================================================

    public function ordersIndex(Request $request): View
    {
        $query = PurchaseOrder::with(['supplier', 'items.product'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('purchasing.orders.index', compact('orders'));
    }

    public function ordersCreate(Request $request): View
    {
        abort_unless(auth()->user()->can('purchasing.order.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to create purchase orders.');

        $suppliers = Partner::whereIn('type', [PartnerType::SUPPLIER->value, PartnerType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $products = Product::where('is_active', true)->with(['unitOfMeasure', 'taxRate'])->orderBy('name')->get();
        $purchasableProducts = $products;
        $taxRates = TaxRate::where('is_active', true)->orderBy('rate')->get();

        // Check if coming from a Material Shortage Requisition
        $prefillItems = [];
        $defaultNotes = null;

        if ($request->filled('material_request_id')) {
            $mr = \App\Models\MaterialRequest::with('items.product.unitOfMeasure')->find($request->material_request_id);
            if ($mr) {
                $defaultNotes = "Fulfillment for Material Requisition [{$mr->request_number}]";
                foreach ($mr->items as $item) {
                    // Shortage = required - already ordered
                    $remainingShortage = max(0, (float)$item->required_quantity - (float)$item->ordered_quantity);
                    if ($remainingShortage > 0) {
                        $prefillItems[] = [
                            'product_id' => $item->product_id,
                            'ordered_quantity' => $remainingShortage,
                            'unit_price' => (float) $item->product->standard_cost,
                            'tax_rate_id' => $item->product->tax_rate_id,
                        ];
                    }
                }
            }
        }

        return view('purchasing.orders.create', compact('suppliers', 'products', 'purchasableProducts', 'taxRates', 'prefillItems', 'defaultNotes'));
    }

    public function ordersStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('purchasing.order.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to create purchase orders.');

        $validated = $request->validate([
            'po_number' => ['required', 'string', 'max:64', 'unique:purchase_orders,po_number'],
            'supplier_id' => ['required', 'exists:partners,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'items.*.ordered_quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $supplier = Partner::findOrFail($validated['supplier_id']);

            $po = $this->purchasingService->createPurchaseOrder($supplier, [
                'po_number' => $validated['po_number'],
                'order_date' => $validated['order_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ], $validated['items']);

            return redirect()->route('purchasing.orders.show', $po->id)
                ->with('success', "Purchase Order [{$po->po_number}] created in Draft.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function ordersShow(int $id): View
    {
        $order = PurchaseOrder::with([
            'supplier',
            'items.product.unitOfMeasure',
            'items.taxRate',
            'goodsReceipts.warehouse',
            'goodsReceipts.items.product',
        ])->findOrFail($id);

        return view('purchasing.orders.show', compact('order'));
    }

    public function ordersApprove(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('purchasing.order.manage') || auth()->user()->isAdmin(), 403, 'Unauthorized to approve purchase orders.');

        $order = PurchaseOrder::findOrFail($id);

        try {
            $this->purchasingService->approvePurchaseOrder($order);

            return back()->with('success', "PO [{$order->po_number}] approved and released to vendor.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // 3. GOODS RECEIPT NOTES (GRN)
    // =========================================================================

    public function receiptsCreate(int $id): View|RedirectResponse
    {
        abort_unless(auth()->user()->can('purchasing.receipt.process') || auth()->user()->isAdmin(), 403, 'Unauthorized to process goods receipts.');

        $order = PurchaseOrder::with(['supplier', 'items.product.unitOfMeasure'])->findOrFail($id);

        if (! $order->status->canReceiveGoods()) {
            return redirect()->route('purchasing.orders.show', $order->id)
                ->with('error', "Purchase Order [{$order->po_number}] cannot receive goods in status [{$order->status->value}].");
        }

        $warehouses = Warehouse::with(['locations' => function ($q) {
            $q->where('is_active', true)->orderBy('code');
        }])->where('is_active', true)->orderBy('name')->get();

        $warehouse = $warehouses->first();
        $locations = $warehouse ? $warehouse->locations()->where('is_active', true)->orderBy('code')->get() : collect();

        return view('purchasing.receipts.create', compact('order', 'warehouses', 'warehouse', 'locations'));
    }

    public function receiptsStore(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('purchasing.receipt.process') || auth()->user()->isAdmin(), 403, 'Unauthorized to process goods receipts.');

        $order = PurchaseOrder::findOrFail($id);

        if (! $order->status->canReceiveGoods()) {
            return redirect()->route('purchasing.orders.show', $order->id)
                ->with('error', "Purchase Order [{$order->po_number}] cannot receive goods in status [{$order->status->value}].");
        }

        $validated = $request->validate([
            'grn_number' => ['required', 'string', 'max:64', 'unique:goods_receipts,grn_number'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'received_date' => ['required', 'date'],
            'supplier_delivery_note_ref' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'exists:purchase_order_items,id'],
            'items.*.warehouse_location_id' => ['nullable', 'exists:warehouse_locations,id'],
            'items.*.accepted_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.rejected_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        // Filter items where delivery occurred
        $itemsToProcess = array_filter($validated['items'], function ($item) {
            return ((float) $item['accepted_quantity'] + (float) ($item['rejected_quantity'] ?? 0)) > 0;
        });

        if (empty($itemsToProcess)) {
            return back()->withInput()->with('error', 'Please enter an accepted or rejected quantity for at least one item.');
        }

        try {
            $grn = $this->purchasingService->processGoodsReceipt(
                po: $order,
                warehouse: $warehouse,
                header: [
                    'grn_number' => $validated['grn_number'],
                    'received_date' => $validated['received_date'],
                    'supplier_delivery_note_ref' => $validated['supplier_delivery_note_ref'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ],
                items: $itemsToProcess
            );

            return redirect()->route('purchasing.receipts.show', $grn->id)
                ->with('success', "Goods Receipt [{$grn->grn_number}] processed. Accepted quantities credited to {$warehouse->code}.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function receiptsShow(int $id): View
    {
        $receipt = GoodsReceipt::with([
            'purchaseOrder.supplier',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.purchaseOrderItem',
            'items.warehouseLocation',
        ])->findOrFail($id);

        return view('purchasing.receipts.show', compact('receipt'));
    }
}
