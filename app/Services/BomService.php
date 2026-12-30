<?php

namespace App\Services;

use App\Enums\BomStatus;
use App\Exceptions\CircularBomException;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class BomService
{
    /**
     * Create a new BOM with validated component line items.
     *
     * @param array{
     *     bom_number: string,
     *     product_id: int,
     *     output_quantity?: float,
     *     notes?: string|null
     * } $header
     * @param array<int, array{
     *     product_id: int,
     *     quantity: float,
     *     scrap_percentage?: float,
     *     notes?: string|null
     * }> $items
     */
    public function createBom(array $header, array $items): Bom
    {
        if (empty($items)) {
            throw new InvalidArgumentException('A Bill of Materials must contain at least one component item.');
        }

        $finishedProduct = Product::findOrFail($header['product_id']);

        return DB::transaction(function () use ($header, $items, $finishedProduct) {
            // Determine next revision number for this product
            $latestRevision = Bom::where('product_id', $finishedProduct->id)->max('revision') ?? 0;

            $bom = Bom::create([
                'bom_number' => $header['bom_number'],
                'product_id' => $finishedProduct->id,
                'revision' => $latestRevision + 1,
                'output_quantity' => $header['output_quantity'] ?? 1.0000,
                'status' => BomStatus::DRAFT,
                'is_active' => false,
                'notes' => $header['notes'] ?? null,
            ]);

            $this->replaceBomItems($bom, $finishedProduct, $items);

            return $bom->load('items.product.unitOfMeasure');
        });
    }

    /**
     * Update a draft BOM without changing its revision identity.
     */
    public function updateDraftBom(Bom $bom, array $header, array $items): Bom
    {
        if ($bom->status !== BomStatus::DRAFT) {
            throw new RuntimeException("Only draft BOM [{$bom->bom_number}] can be edited.");
        }

        if (empty($items)) {
            throw new InvalidArgumentException('A Bill of Materials must contain at least one component item.');
        }

        $finishedProduct = Product::findOrFail($header['product_id']);

        return DB::transaction(function () use ($bom, $header, $items, $finishedProduct) {
            $bom->update([
                'bom_number' => $header['bom_number'],
                'product_id' => $finishedProduct->id,
                'output_quantity' => $header['output_quantity'] ?? 1.0000,
                'notes' => $header['notes'] ?? null,
            ]);
            $bom->items()->delete();
            $this->replaceBomItems($bom, $finishedProduct, $items);

            return $bom->load('items.product.unitOfMeasure');
        });
    }

    /**
     * Approve and activate a BOM, retiring any previously active revision.
     */
    public function approveBom(Bom $bom): Bom
    {
        if ($bom->status === BomStatus::CANCELLED) {
            throw new RuntimeException("Cannot approve a cancelled BOM [{$bom->bom_number}].");
        }

        return DB::transaction(function () use ($bom) {
            // Deactivate any previously active BOM for this product
            Bom::where('product_id', $bom->product_id)
                ->where('id', '!=', $bom->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $bom->update([
                'status' => BomStatus::APPROVED,
                'is_active' => true,
            ]);

            return $bom->fresh();
        });
    }

    /**
     * Calculate required component materials for a target output quantity.
     *
     * @return Collection<int, array{
     *     product: Product,
     *     required_quantity: float,
     *     unit_of_measure: string
     * }>
     */
    public function calculateMaterialRequirements(Bom $bom, float $targetQuantity): Collection
    {
        if ($targetQuantity <= 0) {
            throw new InvalidArgumentException('Target production quantity must be greater than zero.');
        }

        $bom->loadMissing('items.product.unitOfMeasure');
        $multiplier = $targetQuantity / (float) $bom->output_quantity;

        return $bom->items->map(function (BomItem $item) use ($multiplier) {
            $scrapMultiplier = 1 + ((float) $item->scrap_percentage / 100);
            $grossRequired = (float) $item->quantity * $multiplier * $scrapMultiplier;

            return [
                'product_id' => $item->product_id,
                'sku' => $item->product->sku,
                'name' => $item->product->name,
                'required_quantity' => round($grossRequired, 4),
                'unit_of_measure' => $item->product->unitOfMeasure->code,
                'unit_cost' => (float) $item->product->standard_cost,
                'total_cost' => round($grossRequired * (float) $item->product->standard_cost, 4),
            ];
        });
    }

    /**
     * Depth-First Search traversal to detect circular assembly trees.
     */
    private function assertNoCircularDependency(int $rootProductId, int $currentProductId, array &$visited = []): void
    {
        if (in_array($currentProductId, $visited, true)) {
            return;
        }

        $visited[] = $currentProductId;

        // Check active BOMs for this component to see if it acts as a subassembly
        $subBoms = Bom::where('product_id', $currentProductId)
            ->whereIn('status', [BomStatus::DRAFT->value, BomStatus::SUBMITTED->value, BomStatus::APPROVED->value])
            ->with('items')
            ->get();

        foreach ($subBoms as $subBom) {
            foreach ($subBom->items as $subItem) {
                if ($subItem->product_id === $rootProductId) {
                    $rootProduct = Product::find($rootProductId);
                    $conflictProduct = Product::find($currentProductId);
                    throw new CircularBomException($rootProduct->sku, $conflictProduct->sku);
                }

                $this->assertNoCircularDependency($rootProductId, $subItem->product_id, $visited);
            }
        }
    }

    /**
     * @param  array<int, array{product_id: int, quantity: float, scrap_percentage?: float, notes?: string|null}>  $items
     */
    private function replaceBomItems(Bom $bom, Product $finishedProduct, array $items): void
    {
        foreach ($items as $itemData) {
            $component = Product::findOrFail($itemData['product_id']);

            if ($component->id === $finishedProduct->id) {
                throw new CircularBomException($finishedProduct->sku, $component->sku);
            }

            $this->assertNoCircularDependency($finishedProduct->id, $component->id);

            if (($itemData['quantity'] ?? 0) <= 0) {
                throw new InvalidArgumentException("Component quantity for SKU [{$component->sku}] must be greater than zero.");
            }

            BomItem::create([
                'bom_id' => $bom->id,
                'product_id' => $component->id,
                'quantity' => $itemData['quantity'],
                'scrap_percentage' => $itemData['scrap_percentage'] ?? 0.00,
                'notes' => $itemData['notes'] ?? null,
            ]);
        }
    }
}
