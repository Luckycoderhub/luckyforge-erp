<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\ExpenseClaim;
use App\Models\ServiceTicket;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseClaimController extends Controller
{
    public function __construct(
        protected ExpenseService $expenseService
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeExpensePermission('expenses.view', 'Unauthorized access to Expense Claims Ledger.');

        $query = ExpenseClaim::with(['employee', 'approver', 'items.category']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('claim_number', 'like', "%{$s}%")
                  ->orWhere('title', 'like', "%{$s}%")
                  ->orWhere('payment_reference', 'like', "%{$s}%")
                  ->orWhereHas('employee', function ($eq) use ($s) {
                      $eq->where('first_name', 'like', "%{$s}%")
                         ->orWhere('last_name', 'like', "%{$s}%")
                         ->orWhere('employee_code', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $claims = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'pending_count' => ExpenseClaim::where('status', 'submitted')->count(),
            'pending_amount' => (float) ExpenseClaim::where('status', 'submitted')->sum('total_amount'),
            'approved_count' => ExpenseClaim::where('status', 'approved')->count(),
            'approved_amount' => (float) ExpenseClaim::where('status', 'approved')->sum('approved_amount'),
            'reimbursed_count' => ExpenseClaim::where('status', 'reimbursed')->count(),
            'reimbursed_amount' => (float) ExpenseClaim::where('status', 'reimbursed')->sum('approved_amount'),
        ];

        $employees = Employee::active()->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code']);
        $categories = ExpenseCategory::orderBy('name')->get();

        return view('finance.expenses.index', compact('claims', 'stats', 'employees', 'categories'));
    }

    public function create(): View
    {
        $this->authorizeExpensePermission('expenses.create', 'Unauthorized to lodge expense claims.');

        // Seed default categories if none exist
        if (ExpenseCategory::count() === 0) {
            ExpenseCategory::seedDefaults();
        }

        $employees = Employee::active()->orderBy('first_name')->get();
        $categories = ExpenseCategory::active()->orderBy('name')->get();
        $serviceTickets = ServiceTicket::latest('id')->take(30)->get(['id', 'ticket_number', 'machine_name', 'site_location']);

        // Default employee to current logged-in user if linked
        $currentEmployee = Employee::where('user_id', auth()->id())->first();

        return view('finance.expenses.create', compact('employees', 'categories', 'serviceTickets', 'currentEmployee'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.create', 'Unauthorized to lodge expense claims.');

        $isCompanyDirect = $request->boolean('is_company_direct');

        $validated = $request->validate([
            'is_company_direct' => 'nullable|boolean',
            'employee_id' => $isCompanyDirect ? 'nullable|exists:employees,id' : 'required|exists:employees,id',
            'payee_vendor_name' => $isCompanyDirect ? 'required|string|max:128' : 'nullable|string|max:128',
            'payment_method' => 'nullable|string|max:64',
            'disbursement_mode' => 'nullable|in:direct_bank,payroll,petty_cash',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'claim_date' => 'required|date',
            'service_ticket_id' => 'nullable|exists:service_tickets,id',
            'items' => 'required|array|min:1',
            'items.*.expense_category_id' => 'required|exists:expense_categories,id',
            'items.*.expense_date' => 'required|date',
            'items.*.description' => 'required|string|max:255',
            'items.*.merchant_name' => 'nullable|string|max:128',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'items.*.notes' => 'nullable|string',
        ]);

        $claim = $this->expenseService->lodgeClaim(
            claimData: [
                'employee_id' => $isCompanyDirect ? null : ($validated['employee_id'] ?? null),
                'is_company_direct' => $isCompanyDirect,
                'payee_vendor_name' => $isCompanyDirect ? ($validated['payee_vendor_name'] ?? null) : null,
                'payment_method' => $validated['payment_method'] ?? 'bank_transfer',
                'disbursement_mode' => $validated['disbursement_mode'] ?? 'direct_bank',
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'claim_date' => $validated['claim_date'],
                'service_ticket_id' => $validated['service_ticket_id'] ?? null,
                'status' => 'submitted',
            ],
            items: $request->file('items') ? array_replace_recursive($validated['items'], $request->file('items')) : $validated['items'],
            creator: auth()->user()
        );

        return redirect()->route('finance.expenses.show', $claim->id)
            ->with('success', "Expense claim #{$claim->claim_number} lodged successfully for review.");
    }

    public function show(ExpenseClaim $claim): View
    {
        $this->authorizeExpensePermission('expenses.view', 'Unauthorized to view this expense claim.');

        $claim->load(['employee.department', 'approver', 'serviceTicket', 'items.category', 'creator']);

        return view('finance.expenses.show', compact('claim'));
    }

    public function edit(ExpenseClaim $claim): View|RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.create', 'Unauthorized to edit expense claims.');

        if (!$claim->canBeEdited() && !auth()->user()->isAdmin()) {
            return redirect()->route('finance.expenses.show', $claim->id)
                ->with('error', "Expense claim #{$claim->claim_number} cannot be modified in '{$claim->status}' status.");
        }

        $claim->load(['employee', 'serviceTicket', 'items.category']);
        $employees = Employee::active()->orderBy('first_name')->get();
        $categories = ExpenseCategory::active()->orderBy('name')->get();
        $serviceTickets = ServiceTicket::latest('id')->take(30)->get(['id', 'ticket_number', 'machine_name', 'site_location']);

        return view('finance.expenses.edit', compact('claim', 'employees', 'categories', 'serviceTickets'));
    }

    public function update(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.create', 'Unauthorized to edit expense claims.');

        if (!$claim->canBeEdited() && !auth()->user()->isAdmin()) {
            return redirect()->route('finance.expenses.show', $claim->id)
                ->with('error', "Expense claim #{$claim->claim_number} cannot be modified in '{$claim->status}' status.");
        }

        $isCompanyDirect = $request->boolean('is_company_direct');

        $validated = $request->validate([
            'is_company_direct' => 'nullable|boolean',
            'employee_id' => $isCompanyDirect ? 'nullable|exists:employees,id' : 'required|exists:employees,id',
            'payee_vendor_name' => $isCompanyDirect ? 'required|string|max:128' : 'nullable|string|max:128',
            'payment_method' => 'nullable|string|max:64',
            'disbursement_mode' => 'nullable|in:direct_bank,payroll,petty_cash',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'claim_date' => 'required|date',
            'service_ticket_id' => 'nullable|exists:service_tickets,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.expense_category_id' => 'required|exists:expense_categories,id',
            'items.*.expense_date' => 'required|date',
            'items.*.description' => 'required|string|max:255',
            'items.*.merchant_name' => 'nullable|string|max:128',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'items.*.notes' => 'nullable|string',
        ]);

        $this->expenseService->updateClaim(
            claim: $claim,
            claimData: [
                'employee_id' => $isCompanyDirect ? null : ($validated['employee_id'] ?? null),
                'is_company_direct' => $isCompanyDirect,
                'payee_vendor_name' => $isCompanyDirect ? ($validated['payee_vendor_name'] ?? null) : null,
                'payment_method' => $validated['payment_method'] ?? 'bank_transfer',
                'disbursement_mode' => $validated['disbursement_mode'] ?? 'direct_bank',
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'claim_date' => $validated['claim_date'],
                'service_ticket_id' => $validated['service_ticket_id'] ?? null,
            ],
            items: $request->file('items') ? array_replace_recursive($validated['items'], $request->file('items')) : $validated['items']
        );

        return redirect()->route('finance.expenses.show', $claim->id)
            ->with('success', "Expense claim #{$claim->claim_number} updated successfully.");
    }

    public function destroy(ExpenseClaim $claim): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.create', 'Unauthorized to delete expense claims.');

        if (!$claim->canBeDeleted() && !auth()->user()->isAdmin()) {
            return redirect()->route('finance.expenses.show', $claim->id)
                ->with('error', "Expense claim #{$claim->claim_number} cannot be deleted in '{$claim->status}' status.");
        }

        $claimNumber = $claim->claim_number;
        $this->expenseService->deleteClaim($claim);

        return redirect()->route('finance.expenses.index')
            ->with('success', "Expense claim #{$claimNumber} deleted successfully.");
    }

    public function approve(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.approve', 'Unauthorized to approve claims.');

        $validated = $request->validate([
            'approved_amount' => 'nullable|numeric|min:0|max:' . (float) $claim->total_amount,
        ]);

        $this->expenseService->approveClaim($claim, auth()->user(), isset($validated['approved_amount']) ? (float) $validated['approved_amount'] : null);

        return back()->with('success', "Expense claim #{$claim->claim_number} approved successfully.");
    }

    public function reject(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.approve', 'Unauthorized to reject claims.');

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $this->expenseService->rejectClaim($claim, auth()->user(), $validated['rejection_reason']);

        return back()->with('success', "Expense claim #{$claim->claim_number} marked as rejected.");
    }

    public function disburse(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        $this->authorizeExpensePermission('expenses.reimburse', 'Unauthorized to record disbursement.');

        $validated = $request->validate([
            'payment_reference' => 'required|string|max:128',
            'reimbursement_notes' => 'nullable|string',
        ]);

        $this->expenseService->disburseReimbursement($claim, $validated['payment_reference']);

        return back()->with('success', "Expense claim #{$claim->claim_number} disbursed and marked reimbursed.");
    }

    public function reimburse(Request $request, ExpenseClaim $claim): RedirectResponse
    {
        return $this->disburse($request, $claim);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'code' => ['nullable', 'string', 'max:32', 'unique:expense_categories,code'],
            'description' => ['nullable', 'string'],
            'max_limit' => ['nullable', 'numeric', 'min:0'],
            'requires_receipt' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = !empty($validated['code']) 
            ? strtoupper(trim($validated['code'])) 
            : 'EXP-' . strtoupper(\Illuminate\Support\Str::slug($validated['name'], '_'));

        $baseCode = $code;
        $counter = 1;
        while (ExpenseCategory::where('code', $code)->exists()) {
            $code = "{$baseCode}_{$counter}";
            $counter++;
        }

        ExpenseCategory::create([
            'name' => $validated['name'],
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'max_limit' => !empty($validated['max_limit']) ? (float) $validated['max_limit'] : null,
            'requires_receipt' => $request->boolean('requires_receipt', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Expense category [{$validated['name']}] created successfully.");
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $category = ExpenseCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'code' => ['required', 'string', 'max:32', 'unique:expense_categories,code,' . $id],
            'description' => ['nullable', 'string'],
            'max_limit' => ['nullable', 'numeric', 'min:0'],
            'requires_receipt' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'description' => $validated['description'] ?? null,
            'max_limit' => !empty($validated['max_limit']) ? (float) $validated['max_limit'] : null,
            'requires_receipt' => $request->boolean('requires_receipt'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Expense category [{$category->name}] updated successfully.");
    }

    public function toggleCategory(int $id): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $category = ExpenseCategory::findOrFail($id);
        $category->update(['is_active' => !$category->is_active]);

        $statusStr = $category->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Expense category [{$category->name}] {$statusStr} successfully.");
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        $this->authorizeCategoryManagement();

        $category = ExpenseCategory::findOrFail($id);

        if ($category->items()->exists()) {
            return back()->with('error', "Cannot delete expense category '{$category->name}' because expense lines are linked to it. Please deactivate it instead.");
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Expense category [{$name}] deleted successfully.");
    }

    public function exportPayoutBatch(Request $request)
    {
        $this->authorizeExpensePermission('expenses.reimburse', 'Unauthorized to export bank payout batches.');

        $query = ExpenseClaim::with(['employee', 'approver', 'items.category'])
            ->where('status', 'approved');

        if ($request->filled('disbursement_mode') && $request->disbursement_mode !== 'all') {
            $query->where('disbursement_mode', $request->disbursement_mode);
        }

        $claims = $query->latest('id')->get();

        $filename = "bank_payout_batch_" . date('Ymd_His') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($claims) {
            $handle = fopen('php://output', 'w');
            
            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Header Row
            fputcsv($handle, [
                'Batch Reference',
                'Payment Date',
                'Claim Number',
                'Beneficiary Type',
                'Beneficiary Name',
                'Bank Name',
                'Account Number',
                'IFSC Code',
                'Amount (INR)',
                'Disbursement Mode',
                'Approved By',
                'Approved Date',
                'Purpose / Description',
            ]);

            $batchRef = 'PAYOUT-' . date('Ymd');
            $payDate = date('Y-m-d');

            foreach ($claims as $claim) {
                $isDirect = (bool) $claim->is_company_direct;
                $beneficiaryType = $isDirect ? 'Vendor / Company Direct' : 'Employee Reimbursement';
                $beneficiaryName = $isDirect 
                    ? ($claim->payee_vendor_name ?: 'Direct Vendor') 
                    : ($claim->employee ? ($claim->employee->first_name . ' ' . $claim->employee->last_name) : 'Staff Member');
                
                $bankName = $claim->employee?->bank_name ?? 'N/A';
                $accountNo = $claim->employee?->bank_account_number ?? 'N/A';
                $ifsc = $claim->employee?->bank_ifsc_code ?? 'N/A';
                $approvedBy = $claim->approver?->name ?? 'Finance Approver';
                $approvedAt = $claim->approved_at ? $claim->approved_at->format('Y-m-d H:i') : '';

                fputcsv($handle, [
                    $batchRef,
                    $payDate,
                    $claim->claim_number,
                    $beneficiaryType,
                    $beneficiaryName,
                    $bankName,
                    $accountNo,
                    $ifsc,
                    number_format((float) ($claim->approved_amount > 0 ? $claim->approved_amount : $claim->total_amount), 2, '.', ''),
                    strtoupper($claim->disbursement_mode ?: 'DIRECT_BANK'),
                    $approvedBy,
                    $approvedAt,
                    $claim->title . ($claim->description ? ' - ' . $claim->description : ''),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function authorizeExpensePermission(string $permission, string $message): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $user->can($permission)), 403, $message);
    }

    private function authorizeCategoryManagement(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->isAdmin() || $user->can('expenses.categories.manage') || $user->can('expenses.approve')),
            403,
            'Unauthorized to manage expense categories.'
        );
    }
}
