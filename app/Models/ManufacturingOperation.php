<?php

namespace App\Models;

use App\Enums\OperationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManufacturingOperation extends Model
{
    protected $fillable = [
        'manufacturing_order_id',
        'sequence',
        'name',
        'status',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'status' => OperationStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function manufacturingOrder(): BelongsTo
    {
        return $this->belongsTo(ManufacturingOrder::class);
    }
}