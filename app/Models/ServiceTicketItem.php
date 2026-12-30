<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTicketItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_ticket_id',
        'item_type',
        'service_item_id',
        'product_id',
        'description',
        'hsn_sac_code',
        'quantity',
        'unit_price',
        'tax_percent',
        'tax_amount',
        'line_total',
        'is_covered_by_warranty',
        'warehouse_location_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'is_covered_by_warranty' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ServiceTicket::class, 'service_ticket_id');
    }

    public function serviceItem(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class, 'service_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function warehouseLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }

    public function calculateLineTotal(): void
    {
        $base = (float) $this->quantity * (float) $this->unit_price;
        if ($this->is_covered_by_warranty) {
            $this->tax_amount = 0.00;
            $this->line_total = 0.00;
        } else {
            $taxRate = (float) ($this->tax_percent ?? 18.00);
            $this->tax_amount = round($base * ($taxRate / 100), 2);
            $this->line_total = round($base + $this->tax_amount, 2);
        }
    }
}
