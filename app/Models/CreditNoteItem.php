<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteItem extends Model
{
    protected $fillable = [
        'credit_note_id',
        'product_id',
        'sales_order_item_id',
        'invoice_item_id',
        'quantity',
        'unit_price',
        'line_subtotal',
        'tax_rate_id',
        'tax_rate',
        'tax_amount',
        'cgst_rate',
        'cgst_amount',
        'sgst_rate',
        'sgst_amount',
        'igst_rate',
        'igst_amount',
        'line_total',
        'return_to_inventory',
        'warehouse_id',
        'warehouse_location_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'line_subtotal' => 'decimal:4',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:4',
            'cgst_rate' => 'decimal:2',
            'cgst_amount' => 'decimal:4',
            'sgst_rate' => 'decimal:2',
            'sgst_amount' => 'decimal:4',
            'igst_rate' => 'decimal:2',
            'igst_amount' => 'decimal:4',
            'line_total' => 'decimal:4',
            'return_to_inventory' => 'boolean',
        ];
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function warehouseLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class);
    }
}
