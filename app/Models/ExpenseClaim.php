<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_number',
        'employee_id',
        'is_company_direct',
        'payee_vendor_name',
        'payment_method',
        'title',
        'description',
        'claim_date',
        'status',
        'disbursement_mode',
        'total_amount',
        'approved_amount',
        'approved_by_id',
        'approved_at',
        'rejection_reason',
        'payment_reference',
        'reimbursed_at',
        'service_ticket_id',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'is_company_direct' => 'boolean',
            'claim_date' => 'date',
            'total_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'reimbursed_at' => 'datetime',
        ];
    }

    public function getClaimantDisplayNameAttribute(): string
    {
        if ($this->is_company_direct) {
            return $this->payee_vendor_name ?: 'Company Direct Outlay';
        }

        return $this->employee ? ($this->employee->first_name . ' ' . $this->employee->last_name) : 'Company Staff';
    }

    public function getTotalClaimedAmountAttribute(): float
    {
        return (float) ($this->attributes['total_amount'] ?? 0);
    }

    public function getTotalApprovedAmountAttribute(): float
    {
        return (float) ($this->attributes['approved_amount'] ?? 0);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function serviceTicket(): BelongsTo
    {
        return $this->belongsTo(ServiceTicket::class, 'service_ticket_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'submitted');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public static function generateClaimNumber(): string
    {
        $ym = date('Ym');
        $prefix = "EXP-{$ym}-";
        $latest = self::where('claim_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('claim_number');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((string) ((int) $matches[1] + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix . $seq;
    }

    public function recalculateTotal(): void
    {
        $total = 0.00;
        foreach ($this->items as $item) {
            $total += (float) $item->amount;
        }

        $this->update(['total_amount' => round($total, 2)]);
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['submitted', 'rejected']);
    }

    public function canBeDeleted(): bool
    {
        return in_array($this->status, ['submitted', 'rejected']);
    }
}
