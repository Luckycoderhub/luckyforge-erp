<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveAllocation;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\HrmsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HrmsLeaveController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Unified Leave Management Center (Balances, Requests, and Executive Approval Queue).
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isManager = $user->can('hrms.leaves.manage') || $user->isAdmin();
        $currentYear = (int) date('Y');

        LeaveType::ensureDefaultTypesExist();
        $leaveTypes = LeaveType::active()->get();

        // My Employee profile & allocations
        $employee = $user->employee;
        if ($employee) {
            $employee->ensureLeaveAllocations($currentYear);
        }

        $myAllocations = $employee
            ? $employee->leaveAllocations()->with('leaveType')->where('year', $currentYear)->get()
            : collect();

        $myRequests = $employee
            ? $employee->leaveRequests()->with(['leaveType', 'actionBy'])->latest()->take(10)->get()
            : collect();

        // Executive / Manager Queue
        $pendingQueueQuery = LeaveRequest::with(['employee.department', 'employee.designation', 'leaveType'])
            ->where('status', 'pending');

        $allRequestsQuery = LeaveRequest::with(['employee.department', 'employee.designation', 'leaveType', 'actionBy']);

        if ($request->filled('status')) {
            $allRequestsQuery->where('status', $request->status);
        }
        if ($request->filled('leave_type_id')) {
            $allRequestsQuery->where('leave_type_id', $request->leave_type_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $allRequestsQuery->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $pendingQueue = $isManager ? $pendingQueueQuery->latest()->get() : collect();
        $allRequests = $isManager ? $allRequestsQuery->latest()->paginate(20)->withQueryString() : collect();

        // High level statistics
        $stats = [
            'pending_count' => LeaveRequest::where('status', 'pending')->count(),
            'approved_this_month' => LeaveRequest::where('status', 'approved')
                ->whereMonth('start_date', date('m'))
                ->whereYear('start_date', date('Y'))
                ->count(),
            'total_leave_types' => $leaveTypes->count(),
            'my_remaining_pl' => $myAllocations->firstWhere('leaveType.code', 'PL')?->remaining_days ?? 0.0,
            'my_remaining_cl' => $myAllocations->firstWhere('leaveType.code', 'CL')?->remaining_days ?? 0.0,
            'my_remaining_sl' => $myAllocations->firstWhere('leaveType.code', 'SL')?->remaining_days ?? 0.0,
        ];

        $allDepartments = Department::active()->orderBy('name')->get();

        return view('hrms.leaves.index', compact(
            'leaveTypes',
            'employee',
            'myAllocations',
            'myRequests',
            'pendingQueue',
            'allRequests',
            'stats',
            'isManager',
            'allDepartments'
        ));
    }

    /**
     * Submit an employee leave application.
     */
    public function apply(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $employee = $user->employee;

        if (!$employee) {
            return back()->withErrors(['error' => 'Your ERP user account is not linked to an employee profile. Contact HR.']);
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'total_days' => ['nullable', 'numeric', 'min:0.5'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $leaveRequest = $this->hrmsService->applyLeave($employee, $validated);

        return back()->with('success', "Leave application [{$leaveRequest->request_code}] submitted successfully for {$leaveRequest->total_days} days.");
    }

    /**
     * Approve a pending leave application.
     */
    public function approve(Request $request, int $id): JsonResponse|RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.leaves.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to authorize leave requests.'
        );

        $leaveRequest = LeaveRequest::findOrFail($id);
        $notes = $request->input('manager_notes');

        $this->hrmsService->approveLeave($leaveRequest, auth()->user(), $notes);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Leave application {$leaveRequest->request_code} approved.",
                'leave' => $leaveRequest->fresh(),
            ]);
        }

        return back()->with('success', "Leave application [{$leaveRequest->request_code}] has been approved.");
    }

    /**
     * Reject a leave application with explanation.
     */
    public function reject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.leaves.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to reject leave requests.'
        );

        $validated = $request->validate([
            'manager_notes' => ['required', 'string', 'max:500'],
        ]);

        $leaveRequest = LeaveRequest::findOrFail($id);
        $this->hrmsService->rejectLeave($leaveRequest, auth()->user(), $validated['manager_notes']);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Leave application {$leaveRequest->request_code} rejected.",
                'leave' => $leaveRequest->fresh(),
            ]);
        }

        return back()->with('success', "Leave application [{$leaveRequest->request_code}] has been rejected.");
    }

    /**
     * Cancel a leave application.
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $user = auth()->user();

        $isOwner = $user->employee && $user->employee->id === $leaveRequest->employee_id;
        abort_unless(
            $isOwner || $user->can('hrms.leaves.manage') || $user->isAdmin(),
            403,
            'Unauthorized to cancel this leave application.'
        );

        $this->hrmsService->cancelLeave($leaveRequest, $user);

        return back()->with('success', "Leave application [{$leaveRequest->request_code}] cancelled.");
    }
}
