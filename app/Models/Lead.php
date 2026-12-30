<?php

namespace App\Models;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Traits\HasAuditTrail;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Lead extends Model
{
    use HasAuditTrail;

    protected $fillable = [
        'partner_id',
        'lead_number',
        'company_name',
        'gstin',
        'contact_name',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'source',
        'status',
        'priority',
        'estimated_value',
        'probability_percent',
        'expected_close_date',
        'notes',
        'lost_reason',
        'created_by_id',
        'assigned_to_id',
        'converted_partner_id',
        'converted_sales_order_id',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'priority' => LeadPriority::class,
            'source' => LeadSource::class,
            'estimated_value' => 'decimal:2',
            'probability_percent' => 'integer',
            'expected_close_date' => 'date',
            'converted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            if (empty($lead->lead_number)) {
                $lead->lead_number = self::generateLeadNumber();
            }
        });
    }

    public static function generateLeadNumber(): string
    {
        $prefix = 'LEAD-' . date('Ym') . '-';
        $latest = self::where('lead_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('lead_number');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((int) $matches[1] + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $seq = '001';
        }

        return $prefix . $seq;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function convertedPartner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'converted_partner_id');
    }

    public function convertedSalesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'converted_sales_order_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->orderBy('created_at', 'desc');
    }

    public function getWeightedValueAttribute(): float
    {
        return round((float) $this->estimated_value * ((int) $this->probability_percent / 100), 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status instanceof LeadStatus ? $this->status->label() : ucfirst((string) $this->status);
    }

    public function isConverted(): bool
    {
        return !is_null($this->converted_at);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [LeadStatus::WON->value, LeadStatus::LOST->value]);
    }

    public function scopeWon(Builder $query): Builder
    {
        return $query->where('status', LeadStatus::WON->value);
    }

    public function scopeLost(Builder $query): Builder
    {
        return $query->where('status', LeadStatus::LOST->value);
    }

    public function getAssociatedPartnerAttribute(): ?Partner
    {
        return $this->partner ?? $this->convertedPartner;
    }

    public function scopeForUser($query, \App\Models\User $user)
    {
        if ($user->can('crm.lead.view_all') || $user->isAdmin()) {
            return $query;
        }
        return $query->where(function ($q) use ($user) {
            $q->where('assigned_to_id', $user->id)
              ->orWhere('created_by_id', $user->id);
        });
    }

    public function scopeForPartner(Builder $query, Partner|int $partner): Builder
    {
        $partnerId = $partner instanceof Partner ? $partner->id : (int) $partner;

        return $query->where(function (Builder $q) use ($partnerId) {
            $q->where('partner_id', $partnerId)
              ->orWhere('converted_partner_id', $partnerId);
        });
    }
}
