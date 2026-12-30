<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_code',
        'employee_id',
        'month',
        'attendance_days',
        'loss_of_pay_days',
        'total_hours_worked',
        'basic_salary',
        'hra',
        'conveyance_allowance',
        'special_allowance',
        'gross_earnings',
        'reimbursements',
        'provident_fund',
        'esic',
        'professional_tax',
        'income_tax_tds',
        'loss_of_pay_amount',
        'fines_deduction',
        'total_deductions',
        'net_salary',
        'status',
        'disbursement_mode',
        'payment_method',
        'payment_date',
        'notes',
        'generated_by_id',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'attendance_days' => 'integer',
            'loss_of_pay_days' => 'integer',
            'total_hours_worked' => 'decimal:2',
            'basic_salary' => 'decimal:2',
            'hra' => 'decimal:2',
            'conveyance_allowance' => 'decimal:2',
            'special_allowance' => 'decimal:2',
            'gross_earnings' => 'decimal:2',
            'reimbursements' => 'decimal:2',
            'provident_fund' => 'decimal:2',
            'esic' => 'decimal:2',
            'professional_tax' => 'decimal:2',
            'income_tax_tds' => 'decimal:2',
            'loss_of_pay_amount' => 'decimal:2',
            'fines_deduction' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payroll $payroll) {
            if (empty($payroll->payroll_code)) {
                $payroll->payroll_code = self::generatePayrollCode($payroll->month);
            }
        });
    }

    public static function generatePayrollCode(string $month): string
    {
        $prefix = "PAY-{$month}-";
        $latest = self::where('payroll_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('payroll_code');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((int) $matches[1] + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix . $seq;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_id');
    }

    public function getMonthLabelAttribute(): string
    {
        try {
            return Carbon::createFromFormat('!Y-m', $this->month)->format('F Y');
        } catch (\Throwable) {
            return $this->month;
        }
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'approved' => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30',
            'paid' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30',
            default => 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Approved for Disbursement',
            'paid' => 'Disbursed / Paid',
            default => 'Draft Calculation',
        };
    }

    public function netSalaryWords(): string
    {
        $amount = (int) round((float) $this->net_salary);
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT);
            return ucfirst($formatter->format($amount)) . ' Only';
        }
        return number_format($this->net_salary, 2) . ' Only';
    }
}
