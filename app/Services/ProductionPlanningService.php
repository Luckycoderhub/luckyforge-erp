<?php

namespace App\Services;

use App\Enums\BomStatus;
use App\Enums\MaterialRequestStatus;
use App\Enums\ProductionPlanStatus;
use App\Models\ManufacturingOrder;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ProductionPlanningService
{
    public function __construct(
        protected BomService $bomService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a verified production plan against an approved BOM.
     */
    public function createPlan(
        string|array $planNumber,
        ?Product $product = null,
        float $targetQuantity = 0.0,
        ?Model $demandReference = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $notes = null
    ): ProductionPlan {
        if (is_array($planNumber)) {
            $data = $planNumber;
            $planNumber = $data['plan_number'] ?? '';
            $product = $product ?? (isset($data['product_id']) ? Product::findOrFail($data['product_id']) : null);
            $targetQuantity = (float) ($data['target_quantity'] ?? 0.0);
            $startDate = $data['planned_start_date'] ?? $startDate;
            $endDate = $data['planned_end_date'] ?? $endDate;
            $notes = $data['notes'] ?? $notes;
            $demandReference = $data['demand_reference'] ?? $demandReference;
        }

        if ($targetQuantity <= 0) {
            throw new InvalidArgumentException('Target production quantity must be greater than zero.');
        }

        if (! $product) {
            throw new InvalidArgumentException('Product must be specified for production planning.');
        }

        $activeBom = $product->activeBom();
        if (! $activeBom || $activeBom->status !== BomStatus::APPROVED) {
            throw new RuntimeException("Cannot create production plan for [{$product->sku}]: No approved, active BOM found.");
        }

        return ProductionPlan::create([
            'plan_number' => $planNumber,
            'product_id' => $product->id,
            'bom_id' => $activeBom->id,
            'target_quantity' => $targetQuantity,
            'status' => ProductionPlanStatus::PLANNED,
            'demand_reference_type' => $demandReference?->getMorphClass(),
            'demand_reference_id' => $demandReference?->getKey(),
            'planned_start_date' => $startDate,
            'planned_end_date' => $endDate,
            'notes' => $notes,
        ]);
    }

    /**
     * Alias for createPlan.
     */
    public function createProductionPlan(
        string|array $planNumber,
        ?Product $product = null,
        float $targetQuantity = 0.0,
        ?Model $demandReference = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $notes = null
    ): ProductionPlan {
        return $this->createPlan($planNumber, $product, $targetQuantity, $demandReference, $startDate, $endDate, $notes);
    }

    /**
     * Calculate MRP shortages comparing gross requirements against available usable inventory.
     *
     * @return Collection<int, array{
     *     product_id: int,
     *     sku: string,
     *     name: string,
     *     unit_of_measure: string,
     *     gross_required: float,
     *     usable_stock: float,
     *     net_shortage: float
     * }>
     */
    public function calculateShortages(ProductionPlan $plan, ?Warehouse $rawMaterialWarehouse = null): Collection
    {
        $plan->loadMissing(['bom', 'product']);

        $requirements = $this->bomService->calculateMaterialRequirements($plan->bom, (float) $plan->target_quantity);

        return $requirements->map(function ($req) use ($rawMaterialWarehouse) {
            $product = Product::findOrFail($req['product_id']);
            $usableStock = $this->inventoryService->getAvailableQuantity($product, $rawMaterialWarehouse);

            $grossRequired = (float) $req['required_quantity'];
            $shortage = max(0.0, round($grossRequired - $usableStock, 4));

            return [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'unit_of_measure' => $req['unit_of_measure'],
                'gross_required' => $grossRequired,
                'usable_stock' => $usableStock,
                'net_shortage' => $shortage,
            ];
        });
    }

    /**
     * Generate an auditable MaterialRequest for components with a net shortage > 0.
     * Prevents duplicate requisitions if an active request already exists for the plan.
     */
    public function generateMaterialRequestForShortages(
        ProductionPlan $plan,
        string $requestNumber,
        ?Warehouse $rawMaterialWarehouse = null,
        ?string $requiredByDate = null
    ): ?MaterialRequest {
        return DB::transaction(function () use ($plan, $requestNumber, $rawMaterialWarehouse, $requiredByDate) {
            // Lock plan record and check for existing non-cancelled material requests
            $existing = MaterialRequest::where('production_plan_id', $plan->id)
                ->where('status', '!=', MaterialRequestStatus::CANCELLED->value)
                ->first();

            if ($existing) {
                throw new RuntimeException("Material Request [{$existing->request_number}] already exists for Production Plan [{$plan->plan_number}]. Duplicate generation blocked.");
            }

            $shortages = $this->calculateShortages($plan, $rawMaterialWarehouse)
                ->filter(fn ($item) => $item['net_shortage'] > 0);

            if ($shortages->isEmpty()) {
                return null; // No purchase requests required; all stock available
            }

            $request = MaterialRequest::create([
                'request_number' => $requestNumber,
                'production_plan_id' => $plan->id,
                'status' => MaterialRequestStatus::SUBMITTED,
                'required_by_date' => $requiredByDate ?? $plan->planned_start_date,
                'notes' => "Auto-generated from MRP analysis for Production Plan {$plan->plan_number}",
            ]);

            foreach ($shortages as $shortage) {
                MaterialRequestItem::create([
                    'material_request_id' => $request->id,
                    'product_id' => $shortage['product_id'],
                    'required_quantity' => $shortage['net_shortage'],
                    'ordered_quantity' => 0.0000,
                    'received_quantity' => 0.0000,
                ]);
            }

            return $request->load('items.product.unitOfMeasure');
        });
    }

    /**
     * Calculate gross material requirements for all BOM items for a plan.
     *
     * @return array<int, array{
     *     product: Product,
     *     unit_quantity: float,
     *     scrap_percentage: float,
     *     gross_quantity: float
     * }>
     */
    public function calculateGrossRequirements(ProductionPlan $plan): array
    {
        $plan->loadMissing(['bom.items.product.unitOfMeasure', 'product']);

        $requirements = [];
        foreach ($plan->bom->items as $item) {
            $scrapMultiplier = 1 + ((float) $item->scrap_percentage / 100);
            $gross = (float) $item->quantity * (float) $plan->target_quantity * $scrapMultiplier;
            $requirements[] = [
                'product' => $item->product,
                'unit_quantity' => (float) $item->quantity,
                'scrap_percentage' => (float) $item->scrap_percentage,
                'gross_quantity' => $gross,
            ];
        }

        return $requirements;
    }

    /**
     * Convenience method to generate material requests for shortages.
     */
    public function generateMaterialRequest(ProductionPlan $plan, ?string $requestNumber = null, ?Warehouse $rawMaterialWarehouse = null): ?MaterialRequest
    {
        return $this->generateMaterialRequests($plan, $requestNumber, $rawMaterialWarehouse);
    }

    /**
     * Convenience method to generate material requests for shortages.
     */
    public function generateMaterialRequests(ProductionPlan $plan, ?string $requestNumber = null, ?Warehouse $rawMaterialWarehouse = null): ?MaterialRequest
    {
        $requestNumber = $requestNumber ?? ('MR-' . date('Ymd') . '-' . strtoupper(Str::random(4)));

        return $this->generateMaterialRequestForShortages($plan, $requestNumber, $rawMaterialWarehouse);
    }

    /**
     * Release manufacturing order for a production plan to the shop floor.
     */
    public function releaseManufacturingOrders(ProductionPlan $plan, int $sourceWarehouseId, int $destinationWarehouseId): ManufacturingOrder
    {
        $manufacturingService = app(\App\Services\ManufacturingService::class);
        $mo = $manufacturingService->createOrder([
            'mo_number' => 'MO-' . date('Ymd') . '-' . rand(100, 999),
            'product_id' => $plan->product_id,
            'source_warehouse_id' => $sourceWarehouseId,
            'destination_warehouse_id' => $destinationWarehouseId,
            'planned_quantity' => (float) $plan->target_quantity,
            'production_plan_id' => $plan->id,
            'planned_end_date' => $plan->planned_end_date,
            'notes' => "Spawned from Production Plan {$plan->plan_number}",
        ]);

        $plan->update(['status' => ProductionPlanStatus::IN_PROGRESS]);

        return $mo;
    }
}
