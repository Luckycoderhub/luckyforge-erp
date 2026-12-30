<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerEquipment extends Model
{
    use HasFactory;

    protected $table = 'customer_equipment';

    protected $fillable = [
        'customer_id',
        'equipment_code',
        'model_name',
        'serial_number',
        'plant_location',
        'installation_date',
        'warranty_expiry_date',
        'amc_status',
        'amc_expiry_date',
        'technical_specs',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'installation_date' => 'date',
            'warranty_expiry_date' => 'date',
            'amc_expiry_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function serviceTickets(): HasMany
    {
        return $this->hasMany(ServiceTicket::class, 'customer_equipment_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasActiveCoverage(): bool
    {
        $today = now()->startOfDay();

        if ($this->amc_status === 'under_warranty') {
            return $this->warranty_expiry_date ? $this->warranty_expiry_date->startOfDay()->gte($today) : true;
        }

        if ($this->amc_status === 'active_amc') {
            return $this->amc_expiry_date ? $this->amc_expiry_date->startOfDay()->gte($today) : true;
        }

        return false;
    }

    public function getCoverageStatusLabelAttribute(): string
    {
        if ($this->amc_status === 'under_warranty') {
            $exp = $this->warranty_expiry_date ? ' (Expires ' . $this->warranty_expiry_date->format('d M Y') . ')' : '';
            return 'Under Warranty' . $exp;
        }

        if ($this->amc_status === 'active_amc') {
            $exp = $this->amc_expiry_date ? ' (Expires ' . $this->amc_expiry_date->format('d M Y') . ')' : '';
            return 'Active AMC' . $exp;
        }

        if ($this->amc_status === 'expired') {
            return 'Coverage Expired';
        }

        return 'Out of Warranty (Standard Rates)';
    }

    public static function generateEquipmentCode(): string
    {
        $year = date('Y');
        $prefix = "EQP-{$year}-";
        $latest = self::where('equipment_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('equipment_code');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((string) ((int) $matches[1] + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix . $seq;
    }
}
