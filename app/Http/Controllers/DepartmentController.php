<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    /**
     * Organizational Units and Designations Directory.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to view departments.'
        );

        $departments = Department::withCount('employees')
            ->with(['manager', 'designations' => fn ($q) => $q->withCount('employees')])
            ->orderBy('name')
            ->get();

        $managers = User::orderBy('name')->get();

        return view('hrms.departments.index', compact('departments', 'managers'));
    }

    /**
     * Store new department.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to create departments.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64', 'unique:departments,name'],
            'code' => ['required', 'string', 'max:16', 'unique:departments,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        $dept = Department::create($validated);

        return back()->with('success', "Department [{$dept->name}] created successfully.");
    }

    /**
     * Update department.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to edit departments.'
        );

        $dept = Department::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64', "unique:departments,name,{$dept->id}"],
            'code' => ['required', 'string', 'max:16', "unique:departments,code,{$dept->id}"],
            'description' => ['nullable', 'string', 'max:500'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        $dept->update($validated);

        return back()->with('success', "Department [{$dept->name}] updated.");
    }

    /**
     * Delete department.
     */
    public function destroy(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to delete departments.'
        );

        $dept = Department::withCount('employees')->findOrFail($id);

        if ($dept->employees_count > 0) {
            return back()->with('error', "Cannot delete department [{$dept->name}] because it has {$dept->employees_count} active employees assigned.");
        }

        $name = $dept->name;
        $dept->delete();

        return back()->with('success', "Department [{$name}] deleted.");
    }

    /**
     * Store designation under department.
     */
    public function storeDesignation(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to create designations.'
        );

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:16'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_monthly_salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        if (isset($validated['default_monthly_salary'])) {
            $validated['default_monthly_salary'] = (float) $validated['default_monthly_salary'];
        }
        $desig = Designation::create($validated);

        return back()->with('success', "Designation [{$desig->name}] created under {$desig->department->name}.");
    }

    /**
     * Update designation.
     */
    public function updateDesignation(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to update designations.'
        );

        $desig = Designation::findOrFail($id);

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:16'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_monthly_salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->has('is_active');
        if (isset($validated['default_monthly_salary'])) {
            $validated['default_monthly_salary'] = (float) $validated['default_monthly_salary'];
        }
        $desig->update($validated);

        return back()->with('success', "Designation [{$desig->name}] updated.");
    }

    /**
     * Delete designation.
     */
    public function destroyDesignation(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.departments.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to delete designations.'
        );

        $desig = Designation::withCount('employees')->findOrFail($id);

        if ($desig->employees_count > 0) {
            return back()->with('error', "Cannot delete designation [{$desig->name}] because {$desig->employees_count} employees currently hold it.");
        }

        $name = $desig->name;
        $desig->delete();

        return back()->with('success', "Designation [{$name}] removed.");
    }
}
