<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_code',
        'name',
        'sac_code',
        'billing_type',
        'standard_rate',
        'tax_percent',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'standard_rate' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function ticketItems(): HasMany
    {
        return $this->hasMany(ServiceTicketItem::class, 'service_item_id');
    }

    public static function generateCode(): string
    {
        $latest = self::orderBy('id', 'desc')->value('service_code');
        if ($latest && preg_match('/SVC-(\d+)/', $latest, $m)) {
            $num = (int) $m[1] + 1;
        } else {
            $num = 1;
        }
        return 'SVC-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
