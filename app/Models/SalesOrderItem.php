<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrderItem extends Model
{
    protected $fillable = [
        'sales_order_id',
        'product_id',
        'warranty_plan_id',
        'tax_rate_id',
        'tax_percent',
        'tax_amount',
        'line_subtotal',
        'line_total',
        'ordered_quantity',
        'reserved_quantity',
        'delivered_quantity',
        'unit_price',
        'total_price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'warranty_plan_id' => 'integer',
            'tax_rate_id' => 'integer',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:4',
            'line_subtotal' => 'decimal:4',
            'line_total' => 'decimal:4',
            'ordered_quantity' => 'decimal:4',
            'reserved_quantity' => 'decimal:4',
            'delivered_quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'total_price' => 'decimal:4',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function warrantyPlan(): BelongsTo
    {
        return $this->belongsTo(WarrantyPlan::class);
    }

    public function deliveryItems(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function getOutstandingQuantityAttribute(): float
    {
        return max(0.0, round((float) $this->ordered_quantity - (float) $this->delivered_quantity, 4));
    }

    public function getQuantityAttribute(): float
    {
        return (float) ($this->ordered_quantity ?? 0.0);
    }

    public function getItemDescriptionAttribute(): string
    {
        return $this->product?->name ?? ($this->notes ?? ('Item #' . $this->id));
    }
}
