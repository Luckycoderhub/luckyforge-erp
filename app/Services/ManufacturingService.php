<?php

namespace App\Services;

use App\Enums\BomStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\CompanySetting;
use App\Models\ManufacturingOperation;
use App\Models\ManufacturingOrder;
use App\Models\ManufacturingOrderItem;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class ManufacturingService
{
    public const DEFAULT_OPERATIONS = [
        'Cutting',
        'Bending',
        'Welding',
        'Painting',
        'Assembly',
        'Quality Inspection',
    ];

    public function __construct(
        protected BomService $bomService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a Manufacturing Order, snapshotting component requirements from the approved BOM.
     *
     * @param array{
     *     mo_number: string,
     *     product_id: int,
     *     source_warehouse_id: int,
     *     destination_warehouse_id: int,
     *     planned_quantity: float,
     *     production_plan_id?: int|null,
     *     planned_start_date?: string|null,
     *     planned_end_date?: string|null,
     *     notes?: string|null
     * } $header
     * @param  array<int, string>|null  $operations
     */
    public function createOrder(array $header, ?array $operations = null): ManufacturingOrder
    {
        $product = Product::findOrFail($header['product_id']);

        if ($product->type !== ProductType::FINISHED_GOODS &&$product->type !== ProductType::SUBASSEMBLY) {
            throw new InvalidArgumentException("Product [{$product->sku}] cannot be manufactured. Only Finished Goods and Subassemblies are supported.");
        }

        $activeBom =$product->activeBom();
      if (!$activeBom || $activeBom->status !== BomStatus::APPROVED) {
    throw new RuntimeException(
        "Cannot create Manufacturing Order for SKU [{$product->sku}]: No active approved BOM found."
    );
}

        $plannedQty = (float)$header['planned_quantity'];
        if ($plannedQty <= 0) {
            throw new InvalidArgumentException('Planned production quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($header,$product, $activeBom,$plannedQty, $operations) {$mo = ManufacturingOrder::create([
                'mo_number' => $header['mo_number'],
                'product_id' => $product->id,
                'bom_id' => $activeBom->id,
                'source_warehouse_id' => $header['source_warehouse_id'],
                'destination_warehouse_id' => $header['destination_warehouse_id'],
                'production_plan_id' => $header['production_plan_id'] ?? null,
                'planned_quantity' => $plannedQty,
                'completed_quantity' => 0.0000,
                'rejected_quantity' => 0.0000,
                'status' => ManufacturingOrderStatus::CONFIRMED,
                'planned_start_date' => $header['planned_start_date'] ?? null,
                'planned_end_date' => $header['planned_end_date'] ?? null,
                'notes' => $header['notes'] ?? null,
            ]);

            // Snapshot BOM component requirements for this planned quantity
            $requirements =$this->bomService->calculateMaterialRequirements($activeBom,$plannedQty);

            foreach ($requirements as$req) {
                ManufacturingOrderItem::create([
                    'manufacturing_order_id' => $mo->id,
                    'product_id' => $req['product_id'],
                    'planned_quantity' => $req['required_quantity'],
                    'consumed_quantity' => 0.0000,
                    'unit_cost' => $req['unit_cost'],
                ]);
            }

            // Determine routing operations: Custom array passed in > Global Dynamic Settings > Default Constant
            if (! empty($operations)) {
                $sequenceList =$operations;
            } else {
                $sequenceList =$this->resolveDefaultRoutingOperations();
            }

            foreach ($sequenceList as $index =>$operationName) {
                ManufacturingOperation::create([
                    'manufacturing_order_id' => $mo->id,
                    'sequence' => $index + 1, 'name' => trim($operationName),
                    'status' => OperationStatus::PENDING,
                ]);
            }

            return $mo->load(['items.product.unitOfMeasure', 'operations']);
        });
    }

    /**
     * Resolve default operations from CompanySetting or fall back to DEFAULT_OPERATIONS.
     *
     * @return array<int, string>
     */
    protected function resolveDefaultRoutingOperations(): array
    {
        if (class_exists(CompanySetting::class) && Schema::hasTable('company_settings')) {
            $settings = CompanySetting::getSettings();
            if (! empty($settings->default_routing_operations)) {
                $ops =$settings->default_routing_operations;
                return is_array($ops) ? $ops : array_map('trim', explode(',',$ops));
            }
        }

        return self::DEFAULT_OPERATIONS;
    }

    /**
     * Issue raw materials from warehouse into manufacturing WIP consumption.
     *
     * @param array<int, array{
     *     product_id: int,
     *     quantity: float
     * }> $issues
     */
    public function issueMaterials(ManufacturingOrder $mo, array$issues): void
    {
        if (! $mo->status->canExecute()) {
            throw new RuntimeException("Cannot issue materials for MO [{$mo->mo_number}] in status [{$mo->status->value}].");
        }

        if (empty($issues)) {
            throw new InvalidArgumentException('No material issues provided.');
        }

        DB::transaction(function () use ($mo,$issues) {
            $lockedMo = ManufacturingOrder::where('id',$mo->id)->lockForUpdate()->first();
            $sourceWarehouse =$lockedMo->sourceWarehouse;

            foreach ($issues as$issue) {
                $productId = (int)$issue['product_id'];
                $quantity = (float)$issue['quantity'];

                if ($quantity <= 0) {
                    throw new InvalidArgumentException('Issued quantity must be greater than zero.');
                }

                /** @var ManufacturingOrderItem $item */
                $item = ManufacturingOrderItem::where('manufacturing_order_id',$lockedMo->id)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verify physical availability in source warehouse to prevent negative inventory
                $onHand =$this->inventoryService->getOnHandQuantity($item->product,$sourceWarehouse);
                if ($quantity >$onHand) {
                    throw new InvalidArgumentException(
                        "Cannot issue {$quantity} {$item->product->unitOfMeasure->symbol} of {$item->product->name} ({$item->product->sku}). Only {$onHand} {$item->product->unitOfMeasure->symbol} on hand in {$sourceWarehouse->code}."
                    );
                }

                // Deduct from source warehouse using InventoryService
                $this->inventoryService->recordMovement(
                    product: $item->product,
                    warehouse: $sourceWarehouse,
                    type: StockMovementType::MANUFACTURING_ISSUE,
                    direction: 'out',
                    quantity: $quantity,
                    unitCost: (float) $item->unit_cost,
                    reference: $item,
                    notes: "Material issue for MO [{$lockedMo->mo_number}]"
                );

                $item->increment('consumed_quantity',$quantity);
            }

            // Advance status to IN_PROGRESS on first issue
            if ($lockedMo->status === ManufacturingOrderStatus::CONFIRMED) {$lockedMo->update([
                    'status' => ManufacturingOrderStatus::IN_PROGRESS,
                    'actual_start_date' => now(),
                ]);
            }
        });
    }

    /**
     * Advance a production operation step.
     */
    public function advanceOperation(ManufacturingOperation $operation, OperationStatus$newStatus): void
    {
        $update = ['status' =>$newStatus];
        if ($newStatus === OperationStatus::COMPLETED) {$update['completed_at'] = now();
        }

        $operation->update($update);
    }

    /**
     * Record quality inspection and finished goods receipt.
     */
    public function recordProductionOutput(
        ManufacturingOrder $mo,
        float $acceptedQuantity,
        float $rejectedQuantity = 0.0,
        ?string $rejectionReason = null
    ): void {
        if (! $mo->status->canExecute()) {
            throw new RuntimeException("Cannot record output for MO [{$mo->mo_number}] in status [{$mo->status->value}].");
        }

      if ($acceptedQuantity < 0 || $rejectedQuantity < 0) {
    throw new InvalidArgumentException('Quantities must be non-negative numbers.');
}

        $totalProducedThisBatch = round($acceptedQuantity +$rejectedQuantity, 4);
        if ($totalProducedThisBatch <= 0) {
            throw new InvalidArgumentException('Total output quantity (accepted + rejected) must be greater than zero.');
        }

        DB::transaction(function () use ($mo,$acceptedQuantity, $rejectedQuantity,$totalProducedThisBatch) {
            $lockedMo = ManufacturingOrder::where('id',$mo->id)->lockForUpdate()->first();

            $remainingAllowed =$lockedMo->remaining_output_quantity;
            if ($totalProducedThisBatch >$remainingAllowed) {
                throw new InvalidArgumentException(
                    "Output quantity [{$totalProducedThisBatch}] exceeds remaining planned balance [{$remainingAllowed}] for MO [{$lockedMo->mo_number}]."
                );
            }

            // Post accepted finished goods to destination warehouse stock ledger
            if ($acceptedQuantity > 0) {$this->inventoryService->recordMovement(
                    product: $lockedMo->product,
                    warehouse: $lockedMo->destinationWarehouse,
                    type: StockMovementType::MANUFACTURING_RECEIPT,
                    direction: 'in',
                    quantity: $acceptedQuantity,
                    unitCost: (float) $lockedMo->product->standard_cost,
                    reference: $lockedMo,
                    notes: "Finished goods output for MO [{$lockedMo->mo_number}]"
                );

                $lockedMo->increment('completed_quantity',$acceptedQuantity);
            }

            if ($rejectedQuantity > 0) {
                $lockedMo->increment('rejected_quantity',$rejectedQuantity);
            }

            $lockedMo->refresh();

            // Auto-close order if fully produced
            if ($lockedMo->remaining_output_quantity <= 0.0001) {$lockedMo->update([
                    'status' => ManufacturingOrderStatus::COMPLETED,
                    'actual_end_date' => now(),
                ]);
            }
        });
    }
}