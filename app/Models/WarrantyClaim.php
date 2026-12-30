<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyClaim extends Model
{
    protected $fillable = [
        'claim_number', 'product_warranty_id', 'customer_id', 'invoice_id', 'claim_date',
        'reported_defect', 'priority', 'status', 'resolution_type',
        'service_charge', 'diagnostic_notes', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'claim_date' => 'date',
            'resolved_at' => 'datetime',
            'service_charge' => 'decimal:4',
        ];
    }

    public function warranty(): BelongsTo { return $this->belongsTo(ProductWarranty::class, 'product_warranty_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Partner::class, 'customer_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
}