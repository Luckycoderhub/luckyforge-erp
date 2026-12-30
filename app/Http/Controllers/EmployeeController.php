<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\HrmsShift;
use App\Models\User;
use App\Services\HrmsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Enterprise Employee Directory.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to access employee directory.'
        );

        $query = Employee::with(['department', 'designation', 'reportingManager', 'user'])->latest();

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('employment_type')) {
            $query->where('employment_type', $request->employment_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $employees = $query->paginate(15)->withQueryString();
        $departments = Department::active()->orderBy('name')->get();
        $statuses = EmployeeStatus::cases();
        $employmentTypes = EmploymentType::cases();

        return view('hrms.employees.index', compact('employees', 'departments', 'statuses', 'employmentTypes'));
    }

    /**
     * Show create employee form.
     */
    public function create(): View
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to register new employees.'
        );

        $departments = Department::active()->with('designations')->orderBy('name')->get();
        $designations = Designation::active()->orderBy('name')->get();
        $managers = Employee::active()->orderBy('first_name')->get();
        $users = User::whereDoesntHave('employee')->orderBy('name')->get();
        $statuses = EmployeeStatus::cases();
        $employmentTypes = EmploymentType::cases();
        $shifts = HrmsShift::where('is_active', true)->orderBy('name')->get();

        return view('hrms.employees.create', compact('departments', 'designations', 'managers', 'users', 'statuses', 'employmentTypes', 'shifts'));
    }

    /**
     * Store new employee.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to register new employees.'
        );

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:64'],
            'last_name' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:128', 'unique:employees,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'date_of_joining' => ['required', 'date'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],
            'shift_id' => ['nullable', 'exists:hrms_shifts,id'],
            'reporting_manager_id' => ['nullable', 'exists:employees,id'],
            'user_id' => ['nullable', 'exists:users,id', 'unique:employees,user_id'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'status' => ['required', 'in:active,probation,on_leave,resigned,terminated'],
            'pan_number' => ['nullable', 'string', 'max:10'],
            'aadhaar_number' => ['nullable', 'string', 'max:12'],
            'bank_name' => ['nullable', 'string', 'max:64'],
            'bank_account_number' => ['nullable', 'string', 'max:32'],
            'bank_ifsc_code' => ['nullable', 'string', 'max:16'],
            'emergency_contact_name' => ['nullable', 'string', 'max:64'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars/employees', 'public');
            $validated['avatar_path'] = $path;
        }

        $employee = Employee::create($validated);

        return redirect()->route('hrms.employees.show', $employee->id)
            ->with('success', "Employee [{$employee->full_name}] registered with code {$employee->employee_code}.");
    }

    /**
     * 360-degree Employee Profile Cockpit.
     */
    public function show(int $id, Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to view employee profile.'
        );

        $employee = Employee::with([
            'department',
            'designation',
            'shift',
            'reportingManager',
            'subordinates.designation',
            'user.roles',
            'lifecycleLogs.actionBy',
            'salaryStructure',
            'leaveAllocations.leaveType',
            'leaveRequests.leaveType',
        ])->findOrFail($id);

        $selectedYear = $request->filled('year') ? (int) $request->year : (int) date('Y');
        $employee->ensureLeaveAllocations($selectedYear);
        $heatmapData = $this->hrmsService->generate52WeekHeatmap($employee, $selectedYear);

        // Recent tasks
        $tasks = $employee->tasks()->with('assignedBy')->latest()->take(10)->get();

        // Recent attendances
        $recentAttendances = $employee->attendances()->latest('date')->take(15)->get();

        $allDepartments = Department::active()->orderBy('name')->get();
        $allDesignations = Designation::active()->orderBy('name')->get();

        return view('hrms.employees.show', compact('employee', 'heatmapData', 'tasks', 'recentAttendances', 'selectedYear', 'allDepartments', 'allDesignations'));
    }

    /**
     * Edit employee form.
     */
    public function edit(int $id): View
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to edit employee profile.'
        );

        $employee = Employee::findOrFail($id);
        $departments = Department::active()->with('designations')->orderBy('name')->get();
        $designations = Designation::where('department_id', $employee->department_id)->active()->orderBy('name')->get();
        $managers = Employee::active()->where('id', '!=', $employee->id)->orderBy('first_name')->get();
        $users = User::whereDoesntHave('employee', fn ($q) => $q->where('id', '!=', $employee->id))->orderBy('name')->get();
        $statuses = EmployeeStatus::cases();
        $employmentTypes = EmploymentType::cases();
        $shifts = HrmsShift::where('is_active', true)->orderBy('name')->get();

        return view('hrms.employees.edit', compact('employee', 'departments', 'designations', 'managers', 'users', 'statuses', 'employmentTypes', 'shifts'));
    }

    /**
     * Update employee.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to edit employee profile.'
        );

        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:64'],
            'last_name' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:128', "unique:employees,email,{$employee->id}"],
            'phone' => ['nullable', 'string', 'max:32'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'date_of_joining' => ['required', 'date'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],
            'shift_id' => ['nullable', 'exists:hrms_shifts,id'],
            'reporting_manager_id' => ['nullable', 'exists:employees,id'],
            'user_id' => ['nullable', 'exists:users,id', "unique:employees,user_id,{$employee->id}"],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'status' => ['required', 'in:active,probation,on_leave,resigned,terminated'],
            'pan_number' => ['nullable', 'string', 'max:10'],
            'aadhaar_number' => ['nullable', 'string', 'max:12'],
            'bank_name' => ['nullable', 'string', 'max:64'],
            'bank_account_number' => ['nullable', 'string', 'max:32'],
            'bank_ifsc_code' => ['nullable', 'string', 'max:16'],
            'emergency_contact_name' => ['nullable', 'string', 'max:64'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($employee->avatar_path) {
                Storage::disk('public')->delete($employee->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars/employees', 'public');
            $validated['avatar_path'] = $path;
        }

        $employee->update($validated);

        return redirect()->route('hrms.employees.show', $employee->id)
            ->with('success', "Profile for [{$employee->full_name}] updated successfully.");
    }

    /**
     * Terminate or remove employee.
     */
    public function destroy(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to delete employee record.'
        );

        $employee = Employee::findOrFail($id);
        $name = $employee->full_name;
        $employee->delete();

        return redirect()->route('hrms.employees.index')
            ->with('success', "Employee [{$name}] removed from directory.");
    }

    /**
     * Trigger batch synchronization of ERP users into employee records.
     */
    public function syncUsers(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to perform employee synchronization.'
        );

        $result = $this->hrmsService->syncAllUsersToEmployees();
        $count = $result['total_synced'];

        if ($count === 0) {
            return back()->with('info', 'All ERP user accounts are already mapped to active employees.');
        }

        return back()->with('success', "Successfully synchronized {$count} ERP user accounts into workforce employee records.");
    }

    /**
     * Process employee resignation or exit clearance.
     */
    public function resign(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to process employee resignation.'
        );

        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'status' => ['nullable', 'in:resigned,terminated'],
            'resignation_date' => ['required', 'date'],
            'last_working_day' => ['required', 'date', 'after_or_equal:resignation_date'],
            'exit_reason' => ['required', 'string', 'max:1000'],
            'deactivate_user' => ['nullable', 'boolean'],
        ]);

        $validated['status'] = $validated['status'] ?? 'resigned';
        $this->hrmsService->processResignation($employee, $validated, auth()->user());

        return back()->with('success', "Exit clearance & {$validated['status']} status processed for [{$employee->full_name}].");
    }

    /**
     * Process employee re-joining and access restoration.
     */
    public function rejoin(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to restore employee status.'
        );

        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'rejoined_at' => ['required', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'reactivate_user' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->hrmsService->processRejoining($employee, $validated, auth()->user());

        return back()->with('success', "Employee [{$employee->full_name}] has been re-activated and workforce tenure restored.");
    }

    /**
     * Save or update individualized salary structure.
     */
    public function updateSalaryStructure(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.salary_structure.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to modify individualized salary structures.'
        );

        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'monthly_ctc' => ['required', 'numeric', 'min:0'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'hra' => ['nullable', 'numeric', 'min:0'],
            'special_allowance' => ['nullable', 'numeric', 'min:0'],
            'conveyance_allowance' => ['nullable', 'numeric', 'min:0'],
            'is_pf_applicable' => ['nullable', 'boolean'],
            'is_esi_applicable' => ['nullable', 'boolean'],
            'is_pt_applicable' => ['nullable', 'boolean'],
            'custom_tds_monthly' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->hrmsService->saveSalaryStructure($employee, $validated);

        return back()->with('success', "Individualized salary structure for [{$employee->full_name}] updated successfully.");
    }
}
