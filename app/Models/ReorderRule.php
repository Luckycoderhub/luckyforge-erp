<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReorderRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'reorder_point',
        'reorder_quantity',
        'is_auto_reorder_enabled',
    ];

    protected function casts(): array
    {
        return [
            'reorder_point' => 'decimal:4',
            'reorder_quantity' => 'decimal:4',
            'is_auto_reorder_enabled' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}