<?php

namespace App\Services;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PartnerType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\TaxRate;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PurchasingService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a Purchase Order in Draft status.
     *
     * @param array{
     *     po_number: string,
     *     order_date: string,
     *     expected_delivery_date?: string|null,
     *     notes?: string|null
     * } $header
     * @param array<int, array{
     *     product_id: int,
     *     ordered_quantity: float,
     *     unit_price: float,
     *     notes?: string|null
     * }> $items
     */
    public function createPurchaseOrder(Partner $supplier, array $header, array $items): PurchaseOrder
    {
        if (!in_array($supplier->type, [PartnerType::SUPPLIER, PartnerType::BOTH], true)) {
            throw new InvalidArgumentException("Partner [{$supplier->name}] is not registered as a supplier.");
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Purchase Order must contain at least one line item.');
        }

        return DB::transaction(function () use ($supplier, $header, $items) {
            $totalAmount = 0.0;

            $po = PurchaseOrder::create([
                'po_number' => $header['po_number'],
                'supplier_id' => $supplier->id,
                'status' => PurchaseOrderStatus::DRAFT,
                'order_date' => $header['order_date'],
                'expected_delivery_date' => $header['expected_delivery_date'] ?? null,
                'total_amount' => 0.0000,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                if ($itemData['ordered_quantity'] <= 0) {
                    throw new InvalidArgumentException('Ordered quantity must be greater than zero.');
                }

                $lineSubtotal = round((float) $itemData['ordered_quantity'] * (float) $itemData['unit_price'], 4);
                $totalAmount += $lineSubtotal;

                // Determine line tax rate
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

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $itemData['product_id'],
                    'tax_rate_id' => $taxRateId,
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'line_subtotal' => $lineSubtotal,
                    'line_total' => $lineTotal,
                    'ordered_quantity' => $itemData['ordered_quantity'],
                    'received_quantity' => 0.0000,
                    'unit_price' => $itemData['unit_price'],
                    'total_price' => $lineSubtotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            $po->update(['total_amount' => $totalAmount]);

            return $po->load('items.product.unitOfMeasure');
        });
    }

    /**
     * Approve a Purchase Order, issuing it to the vendor.
     */
    public function approvePurchaseOrder(PurchaseOrder $po): PurchaseOrder
    {
        if ($po->status !== PurchaseOrderStatus::DRAFT && $po->status !== PurchaseOrderStatus::SUBMITTED) {
            throw new RuntimeException("Cannot approve PO [{$po->po_number}] in status [{$po->status->value}].");
        }

        $po->update(['status' => PurchaseOrderStatus::APPROVED]);

        return $po->fresh();
    }

    /**
     * Process a Goods Receipt (partial or complete) and post accepted quantities to the stock ledger.
     *
     * @param array{
     *     grn_number: string,
     *     received_date: string,
     *     supplier_delivery_note_ref?: string|null,
     *     notes?: string|null
     * } $header
     * @param array<int, array{
     *     purchase_order_item_id: int,
     *     accepted_quantity: float,
     *     rejected_quantity?: float,
     *     unit_cost?: float|null,
     *     rejection_reason?: string|null,
     *     notes?: string|null
     * }> $items
     */
    public function processGoodsReceipt(
        PurchaseOrder $po,
        Warehouse $warehouse,
        array $header,
        array $items
    ): GoodsReceipt {
        if (!$po->status->canReceiveGoods()) {
            throw new RuntimeException("Purchase Order [{$po->po_number}] cannot receive goods in status [{$po->status->value}].");
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Goods Receipt must contain at least one item.');
        }

        return DB::transaction(function () use ($po, $warehouse, $header, $items) {
            // Lock the purchase order to prevent concurrent intake race conditions
            $lockedPo = PurchaseOrder::where('id', $po->id)->lockForUpdate()->first();

            $grn = GoodsReceipt::create([
                'grn_number' => $header['grn_number'],
                'purchase_order_id' => $lockedPo->id,
                'warehouse_id' => $warehouse->id,
                'received_date' => $header['received_date'],
                'status' => GoodsReceiptStatus::SUBMITTED,
                'supplier_delivery_note_ref' => $header['supplier_delivery_note_ref'] ?? null,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                /** @var PurchaseOrderItem $poItem */
                $poItem = PurchaseOrderItem::where('id', $itemData['purchase_order_item_id'])
                    ->where('purchase_order_id', $lockedPo->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $acceptedQty = (float) $itemData['accepted_quantity'];
                $rejectedQty = (float) ($itemData['rejected_quantity'] ?? 0.0);
                $totalDelivered = round($acceptedQty + $rejectedQty, 4);

                if ($acceptedQty < 0 || $rejectedQty < 0 || $totalDelivered <= 0) {
                    throw new InvalidArgumentException('Received quantities must be positive numbers.');
                }

                // Check remaining outstanding balance
                $outstanding = $poItem->outstanding_quantity;
                if ($acceptedQty > $outstanding) {
                    throw new InvalidArgumentException(
                        "Accepted quantity [{$acceptedQty}] exceeds outstanding quantity [{$outstanding}] for SKU [{$poItem->product->sku}]."
                    );
                }

                $unitCost = $itemData['unit_cost'] ?? (float) $poItem->unit_price;

                $locationId = $itemData['warehouse_location_id'] ?? null;
                $location = $locationId
                    ? WarehouseLocation::where('warehouse_id', $warehouse->id)->find($locationId)
                    : null;

                $grnItem = GoodsReceiptItem::create([
                    'goods_receipt_id' => $grn->id,
                    'purchase_order_item_id' => $poItem->id,
                    'product_id' => $poItem->product_id,
                    'warehouse_location_id' => $location?->id,
                    'received_quantity' => $totalDelivered,
                    'accepted_quantity' => $acceptedQty,
                    'rejected_quantity' => $rejectedQty,
                    'unit_cost' => $unitCost,
                    'rejection_reason' => $itemData['rejection_reason'] ?? null,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // Post to Immutable Stock Movement Ledger only if accepted quantity > 0
                if ($acceptedQty > 0) {
                    $this->inventoryService->recordMovement(
                        product: $poItem->product,
                        warehouse: $warehouse,
                        type: StockMovementType::PURCHASE_RECEIPT,
                        direction: 'in',
                        quantity: $acceptedQty,
                        unitCost: $unitCost,
                        reference: $grnItem,
                        notes: "GRN [{$grn->grn_number}] against PO [{$lockedPo->po_number}]",
                        location: $location
                    );

                    // Update PO Item received progress
                    $poItem->increment('received_quantity', $acceptedQty);
                }
            }

            // Recalculate PO overall status
            $lockedPo->load('items');
            $allCompleted = $lockedPo->items->every(fn ($item) => (float) $item->received_quantity >= (float) $item->ordered_quantity);

            $lockedPo->update([
                'status' => $allCompleted ? PurchaseOrderStatus::COMPLETED : PurchaseOrderStatus::PARTIALLY_RECEIVED,
            ]);

            return $grn->load('items.product.unitOfMeasure');
        });
    }
}