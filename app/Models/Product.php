<?php

namespace App\Models;

use App\Enums\BomStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'hsn_code',
        'tax_rate_id',
        'name',
        'description',
        'type',
        'unit_of_measure_id',
        'warranty_plan_id',
        'default_warehouse_location_id',
        'standard_cost',
        'selling_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'unit_of_measure_id' => 'integer',
            'warranty_plan_id' => 'integer',
            'default_warehouse_location_id' => 'integer',
            'tax_rate_id' => 'integer',
            'standard_cost' => 'decimal:4',
            'selling_price' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function unitOfMeasure(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function defaultWarrantyPlan(): BelongsTo
    {
        return $this->belongsTo(WarrantyPlan::class, 'warranty_plan_id');
    }

    public function defaultLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'default_warehouse_location_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function boms(): HasMany
    {
        return $this->hasMany(Bom::class);
    }
    public function reorderRules(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(ReorderRule::class);
}
    public function activeBom(): ?Bom
    {
        return $this->boms()->where('is_active', true)->where('status', BomStatus::APPROVED->value)->first();
    }

    public function scopeRawMaterials(Builder $query): Builder
    {
        return $query->where('type', ProductType::RAW_MATERIAL->value);
    }

    public function scopeFinishedGoods(Builder $query): Builder
    {
        return $query->where('type', ProductType::FINISHED_GOODS->value);
    }
}
