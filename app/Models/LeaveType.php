<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'annual_quota',
        'is_paid',
        'color',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'annual_quota' => 'integer',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(LeaveAllocation::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Ensure standard statutory leave policies exist.
     */
    public static function ensureDefaultTypesExist(): void
    {
        $defaults = [
            [
                'name' => 'Paid / Earned Leave',
                'code' => 'PL',
                'annual_quota' => 12,
                'is_paid' => true,
                'color' => '#10b981',
                'is_active' => true,
            ],
            [
                'name' => 'Casual Leave',
                'code' => 'CL',
                'annual_quota' => 8,
                'is_paid' => true,
                'color' => '#6366f1',
                'is_active' => true,
            ],
            [
                'name' => 'Sick / Medical Leave',
                'code' => 'SL',
                'annual_quota' => 10,
                'is_paid' => true,
                'color' => '#f59e0b',
                'is_active' => true,
            ],
            [
                'name' => 'Leave Without Pay',
                'code' => 'LWP',
                'annual_quota' => 0,
                'is_paid' => false,
                'color' => '#64748b',
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $item) {
            static::firstOrCreate(['code' => $item['code']], $item);
        }
    }
}
