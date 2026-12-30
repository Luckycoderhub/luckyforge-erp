<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'customer_id',
        'customer_equipment_id',
        'is_walkin_customer',
        'walkin_customer_name',
        'walkin_customer_phone',
        'walkin_customer_email',
        'walkin_customer_gstin',
        'walkin_billing_address',
        'assigned_technician_id',
        'machine_name',
        'machine_serial_no',
        'site_location',
        'priority',
        'fault_description',
        'root_cause_analysis',
        'resolution_summary',
        'customer_signature',
        'signed_by_name',
        'signed_at',
        'status',
        'is_warranty_covered',
        'scheduled_at',
        'dispatched_at',
        'travel_started_at',
        'arrived_at',
        'work_started_at',
        'completed_at',
        'total_labor_amount',
        'total_parts_amount',
        'total_tax_amount',
        'grand_total',
        'invoice_id',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'is_walkin_customer' => 'boolean',
            'is_warranty_covered' => 'boolean',
            'scheduled_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'travel_started_at' => 'datetime',
            'arrived_at' => 'datetime',
            'work_started_at' => 'datetime',
            'signed_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_labor_amount' => 'decimal:2',
            'total_parts_amount' => 'decimal:2',
            'total_tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function getCustomerDisplayNameAttribute(): string
    {
        if ($this->is_walkin_customer) {
            return $this->walkin_customer_name ?: 'Walk-In Customer';
        }

        return $this->customer?->name ?? 'Direct Client';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function customerEquipment(): BelongsTo
    {
        return $this->belongsTo(CustomerEquipment::class, 'customer_equipment_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_technician_id');
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_technician_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceTicketItem::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function expenseClaims(): HasMany
    {
        return $this->hasMany(ExpenseClaim::class, 'service_ticket_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['completed', 'invoiced', 'cancelled']);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereIn('status', ['completed', 'invoiced']);
    }

    public static function generateTicketNumber(): string
    {
        $ym = date('Ym');
        $prefix = "JOB-{$ym}-";
        $latest = self::where('ticket_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('ticket_number');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((string) ((int) $matches[1] + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix . $seq;
    }

    public function recalculateTotals(): void
    {
        $labor = 0.00;
        $parts = 0.00;
        $tax = 0.00;
        $grand = 0.00;

        foreach ($this->items as $item) {
            $itemBase = (float) $item->quantity * (float) $item->unit_price;
            
            // Check if ticket or line is covered by warranty
            $lineCovered = $this->is_warranty_covered || $item->is_covered_by_warranty;
            if ($lineCovered) {
                // If warranty covered, customer is not billed for line
                continue;
            }

            if ($item->item_type === 'service') {
                $labor += $itemBase;
            } else {
                $parts += $itemBase;
            }

            $tax += (float) $item->tax_amount;
            $grand += (float) $item->line_total;
        }

        $this->update([
            'total_labor_amount' => round($labor, 2),
            'total_parts_amount' => round($parts, 2),
            'total_tax_amount' => round($tax, 2),
            'grand_total' => round($grand, 2),
        ]);
    }
}
