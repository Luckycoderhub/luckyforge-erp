<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeTaskStatus;
use App\Models\Attendance;
use App\Models\EmployeeTask;
use App\Models\HrmsGeofence;
use App\Models\ServiceTicket;
use App\Services\HrmsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HrmsWorkspaceController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * "My Workspace" Employee Self-Service Cockpit.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        abort_unless(
            $user->can('hrms.workspace') || $user->can('hrms.view') || $user->isAdmin() || true,
            403,
            'Unauthorized to access workspace.'
        );

        $employee = $this->hrmsService->ensureEmployeeForUser($user);
        $employee->load(['department', 'designation', 'reportingManager']);

        $todayAttendance = $employee->today_attendance;
        $isCheckedIn = $employee->is_checked_in;
        $activeShiftSeconds = $employee->active_shift_seconds;
        $activeGeofences = HrmsGeofence::query()
            ->where('is_active', true)
            ->get(['name', 'latitude', 'longitude', 'radius_meters'])
            ->map(fn (HrmsGeofence $geofence) => [
                'name' => $geofence->name,
                'latitude' => $geofence->latitude,
                'longitude' => $geofence->longitude,
                'radius_meters' => $geofence->radius_meters,
            ])
            ->values();

        // 52-Week GitHub-style Heatmap
        $selectedYear = $request->filled('year') ? (int) $request->year : (int) date('Y');
        $heatmapData = $this->hrmsService->generate52WeekHeatmap($employee, $selectedYear);

        // Employee Tasks delegated to this user
        $myTasks = EmployeeTask::with('assignedBy')
            ->where('assigned_to_id', $employee->id)
            ->orderBy('due_date', 'asc')
            ->get();

        $tasksByStatus = [
            'todo' => $myTasks->where('status', EmployeeTaskStatus::TODO),
            'in_progress' => $myTasks->where('status', EmployeeTaskStatus::IN_PROGRESS),
            'review' => $myTasks->where('status', EmployeeTaskStatus::REVIEW),
            'completed' => $myTasks->where('status', EmployeeTaskStatus::COMPLETED),
        ];

        // This Month Attendance Summary
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthlyAttendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->get();
        $attendanceStatuses = collect([
            'Present' => 'present',
            'Late' => 'late',
            'Half day' => 'half_day',
            'Absent' => 'absent',
            'On leave' => 'on_leave',
        ])->map(fn (string $status) => $monthlyAttendances->filter(
            fn ($attendance) => ($attendance->status->value ?? (string) $attendance->status) === $status
        )->count())->all();

        $monthlyStats = [
            'present' => $monthlyAttendances->filter(fn ($a) => in_array($a->status->value ?? (string) $a->status, ['present', 'late']))->count(),
            'half_day' => $monthlyAttendances->filter(fn ($a) => ($a->status->value ?? (string) $a->status) === 'half_day')->count(),
            'late' => $monthlyAttendances->filter(fn ($a) => ($a->status->value ?? (string) $a->status) === 'late')->count(),
            'total_hours' => round($monthlyAttendances->sum('total_hours'), 1),
            'avg_daily_hours' => $monthlyAttendances->count() > 0 ? round($monthlyAttendances->sum('total_hours') / $monthlyAttendances->count(), 1) : 0.0,
            'attendance_statuses' => $attendanceStatuses,
        ];

        // Leave Allocations & Balances
        $employee->ensureLeaveAllocations($selectedYear);
        $leaveAllocations = $employee->leaveAllocations()
            ->with('leaveType')
            ->where('year', $selectedYear)
            ->get();

        $recentLeaves = $employee->leaveRequests()
            ->with('leaveType')
            ->latest()
            ->take(5)
            ->get();

        // Field Service Tickets assigned to this employee/technician
        $assignedServiceTickets = ServiceTicket::with(['customer', 'customerEquipment'])
            ->where('assigned_technician_id', $employee->id)
            ->whereNotIn('status', ['completed', 'invoiced', 'cancelled'])
            ->latest('id')
            ->get();

        return view('hrms.workspace.index', compact(
            'employee',
            'todayAttendance',
            'isCheckedIn',
            'activeShiftSeconds',
            'activeGeofences',
            'heatmapData',
            'tasksByStatus',
            'myTasks',
            'monthlyStats',
            'selectedYear',
            'leaveAllocations',
            'recentLeaves',
            'assignedServiceTickets'
        ));
    }
}
