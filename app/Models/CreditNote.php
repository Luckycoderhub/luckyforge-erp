<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditNote extends Model
{
    public const REASONS = [
        '01-Sales Return' => '01 - Sales Return',
        '02-Post Sale Discount' => '02 - Post Sale Discount',
        '03-Deficiency in Services' => '03 - Deficiency in Services',
        '04-Correction in Invoice' => '04 - Correction in Invoice',
        '05-Change in POS' => '05 - Change in Place of Supply',
        '06-Finalization of Provisional Assessment' => '06 - Finalization of Provisional Assessment',
        '07-Others' => '07 - Others',
    ];

    protected $fillable = [
        'credit_note_number',
        'note_type',
        'invoice_id',
        'customer_id',
        'reason',
        'issue_date',
        'subtotal_amount',
        'tax_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_amount',
        'status',
        'irn',
        'ack_no',
        'ack_date',
        'signed_qr_code',
        'signed_invoice',
        'einvoice_status',
        'einvoice_error',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'ack_date' => 'datetime',
            'subtotal_amount' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'cgst_amount' => 'decimal:4',
            'sgst_amount' => 'decimal:4',
            'igst_amount' => 'decimal:4',
            'total_amount' => 'decimal:4',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditNoteItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCredit(): bool
    {
        return $this->note_type === 'credit';
    }

    public function isDebit(): bool
    {
        return $this->note_type === 'debit';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isEinvoiceGenerated(): bool
    {
        return $this->einvoice_status === 'generated' && !empty($this->irn);
    }
}
