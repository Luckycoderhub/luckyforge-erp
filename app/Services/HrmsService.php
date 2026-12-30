<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeTaskStatus;
use App\Enums\EmploymentType;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeLifecycleLog;
use App\Models\EmployeeTask;
use App\Models\ExpenseClaim;
use App\Models\HrmsFine;
use App\Models\HrmsGeofence;
use App\Models\HrmsShift;
use App\Models\LeaveAllocation;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class HrmsService
{
    /**
     * Check in an employee for today.
     */
    public function checkIn(
        Employee $employee,
        ?string $ip = null,
        ?string $notes = null,
        ?float $lat = null,
        ?float $lng = null,
        ?int $shiftId = null
    ): Attendance {
        $today = now()->toDateString();
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if ($attendance && $attendance->check_in && ! $attendance->check_out) {
            throw new InvalidArgumentException("Employee {$employee->employee_code} is already checked in for today.");
        }

        $now = now();

        // 1. Shift assignment & late determination
        $shift = null;
        if ($shiftId) {
            $shift = HrmsShift::find($shiftId);
        }
        if (! $shift && $employee->shift_id) {
            $shift = $employee->shift ?? HrmsShift::find($employee->shift_id);
        }
        if (! $shift) {
            $shift = HrmsShift::where('is_active', true)->first();
        }

        if ($shift) {
            $isLate = $shift->isLate($now);
        } else {
            // Standard fallback threshold after 09:30 AM
            $threshold = Carbon::parse("{$today} 09:30:00");
            $isLate = $now->greaterThan($threshold);
        }

        $status = $isLate ? AttendanceStatus::LATE : AttendanceStatus::PRESENT;

        // 2. Geofence boundary verification
        $isGeofenceVerified = $this->verifyGeofenceCoordinates($lat, $lng);

        $attributes = [
            'shift_id' => $shift?->id,
            'check_in' => $now,
            'status' => $status,
            'ip_address' => $ip,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'is_geofence_verified' => $isGeofenceVerified,
            'notes' => $notes,
        ];

        if (! $attendance) {
            $attendance = Attendance::create(array_merge([
                'employee_id' => $employee->id,
                'date' => $today,
            ], $attributes));
        } else {
            $attendance->update(array_merge($attributes, [
                'check_out' => null,
                'ip_address' => $ip ?? $attendance->ip_address,
                'notes' => $notes ? trim(($attendance->notes ? $attendance->notes.' | ' : '').$notes) : $attendance->notes,
            ]));
        }

        return $attendance->fresh();
    }

    /**
     * Check out an employee for today.
     */
    public function checkOut(Employee $employee, ?string $notes = null, ?float $lat = null, ?float $lng = null): Attendance
    {
        $today = now()->toDateString();
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if (! $attendance || ! $attendance->check_in) {
            throw new InvalidArgumentException("No active check-in record found for {$employee->employee_code} today.");
        }

        if ($attendance->check_out) {
            throw new InvalidArgumentException("Employee {$employee->employee_code} has already checked out today.");
        }

        $this->verifyGeofenceCoordinates($lat, $lng);

        $now = now();
        $totalHours = round($attendance->check_in->diffInMinutes($now) / 60, 2);

        // Half day threshold if total hours < 4.0
        $newStatus = $attendance->status;
        if ($totalHours < 4.00 && in_array($attendance->status, [AttendanceStatus::PRESENT, AttendanceStatus::LATE])) {
            $newStatus = AttendanceStatus::HALF_DAY;
        }

        $attendance->update([
            'check_out' => $now,
            'total_hours' => $totalHours,
            'status' => $newStatus,
            'notes' => $notes ? trim(($attendance->notes ? $attendance->notes.' | ' : '').$notes) : $attendance->notes,
        ]);

        return $attendance->fresh();
    }

    private function verifyGeofenceCoordinates(?float $lat, ?float $lng): bool
    {
        $geofences = HrmsGeofence::where('is_active', true)->get();
        if ($geofences->isEmpty()) {
            return false;
        }

        if (
            $lat === null
            || $lng === null
            || ! is_finite($lat)
            || ! is_finite($lng)
            || $lat < -90
            || $lat > 90
            || $lng < -180
            || $lng > 180
        ) {
            throw ValidationException::withMessages([
                'geofence' => 'Location access is required. Please enable GPS permissions on your device to check in or check out.',
            ]);
        }

        $closestFence = null;
        $closestPerimeterDistance = INF;

        foreach ($geofences as $geofence) {
            $distanceMeters = $geofence->distanceTo($lat, $lng);
            if ($distanceMeters <= $geofence->radius_meters) {
                return true;
            }

            $perimeterDistance = $distanceMeters - $geofence->radius_meters;
            if ($perimeterDistance < $closestPerimeterDistance) {
                $closestFence = $geofence;
                $closestPerimeterDistance = $perimeterDistance;
            }
        }

        $distanceOutsideMeters = (int) round($closestPerimeterDistance);
        throw ValidationException::withMessages([
            'geofence' => "You are outside the designated workplace perimeter ({$closestFence->name}). You are {$distanceOutsideMeters}m away from the allowed perimeter and cannot check in or check out from this location.",
        ]);
    }

    /**
     * Record or adjust manual attendance.
     */
    public function recordManualAttendance(Employee $employee, array $data): Attendance
    {
        $date = Carbon::parse($data['date'])->toDateString();
        $checkIn = ! empty($data['check_in']) ? Carbon::parse("{$date} {$data['check_in']}") : null;
        $checkOut = ! empty($data['check_out']) ? Carbon::parse("{$date} {$data['check_out']}") : null;

        $totalHours = (float) ($data['total_hours'] ?? 0.00);
        if ($checkIn && $checkOut && $totalHours <= 0) {
            $totalHours = round($checkIn->diffInMinutes($checkOut) / 60, 2);
        }

        $status = AttendanceStatus::tryFrom($data['status'] ?? 'present') ?? AttendanceStatus::PRESENT;

        return Attendance::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'date' => $date,
            ],
            [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'total_hours' => $totalHours,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ]
        );
    }

    /**
     * Generate an interactive 52-week GitHub-style activity and productivity heatmap.
     */
    public function generate52WeekHeatmap(Employee $employee, ?int $year = null): array
    {
        $targetYear = $year ?? (int) date('Y');
        $startOfYear = Carbon::create($targetYear, 1, 1)->startOfDay();
        $endOfYear = Carbon::create($targetYear, 12, 31)->endOfDay();

        // 1. Fetch attendance records for the year
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$startOfYear->toDateString(), $endOfYear->toDateString()])
            ->get()
            ->keyBy(fn ($a) => $a->date->toDateString());

        // 2. Fetch completed tasks records per date for this employee
        $tasksCompletedRecords = EmployeeTask::where('assigned_to_id', $employee->id)
            ->where('status', EmployeeTaskStatus::COMPLETED->value)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$startOfYear, $endOfYear])
            ->get()
            ->groupBy(fn ($t) => $t->completed_at->toDateString());

        // 3. Align start of calendar grid to Monday of the first week
        $gridStart = $startOfYear->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $endOfYear->copy()->endOfWeek(Carbon::SUNDAY);

        // 4. Calculate month labels and column offsets (Jan - Dec)
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $firstDay = Carbon::create($targetYear, $m, 1);
            $diffDays = $gridStart->diffInDays($firstDay, false);
            $col = (int) floor($diffDays / 7);
            $months[] = [
                'label' => $firstDay->format('M'),
                'month' => $m,
                'col' => max(0, $col),
            ];
        }

        $weeks = [];
        $currentWeek = [];
        $totalPresentDays = 0;
        $totalHours = 0.0;
        $totalLateDays = 0;
        $totalTasksCompleted = 0;
        $activeStreak = 0;
        $longestStreak = 0;
        $currentStreakCounter = 0;

        $period = CarbonPeriod::create($gridStart, $gridEnd);
        $todayStr = now()->toDateString();

        foreach ($period as $date) {
            $dateStr = $date->toDateString();
            $isTargetYear = $date->year === $targetYear;
            $att = $isTargetYear ? ($attendances[$dateStr] ?? null) : null;
            $tasksForDate = $isTargetYear ? ($tasksCompletedRecords[$dateStr] ?? collect()) : collect();
            $completedTasksCount = $tasksForDate->count();
            $totalTasksCompleted += $completedTasksCount;

            $tasksList = $tasksForDate->map(fn ($t) => [
                'code' => $t->task_code,
                'title' => $t->title,
                'priority' => $t->priority->value ?? (string) $t->priority,
            ])->values()->all();

            $statusStr = $att ? ($att->status->value ?? (string) $att->status) : null;
            $hours = $att ? (float) $att->total_hours : 0.0;
            $isWeekend = $date->isWeekend();

            // Calculate intensity level: 0 to 4
            $level = 0;
            if ($att) {
                if ($statusStr === 'present') {
                    $level = $hours >= 8.0 ? 4 : ($hours >= 6.0 ? 3 : 2);
                } elseif ($statusStr === 'late') {
                    $level = $hours >= 7.5 ? 3 : 2;
                    $totalLateDays++;
                } elseif ($statusStr === 'half_day') {
                    $level = 1;
                } elseif ($statusStr === 'on_leave') {
                    $level = 1;
                }

                if (in_array($statusStr, ['present', 'late', 'half_day'])) {
                    $totalPresentDays++;
                    $totalHours += $hours;
                    $currentStreakCounter++;
                    if ($currentStreakCounter > $longestStreak) {
                        $longestStreak = $currentStreakCounter;
                    }
                } else {
                    $currentStreakCounter = 0;
                }
            } else {
                if (! $isWeekend && $date->isPast() && $isTargetYear) {
                    $currentStreakCounter = 0;
                }
            }

            // Boost intensity level if tasks were completed
            if ($completedTasksCount > 0 && $level < 4) {
                $level = min(4, $level + 1);
            }

            // Status label for inspector
            $finalStatus = $statusStr;
            if (! $finalStatus) {
                if ($isWeekend) {
                    $finalStatus = 'rest_day';
                } elseif ($date->isPast() && $isTargetYear) {
                    $finalStatus = 'absent';
                } else {
                    $finalStatus = 'pending';
                }
            }

            $currentWeek[] = [
                'date' => $dateStr,
                'date_formatted' => $date->format('l, d-M-Y'),
                'day_of_week' => $date->dayOfWeekIso, // 1 (Mon) to 7 (Sun)
                'is_target_year' => $isTargetYear,
                'is_today' => $dateStr === $todayStr,
                'is_weekend' => $isWeekend,
                'intensity' => $isTargetYear ? $level : 0,
                'level' => $isTargetYear ? $level : 0,
                'has_data' => $att !== null || $completedTasksCount > 0,
                'check_in' => $att?->check_in?->format('h:i A'),
                'check_out' => $att?->check_out?->format('h:i A'),
                'total_hours' => $hours,
                'status' => $finalStatus,
                'status_raw' => $statusStr,
                'tasks_completed_count' => $completedTasksCount,
                'tasks' => $tasksList,
                'ip_address' => $att?->ip_address,
                'notes' => $att?->notes,
                'tooltip' => $isTargetYear
                    ? "{$date->format('D, M d, Y')}: ".($att ? "{$hours}h logged (".ucfirst(str_replace('_', ' ', $statusStr)).')' : ($isWeekend ? 'Weekend' : 'No Check-In')).($completedTasksCount > 0 ? " • {$completedTasksCount} tasks done" : '')
                    : '',
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }
        }

        // Attendance rate (out of working days up to today or year-end)
        $workingDaysLimit = $targetYear === (int) date('Y') ? now() : $endOfYear;
        $workingDaysCount = 0;
        $evalPeriod = CarbonPeriod::create($startOfYear, min($workingDaysLimit, $endOfYear));
        foreach ($evalPeriod as $d) {
            if (! $d->isWeekend()) {
                $workingDaysCount++;
            }
        }

        $attendanceRate = $workingDaysCount > 0 ? round(($totalPresentDays / $workingDaysCount) * 100, 1) : 0.0;
        $ontimeRate = $totalPresentDays > 0 ? round((($totalPresentDays - $totalLateDays) / $totalPresentDays) * 100, 1) : 100.0;
        $avgHoursPerDay = $totalPresentDays > 0 ? round($totalHours / $totalPresentDays, 1) : 0.0;

        $metrics = [
            'total_present_days' => $totalPresentDays,
            'total_hours' => round($totalHours, 1),
            'total_late_days' => $totalLateDays,
            'total_tasks_completed' => $totalTasksCompleted,
            'attendance_rate' => $attendanceRate,
            'ontime_rate' => $ontimeRate,
            'avg_hours_per_day' => $avgHoursPerDay,
            'longest_streak' => $longestStreak,
            'total_logged_hours' => round($totalHours, 1),
            'days_active' => $totalPresentDays,
            'tasks_done' => $totalTasksCompleted,
            'streak_days' => $longestStreak,
        ];

        return [
            'year' => $targetYear,
            'months' => $months,
            'weeks' => $weeks,
            'metrics' => $metrics,
            'stats' => $metrics,
        ];
    }

    /**
     * Executive HR Command Center & Dashboard metrics.
     */
    public function getExecutiveDashboardMetrics(?Carbon $date = null): array
    {
        $evalDate = ($date ?? now())->toDateString();

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::active()->count();

        // Today's attendance roster records
        $todayAttendances = Attendance::with(['employee.department', 'employee.designation'])
            ->whereDate('date', $evalDate)
            ->get();

        $presentCount = $todayAttendances->filter(fn ($a) => in_array($a->status->value ?? (string) $a->status, ['present', 'late', 'half_day']))->count();
        $activeShiftsNow = $todayAttendances->filter(fn ($a) => ! is_null($a->check_in) && is_null($a->check_out))->count();
        $lateArrivalsCount = $todayAttendances->filter(fn ($a) => ($a->status->value ?? (string) $a->status) === 'late')->count();
        $onLeaveCount = Employee::where('status', EmployeeStatus::ON_LEAVE->value)->count();

        // Department breakdown
        $departments = Department::withCount('employees')
            ->with(['manager', 'designations'])
            ->active()
            ->orderBy('name')
            ->get();

        // Tasks status velocity
        $tasksTodo = EmployeeTask::todo()->count();
        $tasksInProgress = EmployeeTask::inProgress()->count();
        $tasksReview = EmployeeTask::review()->count();
        $tasksCompletedMonth = EmployeeTask::completed()
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->count();

        return [
            'total_employees' => $totalEmployees,
            'active_employees' => $activeEmployees,
            'today_present' => $presentCount,
            'active_shifts_now' => $activeShiftsNow,
            'today_late' => $lateArrivalsCount,
            'today_on_leave' => $onLeaveCount,
            'attendance_rate_today' => $activeEmployees > 0 ? round(($presentCount / $activeEmployees) * 100, 1) : 0,
            'departments' => $departments,
            'tasks_metrics' => [
                'todo' => $tasksTodo,
                'in_progress' => $tasksInProgress,
                'review' => $tasksReview,
                'completed_month' => $tasksCompletedMonth,
                'total_active' => $tasksTodo + $tasksInProgress + $tasksReview,
            ],
            'recent_attendances' => $todayAttendances->sortByDesc('check_in')->take(10),
        ];
    }

    /**
     * Ensure an employee profile exists for the user (Dual-Binding fallback).
     */
    public function ensureEmployeeForUser(User $user): Employee
    {
        if ($user->employee) {
            return $user->employee;
        }

        // Resolve default department and designation
        $dept = Department::firstOrCreate(
            ['code' => 'OPS'],
            ['name' => 'Operations & Core', 'description' => 'LuckyForge ERP & General Workforce', 'is_active' => true]
        );

        $desig = Designation::firstOrCreate(
            ['department_id' => $dept->id, 'code' => 'SPEC'],
            ['name' => 'Operations Specialist', 'description' => 'Operations Core Staff', 'is_active' => true]
        );

        // Parse user name
        $nameParts = explode(' ', trim($user->name));
        $firstName = $nameParts[0] ?? 'Staff';
        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : 'Member';

        return Employee::create([
            'user_id' => $user->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $user->email,
            'date_of_joining' => now()->toDateString(),
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'employment_type' => EmploymentType::FULL_TIME,
            'status' => EmployeeStatus::ACTIVE,
        ]);
    }

    /**
     * Sync all existing ERP users into employee master records.
     */
    public function syncAllUsersToEmployees(): array
    {
        // 1. Ensure core departments exist
        $departments = [
            'MGMT' => Department::firstOrCreate(
                ['code' => 'MGMT'],
                ['name' => 'Management & Administration', 'description' => 'Executive governance, IT administration and leadership', 'is_active' => true]
            ),
            'SALES' => Department::firstOrCreate(
                ['code' => 'SALES'],
                ['name' => 'Sales & CRM', 'description' => 'Commercial sales, pipeline deals and partner relationships', 'is_active' => true]
            ),
            'LOG' => Department::firstOrCreate(
                ['code' => 'LOG'],
                ['name' => 'Logistics & Security', 'description' => 'Dispatches, transport gate control and physical security', 'is_active' => true]
            ),
            'WH' => Department::firstOrCreate(
                ['code' => 'WH'],
                ['name' => 'Warehouse & Inventory', 'description' => 'Stock inventory, storage bins, barcode operations', 'is_active' => true]
            ),
            'MFG' => Department::firstOrCreate(
                ['code' => 'MFG'],
                ['name' => 'Manufacturing & Shopfloor', 'description' => 'MRP work orders, BOM assembly and shopfloor operations', 'is_active' => true]
            ),
            'FIN' => Department::firstOrCreate(
                ['code' => 'FIN'],
                ['name' => 'Finance & Accounts', 'description' => 'Corporate accounts, treasury, purchasing and billing', 'is_active' => true]
            ),
        ];

        // 2. Ensure core designations exist
        $designations = [
            'MGMT_SYS_ADM' => Designation::firstOrCreate(
                ['department_id' => $departments['MGMT']->id, 'code' => 'SYS-ADM'],
                ['name' => 'System Administrator', 'description' => 'ERP & Infrastructure Lead', 'is_active' => true]
            ),
            'SALES_EXEC' => Designation::firstOrCreate(
                ['department_id' => $departments['SALES']->id, 'code' => 'SALES-EXEC'],
                ['name' => 'Sales Executive', 'description' => 'Client acquisition and order pipeline', 'is_active' => true]
            ),
            'LOG_SEC_OFF' => Designation::firstOrCreate(
                ['department_id' => $departments['LOG']->id, 'code' => 'SEC-OFF'],
                ['name' => 'Security Gate Officer', 'description' => 'Outward pass inspection and security', 'is_active' => true]
            ),
            'WH_INV_LEAD' => Designation::firstOrCreate(
                ['department_id' => $departments['WH']->id, 'code' => 'INV-LEAD'],
                ['name' => 'Inventory Lead', 'description' => 'Warehouse bin logistics and stock management', 'is_active' => true]
            ),
            'MFG_PROD_SUP' => Designation::firstOrCreate(
                ['department_id' => $departments['MFG']->id, 'code' => 'PROD-SUP'],
                ['name' => 'Production Supervisor', 'description' => 'Manufacturing line supervision and BOM execution', 'is_active' => true]
            ),
            'FIN_PUR_OFF' => Designation::firstOrCreate(
                ['department_id' => $departments['FIN']->id, 'code' => 'PUR-OFF'],
                ['name' => 'Purchasing Officer', 'description' => 'Procurement and supplier purchase orders', 'is_active' => true]
            ),
        ];

        // 3. Find unlinked users
        $unlinkedUsers = User::whereDoesntHave('employee')->get();
        $synced = [];

        foreach ($unlinkedUsers as $user) {
            $roleSlug = $user->role instanceof \BackedEnum ? $user->role->value : (string) ($user->role ?? '');
            if (! $roleSlug && $user->roles()->exists()) {
                $roleSlug = $user->roles()->first()?->slug ?? '';
            }

            // Map role to department & designation
            [$targetDept, $targetDesig] = match ($roleSlug) {
                'admin' => [$departments['MGMT'], $designations['MGMT_SYS_ADM']],
                'sales_rep', 'sales_manager' => [$departments['SALES'], $designations['SALES_EXEC']],
                'security_guard' => [$departments['LOG'], $designations['LOG_SEC_OFF']],
                'warehouse_manager', 'inventory_clerk' => [$departments['WH'], $designations['WH_INV_LEAD']],
                'production_manager' => [$departments['MFG'], $designations['MFG_PROD_SUP']],
                'purchasing_officer' => [$departments['FIN'], $designations['FIN_PUR_OFF']],
                default => [$departments['MGMT'], $designations['MGMT_SYS_ADM']],
            };

            $nameParts = explode(' ', trim($user->name));
            $firstName = $nameParts[0] ?? 'Staff';
            $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : 'Member';

            $employee = Employee::create([
                'user_id' => $user->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email,
                'department_id' => $targetDept->id,
                'designation_id' => $targetDesig->id,
                'employment_type' => EmploymentType::FULL_TIME,
                'status' => EmployeeStatus::ACTIVE,
                'date_of_joining' => now()->subMonths(6)->toDateString(),
            ]);

            $synced[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'department' => $targetDept->name,
                'designation' => $targetDesig->name,
            ];
        }

        return [
            'total_synced' => count($synced),
            'synced' => $synced,
        ];
    }

    /**
     * Process employee resignation or exit clearance.
     */
    public function processResignation(Employee $employee, array $data, User $actor): Employee
    {
        $statusStr = $data['status'] ?? 'resigned';
        $status = EmployeeStatus::tryFrom($statusStr) ?? EmployeeStatus::RESIGNED;

        $resignationDate = $data['resignation_date'] ?? now()->toDateString();
        $lastWorkingDay = $data['last_working_day'] ?? Carbon::parse($resignationDate)->addDays(30)->toDateString();
        $exitReason = $data['exit_reason'] ?? 'Voluntary resignation';
        $deactivateUser = (bool) ($data['deactivate_user'] ?? true);

        $employee->update([
            'status' => $status,
            'resignation_date' => $resignationDate,
            'last_working_day' => $lastWorkingDay,
            'exit_reason' => $exitReason,
        ]);

        if ($deactivateUser && $employee->user) {
            $employee->user->update(['is_active' => false]);
        }

        // Create lifecycle log
        EmployeeLifecycleLog::create([
            'employee_id' => $employee->id,
            'action_by_user_id' => $actor->id,
            'event_type' => $status->value,
            'effective_date' => $lastWorkingDay,
            'reason' => $exitReason,
            'meta_data' => [
                'resignation_date' => $resignationDate,
                'last_working_day' => $lastWorkingDay,
                'deactivate_user' => $deactivateUser,
                'actor_name' => $actor->name,
            ],
        ]);

        return $employee->fresh();
    }

    /**
     * Process employee re-joining and access restoration.
     */
    public function processRejoining(Employee $employee, array $data, User $actor): Employee
    {
        $rejoinedAt = $data['rejoined_at'] ?? now()->toDateString();
        $reason = $data['notes'] ?? $data['reason'] ?? 'Employee re-hired / access restored';
        $reactivateUser = (bool) ($data['reactivate_user'] ?? true);

        $previousSalary = (float) $employee->basic_salary;
        $newSalary = ! empty($data['basic_salary']) ? (float) $data['basic_salary'] : $previousSalary;

        $updateData = [
            'status' => EmployeeStatus::ACTIVE,
            'rejoined_at' => $rejoinedAt,
            'exit_reason' => null,
            'basic_salary' => $newSalary,
        ];

        if (! empty($data['department_id'])) {
            $updateData['department_id'] = $data['department_id'];
        }
        if (! empty($data['designation_id'])) {
            $updateData['designation_id'] = $data['designation_id'];
        }

        $employee->update($updateData);

        if ($reactivateUser && $employee->user) {
            $employee->user->update(['is_active' => true]);
        }

        // Create lifecycle log
        EmployeeLifecycleLog::create([
            'employee_id' => $employee->id,
            'action_by_user_id' => $actor->id,
            'event_type' => 'rejoined',
            'effective_date' => $rejoinedAt,
            'reason' => $reason,
            'meta_data' => [
                'previous_salary' => $previousSalary,
                'new_salary' => $newSalary,
                'previous_exit_reason' => $employee->getOriginal('exit_reason'),
                'new_department_id' => $data['department_id'] ?? $employee->department_id,
                'new_designation_id' => $data['designation_id'] ?? $employee->designation_id,
                'actor_name' => $actor->name,
            ],
        ]);

        return $employee->fresh();
    }

    /**
     * Generate monthly payroll records for employees based on attendance and statutory deductions.
     */
    public function generateMonthlyPayroll(string $month, ?int $employeeId = null, ?User $actor = null): array
    {
        $actorId = $actor?->id ?? auth()->id() ?? 1;

        $startOfMonth = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $employeesQuery = Employee::with(['department', 'designation', 'salaryStructure'])
            ->where(function ($q) {
                $q->where('status', EmployeeStatus::ACTIVE)
                    ->orWhere('status', EmployeeStatus::PROBATION);
            });

        if ($employeeId) {
            $employeesQuery->where('id', $employeeId);
        }

        $employees = $employeesQuery->get();
        $generated = [];
        $standardWorkingDays = 20;

        foreach ($employees as $emp) {
            // Fetch attendances in this month
            $attendances = Attendance::where('employee_id', $emp->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->get();

            $attendanceDays = $attendances->filter(fn ($a) => in_array($a->status->value ?? (string) $a->status, ['present', 'late', 'half_day']))->count();
            $totalHours = (float) $attendances->sum('total_hours');

            // Approved paid leave days
            $approvedPaidLeaves = (float) LeaveRequest::where('employee_id', $emp->id)
                ->where('status', 'approved')
                ->whereHas('leaveType', fn ($q) => $q->where('is_paid', true))
                ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->whereBetween('start_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhereBetween('end_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()]);
                })
                ->sum('total_days');

            $payableDays = (float) $attendanceDays + $approvedPaidLeaves;

            // Determine benchmark monthly base salary (Priority cascade)
            $benchmarkBase = 0.00;
            $hasCustomStructure = false;

            if ($emp->salaryStructure && ($emp->salaryStructure->gross_monthly > 0 || $emp->salaryStructure->monthly_ctc > 0)) {
                // 1. Per-Employee Custom Remuneration Structure
                $struct = $emp->salaryStructure;
                $benchmarkBase = $struct->gross_monthly > 0 ? (float) $struct->gross_monthly : (float) $struct->monthly_ctc;
                $hasCustomStructure = true;
            } elseif ($emp->basic_salary && (float) $emp->basic_salary > 0) {
                // 2. Custom Employee Profile Base Salary Override
                $benchmarkBase = (float) $emp->basic_salary;
            } elseif ($emp->designation && (float) $emp->designation->default_monthly_salary > 0) {
                // 3. Designation Default Salary Package
                $benchmarkBase = (float) $emp->designation->default_monthly_salary;
            } else {
                // 4. Department Standard Benchmark Fallback
                $deptCode = $emp->department->code ?? 'OPS';
                $benchmarkBase = match ($deptCode) {
                    'MGMT' => 80000.00,
                    'TECH', 'ENG' => 75000.00,
                    'FIN', 'SALES' => 55000.00,
                    'WH', 'MFG', 'LOG' => 40000.00,
                    default => 25000.00,
                };
            }

            // Loss of Pay (LOP) and Proration Calculation
            $daysInMonth = $startOfMonth->daysInMonth;
            if ($payableDays <= 0) {
                // ZERO ATTENDANCE: Earns ₹0.00 instead of receiving full gross pay!
                $lossOfPayDays = $daysInMonth;
                $lossOfPayAmount = $benchmarkBase;
                $prorateFactor = 0.00;
                $gross = 0.00;
                $basic = 0.00;
                $hra = 0.00;
                $conveyance = 0.00;
                $special = 0.00;
                $pf = 0.00;
                $esic = 0.00;
                $pt = 0.00;
                $tds = 0.00;
            } else {
                if ($payableDays >= $standardWorkingDays) {
                    $lossOfPayDays = 0;
                    $lossOfPayAmount = 0.00;
                    $prorateFactor = 1.0;
                } else {
                    $lossOfPayDays = max(0, $standardWorkingDays - (int) $payableDays);
                    $lossOfPayAmount = round($benchmarkBase * ($lossOfPayDays / $standardWorkingDays), 2);
                    $prorateFactor = round($payableDays / $standardWorkingDays, 4);
                }

                if ($hasCustomStructure) {
                    $gross = round($benchmarkBase * $prorateFactor, 2);
                    $basic = round((float) $struct->basic_salary * $prorateFactor, 2);
                    $hra = round((float) $struct->hra * $prorateFactor, 2);
                    $conveyance = round((float) $struct->conveyance_allowance * $prorateFactor, 2);
                    $special = round((float) $struct->special_allowance * $prorateFactor, 2);

                    $pf = $struct->is_pf_applicable ? round($basic * 0.12, 2) : 0.00;
                    $esic = ($struct->is_esi_applicable && $gross <= 21000) ? round($gross * 0.0075, 2) : 0.00;
                    $pt = ($struct->is_pt_applicable && $gross >= 15000) ? 200.00 : 0.00;
                    $tds = (float) $struct->custom_tds_monthly > 0
                        ? (float) $struct->custom_tds_monthly
                        : (($gross * 12 >= 600000 && $gross > 40000) ? round(($gross - 40000) * 0.10, 2) : 0.00);
                    $tds = max(0.00, $tds);
                } else {
                    $gross = round($benchmarkBase * $prorateFactor, 2);
                    $basic = round($gross * 0.50, 2);
                    $hra = round($gross * 0.20, 2);
                    $conveyance = round($gross * 0.10, 2);
                    $special = round($gross - ($basic + $hra + $conveyance), 2);

                    $pf = round($basic * 0.12, 2);
                    $esic = $gross <= 21000 ? round($gross * 0.0075, 2) : 0.00;
                    $pt = $gross >= 15000 ? 200.00 : 0.00;
                    $tds = ($gross * 12 >= 600000 && $gross > 40000) ? round(($gross - 40000) * 0.10, 2) : 0.00;
                    $tds = max(0.00, $tds);
                }
            }

            // Disciplinary Fines deduction for this period
            $pendingFines = HrmsFine::where('employee_id', $emp->id)
                ->where('deduct_year', (int) $startOfMonth->year)
                ->where('deduct_month', (int) $startOfMonth->month)
                ->where('status', 'pending')
                ->get();

            $finesDeduction = round((float) $pendingFines->sum('amount'), 2);

            // Approved Employee Expense Claims slated for payroll reimbursement
            $existingPayrollCode = Payroll::where('employee_id', $emp->id)->where('month', $month)->value('payroll_code');

            $payrollClaims = ExpenseClaim::where('employee_id', $emp->id)
                ->where('disbursement_mode', 'payroll')
                ->where(function ($q) use ($existingPayrollCode) {
                    $q->where('status', 'approved');
                    if ($existingPayrollCode) {
                        $q->orWhere(function ($sub) use ($existingPayrollCode) {
                            $sub->where('status', 'reimbursed')
                                ->where('payment_reference', "PAYROLL-{$existingPayrollCode}");
                        });
                    }
                })
                ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->whereBetween('claim_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                        ->orWhere(function ($sub) use ($endOfMonth) {
                            $sub->where('status', 'approved')
                                ->where('claim_date', '<=', $endOfMonth->toDateString());
                        });
                })
                ->get();

            $reimbursements = round((float) $payrollClaims->sum('approved_amount'), 2);

            $totalDeductions = round($pf + $esic + $pt + $tds + $finesDeduction, 2);
            $netSalary = max(0.00, round(($gross + $reimbursements) - $totalDeductions, 2));

            // Mark pending fines as applied
            foreach ($pendingFines as $fine) {
                $fine->update(['status' => 'applied']);
            }

            $payroll = Payroll::updateOrCreate(
                [
                    'employee_id' => $emp->id,
                    'month' => $month,
                ],
                [
                    'attendance_days' => $attendanceDays,
                    'loss_of_pay_days' => $lossOfPayDays,
                    'total_hours_worked' => round($totalHours, 2),
                    'basic_salary' => $basic,
                    'hra' => $hra,
                    'conveyance_allowance' => $conveyance,
                    'special_allowance' => $special,
                    'gross_earnings' => $gross,
                    'reimbursements' => $reimbursements,
                    'provident_fund' => $pf,
                    'esic' => $esic,
                    'professional_tax' => $pt,
                    'income_tax_tds' => $tds,
                    'loss_of_pay_amount' => $lossOfPayAmount,
                    'fines_deduction' => $finesDeduction,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                    'status' => 'draft',
                    'disbursement_mode' => 'bank_transfer',
                    'generated_by_id' => $actorId,
                ]
            );

            // Hook approved employee expenses: mark as reimbursed with reference to payroll code
            foreach ($payrollClaims as $claim) {
                $claim->update([
                    'status' => 'reimbursed',
                    'reimbursed_at' => now(),
                    'payment_reference' => "PAYROLL-{$payroll->payroll_code}",
                ]);
            }

            $generated[] = $payroll->load('employee');
        }

        return [
            'month' => $month,
            'total_generated' => count($generated),
            'payrolls' => $generated,
        ];
    }

    /**
     * Bulk approve payroll records.
     */
    public function bulkApprovePayrolls(array $payrollIds, ?User $actor = null): int
    {
        return Payroll::whereIn('id', $payrollIds)
            ->where('status', 'draft')
            ->update(['status' => 'approved']);
    }

    /**
     * Bulk disburse / pay payroll records.
     */
    public function bulkDisbursePayrolls(array $payrollIds, string $mode = 'bank_transfer', ?string $paymentDate = null, ?User $actor = null): int
    {
        $date = $paymentDate ?? now()->toDateString();

        return Payroll::whereIn('id', $payrollIds)
            ->update([
                'status' => 'paid',
                'disbursement_mode' => $mode,
                'payment_method' => $mode,
                'payment_date' => $date,
            ]);
    }

    /**
     * Submit an employee leave application.
     */
    public function applyLeave(Employee $employee, array $data): LeaveRequest
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'Leave conclusion date cannot precede start date.',
            ]);
        }

        $totalDays = (float) ($data['total_days'] ?? ($start->diffInDays($end) + 1));
        $leaveTypeId = (int) $data['leave_type_id'];
        $leaveType = LeaveType::findOrFail($leaveTypeId);

        $year = (int) $start->year;
        $employee->ensureLeaveAllocations($year);

        // Check quota if leave type has an annual quota
        if ($leaveType->annual_quota > 0) {
            $balance = $employee->getLeaveBalance($leaveTypeId, $year);
            if ($totalDays > $balance) {
                throw ValidationException::withMessages([
                    'total_days' => "Insufficient leave balance ({$balance} days remaining) for {$leaveType->name}.",
                ]);
            }
        }

        return LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveTypeId,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => $totalDays,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);
    }

    /**
     * Approve a pending leave request and deduct allocated balance.
     */
    public function approveLeave(LeaveRequest $request, User $actor, ?string $notes = null): LeaveRequest
    {
        $request->update([
            'status' => 'approved',
            'action_by_user_id' => $actor->id,
            'action_at' => now(),
            'manager_notes' => $notes ?? $request->manager_notes,
        ]);

        // Increment used days on employee allocation
        $year = (int) $request->start_date->year;
        $allocation = LeaveAllocation::firstOrCreate(
            [
                'employee_id' => $request->employee_id,
                'leave_type_id' => $request->leave_type_id,
                'year' => $year,
            ],
            [
                'allocated_days' => $request->leaveType->annual_quota,
                'used_days' => 0.0,
            ]
        );

        $allocation->increment('used_days', (float) $request->total_days);

        // Synchronize real-time Attendance records for every date in leave duration
        $period = CarbonPeriod::create($request->start_date, $request->end_date);
        foreach ($period as $date) {
            Attendance::updateOrCreate(
                [
                    'employee_id' => $request->employee_id,
                    'date' => $date->toDateString(),
                ],
                [
                    'status' => AttendanceStatus::ON_LEAVE,
                    'notes' => "Approved Leave: {$request->leaveType->name}",
                ]
            );
        }

        return $request->fresh();
    }

    /**
     * Reject a leave application with remarks.
     */
    public function rejectLeave(LeaveRequest $request, User $actor, string $notes): LeaveRequest
    {
        $request->update([
            'status' => 'rejected',
            'action_by_user_id' => $actor->id,
            'action_at' => now(),
            'manager_notes' => $notes,
        ]);

        return $request->fresh();
    }

    /**
     * Cancel a leave application (refunding balance if previously approved).
     */
    public function cancelLeave(LeaveRequest $request, User $actor): LeaveRequest
    {
        if ($request->status === 'approved') {
            $year = (int) $request->start_date->year;
            $allocation = LeaveAllocation::where('employee_id', $request->employee_id)
                ->where('leave_type_id', $request->leave_type_id)
                ->where('year', $year)
                ->first();

            if ($allocation) {
                $refund = min((float) $allocation->used_days, (float) $request->total_days);
                $allocation->decrement('used_days', $refund);
            }
        }

        $request->update(['status' => 'cancelled']);

        return $request->fresh();
    }

    /**
     * Save or update an individualized salary structure for an employee.
     */
    public function saveSalaryStructure(Employee $employee, array $data): SalaryStructure
    {
        $structure = SalaryStructure::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'monthly_ctc' => (float) ($data['monthly_ctc'] ?? 0.00),
                'basic_salary' => (float) ($data['basic_salary'] ?? 0.00),
                'hra' => (float) ($data['hra'] ?? 0.00),
                'special_allowance' => (float) ($data['special_allowance'] ?? 0.00),
                'conveyance_allowance' => (float) ($data['conveyance_allowance'] ?? 0.00),
                'is_pf_applicable' => (bool) ($data['is_pf_applicable'] ?? true),
                'is_esi_applicable' => (bool) ($data['is_esi_applicable'] ?? false),
                'is_pt_applicable' => (bool) ($data['is_pt_applicable'] ?? true),
                'custom_tds_monthly' => (float) ($data['custom_tds_monthly'] ?? 0.00),
            ]
        );

        if ($structure->basic_salary > 0) {
            $employee->update(['basic_salary' => $structure->basic_salary]);
        }

        return $structure;
    }
}
