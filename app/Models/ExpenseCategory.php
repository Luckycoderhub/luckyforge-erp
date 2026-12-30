<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'max_limit',
        'requires_receipt',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_limit' => 'decimal:2',
            'requires_receipt' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseItem::class);
    }

    public static function seedDefaults(): void
    {
        $categories = [
            [
                'code' => 'EXP-TRAVEL',
                'name' => 'Travel & Transport',
                'description' => 'Train, flight, bus, or taxi fares for on-site technical visits.',
                'max_limit' => 15000.00,
                'requires_receipt' => true,
            ],
            [
                'code' => 'EXP-HOTEL',
                'name' => 'Site Accommodation & Lodging',
                'description' => 'Hotel stays during multi-day machinery commissioning or repair.',
                'max_limit' => 6000.00,
                'requires_receipt' => true,
            ],
            [
                'code' => 'EXP-MEALS',
                'name' => 'Daily Meals & Per Diem',
                'description' => 'Field staff food allowances and client meeting hospitality.',
                'max_limit' => 1500.00,
                'requires_receipt' => false,
            ],
            [
                'code' => 'EXP-FUEL',
                'name' => 'Vehicle Fuel & Tolls',
                'description' => 'Local car/bike mileage reimbursement and highway toll charges.',
                'max_limit' => 4000.00,
                'requires_receipt' => true,
            ],
            [
                'code' => 'EXP-SPARES',
                'name' => 'Emergency Local Spares & Consumables',
                'description' => 'Fasteners, oils, sealants, or emergency local tool purchases on site.',
                'max_limit' => 10000.00,
                'requires_receipt' => true,
            ],
            [
                'code' => 'EXP-MISC',
                'name' => 'Mobile & Miscellaneous',
                'description' => 'Courier, SIM recharge, and incidental client site costs.',
                'max_limit' => 2000.00,
                'requires_receipt' => false,
            ],
        ];

        foreach ($categories as $cat) {
            self::firstOrCreate(['code' => $cat['code']], $cat);
        }
    }
}
