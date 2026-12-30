<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class WarehouseLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'code',
        'aisle',
        'rack',
        'shelf',
        'bin',
        'max_capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_capacity' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Compute current physical on-hand quantity for a specific product inside this bin.
     */
    public function getProductStock(Product $product): float
    {
        $in = (float) $this->stockMovements()
            ->where('product_id', $product->id)
            ->where('direction', 'in')
            ->sum('quantity');

        $out = (float) $this->stockMovements()
            ->where('product_id', $product->id)
            ->where('direction', 'out')
            ->sum('quantity');

        return max(0.0000, round($in - $out, 4));
    }

    /**
     * Compute total unit volume stored in this bin across all products.
     */
    public function getTotalStoredVolume(): float
    {
        $in = (float) $this->stockMovements()->where('direction', 'in')->sum('quantity');
        $out = (float) $this->stockMovements()->where('direction', 'out')->sum('quantity');

        return max(0.0000, round($in - $out, 4));
    }
}