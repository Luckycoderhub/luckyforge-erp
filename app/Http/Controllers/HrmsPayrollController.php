<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\HrmsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HrmsPayrollController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Monthly Statutory Payroll Register and Overview.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to access payroll system.'
        );

        $selectedMonth = $request->filled('month') ? $request->month : date('Y-m');

        $query = Payroll::with(['employee.department', 'employee.designation', 'generatedBy'])
            ->where('month', $selectedMonth);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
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

        $payrolls = $query->latest()->paginate(20)->withQueryString();
        $allMonthPayrolls = Payroll::where('month', $selectedMonth)->get();

        $stats = [
            'count' => $allMonthPayrolls->count(),
            'total_headcount' => $allMonthPayrolls->count(),
            'total_gross' => (float) $allMonthPayrolls->sum('gross_earnings'),
            'total_deductions' => (float) $allMonthPayrolls->sum('total_deductions'),
            'total_net' => (float) $allMonthPayrolls->sum('net_salary'),
            'approved_count' => $allMonthPayrolls->where('status', 'approved')->count(),
            'paid_count' => $allMonthPayrolls->where('status', 'paid')->count(),
            'draft_count' => $allMonthPayrolls->where('status', 'draft')->count(),
        ];

        $allEmployees = Employee::active()->with(['department', 'designation'])->orderBy('first_name')->get();

        return view('hrms.payroll.index', compact('payrolls', 'selectedMonth', 'stats', 'allEmployees'));
    }

    /**
     * Generate or recalculate monthly payroll.
     */
    public function generate(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to execute payroll calculations.'
        );

        $validated = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $employeeId = !empty($validated['employee_id']) ? (int) $validated['employee_id'] : null;
        $result = $this->hrmsService->generateMonthlyPayroll($validated['month'], $employeeId, auth()->user());

        $count = $result['total_generated'];
        $monthName = Carbon::createFromFormat('!Y-m', $validated['month'])->format('F Y');

        return back()->with('success', "Payroll calculation completed: {$count} salary slips generated for {$monthName}.");
    }

    /**
     * Update payroll status (Draft -> Approved -> Paid).
     */
    public function updateStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to modify payroll disbursement status.'
        );

        $payroll = Payroll::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,approved,paid'],
            'payment_method' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updateData = ['status' => $validated['status']];
        if ($validated['status'] === 'paid' && !$payroll->payment_date) {
            $updateData['payment_date'] = now();
        }
        if (!empty($validated['payment_method'])) {
            $updateData['payment_method'] = $validated['payment_method'];
        }
        if (isset($validated['notes'])) {
            $updateData['notes'] = $validated['notes'];
        }

        $payroll->update($updateData);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Payroll {$payroll->payroll_code} transitioned to {$payroll->statusLabel()}.",
                'payroll' => $payroll->fresh(),
            ]);
        }

        return back()->with('success', "Salary slip [{$payroll->payroll_code}] status updated to {$payroll->statusLabel()}.");
    }

    /**
     * Bulk approve drafted payroll slips.
     */
    public function bulkApprove(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->can('hrms.payroll.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to approve payroll.'
        );

        $validated = $request->validate([
            'payroll_ids' => ['required', 'array'],
            'payroll_ids.*' => ['integer', 'exists:payrolls,id'],
        ]);

        $count = $this->hrmsService->bulkApprovePayrolls($validated['payroll_ids'], auth()->user());

        return back()->with('success', "Bulk Approval: {$count} salary slips transitioned to Approved.");
    }

    /**
     * Bulk pay / disburse salary slips with multi-mode disbursement.
     */
    public function bulkPay(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('hrms.employees.manage') || auth()->user()->can('hrms.payroll.manage') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to disburse payroll.'
        );

        $validated = $request->validate([
            'payroll_ids' => ['required', 'array'],
            'payroll_ids.*' => ['integer', 'exists:payrolls,id'],
            'disbursement_mode' => ['required', 'in:bank_transfer,cash,cheque,upi'],
            'payment_date' => ['nullable', 'date'],
        ]);

        $count = $this->hrmsService->bulkDisbursePayrolls(
            $validated['payroll_ids'],
            $validated['disbursement_mode'],
            $validated['payment_date'] ?? now()->toDateString(),
            auth()->user()
        );

        $modeLabel = strtoupper(str_replace('_', ' ', $validated['disbursement_mode']));
        return back()->with('success', "Disbursement Complete: {$count} salary slips settled via {$modeLabel}.");
    }

    /**
     * Display the web breakdown of a specific payslip.
     */
    public function show(int $id): View
    {
        $payroll = Payroll::with([
            'employee.department',
            'employee.designation',
            'employee.user',
            'generatedBy',
        ])->findOrFail($id);

        $user = auth()->user();
        $isOwner = $user->employee && $user->employee->id === $payroll->employee_id;
        abort_unless(
            $isOwner || $user->can('hrms.view') || $user->can('hrms.payroll.manage') || $user->isAdmin(),
            403,
            'Unauthorized to access this payslip breakdown.'
        );

        $company = CompanySetting::first() ?? CompanySetting::getSettings();

        return view('hrms.payroll.show', compact('payroll', 'company'));
    }

    /**
     * Download or stream pixel-perfect A4 printable Payslip PDF.
     */
    public function downloadPayslip(Request $request, int $id): Response
    {
        $payroll = Payroll::with([
            'employee.department',
            'employee.designation',
            'employee.user',
            'generatedBy',
        ])->findOrFail($id);

        $user = auth()->user();
        $isOwner = $user->employee && $user->employee->id === $payroll->employee_id;
        abort_unless(
            $isOwner || $user->can('hrms.view') || $user->isAdmin(),
            403,
            'Unauthorized to access this payslip document.'
        );

        $company = CompanySetting::first() ?? CompanySetting::getSettings();
        $fileName = "Payslip-{$payroll->payroll_code}-{$payroll->month}.pdf";

        $pdf = Pdf::loadView('documents.payslip', compact('payroll', 'company'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }
}
