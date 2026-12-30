<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentReprintRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_type',
        'document_id',
        'document_number',
        'requested_by_id',
        'reason',
        'status',
        'approved_by_id',
        'approved_at',
        'approval_notes',
        'reprint_count',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'reprint_count' => 'integer',
        ];
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeForDocument(Builder $query, string $type, int $id): Builder
    {
        return $query->where('document_type', $type)->where('document_id', $id);
    }
}
