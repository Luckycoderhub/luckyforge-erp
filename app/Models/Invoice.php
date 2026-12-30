<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'customer_id',
        'invoice_date',
        'due_date',
        'subtotal_amount',
        'tax_rate_id',
        'tax_rate',
        'tax_amount',
        'cgst_rate',
        'cgst_amount',
        'sgst_rate',
        'sgst_amount',
        'igst_rate',
        'igst_amount',
        'total_amount',
        'paid_amount',
        'status',
        'notes',
        'irn',
        'ack_no',
        'ack_date',
        'signed_invoice',
        'signed_qr_code',
        'eway_bill_no',
        'eway_bill_valid_until',
        'einvoice_status',
        'einvoice_error',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal_amount' => 'decimal:4',
            'tax_rate_id' => 'integer',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:4',
            'cgst_rate' => 'decimal:2',
            'cgst_amount' => 'decimal:4',
            'sgst_rate' => 'decimal:2',
            'sgst_amount' => 'decimal:4',
            'igst_rate' => 'decimal:2',
            'igst_amount' => 'decimal:4',
            'total_amount' => 'decimal:4',
            'paid_amount' => 'decimal:4',
            'status' => InvoiceStatus::class,
            'ack_date' => 'datetime',
            'eway_bill_valid_until' => 'datetime',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id', 'sales_order_id');
    }

    public function getIsInterstateAttribute(): bool
    {
        if ((float) $this->igst_amount > 0) {
            return true;
        }

        $company = CompanySetting::first();
        $sellerGstin = $company->tax_id ?? $company->tax_identifier ?? '';
        $sellerState = substr(trim((string) $sellerGstin), 0, 2);

        $buyerGstin = $this->customer?->tax_number ?? $this->customer?->tax_id ?? '';
        $buyerState = substr(trim((string) $buyerGstin), 0, 2);

        return (!empty($sellerState) && !empty($buyerState) && $sellerState !== $buyerState);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function getPartnerIdAttribute(): ?int
    {
        return $this->customer_id;
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->paid_amount, 4));
    }

    public function isCancelled(): bool
    {
        return $this->status === InvoiceStatus::CANCELLED || $this->einvoice_status === 'cancelled';
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    public function serviceTicket(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServiceTicket::class, 'invoice_id');
    }

    public function getApprovedCreditNotesTotalAttribute(): float
    {
        return (float) $this->creditNotes()
            ->where('note_type', 'credit')
            ->where('status', 'approved')
            ->sum('total_amount');
    }

    public function getApprovedDebitNotesTotalAttribute(): float
    {
        return (float) $this->creditNotes()
            ->where('note_type', 'debit')
            ->where('status', 'approved')
            ->sum('total_amount');
    }

    public function getAdjustedBalanceDueAttribute(): float
    {
        $base = (float) $this->total_amount - (float) $this->paid_amount;
        $adjusted = $base - $this->approved_credit_notes_total + $this->approved_debit_notes_total;
        return max(0.0, round($adjusted, 4));
    }

    public function reprintRequests(): HasMany
    {
        return $this->hasMany(DocumentReprintRequest::class, 'document_id')
            ->where('document_type', 'invoice');
    }

    public function latestReprintRequest(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DocumentReprintRequest::class, 'document_id')
            ->where('document_type', 'invoice')
            ->latestOfMany();
    }
}
