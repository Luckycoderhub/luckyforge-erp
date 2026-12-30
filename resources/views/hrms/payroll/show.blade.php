<x-layouts.app title="Payslip Breakdown: {{ $payroll->payroll_code }} ({{ $payroll->month_label }})" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Statutory Payroll' => route('hrms.payroll.index'), $payroll->payroll_code => '']">
    <div class="space-y-6">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Hero Header Card --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xl border border-indigo-500/30 shrink-0">
                    💳
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                            {{ $payroll->payroll_code }}
                        </h1>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $payroll->statusBadgeClass() }}">
                            {{ $payroll->statusLabel() }}
                        </span>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                            {{ $payroll->month_label }}
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-1 flex flex-wrap items-center gap-2">
                        <span>Staff: <strong class="text-slate-900 dark:text-slate-100">{{ $payroll->employee->full_name }}</strong> ({{ $payroll->employee->employee_code }})</span>
                        <span>•</span>
                        <span>Disbursement: <strong class="uppercase text-slate-800 dark:text-slate-200">{{ str_replace('_', ' ', $payroll->disbursement_mode ?: $payroll->payment_method) }}</strong></span>
                        @if($payroll->payment_date)
                            <span>•</span>
                            <span>Settled: <strong class="font-mono text-emerald-600 dark:text-emerald-400">{{ $payroll->payment_date->format('d-M-Y') }}</strong></span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                {{-- Status transition actions --}}
                @can('hrms.employees.manage')
                    @if($payroll->status === 'draft')
                        <form method="POST" action="{{ route('hrms.payroll.update-status', $payroll->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition-colors cursor-pointer shadow-xs inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Approve Slip</span>
                            </button>
                        </form>
                    @elseif($payroll->status === 'approved')
                        <button type="button" onclick="document.getElementById('modal-disburse').classList.remove('hidden')" class="px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors cursor-pointer shadow-xs inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Disburse &amp; Mark Paid</span>
                        </button>
                    @endif
                @endcan

                <a href="{{ route('hrms.payroll.payslip', ['id' => $payroll->id, 'download' => 1]) }}"
                   class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs transition-colors inline-flex items-center gap-1.5 shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Download PDF Payslip</span>
                </a>

                <a href="{{ route('hrms.payroll.payslip', $payroll->id) }}" target="_blank"
                   class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Print Stream</span>
                </a>

                <a href="{{ route('hrms.payroll.index') }}" class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    &larr; Ledger
                </a>
            </div>
        </div>

        {{-- Bento Summary Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border border-emerald-500/20 bg-emerald-500/5 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Net Take-Home Pay</div>
                <div class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">
                    ₹{{ number_format($payroll->net_salary, 2) }}
                </div>
                <div class="text-[11px] theme-muted mt-1 truncate" title="{{ $payroll->netSalaryWords() }}">
                    {{ $payroll->netSalaryWords() }}
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Gross Monthly Earnings</div>
                <div class="mt-1 text-2xl font-black text-slate-900 dark:text-slate-100 font-mono">
                    ₹{{ number_format($payroll->gross_earnings, 2) }}
                </div>
                <div class="text-[11px] theme-muted mt-1">
                    Basic + HRA + Allowances
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border border-rose-500/20 bg-rose-500/5 shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Total Deductions</div>
                <div class="mt-1 text-2xl font-black text-rose-600 dark:text-rose-400 font-mono">
                    -₹{{ number_format($payroll->total_deductions, 2) }}
                </div>
                <div class="text-[11px] theme-muted mt-1">
                    PF, ESIC, PT, TDS @if($payroll->loss_of_pay_amount > 0)+ LOP @endif @if($payroll->fines_deduction > 0)+ Fines @endif
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Attendance Telemetry</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ $payroll->attendance_days }}</span>
                    <span class="text-xs theme-muted font-medium">days present</span>
                </div>
                <div class="text-[11px] theme-muted mt-1 flex items-center justify-between">
                    <span>Logged: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ number_format($payroll->total_hours_worked, 1) }}h</strong></span>
                    <span>LOP: <strong class="font-mono {{ $payroll->loss_of_pay_days > 0 ? 'text-rose-500' : 'text-slate-500' }}">{{ $payroll->loss_of_pay_days }}d</strong></span>
                </div>
            </div>
        </div>

        {{-- Detailed Two-Column Breakdown --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left Column: Staff & Banking Particulars --}}
            <div class="space-y-6">
                {{-- Employee Profile Card --}}
                <div class="theme-card rounded-2xl border shadow-sm p-5 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-500/30 shrink-0">
                            {{ strtoupper(substr($payroll->employee->first_name, 0, 1) . substr($payroll->employee->last_name, 0, 1)) }}
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                <a href="{{ route('hrms.employees.show', $payroll->employee_id) }}" class="hover:text-indigo-600 transition-colors">
                                    {{ $payroll->employee->full_name }}
                                </a>
                            </h2>
                            <p class="text-xs theme-muted">{{ $payroll->employee->designation->name ?? 'Staff Specialist' }}</p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs divide-y divide-inherit border-t border-inherit pt-3">
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Employee Code:</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $payroll->employee->employee_code }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Department:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $payroll->employee->department->name ?? 'General' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Joining Date:</span>
                            <span class="font-mono text-slate-800 dark:text-slate-200">
                                {{ $payroll->employee->date_of_joining ? $payroll->employee->date_of_joining->format('d-M-Y') : '—' }}
                            </span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Employment Type:</span>
                            <span class="capitalize text-slate-800 dark:text-slate-200">
                                {{ str_replace('_', ' ', $payroll->employee->employment_type->value ?? 'Full Time') }}
                            </span>
                        </div>
                        @if($payroll->employee->user)
                            <div class="flex justify-between py-1.5">
                                <span class="theme-muted">System Login:</span>
                                <span class="text-indigo-600 dark:text-indigo-400 font-medium">{{ $payroll->employee->user->email }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Bank & Statutory Identifiers Card --}}
                <div class="theme-card rounded-2xl border shadow-sm p-5 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                        <span>🏦</span>
                        <span>Bank &amp; Statutory Accounts</span>
                    </h2>

                    <div class="space-y-2 text-xs divide-y divide-inherit">
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Bank Name:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $payroll->employee->bank_name ?? 'Corporate Account' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Account Number:</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $payroll->employee->bank_account_number ?? 'Direct Electronic Deposit' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">IFSC Code:</span>
                            <span class="font-mono text-slate-800 dark:text-slate-200">{{ $payroll->employee->bank_ifsc_code ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">Income Tax PAN:</span>
                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $payroll->employee->pan_number ?? 'NOT RECORDED' }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="theme-muted">UAN / Aadhaar:</span>
                            <span class="font-mono text-slate-800 dark:text-slate-200">{{ $payroll->employee->aadhaar_number ?? '—' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Audit & Sign-off Notes --}}
                <div class="theme-card rounded-2xl border shadow-sm p-5 space-y-2 text-xs">
                    <div class="font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                        <span>📑</span> System Verification &amp; Audit Trail
                    </div>
                    <p class="text-[11px] theme-muted leading-relaxed">
                        This electronic salary slip was computed by the LuckyForge ERP Statutory Payroll Engine. Calculated based on 20 monthly reference working days, GPS geofenced attendance hours, and statutory tax slabs.
                    </p>
                    <div class="pt-2 border-t border-inherit space-y-1 text-[11px]">
                        <div class="flex justify-between">
                            <span class="theme-muted">Generated By:</span>
                            <span class="font-semibold">{{ $payroll->generatedBy->name ?? 'System Automated' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="theme-muted">Generated On:</span>
                            <span class="font-mono">{{ $payroll->created_at->format('d-M-Y H:i') }}</span>
                        </div>
                        @if($payroll->notes)
                            <div class="pt-2 text-slate-600 dark:text-slate-300 italic">
                                Note: "{{ $payroll->notes }}"
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Column: Two-Column Ledger (Earnings vs Deductions) --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
                    <div class="p-4 border-b flex items-center justify-between bg-black/5 dark:bg-white/5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">📊</span>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Itemized Compensation &amp; Deductions Ledger</h2>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-500 font-mono font-bold">
                            Period: {{ $payroll->month_label }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-inherit">
                        {{-- Earnings Column --}}
                        <div class="p-5 space-y-3">
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                    <span>➕</span> Earnings Components
                                </h3>
                                <span class="text-[10px] uppercase font-bold theme-muted">Amount (₹)</span>
                            </div>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Basic Salary</div>
                                        <div class="text-[10px] theme-muted">Statutory retirement base</div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                        ₹{{ number_format($payroll->basic_salary, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">House Rent Allowance (HRA)</div>
                                        <div class="text-[10px] theme-muted">Housing accommodation benefit</div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                        ₹{{ number_format($payroll->hra, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Conveyance Allowance</div>
                                        <div class="text-[10px] theme-muted">Commute travel reimbursement</div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                        ₹{{ number_format($payroll->conveyance_allowance, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Special Allowance</div>
                                        <div class="text-[10px] theme-muted">Performance &amp; balancing component</div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                        ₹{{ number_format($payroll->special_allowance, 2) }}
                                    </span>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-inherit flex items-center justify-between">
                                <span class="font-bold text-xs uppercase tracking-wider text-slate-900 dark:text-slate-100">Total Gross Earnings</span>
                                <span class="font-mono font-black text-emerald-600 dark:text-emerald-400 text-sm">
                                    ₹{{ number_format($payroll->gross_earnings, 2) }}
                                </span>
                            </div>
                        </div>

                        {{-- Deductions Column --}}
                        <div class="p-5 space-y-3 bg-rose-500/[0.02]">
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400 flex items-center gap-1.5">
                                    <span>➖</span> Statutory Deductions
                                </h3>
                                <span class="text-[10px] uppercase font-bold theme-muted">Amount (₹)</span>
                            </div>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Provident Fund (PF - 12%)</div>
                                        <div class="text-[10px] theme-muted">Employee EPF contribution</div>
                                    </div>
                                    <span class="font-mono font-bold text-rose-600 dark:text-rose-400">
                                        -₹{{ number_format($payroll->provident_fund, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">ESIC Contribution (0.75%)</div>
                                        <div class="text-[10px] theme-muted">State insurance coverage</div>
                                    </div>
                                    <span class="font-mono font-bold text-rose-600 dark:text-rose-400">
                                        -₹{{ number_format($payroll->esic, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Professional Tax (PT)</div>
                                        <div class="text-[10px] theme-muted">State statutory slab</div>
                                    </div>
                                    <span class="font-mono font-bold text-rose-600 dark:text-rose-400">
                                        -₹{{ number_format($payroll->professional_tax, 2) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">Income Tax TDS</div>
                                        <div class="text-[10px] theme-muted">Monthly salary withholding</div>
                                    </div>
                                    <span class="font-mono font-bold text-rose-600 dark:text-rose-400">
                                        -₹{{ number_format($payroll->income_tax_tds, 2) }}
                                    </span>
                                </div>

                                @if($payroll->loss_of_pay_amount > 0)
                                    <div class="flex items-center justify-between p-2 rounded bg-amber-500/10 border border-amber-500/20">
                                        <div>
                                            <div class="font-bold text-amber-700 dark:text-amber-400">Loss of Pay ({{ $payroll->loss_of_pay_days }} Days LOP)</div>
                                            <div class="text-[10px] theme-muted">Unapproved absence / zero attendance deduction</div>
                                        </div>
                                        <span class="font-mono font-bold text-amber-700 dark:text-amber-400">
                                            -₹{{ number_format($payroll->loss_of_pay_amount, 2) }}
                                        </span>
                                    </div>
                                @endif

                                @if($payroll->fines_deduction > 0)
                                    <div class="flex items-center justify-between p-2 rounded bg-rose-500/10 border border-rose-500/20">
                                        <div>
                                            <div class="font-bold text-rose-700 dark:text-rose-400">Disciplinary Penalties / Fines</div>
                                            <div class="text-[10px] theme-muted">Workplace policy infractions withheld</div>
                                        </div>
                                        <span class="font-mono font-bold text-rose-700 dark:text-rose-400">
                                            -₹{{ number_format($payroll->fines_deduction, 2) }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-4 border-t border-inherit flex items-center justify-between">
                                <span class="font-bold text-xs uppercase tracking-wider text-rose-600 dark:text-rose-400">Total Deductions</span>
                                <span class="font-mono font-black text-rose-600 dark:text-rose-400 text-sm">
                                    -₹{{ number_format($payroll->total_deductions, 2) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Take-Home Pay Hero Callout --}}
                    <div class="p-6 bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-emerald-500/10 border-t flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">
                                Net Disbursed Take-Home Pay
                            </div>
                            <div class="text-3xl font-black font-mono text-slate-900 dark:text-slate-100 mt-1">
                                ₹{{ number_format($payroll->net_salary, 2) }}
                            </div>
                            <div class="text-xs theme-muted font-medium mt-0.5">
                                {{ $payroll->netSalaryWords() }}
                            </div>
                        </div>

                        <div class="text-right">
                            <div class="text-xs theme-muted">Disbursement Channel:</div>
                            <div class="text-sm font-bold uppercase text-slate-800 dark:text-slate-200 mt-0.5 font-mono">
                                💳 {{ str_replace('_', ' ', $payroll->disbursement_mode ?: $payroll->payment_method) }}
                            </div>
                            <div class="text-[11px] theme-muted mt-0.5">
                                Status: <span class="font-bold text-emerald-600 dark:text-emerald-400 uppercase">{{ $payroll->status }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Disburse / Mark Paid --}}
    @can('hrms.employees.manage')
        <div id="modal-disburse" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card max-w-md w-full rounded-2xl border shadow-xl p-6 relative">
                <button type="button" onclick="document.getElementById('modal-disburse').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-2">
                    <span>💳</span> Disburse Salary Slip
                </h3>
                <p class="text-xs theme-muted mb-4">
                    Release net take-home pay of <strong class="font-mono text-emerald-600 font-bold">₹{{ number_format($payroll->net_salary, 2) }}</strong> to {{ $payroll->employee->full_name }}.
                </p>

                <form method="POST" action="{{ route('hrms.payroll.bulk-pay') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="payroll_ids[]" value="{{ $payroll->id }}">

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Disbursement Channel <span class="text-rose-500">*</span></label>
                        <select name="disbursement_mode" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-medium">
                            <option value="bank_transfer" selected>🏦 Direct NEFT / RTGS Bank Transfer</option>
                            <option value="upi">📱 UPI Remittance</option>
                            <option value="cheque">📜 Corporate Cheque</option>
                            <option value="cash">💵 Cash Counter Payout</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Payment Settlement Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-disburse').classList.add('hidden')" class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer shadow-xs">
                            Confirm Disbursement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.app>
