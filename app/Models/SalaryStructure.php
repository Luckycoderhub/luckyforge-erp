<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryStructure extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'monthly_ctc',
        'basic_salary',
        'hra',
        'special_allowance',
        'conveyance_allowance',
        'is_pf_applicable',
        'is_esi_applicable',
        'is_pt_applicable',
        'custom_tds_monthly',
    ];

    protected function casts(): array
    {
        return [
            'monthly_ctc' => 'decimal:2',
            'basic_salary' => 'decimal:2',
            'hra' => 'decimal:2',
            'special_allowance' => 'decimal:2',
            'conveyance_allowance' => 'decimal:2',
            'is_pf_applicable' => 'boolean',
            'is_esi_applicable' => 'boolean',
            'is_pt_applicable' => 'boolean',
            'custom_tds_monthly' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getGrossMonthlyAttribute(): float
    {
        return round(
            (float) $this->basic_salary +
            (float) $this->hra +
            (float) $this->special_allowance +
            (float) $this->conveyance_allowance,
            2
        );
    }

    public function getAnnualCtcAttribute(): float
    {
        return round((float) $this->monthly_ctc * 12, 2);
    }
}
