<?php

namespace App\Services;

use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use App\Models\ReorderRule;
use App\Models\Warehouse;
use Illuminate\Support\Str;

class ReorderService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Check if product stock in warehouse is below reorder threshold.
     * If auto-reorder is enabled and no open PO or Requisition exists, spawn a replenishment ticket.
     */
    public function evaluateStockLevel(Product $product, Warehouse $warehouse): ?MaterialRequest
    {
        $rule = ReorderRule::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->first();

        if (! $rule || ! $rule->is_auto_reorder_enabled || (float)$rule->reorder_point <= 0) {
            return null;
        }

        $available = $this->inventoryService->getAvailableQuantity($product, $warehouse);

        // Stock is healthy
        if ($available >= (float)$rule->reorder_point) {
            return null;
        }

        // Avoid duplicate orders: Check if inbound replenishment is already pending
        if ($this->hasPendingReplenishment($product)) {
            return null;
        }

        // Determine reorder volume
        $shortageQty = max(
            (float)$rule->reorder_quantity,
            round((float)$rule->reorder_point - $available, 4)
        );

        // Auto-generate Material Requisition
        $requestNumber = 'MR-AUTO-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        $materialRequest = MaterialRequest::create([
            'request_number' => $requestNumber,
            'status' => 'submitted',
            'required_by_date' => now()->addDays(3)->format('Y-m-d'),
            'notes' => "Automated Min-Max reorder: Available stock [{$available}] dropped below reorder threshold [{$rule->reorder_point}] in warehouse [{$warehouse->code}].",
        ]);

        MaterialRequestItem::create([
            'material_request_id' => $materialRequest->id,
            'product_id' => $product->id,
            'required_quantity' => $shortageQty,
            'ordered_quantity' => 0.0000,
            'received_quantity' => 0.0000,
            'notes' => "Auto-replenishment lot size for {$product->sku}",
        ]);

        return $materialRequest;
    }

    /**
     * Determine if an active Purchase Order or Material Request is already open for this product.
     */
    public function hasPendingReplenishment(Product $product): bool
    {
        // 1. Check open Material Requests
        $hasOpenRequisition = MaterialRequestItem::where('product_id', $product->id)
            ->whereHas('materialRequest', function ($q) {
                $q->whereIn('status', ['draft', 'submitted']);
            })
            ->exists();

        if ($hasOpenRequisition) {
            return true;
        }

        // 2. Check open Purchase Orders
        return PurchaseOrderItem::where('product_id', $product->id)
            ->whereHas('purchaseOrder', function ($q) {
                $q->whereIn('status', ['draft', 'approved', 'partially_received']);
            })
            ->exists();
    }

    /**
     * Retrieve all active items currently breaching their reorder point for dashboard alerts.
     *
     * @return array<int, array{
     *     product: Product,
     *     warehouse: Warehouse,
     *     on_hand: float,
     *     available: float,
     *     reorder_point: float,
     *     reorder_quantity: float,
     *     shortage: float
     * }>
     */
    public function getLowStockAlerts(): array
    {
        $rules = ReorderRule::with(['product.unitOfMeasure', 'warehouse'])->get();
        $alerts = [];

        foreach ($rules as $rule) {
            $available = $this->inventoryService->getAvailableQuantity($rule->product, $rule->warehouse);
            $reorderPoint = (float) $rule->reorder_point;

            if ($reorderPoint > 0 && $available < $reorderPoint) {
                $alerts[] = [
                    'product' => $rule->product,
                    'warehouse' => $rule->warehouse,
                    'on_hand' => $this->inventoryService->getOnHandQuantity($rule->product, $rule->warehouse),
                    'available' => $available,
                    'reorder_point' => $reorderPoint,
                    'reorder_quantity' => (float) $rule->reorder_quantity,
                    'shortage' => round($reorderPoint - $available, 2),
                ];
            }
        }

        return $alerts;
    }
}