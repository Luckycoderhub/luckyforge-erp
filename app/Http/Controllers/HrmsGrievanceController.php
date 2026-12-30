<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\HrmsGrievance;
use App\Models\User;
use App\Services\HrmsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HrmsGrievanceController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Confidential Employee Grievance & Complaint Desk.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        abort_unless(
            $user->can('hrms.grievances.manage') || $user->can('hrms.grievances.submit') || $user->can('hrms.workspace') || $user->can('hrms.view') || $user->isAdmin(),
            403,
            'Unauthorized to access grievance desk.'
        );

        $isHrManager = $user->can('hrms.grievances.manage') || $user->isAdmin();
        $employee = $this->hrmsService->ensureEmployeeForUser($user);

        $query = HrmsGrievance::with(['employee.department', 'employee.designation', 'assignedHr'])->latest();

        // Non-HR staff only see their own tickets
        if (! $isHrManager) {
            $query->where('employee_id', $employee->id);
        } elseif ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $grievances = $query->paginate(20)->withQueryString();

        $statsSource = $isHrManager ? HrmsGrievance::all() : HrmsGrievance::where('employee_id', $employee->id)->get();
        $stats = [
            'total' => $statsSource->count(),
            'open' => $statsSource->where('status', 'open')->count(),
            'in_review' => $statsSource->where('status', 'in_review')->count(),
            'resolved' => $statsSource->where('status', 'resolved')->count(),
            'urgent' => $statsSource->where('priority', 'urgent')->whereIn('status', ['open', 'in_review'])->count(),
        ];

        $hrUsers = User::where('is_active', true)
            ->where(function ($query) {
                $query->where('role', Role::HR_MANAGER->value)
                    ->orWhere('role', Role::ADMIN->value)
                    ->orWhereHas('roles', function ($rq) {
                        $rq->whereIn('slug', [
                            Role::HR_MANAGER->value,
                            Role::ADMIN->value,
                            'hr_manager',
                            'admin',
                        ]);
                    });
            })
            ->orderBy('name')
            ->get();
        $allEmployees = Employee::active()->orderBy('first_name')->get();

        return view('hrms.grievances.index', compact('grievances', 'stats', 'isHrManager', 'hrUsers', 'allEmployees', 'employee'));
    }

    /**
     * Submit confidential employee grievance ticket.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->can('hrms.grievances.submit') || $user->can('hrms.workspace') || $user->can('hrms.view') || $user->isAdmin(),
            403,
            'Unauthorized to file grievance.'
        );

        $employee = $this->hrmsService->ensureEmployeeForUser($user);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:workplace,payroll,harassment,facilities,policy,other'],
            'details' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'in:normal,urgent'],
            'is_confidential' => ['nullable', 'boolean'],
        ]);

        $validated['employee_id'] = $employee->id;
        $validated['status'] = 'open';
        $validated['is_confidential'] = $request->boolean('is_confidential', true);

        $grievance = HrmsGrievance::create($validated);

        return back()->with('success', "Grievance ticket [{$grievance->ticket_number}] registered confidentially with HR oversight.");
    }

    /**
     * Update grievance resolution and status.
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.grievances.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to manage grievances.'
        );

        $grievance = HrmsGrievance::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:open,in_review,resolved,closed'],
            'assigned_hr_id' => ['nullable', 'exists:users,id'],
            'resolution_notes' => ['nullable', 'string'],
        ]);

        $updateData = [
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? $grievance->resolution_notes,
        ];

        if ($request->filled('assigned_hr_id') || $request->has('assigned_hr_id')) {
            $updateData['assigned_hr_id'] = $validated['assigned_hr_id'] ?: null;
        }

        if (in_array($validated['status'], ['resolved', 'closed']) && ! $grievance->resolved_at) {
            $updateData['resolved_at'] = now();
        }

        $grievance->update($updateData);

        return back()->with('success', "Ticket [{$grievance->ticket_number}] status updated successfully.");
    }
}
