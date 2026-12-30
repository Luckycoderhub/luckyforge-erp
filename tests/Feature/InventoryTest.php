<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\StockReservationStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventory;

    private Product $product;

    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inventory = app(InventoryService::class);

        $uom = UnitOfMeasure::create([
            'code' => 'KG',
            'name' => 'Kilogram',
            'symbol' => 'kg',
        ]);

        $this->product = Product::create([
            'sku' => 'RAW-STL-TEST',
            'name' => 'Test Steel Plate',
            'type' => ProductType::RAW_MATERIAL,
            'unit_of_measure_id' => $uom->id,
            'standard_cost' => 5.0000,
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Testing Warehouse',
        ]);
    }

    public function test_ledger_computes_exact_on_hand_balance(): void
    {
        // 1. Initial intake: 200 kg
        $this->inventory->recordMovement(
            $this->product,
            $this->warehouse,
            StockMovementType::PURCHASE_RECEIPT,
            'in',
            200.0000,
            5.0000,
            null,
            'PO-1001 Delivery'
        );

        // 2. Issue out: 50 kg
        $this->inventory->recordMovement(
            $this->product,
            $this->warehouse,
            StockMovementType::MANUFACTURING_ISSUE,
            'out',
            50.0000,
            5.0000,
            null,
            'MO-2001 Consumption'
        );

        $onHand = $this->inventory->getOnHandQuantity($this->product, $this->warehouse);
        $this->assertEquals(150.0000, $onHand);
    }

    public function test_stock_reservations_reduce_available_stock_without_affecting_on_hand(): void
    {
        $this->inventory->recordMovement(
            $this->product,
            $this->warehouse,
            StockMovementType::PURCHASE_RECEIPT,
            'in',
            100.0000,
            5.0000
        );

        // Reserve 40 kg for production order
        $reservation = $this->inventory->reserveStock(
            $this->product,
            $this->warehouse,
            40.0000,
            null,
            'Reserve for Order #77'
        );

        $this->assertEquals(100.0000, $this->inventory->getOnHandQuantity($this->product, $this->warehouse));
        $this->assertEquals(40.0000, $this->inventory->getReservedQuantity($this->product, $this->warehouse));
        $this->assertEquals(60.0000, $this->inventory->getAvailableQuantity($this->product, $this->warehouse));

        // Cancelling the reservation restores available stock
        $this->inventory->cancelReservation($reservation);
        $this->assertEquals(StockReservationStatus::CANCELLED, $reservation->fresh()->status);
        $this->assertEquals(0.0000, $this->inventory->getReservedQuantity($this->product, $this->warehouse));
        $this->assertEquals(100.0000, $this->inventory->getAvailableQuantity($this->product, $this->warehouse));
    }

    public function test_attempting_to_reserve_more_than_available_throws_exception(): void
    {
        $this->inventory->recordMovement(
            $this->product,
            $this->warehouse,
            StockMovementType::PURCHASE_RECEIPT,
            'in',
            30.0000
        );

        $this->expectException(InsufficientStockException::class);

        // Attempting to reserve 50 when only 30 are available
        $this->inventory->reserveStock($this->product, $this->warehouse, 50.0000);
    }

    public function test_stock_movements_are_immutable(): void
    {
        $movement = $this->inventory->recordMovement(
            $this->product,
            $this->warehouse,
            StockMovementType::ADJUSTMENT,
            'in',
            10.0000
        );

        $this->expectException(RuntimeException::class);
        $movement->update(['quantity' => 20.0000]);
    }
}
