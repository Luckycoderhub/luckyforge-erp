<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequestItem extends Model
{
    protected $fillable = [
        'material_request_id',
        'product_id',
        'required_quantity',
        'ordered_quantity',
        'received_quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'required_quantity' => 'decimal:4',
            'ordered_quantity' => 'decimal:4',
            'received_quantity' => 'decimal:4',
        ];
    }

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getOutstandingQuantityAttribute(): float
    {
        return max(0.0, (float) $this->required_quantity - (float) $this->received_quantity);
    }
}
