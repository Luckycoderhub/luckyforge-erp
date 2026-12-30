<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductWarranty extends Model
{
    protected $fillable = [
        'warranty_number',
        'serial_number',
        'customer_id',
        'product_id',
        'warranty_plan_id',
        'sales_order_id',
        'delivery_note_id',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }
    /**
 * Count active or resolved claims against this asset (excluding rejected).
 */
public function usedClaimsCount(): int
{
    return $this->claims()->whereNotIn('status', ['rejected'])->count();
}

/**
 * Determine if the asset has exhausted its allowed warranty claim count.
 */
public function hasReachedClaimLimit(): bool
{
    if ($this->status === 'claimed') {
        return true;
    }

    if (! $this->plan || $this->plan->isUnlimited()) {
        return false;
    }

    return $this->usedClaimsCount() >= $this->plan->max_claims;
}

/**
 * Check if the asset is currently eligible for complimentary warranty service.
 */
public function isEligibleForFreeService(): bool
{
    return ! $this->isExpired() && ! $this->hasReachedClaimLimit() && $this->status === 'active';
}

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(WarrantyPlan::class, 'warranty_plan_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function isExpired(): bool
    {
        return now()->gt($this->end_date);
    }
}