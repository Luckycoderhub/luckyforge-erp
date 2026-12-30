<x-layouts.app title="Statutory Payroll & Compensation Register" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Payroll' => '']">
    <div class="space-y-5" x-data="{
        selectedPayrolls: [],
        showBulkPayModal: false,
        toggleAll(event, ids) {
            if (event.target.checked) {
                this.selectedPayrolls = [...ids];
            } else {
                this.selectedPayrolls = [];
            }
        }
    }">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500/20 to-indigo-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xl border border-emerald-500/30 shrink-0">
                    💰
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Statutory Payroll &amp; Compensation Register</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30">
                            {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Statutory salary disbursement, attendance-prorated gross, PF, ESIC, Professional Tax, TDS withholding, fines deduction, and multi-mode disbursement.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('hrms.employees.manage')
                    <button type="button" onclick="document.getElementById('generate-payroll-modal').classList.remove('hidden')"
                            class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors cursor-pointer">
                        <span>⚡ Run Payroll Calculation</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Summary Metric Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Gross Compensation</div>
                <div class="mt-1 text-2xl font-black text-slate-900 dark:text-slate-100 font-mono">
                    ₹{{ number_format($stats['total_gross'], 0) }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Basic + HRA + Allowances</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Statutory & Fine Deductions</div>
                <div class="mt-1 text-2xl font-black text-rose-600 dark:text-rose-400 font-mono">
                    ₹{{ number_format($stats['total_deductions'], 0) }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">PF + ESIC + PT + TDS + Fines</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Net Payable</div>
                <div class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">
                    ₹{{ number_format($stats['total_net'], 0) }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Direct Net Bank & Cash Disbursable</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Disbursement Pipeline</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-black text-slate-900 dark:text-slate-100 font-mono">{{ $stats['count'] ?? $stats['total_headcount'] ?? 0 }}</span>
                    <span class="text-xs theme-muted font-medium">slips</span>
                </div>
                <div class="text-[11px] mt-0.5 flex items-center gap-2">
                    <span class="text-amber-500 font-bold">{{ $stats['draft_count'] }} Draft</span>
                    <span>•</span>
                    <span class="text-indigo-500 font-bold">{{ $stats['approved_count'] }} Approved</span>
                    <span>•</span>
                    <span class="text-emerald-500 font-bold">{{ $stats['paid_count'] }} Paid</span>
                </div>
            </div>
        </div>

        {{-- Bulk Actions Bar (Shown when rows selected) --}}
        <div x-show="selectedPayrolls.length > 0" class="p-3 bg-indigo-500/10 border border-indigo-500/30 rounded-xl flex items-center justify-between" style="display: none;">
            <div class="flex items-center gap-2 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]" x-text="selectedPayrolls.length"></span>
                <span>payroll slip(s) selected for bulk operations</span>
            </div>

            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('hrms.payroll.bulk-approve') }}" class="inline">
                    @csrf
                    <template x-for="id in selectedPayrolls" :key="id">
                        <input type="hidden" name="payroll_ids[]" :value="id">
                    </template>
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer flex items-center gap-1">
                        <span>✓ Bulk Approve</span>
                    </button>
                </form>

                <button type="button" @click="showBulkPayModal = true" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors cursor-pointer flex items-center gap-1">
                    <span>💳 Bulk Disburse & Pay</span>
                </button>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="theme-card p-4 rounded-2xl border">
            <form method="GET" action="{{ route('hrms.payroll.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold theme-muted mb-1">Payroll Cycle Month</label>
                    <input type="month" name="month" value="{{ $selectedMonth }}"
                           class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                </div>

                <div>
                    <label class="block text-xs font-semibold theme-muted mb-1">Disbursement Status</label>
                    <select name="status" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Pending Approval)</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved (Ready to Pay)</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid &amp; Disbursed</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold theme-muted mb-1">Search Employee / Slip</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, code, or slip #..."
                           class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                        Filter Ledger
                    </button>
                    @if(request()->anyFilled(['search', 'status']) || $selectedMonth !== date('Y-m'))
                        <a href="{{ route('hrms.payroll.index') }}" class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Payroll Ledger Register Table --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Disbursement Slips Register</h2>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-500/10 theme-muted font-mono font-semibold">
                        {{ $payrolls->total() }} records
                    </span>
                </div>
            </div>

            <div class="erp-table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-black/5 dark:bg-white/5 uppercase tracking-wider text-[10px] theme-muted border-b">
                        <tr>
                            <th class="px-3 py-3 w-8">
                                <input type="checkbox" @change="toggleAll($event, {{ json_encode($payrolls->pluck('id')) }})" class="rounded border-slate-300 text-indigo-600">
                            </th>
                            <th class="px-4 py-3">Payroll Code</th>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Department</th>
                            <th class="px-4 py-3">Attendance &amp; LOP</th>
                            <th class="px-4 py-3">Gross Earnings</th>
                            <th class="px-4 py-3">Deductions</th>
                            <th class="px-4 py-3">Net Salary</th>
                            <th class="px-4 py-3">Status &amp; Mode</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse($payrolls as $payroll)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="px-3 py-3">
                                    <input type="checkbox" :value="{{ $payroll->id }}" x-model="selectedPayrolls" class="rounded border-slate-300 text-indigo-600">
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('hrms.payroll.show', $payroll->id) }}"
                                       class="font-mono font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 hover:bg-indigo-500/20 px-2 py-0.5 rounded border border-indigo-500/20 transition-colors inline-block"
                                       title="View full web payslip breakdown">
                                        {{ $payroll->payroll_code }}
                                    </a>
                                    <div class="text-[10px] theme-muted mt-0.5 font-mono">{{ $payroll->month_label }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 font-bold flex items-center justify-center text-xs shrink-0 border border-indigo-500/30">
                                            {{ substr($payroll->employee->first_name, 0, 1) }}{{ substr($payroll->employee->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('hrms.employees.show', $payroll->employee_id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                {{ $payroll->employee->full_name }}
                                            </a>
                                            <div class="text-[10px] font-mono theme-muted">{{ $payroll->employee->employee_code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $payroll->employee->department->name ?? '—' }}</div>
                                    <div class="text-[10px] theme-muted">{{ $payroll->employee->designation->name ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $payroll->attendance_days }} days worked</div>
                                    <div class="text-[10px] theme-muted">{{ number_format($payroll->total_hours_worked, 1) }} hrs</div>
                                    @if($payroll->loss_of_pay_days > 0)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-500 border border-rose-500/20 text-[10px] font-bold">
                                                LOP: {{ $payroll->loss_of_pay_days }}d (-₹{{ number_format($payroll->loss_of_pay_amount, 2) }})
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($payroll->gross_earnings, 2) }}
                                </td>
                                <td class="px-4 py-3 font-mono">
                                    <div class="font-bold text-rose-600 dark:text-rose-400">
                                        -₹{{ number_format($payroll->total_deductions, 2) }}
                                    </div>
                                    @if($payroll->fines_deduction > 0)
                                        <div class="text-[10px] text-rose-500 font-semibold mt-0.5">
                                            Fine: -₹{{ number_format($payroll->fines_deduction, 2) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono font-black text-emerald-600 dark:text-emerald-400 text-sm">
                                    ₹{{ number_format($payroll->net_salary, 2) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $payroll->statusBadgeClass() }}">
                                        {{ $payroll->statusLabel() }}
                                    </span>
                                    @if($payroll->status === 'paid' && $payroll->disbursement_mode)
                                        <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400 mt-1 capitalize flex items-center gap-1">
                                            <span>💳 {{ str_replace('_', ' ', $payroll->disbursement_mode) }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @can('hrms.employees.manage')
                                            @if($payroll->status === 'draft')
                                                <form method="POST" action="{{ route('hrms.payroll.update-status', $payroll->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="px-2 py-1 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 font-semibold text-[11px] hover:bg-indigo-100 border border-indigo-200 dark:border-indigo-800 transition-colors cursor-pointer" title="Approve for disbursement">
                                                        Approve
                                                    </button>
                                                </form>
                                            @elseif($payroll->status === 'approved')
                                                <form method="POST" action="{{ route('hrms.payroll.update-status', $payroll->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="paid">
                                                    <button type="submit" class="px-2 py-1 rounded bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 font-semibold text-[11px] hover:bg-emerald-100 border border-emerald-200 dark:border-emerald-800 transition-colors cursor-pointer" title="Mark Disbursed / Paid">
                                                        Mark Paid
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan

                                        <a href="{{ route('hrms.payroll.show', $payroll->id) }}"
                                           class="theme-card border px-2 py-1 rounded text-[11px] font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors inline-flex items-center gap-1 cursor-pointer"
                                           title="View Payslip Breakdown">
                                            <span>👁️ View</span>
                                        </a>

                                        <a href="{{ route('hrms.payroll.payslip', ['id' => $payroll->id, 'download' => 1]) }}"
                                           class="theme-card border px-2.5 py-1 rounded text-[11px] font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors inline-flex items-center gap-1 cursor-pointer"
                                           title="Download PDF Payslip">
                                            <span>📄 PDF Slip</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-12 text-center">
                                    <div class="text-3xl mb-2">💰</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">No payroll records found for {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}.</div>
                                    <p class="text-xs theme-muted mt-1">Run monthly payroll calculation to generate salary slips for active staff.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($payrolls->hasPages())
                <div class="p-4 border-t">
                    {{ $payrolls->links() }}
                </div>
            @endif
        </div>

        {{-- Bulk Pay / Disburse Modal --}}
        <div x-show="showBulkPayModal"
             x-cloak
             id="modal-bulk-disburse"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="showBulkPayModal = false"
             @keydown.escape.window="showBulkPayModal = false"
             style="display: none;">
            <div class="theme-card max-w-md w-full rounded-2xl border shadow-xl p-6 relative" @click.stop>
                <button type="button" @click="showBulkPayModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-1">
                    <span>💳</span> Bulk Payroll Disbursement
                </h2>
                <p class="text-xs text-slate-500 mb-4" x-text="`Disbursing ${selectedPayrolls.length} approved salary slips.`"></p>

                <form method="POST" action="{{ route('hrms.payroll.bulk-pay') }}" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedPayrolls" :key="id">
                        <input type="hidden" name="payroll_ids[]" :value="id">
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Disbursement Mode *</label>
                        <select name="disbursement_mode" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="bank_transfer">Direct Bank Transfer (NEFT/RTGS/IMPS)</option>
                            <option value="upi">UPI / Instant Corporate Rail</option>
                            <option value="cheque">Company Cheque</option>
                            <option value="cash">Petty Cash Counter</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Disbursement Date</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="showBulkPayModal = false" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">Execute Disbursement</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Run Payroll Calculation Modal --}}
        @can('hrms.employees.manage')
            <div id="generate-payroll-modal"
                 class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center hidden"
                 onclick="if(event.target === this) this.classList.add('hidden')">
                <div class="theme-card max-w-md w-full rounded-2xl border shadow-xl p-6 relative" onclick="event.stopPropagation()">
                    <button type="button" onclick="document.getElementById('generate-payroll-modal').classList.add('hidden')"
                            class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>

                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-2">
                        <span>⚡</span> Run Statutory Payroll Calculation
                    </h2>
                    <p class="text-xs theme-muted mb-4 leading-relaxed">
                        Calculates attendance hours, loss of pay (LOP), designation default packages, statutory taxes (PF, ESIC, PT, TDS), and applies pending disciplinary fines.
                    </p>

                    <form method="POST" action="{{ route('hrms.payroll.generate') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold theme-muted mb-1">Target Payroll Month *</label>
                            <input type="month" name="month" value="{{ $selectedMonth }}" required
                                   class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>

                        <div class="p-3 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-[11px] text-indigo-700 dark:text-indigo-300">
                            <strong>Note:</strong> Zero-attendance employees will receive ₹0.00 gross pay with full LOP days recorded. Existing draft slips will be re-calculated.
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t">
                            <button type="button" onclick="document.getElementById('generate-payroll-modal').classList.add('hidden')"
                                    class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer">
                                Compute &amp; Generate Slips
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</x-layouts.app>
