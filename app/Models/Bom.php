<?php

namespace App\Models;

use App\Enums\BomStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;
use App\Traits\HasAuditTrail;

class Bom extends Model
{
    use HasAuditTrail;

    
    protected $fillable = [
        'bom_number',
        'product_id',
        'revision',
        'output_quantity',
        'status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'output_quantity' => 'decimal:4',
            'revision' => 'integer',
            'status' => BomStatus::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Enforce immutability of approved or cancelled BOM records
        static::updating(function (Bom $bom) {
            $originalStatus = $bom->getOriginal('status');
            if ($originalStatus instanceof BomStatus && in_array($originalStatus, [BomStatus::APPROVED, BomStatus::CANCELLED], true)) {
                if ($bom->isDirty(['product_id', 'output_quantity', 'revision'])) {
                    throw new RuntimeException("Approved or cancelled BOM [{$bom->bom_number}] cannot have core attributes modified. Create a new revision instead.");
                }
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BomItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', BomStatus::APPROVED->value);
    }
}
