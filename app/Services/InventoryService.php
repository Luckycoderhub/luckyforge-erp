<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockReservationStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    /**
     * Calculate physical on-hand quantity from the ledger.
     */
    public function getOnHandQuantity(Product $product, ?Warehouse $warehouse = null): float
    {
        $query = StockMovement::where('product_id', $product->id);

        if ($warehouse) {
            $query->where('warehouse_id', $warehouse->id);
        }

        $inQty = (clone $query)->where('direction', 'in')->sum('quantity');
        $outQty = (clone $query)->where('direction', 'out')->sum('quantity');

        return max(0.0, round((float) ($inQty - $outQty), 4));
    }

    /**
     * Calculate currently active reserved stock.
     */
    public function getReservedQuantity(Product $product, ?Warehouse $warehouse = null): float
    {
        $query = StockReservation::active()->where('product_id', $product->id);

        if ($warehouse) {
            $query->where('warehouse_id', $warehouse->id);
        }

        return round((float) $query->sum('quantity'), 4);
    }

    /**
     * Calculate net usable / available stock (On-hand minus Active Reservations).
     */
    public function getAvailableQuantity(Product $product, ?Warehouse $warehouse = null): float
    {
        $onHand = $this->getOnHandQuantity($product, $warehouse);
        $reserved = $this->getReservedQuantity($product, $warehouse);

        return max(0.0, round($onHand - $reserved, 4));
    }

    /**
     * Record an immutable ledger movement.
     */
   public function recordMovement(
    Product $product,
    Warehouse $warehouse,
    StockMovementType $type,
    string $direction,
    float $quantity,
    float $unitCost = 0.0,
    ?Model $reference = null,
    ?string $notes = null,
    ?WarehouseLocation $location = null // Optional Bin Location
): StockMovement {
    if (! in_array($direction, ['in', 'out'], true)) {
        throw new InvalidArgumentException("Direction must be 'in' or 'out'. Given: [{$direction}].");
    }

    if ($quantity <= 0) {
        throw new InvalidArgumentException("Stock movement quantity must be greater than zero. Given: [{$quantity}].");
    }

    return DB::transaction(function () use (
        $product,
        $warehouse,
        $type,
        $direction,
        $quantity,
        $unitCost,
        $reference,
        $notes,
        $location
    ) {
        // Enforce bin capacity limits on inbound moves
        if ($direction === 'in' && $location !== null) {
            if ($location->max_capacity && (float) $location->max_capacity > 0) {
                $currentStored = $location->getTotalStoredVolume();
                $freeSpace = (float) $location->max_capacity - $currentStored;

                if ($quantity > $freeSpace) {
                    throw new \InvalidArgumentException(
                        "Bin [{$location->code}] capacity limit exceeded. Maximum Capacity: " . number_format((float) $location->max_capacity, 2) . ", Currently Stored: " . number_format($currentStored, 2) . ", Available Space: " . number_format($freeSpace, 2) . ", Attempted: " . number_format($quantity, 2) . ". Please reduce quantity or allocate overflow units to another bin."
                    );
                }
            }
        }

        // Enforce physical warehouse check on outbound moves
        if ($direction === 'out') {
            $onHand = $this->getOnHandQuantity($product, $warehouse);
            if ($quantity > $onHand) {
                throw new InvalidArgumentException(
                    "Insufficient physical stock for SKU [{$product->sku}] in [{$warehouse->code}]. Available: {$onHand}, Requested: {$quantity}."
                );
            }

            // If a specific bin was requested, enforce that the bin itself has sufficient stock
            if ($location) {
                $binStock = $location->getProductStock($product);
                if ($quantity > $binStock) {
                    throw new InvalidArgumentException(
                        "Insufficient stock for SKU [{$product->sku}] in Bin [{$location->code}]. Available in bin: {$binStock}, Requested: {$quantity}."
                    );
                }
            }
        }

        $movement = StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'warehouse_location_id' => $location?->id,
            'type' => $type,
            'direction' => $direction,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'notes' => $notes,
            'created_at' => now(),
        ]);

        if ($direction === 'out' && class_exists(ReorderService::class)) {
            app(ReorderService::class)->evaluateStockLevel($product, $warehouse);
        }

        return $movement;
    });
}

    /**
     * Concurrency-safe stock reservation using pessimistic row locking.
     */
    public function reserveStock(
        Product $product,
        Warehouse $warehouse,
        float $quantity,
        ?Model $reference = null,
        ?string $notes = null
    ): StockReservation {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Reservation quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $warehouse, $quantity, $reference, $notes) {
            // Lock the product row to serialize allocations and prevent double allocation
            Product::where('id', $product->id)->lockForUpdate()->first();

            $available = $this->getAvailableQuantity($product, $warehouse);

            if ($available < $quantity) {
                throw new InsufficientStockException($product->sku, $quantity, $available);
            }

            return StockReservation::create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'quantity' => $quantity,
                'status' => StockReservationStatus::ACTIVE,
                'notes' => $notes,
            ]);
        });
    }


   
    /**
     * Fulfill a reservation upon dispatch or production issue.
     */
    public function fulfillReservation(StockReservation $reservation): void
    {
        $reservation->update(['status' => StockReservationStatus::FULFILLED]);
    }

    /**
     * Cancel an active reservation and release stock back to the usable pool.
     */
    public function cancelReservation(StockReservation $reservation): void
    {
        $reservation->update(['status' => StockReservationStatus::CANCELLED]);
    }
}
