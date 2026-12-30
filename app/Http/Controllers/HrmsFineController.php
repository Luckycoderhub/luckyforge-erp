<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HrmsFine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HrmsFineController extends Controller
{
    /**
     * Disciplinary Fines & Deductions Register.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.fines.manage') || auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to access disciplinary fines register.'
        );

        $selectedYear = $request->filled('year') ? (int) $request->year : (int) date('Y');
        $selectedMonth = $request->filled('month') ? (int) $request->month : (int) date('n');

        $query = HrmsFine::with(['employee.department', 'employee.designation', 'issuedBy'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('year')) {
            $query->where('deduct_year', $selectedYear);
        }

        $fines = $query->paginate(20)->withQueryString();
        $allFines = HrmsFine::all();

        $stats = [
            'total_amount' => (float) $allFines->sum('amount'),
            'pending_amount' => (float) $allFines->where('status', 'pending')->sum('amount'),
            'applied_amount' => (float) $allFines->where('status', 'applied')->sum('amount'),
            'waived_count' => $allFines->where('status', 'waived')->count(),
            'total_count' => $allFines->count(),
        ];

        $allEmployees = Employee::active()->orderBy('first_name')->get();

        return view('hrms.fines.index', compact('fines', 'stats', 'allEmployees', 'selectedYear', 'selectedMonth'));
    }

    /**
     * Issue a disciplinary fine.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.fines.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to issue disciplinary fines.'
        );

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'reason_title' => ['required', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
            'incident_date' => ['required', 'date'],
            'deduct_year' => ['required', 'integer', 'min:2020', 'max:2030'],
            'deduct_month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $validated['issued_by_id'] = auth()->id();
        $validated['status'] = 'pending';

        $fine = HrmsFine::create($validated);

        return back()->with('success', "Disciplinary fine [{$fine->fine_number}] of ₹" . number_format($fine->amount, 2) . " registered against {$fine->employee->full_name}.");
    }

    /**
     * Waive a fine penalty.
     */
    public function waive(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.fines.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to waive fines.'
        );

        $fine = HrmsFine::findOrFail($id);
        $fine->update(['status' => 'waived']);

        return back()->with('success', "Fine [{$fine->fine_number}] waived successfully.");
    }
}
