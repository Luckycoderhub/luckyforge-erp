<?php

namespace App\Models;

use App\Enums\PartnerType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'partner_number',
        'name',
        'type',
        'tax_id',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeCustomers(Builder $query): Builder
    {
        return $query->whereIn('type', [PartnerType::CUSTOMER->value, PartnerType::BOTH->value]);
    }

    public function scopeSuppliers(Builder $query): Builder
    {
        return $query->whereIn('type', [PartnerType::SUPPLIER->value, PartnerType::BOTH->value]);
    }

    public function equipment(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustomerEquipment::class, 'customer_id');
    }

    public function leads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Lead::class, 'converted_partner_id');
    }

    public function inquiries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Lead::class, 'partner_id');
    }

    public function convertedLeads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Lead::class, 'converted_partner_id');
    }

    public function crmDealsQuery(): Builder
    {
        return Lead::where(function (Builder $query) {
            $query->where('partner_id', $this->id)
                ->orWhere('converted_partner_id', $this->id);
        });
    }

    public function crmDeals(): Builder
    {
        return $this->crmDealsQuery();
    }

    public function getCrmDealsAttribute()
    {
        return $this->crmDealsQuery()->latest()->get();
    }

    public function getOpenCrmDealsAttribute()
    {
        return $this->crmDealsQuery()->open()->latest()->get();
    }

    public function getWonCrmDealsAttribute()
    {
        return $this->crmDealsQuery()->won()->latest()->get();
    }

    public function getLostCrmDealsAttribute()
    {
        return $this->crmDealsQuery()->lost()->latest()->get();
    }

    public function getOpenPipelineValueAttribute(): float
    {
        return (float) $this->crmDealsQuery()->open()->sum('estimated_value');
    }

    public function getWonRevenueAttribute(): float
    {
        return (float) $this->crmDealsQuery()->won()->sum('estimated_value');
    }

    public function getCrmConversionRateAttribute(): float
    {
        $total = $this->crmDealsQuery()->count();
        if ($total === 0) {
            return 0.0;
        }
        $won = $this->crmDealsQuery()->won()->count();
        return round(($won / $total) * 100, 1);
    }

    public function getTotalCrmDealsCountAttribute(): int
    {
        return $this->crmDealsQuery()->count();
    }

    public function getTaxIdentifierAttribute(): ?string
    {
        return $this->tax_id ?? ($this->attributes['tax_number'] ?? null);
    }

    public function serviceTickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ServiceTicket::class, 'customer_id');
    }
}

