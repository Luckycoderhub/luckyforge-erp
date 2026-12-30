<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManufacturingOrderItem extends Model
{
    protected $fillable = [
        'manufacturing_order_id',
        'product_id',
        'planned_quantity',
        'consumed_quantity',
        'unit_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'decimal:4',
            'consumed_quantity' => 'decimal:4',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function manufacturingOrder(): BelongsTo
    {
        return $this->belongsTo(ManufacturingOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getRemainingConsumptionQuantityAttribute(): float
    {
        return max(0.0, round((float) $this->planned_quantity - (float) $this->consumed_quantity, 4));
    }
}
