<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'date_of_birth',
        'date_of_joining',
        'department_id',
        'designation_id',
        'shift_id',
        'reporting_manager_id',
        'employment_type',
        'basic_salary',
        'status',
        'pan_number',
        'aadhaar_number',
        'bank_name',
        'bank_account_number',
        'bank_ifsc_code',
        'emergency_contact_name',
        'emergency_contact_phone',
        'avatar_path',
        'resignation_date',
        'last_working_day',
        'exit_reason',
        'rejoined_at',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'date_of_birth' => 'date',
            'date_of_joining' => 'date',
            'resignation_date' => 'date',
            'last_working_day' => 'date',
            'rejoined_at' => 'date',
            'status' => EmployeeStatus::class,
            'employment_type' => EmploymentType::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee) {
            if (empty($employee->employee_code)) {
                $employee->employee_code = self::generateEmployeeCode();
            }
        });
    }

    public static function generateEmployeeCode(): string
    {
        $year = date('Y');
        $prefix = "EMP-{$year}-";
        $latest = self::where('employee_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('employee_code');

        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $seq = str_pad((int) $matches[1] + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $seq = '0001';
        }

        return $prefix.$seq;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(HrmsShift::class, 'shift_id');
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reporting_manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'reporting_manager_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EmployeeTask::class, 'assigned_to_id');
    }

    public function lifecycleLogs(): HasMany
    {
        return $this->hasMany(EmployeeLifecycleLog::class)->latest();
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class)->latest('month');
    }

    public function leaveAllocations(): HasMany
    {
        return $this->hasMany(LeaveAllocation::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class)->latest();
    }

    public function salaryStructure(): HasOne
    {
        return $this->hasOne(SalaryStructure::class);
    }

    /**
     * Get or initialize leave allocations for the given year.
     */
    public function ensureLeaveAllocations(?int $year = null): void
    {
        $year = $year ?? (int) date('Y');
        LeaveType::ensureDefaultTypesExist();

        $activeTypes = LeaveType::active()->get();
        foreach ($activeTypes as $type) {
            LeaveAllocation::firstOrCreate(
                [
                    'employee_id' => $this->id,
                    'leave_type_id' => $type->id,
                    'year' => $year,
                ],
                [
                    'allocated_days' => $type->annual_quota,
                    'used_days' => 0.0,
                ]
            );
        }
    }

    /**
     * Get remaining days for a given leave type.
     */
    public function getLeaveBalance(int $leaveTypeId, ?int $year = null): float
    {
        $year = $year ?? (int) date('Y');
        $allocation = $this->leaveAllocations()
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        return $allocation ? $allocation->remaining_days : 0.0;
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_path) {
            if (str_starts_with($this->avatar_path, 'http') || str_starts_with($this->avatar_path, 'data:')) {
                return $this->avatar_path;
            }

            return asset('storage/'.$this->avatar_path);
        }

        if ($this->user?->avatar_url) {
            return $this->user->avatar_url;
        }

        return null;
    }

    public function getTodayAttendanceAttribute(): ?Attendance
    {
        $today = now()->toDateString();

        return $this->attendances()->whereDate('date', $today)->first();
    }

    public function getIsCheckedInAttribute(): bool
    {
        $attendance = $this->today_attendance;

        return $attendance && ! is_null($attendance->check_in) && is_null($attendance->check_out);
    }

    public function getActiveShiftSecondsAttribute(): int
    {
        $attendance = $this->today_attendance;
        if (! $attendance || ! $attendance->check_in || $attendance->check_out) {
            return 0;
        }

        return (int) abs(now()->diffInSeconds($attendance->check_in));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EmployeeStatus::ACTIVE->value);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(HrmsFine::class);
    }

    public function grievances(): HasMany
    {
        return $this->hasMany(HrmsGrievance::class);
    }

    public function serviceTickets(): HasMany
    {
        return $this->hasMany(ServiceTicket::class, 'assigned_technician_id');
    }

    public function expenseClaims(): HasMany
    {
        return $this->hasMany(ExpenseClaim::class, 'employee_id');
    }

    public function scopeInDepartment(Builder $query, int $deptId): Builder
    {
        return $query->where('department_id', $deptId);
    }
}
