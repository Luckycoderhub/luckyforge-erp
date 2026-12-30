<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Services\HrmsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class HrmsAttendanceController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Daily Attendance Roster and Timesheets Register.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.attendance.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to view attendance rosters.'
        );

        $selectedDate = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : now()->toDateString();
        $query = Attendance::with(['employee.department', 'employee.designation'])
            ->whereDate('date', $selectedDate);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department_id')) {
            $deptId = (int) $request->department_id;
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $deptId));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $attendances = $query->latest('check_in')->paginate(20)->withQueryString();
        $departments = Department::active()->orderBy('name')->get();
        $statuses = AttendanceStatus::cases();
        $allEmployees = Employee::active()->orderBy('first_name')->get();

        // Roster Summary for Selected Date
        $allForDay = Attendance::whereDate('date', $selectedDate)->get();
        $statusCounts = collect([
            'Present' => 'present',
            'Late' => 'late',
            'Half day' => 'half_day',
            'Absent' => 'absent',
            'On leave' => 'on_leave',
        ])->map(fn (string $status) => $allForDay->filter(
            fn ($attendance) => ($attendance->status->value ?? (string) $attendance->status) === $status
        )->count())->all();
        $stats = [
            'total_present' => $allForDay->filter(fn ($a) => in_array($a->status->value ?? (string) $a->status, ['present', 'late', 'half_day']))->count(),
            'active_shifts' => $allForDay->filter(fn ($a) => ! is_null($a->check_in) && is_null($a->check_out))->count(),
            'late' => $allForDay->filter(fn ($a) => ($a->status->value ?? (string) $a->status) === 'late')->count(),
            'half_day' => $allForDay->filter(fn ($a) => ($a->status->value ?? (string) $a->status) === 'half_day')->count(),
            'total_hours' => round($allForDay->sum('total_hours'), 1),
            'status_counts' => $statusCounts,
        ];

        return view('hrms.attendance.index', compact('attendances', 'selectedDate', 'departments', 'statuses', 'allEmployees', 'stats'));
    }

    /**
     * Check in for shift (Live Punch Clock).
     */
    public function checkIn(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $employee = $this->hrmsService->ensureEmployeeForUser($user);

        $lat = $this->coordinateInput($request, 'check_in_lat', 'latitude', -90, 90);
        $lng = $this->coordinateInput($request, 'check_in_lng', 'longitude', -180, 180);
        $shiftId = $request->filled('shift_id') ? (int) $request->shift_id : null;

        try {
            $attendance = $this->hrmsService->checkIn(
                $employee,
                $request->ip(),
                $request->input('notes'),
                $lat,
                $lng,
                $shiftId
            );

            if ($request->expectsJson() || $request->wantsJson() || $request->isJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Checked in successfully.',
                    'attendance' => $attendance,
                    'check_in_time' => $attendance->check_in?->format('h:i:s A'),
                    'check_in_iso' => $attendance->check_in?->toIso8601String(),
                    'is_geofence_verified' => (bool) $attendance->is_geofence_verified,
                    'status' => $attendance->status->value,
                    'status_label' => $attendance->status->label(),
                ]);
            }

            $geoMsg = $attendance->is_geofence_verified ? ' (GPS Verified 📍)' : '';

            return back()->with('success', "Clocked in successfully at {$attendance->check_in->format('h:i A')}{$geoMsg}.");
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->wantsJson() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Check out of shift (Stop stopwatch).
     */
    public function checkOut(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $employee = $this->hrmsService->ensureEmployeeForUser($user);

        try {
            $lat = $this->coordinateInput($request, 'latitude', null, -90, 90);
            $lng = $this->coordinateInput($request, 'longitude', null, -180, 180);
            $attendance = $this->hrmsService->checkOut($employee, $request->input('notes'), $lat, $lng);

            if ($request->expectsJson() || $request->wantsJson() || $request->isJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Checked out successfully.',
                    'attendance' => $attendance,
                    'check_out_time' => $attendance->check_out?->format('h:i:s A'),
                    'total_hours' => $attendance->total_hours,
                    'status' => $attendance->status->value,
                    'status_label' => $attendance->status->label(),
                ]);
            }

            return back()->with('success', "Clocked out successfully at {$attendance->check_out->format('h:i A')} ({$attendance->total_hours} hrs logged).");
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->wantsJson() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    private function coordinateInput(
        Request $request,
        string $key,
        ?string $fallbackKey,
        float $minimum,
        float $maximum
    ): ?float {
        $coordinateKey = $request->filled($key) ? $key : $fallbackKey;
        if ($coordinateKey === null || ! $request->filled($coordinateKey)) {
            return null;
        }

        $value = $request->input($coordinateKey);
        if (! is_numeric($value) || (float) $value < $minimum || (float) $value > $maximum) {
            throw ValidationException::withMessages([
                'geofence' => 'Location coordinates are invalid. Please enable GPS and try again.',
            ]);
        }

        return (float) $value;
    }

    /**
     * Real-time polling endpoint for active shift stopwatch.
     */
    public function status(Request $request): JsonResponse
    {
        $user = auth()->user();
        $employee = $this->hrmsService->ensureEmployeeForUser($user);
        $attendance = $employee->today_attendance;

        $isCheckedIn = $employee->is_checked_in;
        $activeSeconds = $employee->active_shift_seconds;

        return response()->json([
            'is_checked_in' => $isCheckedIn,
            'active_seconds' => $activeSeconds,
            'check_in_time' => $attendance?->check_in?->format('h:i:s A'),
            'check_in_iso' => $attendance?->check_in?->toIso8601String(),
            'check_out_time' => $attendance?->check_out?->format('h:i:s A'),
            'total_hours' => $attendance?->total_hours ?? 0.00,
            'status' => $attendance?->status->value ?? 'absent',
            'status_label' => $attendance?->status->label() ?? 'Not Checked In',
        ]);
    }

    /**
     * Manual Attendance Adjustment by HR/Supervisor.
     */
    public function manualStore(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.attendance.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to record manual attendance.'
        );

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'total_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'status' => ['required', 'in:present,half_day,late,absent,on_leave'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $this->hrmsService->recordManualAttendance($employee, $validated);

        return back()->with('success', "Attendance updated for {$employee->full_name} on {$validated['date']}.");
    }
}
