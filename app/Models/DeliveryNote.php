<?php

namespace App\Models;

use App\Enums\DeliveryNoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNote extends Model
{
    protected $fillable = [
        'delivery_number',
        'sales_order_id',
        'warehouse_id',
        'delivery_date',
        'status',
        'shipping_carrier',
        'tracking_number',
        'notes',
        'eway_bill_no',
        'eway_bill_valid_until',
        'transporter_id',
        'transporter_name',
        'vehicle_number',
        'distance_km',
        'gate_pass_number',
        'gate_exited_at',
        'gate_guard_id',
        'driver_name',
        'driver_phone',
        'container_seal_number',
        'gate_security_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryNoteStatus::class,
            'delivery_date' => 'date',
            'eway_bill_valid_until' => 'datetime',
            'gate_exited_at' => 'datetime',
            'distance_km' => 'integer',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function reprintRequests(): HasMany
    {
        return $this->hasMany(DocumentReprintRequest::class, 'document_id')
            ->where('document_type', 'delivery_note');
    }

    public function latestReprintRequest(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DocumentReprintRequest::class, 'document_id')
            ->where('document_type', 'delivery_note')
            ->latestOfMany();
    }

    public function gateGuard(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gate_guard_id');
    }

    public function hasExitedGate(): bool
    {
        return !is_null($this->gate_exited_at);
    }
}