<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarrantyPlan extends Model
{
    protected $fillable = [
        'code',
        'name',
        'duration_months',
        'coverage_type',
        'max_claims',
        'terms_and_conditions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'max_claims' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isUnlimited(): bool
    {
        return is_null($this->max_claims) || $this->max_claims <= 0;
    }

    public function isOneTime(): bool
    {
        return $this->max_claims === 1;
    }

    public function allowanceLabel(): string
    {
        if ($this->isUnlimited()) {
            return 'Unlimited Claims';
        }

        if ($this->isOneTime()) {
            return '1 Claim (One-Time Warranty)';
        }

        return "{$this->max_claims} Claims Max";
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(ProductWarranty::class);
    }

    public function productWarranties(): HasMany
    {
        return $this->hasMany(ProductWarranty::class);
    }
}