<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderService extends Model
{
    protected $fillable = [
        'sales_order_id',
        'service_name',
        'charge_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'charge_amount' => 'decimal:4',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
