<?php

namespace App\Models;

use App\Enums\ManufacturingOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasAuditTrail;
class ManufacturingOrder extends Model
{
    use HasAuditTrail;
    protected $fillable = [
        'mo_number',
        'product_id',
        'bom_id',
        'source_warehouse_id',
        'destination_warehouse_id',
        'production_plan_id',
        'planned_quantity',
        'completed_quantity',
        'rejected_quantity',
        'status',
        'planned_start_date',
        'planned_end_date',
        'actual_start_date',
        'actual_end_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'decimal:4',
            'completed_quantity' => 'decimal:4',
            'rejected_quantity' => 'decimal:4',
            'status' => ManufacturingOrderStatus::class,
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'actual_start_date' => 'datetime',
            'actual_end_date' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function productionPlan(): BelongsTo
    {
        return $this->belongsTo(ProductionPlan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ManufacturingOrderItem::class);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(ManufacturingOperation::class)->orderBy('sequence');
    }

    public function getRemainingOutputQuantityAttribute(): float
    {
        $produced = (float) $this->completed_quantity + (float) $this->rejected_quantity;

        return max(0.0, round((float) $this->planned_quantity - $produced, 4));
    }
}
