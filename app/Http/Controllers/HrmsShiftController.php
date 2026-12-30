<?php

namespace App\Http\Controllers;

use App\Models\HrmsGeofence;
use App\Models\HrmsShift;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HrmsShiftController extends Controller
{
    /**
     * Shifts & Geofences Management Master.
     */
    public function index(): View
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to configure shifts and geofences.'
        );

        HrmsShift::ensureDefaultShiftsExist();
        HrmsGeofence::ensureDefaultGeofenceExist();

        $shifts = HrmsShift::withCount(['attendances', 'employees'])
            ->with(['employees.department', 'employees.designation'])
            ->latest()
            ->get();
        $geofences = HrmsGeofence::latest()->get();
        $allEmployees = \App\Models\Employee::active()->orderBy('first_name')->get();

        return view('hrms.shifts.index', compact('shifts', 'geofences', 'allEmployees'));
    }

    /**
     * Visual Weekly Shift Roster & Staff Deployment Cockpit.
     */
    public function roster(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin() || auth()->user()->hasRole('hr_manager'),
            403,
            'Unauthorized to view shift roster.'
        );

        $shifts = HrmsShift::with(['employees.department', 'employees.designation'])
            ->where('is_active', true)
            ->get();

        $departments = \App\Models\Department::where('is_active', true)->get();
        $unassignedEmployees = \App\Models\Employee::whereNull('shift_id')
            ->where('status', 'active')
            ->with(['department', 'designation'])
            ->get();

        return view('hrms.shifts.roster', compact('shifts', 'departments', 'unassignedEmployees'));
    }

    /**
     * Store new shift timing.
     */
    public function storeShift(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to modify shift timings.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:16', 'unique:hrms_shifts,code'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'half_day_hours' => ['required', 'numeric', 'min:1', 'max:12'],
            'full_day_hours' => ['required', 'numeric', 'min:4', 'max:18'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $shift = HrmsShift::create($validated);

        return back()->with('success', "Shift [{$shift->name} ({$shift->code})] created successfully.");
    }

    /**
     * Update shift timing.
     */
    public function updateShift(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to modify shift timings.'
        );

        $shift = HrmsShift::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:16', 'unique:hrms_shifts,code,' . $shift->id],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'half_day_hours' => ['required', 'numeric', 'min:1', 'max:12'],
            'full_day_hours' => ['required', 'numeric', 'min:4', 'max:18'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $shift->update($validated);

        return back()->with('success', 'Updated successfully.');
    }

    /**
     * Assign staff members to a shift roster.
     */
    public function assignStaff(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to configure shift rosters.'
        );

        $shift = HrmsShift::findOrFail($id);

        $validated = $request->validate([
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['exists:employees,id'],
        ]);

        $selectedIds = $validated['employee_ids'] ?? [];

        // Detach employees previously on this shift
        \App\Models\Employee::where('shift_id', $shift->id)->update(['shift_id' => null]);

        // Attach selected employees
        if (!empty($selectedIds)) {
            \App\Models\Employee::whereIn('id', $selectedIds)->update(['shift_id' => $shift->id]);
        }

        $count = count($selectedIds);
        return back()->with('success', "Assigned {$count} employees to shift [{$shift->name}].");
    }

    /**
     * Delete or deactivate shift timing.
     */
    public function destroyShift(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to delete shifts.'
        );

        $shift = HrmsShift::withCount('attendances')->findOrFail($id);

        if ($shift->attendances_count > 0) {
            $shift->update(['is_active' => false]);
            return back()->with('success', "Shift [{$shift->name}] has historical attendance records. It has been deactivated instead of deleted.");
        }

        $shiftName = $shift->name;
        $shift->delete();

        return back()->with('success', "Shift [{$shiftName}] was permanently removed.");
    }

    /**
     * Store new geofence perimeter.
     */
    public function storeGeofence(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to configure geofences.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $geofence = HrmsGeofence::create($validated);

        return back()->with('success', "Geofence [{$geofence->name}] with {$geofence->radius_meters}m radius established.");
    }

    /**
     * Update geofence perimeter.
     */
    public function updateGeofence(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to configure geofences.'
        );

        $geofence = HrmsGeofence::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $geofence->update($validated);

        return back()->with('success', 'Updated successfully.');
    }

    /**
     * Delete geofence perimeter.
     */
    public function destroyGeofence(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.shifts.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to configure geofences.'
        );

        $geofence = HrmsGeofence::findOrFail($id);
        $name = $geofence->name;
        $geofence->delete();

        return back()->with('success', "Geofence perimeter [{$name}] removed.");
    }
}
