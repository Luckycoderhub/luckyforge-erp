<?php

namespace App\Models;

use App\Enums\ProductionPlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProductionPlan extends Model
{
    protected $fillable = [
        'plan_number',
        'product_id',
        'bom_id',
        'target_quantity',
        'status',
        'demand_reference_type',
        'demand_reference_id',
        'planned_start_date',
        'planned_end_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_quantity' => 'decimal:4',
            'status' => ProductionPlanStatus::class,
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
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

    public function demandReference(): MorphTo
    {
        return $this->morphTo();
    }

    public function materialRequests(): HasMany
    {
        return $this->hasMany(MaterialRequest::class);
    }

    public function manufacturingOrders(): HasMany
    {
        return $this->hasMany(ManufacturingOrder::class);
    }
}
