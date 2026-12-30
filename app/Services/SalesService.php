<?php

namespace App\Services;

use App\Enums\DeliveryNoteStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PartnerType;
use App\Enums\SalesOrderStatus;
use App\Enums\StockMovementType;
use App\Models\CompanySetting;
use App\Models\DeliveryItem;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductWarranty;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesOrderService;
use App\Models\TaxRate;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SalesService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a Sales Order in DRAFT status.
     *
     * @param array{
     *     so_number: string,
     *     order_date: string,
     *     delivery_due_date?: string|null,
     *     notes?: string|null
     * } $header
     * @param array<int, array{
     *     product_id: int,
     *     warranty_plan_id?: int|null,
     *     ordered_quantity: float,
     *     unit_price: float,
     *     notes?: string|null
     * }> $items
     * @param array<int, array{
     *     service_name: string,
     *     charge_amount: float,
     *     notes?: string|null
     * }> $services
     */
    public function createSalesOrder(Partner $customer, array $header, array $items, array $services = []): SalesOrder
    {
        if (!in_array($customer->type, [PartnerType::CUSTOMER, PartnerType::BOTH], true)) {
            throw new InvalidArgumentException("Partner [{$customer->name}] is not registered as a customer.");
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Sales Order must contain at least one line item.');
        }

        return DB::transaction(function () use ($customer, $header, $items, $services) {
            $totalAmount = 0.0;

            $so = SalesOrder::create([
                'so_number' => $header['so_number'],
                'customer_id' => $customer->id,
                'status' => SalesOrderStatus::DRAFT,
                'order_date' => $header['order_date'],
                'delivery_due_date' => $header['delivery_due_date'] ?? null,
                'total_amount' => 0.0000,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                if ($itemData['ordered_quantity'] <= 0) {
                    throw new InvalidArgumentException('Ordered quantity must be greater than zero.');
                }

                $lineSubtotal = round((float) $itemData['ordered_quantity'] * (float) $itemData['unit_price'], 4);
                $totalAmount += $lineSubtotal;

                // Determine applicable line tax rate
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
                    'sales_order_id' => $so->id,
                    'product_id' => $itemData['product_id'],
                    'warranty_plan_id' => $itemData['warranty_plan_id'] ?? null,
                    'tax_rate_id' => $taxRateId,
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'line_subtotal' => $lineSubtotal,
                    'line_total' => $lineTotal,
                    'ordered_quantity' => $itemData['ordered_quantity'],
                    'reserved_quantity' => 0.0000,
                    'delivered_quantity' => 0.0000,
                    'unit_price' => $itemData['unit_price'],
                    'total_price' => $lineSubtotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            foreach ($services as $srvData) {
                $charge = round((float) ($srvData['charge_amount'] ?? 0.0), 4);
                $totalAmount += $charge;

                SalesOrderService::create([
                    'sales_order_id' => $so->id,
                    'service_name' => $srvData['service_name'],
                    'charge_amount' => $charge,
                    'notes' => $srvData['notes'] ?? null,
                ]);
            }

            $so->update(['total_amount' => $totalAmount]);

            return $so->load(['items.product.unitOfMeasure', 'services']);
        });
    }

    /**
     * Confirm Sales Order, evaluate finished goods stock, and allocate available inventory.
     *
     * @return array{
     *     order: SalesOrder,
     *     allocations: Collection<int, array{
     *         product_id: int,
     *         sku: string,
     *         ordered_quantity: float,
     *         reserved_quantity: float,
     *         production_requirement: float
     *     }>
     * }
     */
    public function confirmOrder(SalesOrder $order, Warehouse $warehouse): array
    {
        $order->refresh();

        if ($order->status !== SalesOrderStatus::DRAFT) {
            throw new RuntimeException("Cannot confirm Sales Order [{$order->so_number}] in status [{$order->status->value}].");
        }

        return DB::transaction(function () use ($order, $warehouse) {
            $lockedOrder = SalesOrder::where('id', $order->id)->lockForUpdate()->first();
            $allocations = collect();

            foreach ($lockedOrder->items as $item) {
                $product = $item->product;
                $orderedQty = (float) $item->ordered_quantity;

                $quantityToReserve = 0.0;
                // Only evaluate and reserve stock for stockable physical items
                if ($product->type->isStockable()) {
                    $availableStock = $this->inventoryService->getAvailableQuantity($product, $warehouse);
                    $quantityToReserve = min($orderedQty, max(0.0, $availableStock));

                    if ($quantityToReserve > 0) {
                        $this->inventoryService->reserveStock(
                            product: $product,
                            warehouse: $warehouse,
                            quantity: $quantityToReserve,
                            reference: $item,
                            notes: "Allocation for SO [{$lockedOrder->so_number}]"
                        );

                        $item->update(['reserved_quantity' => $quantityToReserve]);
                    }
                }

                $unfulfilled = max(0.0, round($orderedQty - $quantityToReserve, 4));

                $allocations->push([
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'ordered_quantity' => $orderedQty,
                    'reserved_quantity' => $quantityToReserve,
                    'production_requirement' => $unfulfilled,
                ]);
            }

            $lockedOrder->update(['status' => SalesOrderStatus::CONFIRMED]);
            $order->refresh();

            return [
                'order' => $order->fresh(['items.product']),
                'allocations' => $allocations,
            ];
        });
    }

    /**
     * Dispatch goods against confirmed sales order lines, posting to immutable stock ledger.
     *
     * @param array{
     *     delivery_number: string,
     *     delivery_date: string,
     *     shipping_carrier?: string|null,
     *     tracking_number?: string|null,
     *     notes?: string|null
     * } $header
     * @param array<int, array{
     *     sales_order_item_id: int,
     *     quantity: float,
     *     notes?: string|null
     * }> $items
     */
    public function createDeliveryNote(
        SalesOrder $order,
        Warehouse $warehouse,
        array $header,
        array $items
    ): DeliveryNote {
        $order->refresh();

        if (!$order->status->canDeliver()) {
            throw new RuntimeException("Cannot deliver goods for SO [{$order->so_number}] in status [{$order->status->value}].");
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Delivery note must contain at least one line item.');
        }

        return DB::transaction(function () use ($order, $warehouse, $header, $items) {
            $lockedOrder = SalesOrder::where('id', $order->id)->lockForUpdate()->first();

            $deliveryNote = DeliveryNote::create([
                'delivery_number' => $header['delivery_number'],
                'sales_order_id' => $lockedOrder->id,
                'warehouse_id' => $warehouse->id,
                'delivery_date' => $header['delivery_date'],
                'status' => DeliveryNoteStatus::DISPATCHED,
                'shipping_carrier' => $header['shipping_carrier'] ?? null,
                'tracking_number' => $header['tracking_number'] ?? null,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                /** @var SalesOrderItem $soItem */
                $soItem = SalesOrderItem::where('id', $itemData['sales_order_item_id'])
                    ->where('sales_order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $dispatchQty = (float) $itemData['quantity'];
                if ($dispatchQty <= 0) {
                    throw new InvalidArgumentException('Dispatched quantity must be greater than zero.');
                }

                $outstanding = $soItem->outstanding_quantity;
                if ($dispatchQty > $outstanding) {
                    throw new InvalidArgumentException(
                        "Dispatched quantity [{$dispatchQty}] exceeds remaining undelivered quantity [{$outstanding}] for SKU [{$soItem->product->sku}]."
                    );
                }

                $bestLocation = null;
                if ($soItem->product->type->isStockable()) {
                    $bestLocation = WarehouseLocation::where('warehouse_id', $warehouse->id)
                        ->whereHas('stockMovements', fn ($q) => $q->where('product_id', $soItem->product_id))
                        ->get()
                        ->first(fn ($loc) => $loc->getProductStock($soItem->product) >= $dispatchQty);
                }

                $deliveryItem = DeliveryItem::create([
                    'delivery_note_id' => $deliveryNote->id,
                    'sales_order_item_id' => $soItem->id,
                    'product_id' => $soItem->product_id,
                    'warehouse_location_id' => $bestLocation?->id,
                    'quantity' => $dispatchQty,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // 1. Post to Immutable Stock Movement Ledger only if stockable
                if ($soItem->product->type->isStockable()) {
                    $this->inventoryService->recordMovement(
                        product: $soItem->product,
                        warehouse: $warehouse,
                        type: StockMovementType::SALES_DELIVERY,
                        direction: 'out',
                        quantity: $dispatchQty,
                        unitCost: (float) $soItem->product->standard_cost,
                        reference: $deliveryItem,
                        notes: "Dispatched via Delivery Note [{$deliveryNote->delivery_number}]",
                        location: $bestLocation
                    );

                    // Adjust active reservations: reduce reserved pool as goods leave warehouse
                    $activeReservations = $soItem->product->stockReservations()
                        ->active()
                        ->where('warehouse_id', $warehouse->id)
                        ->where('reference_type', $soItem->getMorphClass())
                        ->where('reference_id', $soItem->id)
                        ->get();

                    $toRelieve = $dispatchQty;
                    foreach ($activeReservations as $res) {
                        $resQty = (float) $res->quantity;
                        if ($toRelieve >= $resQty) {
                            $this->inventoryService->fulfillReservation($res);
                            $toRelieve -= $resQty;
                        } else {
                            $res->update(['quantity' => round($resQty - $toRelieve, 4)]);
                            $toRelieve = 0.0;
                            break;
                        }
                    }

                    $soItem->update([
                        'reserved_quantity' => max(0.0, round((float) $soItem->reserved_quantity - $dispatchQty, 4)),
                    ]);
                }

                $soItem->increment('delivered_quantity', $dispatchQty);

                // 2. Automatically generate active ProductWarranty records for line items with a warranty plan
                if ($soItem->warranty_plan_id) {
                    $soItem->loadMissing('warrantyPlan');
                    $plan = $soItem->warrantyPlan;
                    if ($plan) {
                        $startDate = Carbon::parse($deliveryNote->delivery_date);
                        $endDate = $startDate->copy()->addMonths($plan->duration_months);

                        ProductWarranty::create([
                            'warranty_number' => 'WAR-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                            'serial_number' => 'SN-' . strtoupper(Str::random(10)),
                            'customer_id' => $lockedOrder->customer_id,
                            'product_id' => $soItem->product_id,
                            'warranty_plan_id' => $plan->id,
                            'sales_order_id' => $lockedOrder->id,
                            'delivery_note_id' => $deliveryNote->id,
                            'start_date' => $startDate->toDateString(),
                            'end_date' => $endDate->toDateString(),
                            'status' => 'active',
                            'notes' => "Auto-activated on Delivery Note [{$deliveryNote->delivery_number}]",
                        ]);
                    }
                }
            }

            // Recalculate SO overall status
            $lockedOrder->load('items');
            $allDelivered = $lockedOrder->items->every(fn ($item) => (float) $item->delivered_quantity >= (float) $item->ordered_quantity);

            $lockedOrder->update([
                'status' => $allDelivered ? SalesOrderStatus::DELIVERED : SalesOrderStatus::PARTIALLY_DELIVERED,
            ]);

            $order->refresh();

            // Compliance hook: If auto E-Way Bill generation on delivery is enabled and an invoice exists, generate E-Invoice / E-Way Bill
            try {
                $einvoiceSettings = \App\Models\EInvoiceSetting::first();
                if ($einvoiceSettings && $einvoiceSettings->auto_generate_on_delivery && $lockedOrder->invoices()->exists()) {
                    $invoice = $lockedOrder->invoices()->latest()->first();
                    app(\App\Services\Compliance\EInvoiceService::class)->generateEInvoice($invoice, $deliveryNote);
                    $deliveryNote->refresh();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Auto E-Way Bill generation failed on delivery [{$deliveryNote->delivery_number}]: " . $e->getMessage());
            }

            return $deliveryNote->load('items.product.unitOfMeasure');
        });
    }

    /**
     * Generate an invoice for confirmed sales order balance with immutable tax snapshot.
     */
    public function createInvoice(
        SalesOrder $order,
        string $invoiceNumber,
        string $invoiceDate,
        ?string $dueDate = null,
        ?TaxRate $taxRate = null
    ): Invoice {
        $order->refresh();
        $order->loadMissing(['items.taxRate', 'items.product.taxRate', 'services', 'customer']);

        return DB::transaction(function () use ($order, $invoiceNumber, $invoiceDate, $dueDate, $taxRate) {
            $itemsTotal = (float) $order->items->sum('total_price');
            $servicesTotal = (float) $order->services->sum('charge_amount');
            $subtotal = ($itemsTotal + $servicesTotal) > 0 ? ($itemsTotal + $servicesTotal) : (float) $order->total_amount;

            // Determine applicable tax rate
            $activeTaxRate = $taxRate 
                ?? $order->items->map(fn($item) => $item->taxRate ?? $item->product?->taxRate)->filter()->first();

            $taxRateId = null;
            $taxRatePct = 0.00;
            $cgstRate = 0.00;
            $cgstAmount = 0.0000;
            $sgstRate = 0.00;
            $sgstAmount = 0.0000;
            $igstRate = 0.00;
            $igstAmount = 0.0000;
            $taxAmount = 0.0000;

            if ($activeTaxRate && (float) $activeTaxRate->rate > 0) {
                $taxRateId = $activeTaxRate->id;
                $taxRatePct = (float) $activeTaxRate->rate;

                $company = CompanySetting::first();
                $sellerGstin = $company->tax_id ?? '23AAACS1234F1Z5';
                $buyerGstin = $order->customer?->tax_id ?? '';

                $sellerState = preg_match('/^(\d{2})/', preg_replace('/^GSTIN/i', '', (string)$sellerGstin), $m1) ? $m1[1] : '23';
                $buyerState = preg_match('/^(\d{2})/', preg_replace('/^GSTIN/i', '', (string)$buyerGstin), $m2) ? $m2[1] : null;

                // Inter-state supply (different states) => IGST
                if ($buyerState && $buyerState !== $sellerState) {
                    $igstRate = $taxRatePct;
                    $igstAmount = round($subtotal * ($igstRate / 100), 4);
                } else {
                    // Intra-state supply => CGST + SGST
                    $cgstRate = (float) $activeTaxRate->cgst_rate ?: round($taxRatePct / 2, 2);
                    $sgstRate = (float) $activeTaxRate->sgst_rate ?: round($taxRatePct / 2, 2);
                    $cgstAmount = round($subtotal * ($cgstRate / 100), 4);
                    $sgstAmount = round($subtotal * ($sgstRate / 100), 4);
                }

                $taxAmount = round($cgstAmount + $sgstAmount + $igstAmount, 4);
            }

            $totalAmount = round($subtotal + $taxAmount, 4);

            return Invoice::create([
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'subtotal_amount' => $subtotal,
                'tax_rate_id' => $taxRateId,
                'tax_rate' => $taxRatePct,
                'tax_amount' => $taxAmount,
                'cgst_rate' => $cgstRate,
                'cgst_amount' => $cgstAmount,
                'sgst_rate' => $sgstRate,
                'sgst_amount' => $sgstAmount,
                'igst_rate' => $igstRate,
                'igst_amount' => $igstAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.0000,
                'status' => InvoiceStatus::ISSUED,
            ]);
        });
    }

    /**
     * Record a customer payment against an invoice.
     */
    public function recordPayment(
        Invoice $invoice,
        string $paymentNumber,
        float $amount,
        string $paymentDate,
        string $method,
        ?string $reference = null
    ): Payment {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($invoice, $paymentNumber, $amount, $paymentDate, $method, $reference) {
            $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();

            if ($lockedInvoice->isCancelled()) {
                throw new RuntimeException("Cannot process payment for Invoice [{$lockedInvoice->invoice_number}] because it has been cancelled.");
            }

            $balance = round($lockedInvoice->balance_due, 4);
            if ($amount > $balance + 0.0001) {
                throw new InvalidArgumentException("Payment amount [{$amount}] exceeds balance due [{$balance}] on Invoice [{$lockedInvoice->invoice_number}].");
            }
            $amount = min($amount, $balance);

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'invoice_id' => $lockedInvoice->id,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'payment_method' => $method,
                'reference_number' => $reference,
            ]);

            $newPaid = round((float) $lockedInvoice->paid_amount + $amount, 4);
            $isPaidInFull = $newPaid >= round((float) $lockedInvoice->total_amount, 4);
            $newStatus = $isPaidInFull ? InvoiceStatus::PAID : InvoiceStatus::PARTIALLY_PAID;
            if ($isPaidInFull) {
                $newPaid = (float) $lockedInvoice->total_amount;
            }

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }
}