<x-layouts.app title="Disciplinary Fines & Penalty Deductions" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Fines' => '']">
    <div class="space-y-6">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-rose-500/20 to-amber-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center font-bold text-xl border border-rose-500/30 shrink-0">
                    ⚠️
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        Disciplinary Fines & Payroll Deductions
                        <span class="text-xs px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-500 border border-rose-500/20 font-semibold">Auto-Payroll Deduction</span>
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Log compliance infractions and policy violations. Pending fines are automatically deducted from net monthly payroll slips.
                    </p>
                </div>
            </div>

            @can('hrms.fines.manage')
                <button type="button" onclick="document.getElementById('modal-issue-fine').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition-colors self-start md:self-auto cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Issue Disciplinary Fine</span>
                </button>
            @endcan
        </div>

        {{-- Overview Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Total Infractions</span>
                    <span class="text-slate-500 font-bold">Total</span>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                    {{ $stats['total_count'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Cumulative fine records logged
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Pending Deductions</span>
                    <span class="text-amber-500 font-bold">⏳ Queued</span>
                </div>
                <div class="text-2xl font-bold text-amber-500">
                    ₹{{ number_format($stats['pending_amount'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Will deduct on upcoming payroll calculation
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Applied to Payroll</span>
                    <span class="text-emerald-500 font-bold">✓ Deducted</span>
                </div>
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    ₹{{ number_format($stats['applied_amount'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Successfully debited from salary slips
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Waived by HR</span>
                    <span class="text-slate-400 font-bold">Excused</span>
                </div>
                <div class="text-2xl font-bold text-slate-600 dark:text-slate-400">
                    {{ $stats['waived_count'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Pardoned or resolved without deduction
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="theme-card p-4 rounded-2xl border">
            <form method="GET" action="{{ route('hrms.fines.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Employee</label>
                    <select name="employee_id" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Employees</option>
                        @foreach($allEmployees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->full_name }} ({{ $emp->employee_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status</label>
                    <select name="status" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Deduction</option>
                        <option value="applied" {{ request('status') === 'applied' ? 'selected' : '' }}>Applied to Payroll</option>
                        <option value="waived" {{ request('status') === 'waived' ? 'selected' : '' }}>Waived / Excused</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Payroll Year</label>
                    <select name="year" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        @for($y = 2024; $y <= 2028; $y++)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer">
                        Filter Register
                    </button>
                    @if(request()->hasAny(['employee_id', 'status', 'year']))
                        <a href="{{ route('hrms.fines.index') }}" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Disciplinary Fines Table --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="text-slate-500 dark:text-slate-400 font-semibold text-xs border-b bg-slate-50/80 dark:bg-slate-800/40 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Fine Reference</th>
                            <th class="py-3 px-4">Employee</th>
                            <th class="py-3 px-4">Infraction Reason</th>
                            <th class="py-3 px-4">Fine Amount</th>
                            <th class="py-3 px-4">Deduct Cycle</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Issued By</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($fines as $fine)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 dark:text-slate-200">
                                    {{ $fine->fine_number }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $fine->employee->full_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $fine->employee->employee_code }} • {{ $fine->employee->department?->name ?? 'General' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">
                                        {{ $fine->reason_title }}
                                    </div>
                                    @if($fine->description)
                                        <div class="text-[11px] text-slate-500 truncate max-w-xs" title="{{ $fine->description }}">
                                            {{ $fine->description }}
                                        </div>
                                    @endif
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        Incident Date: {{ $fine->incident_date->format('M d, Y') }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-rose-600 dark:text-rose-400">
                                        ₹{{ number_format($fine->amount, 2) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-[11px]">
                                        {{ date('F', mktime(0, 0, 0, $fine->deduct_month, 10)) }} {{ $fine->deduct_year }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $fine->statusBadgeClass() }}">
                                        {{ ucfirst($fine->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-400 text-[11px]">
                                    <div>{{ $fine->issuedBy->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $fine->created_at->format('M d, H:i') }}</div>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if($fine->status === 'pending')
                                        @can('hrms.fines.manage')
                                            <form method="POST" action="{{ route('hrms.fines.waive', $fine->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to waive fine {{ $fine->fine_number }}?');">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded text-[11px] font-semibold border border-amber-500/30 text-amber-600 hover:bg-amber-500/10 cursor-pointer">
                                                    Waive Fine
                                                </button>
                                            </form>
                                        @endcan
                                    @else
                                        <span class="text-slate-400 text-[11px]">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400">
                                    No disciplinary fine records found for the selected criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($fines->hasPages())
                <div class="p-4 border-t">
                    {{ $fines->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal: Issue Fine --}}
    @can('hrms.fines.manage')
        <div id="modal-issue-fine" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative">
                <button type="button" onclick="document.getElementById('modal-issue-fine').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-4">
                    <span>⚠️</span> Issue Disciplinary Fine
                </h2>

                <form method="POST" action="{{ route('hrms.fines.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Select Employee *</label>
                        <select name="employee_id" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="">-- Choose Employee --</option>
                            @foreach($allEmployees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->full_name }} ({{ $emp->employee_code }}) - {{ $emp->department?->name ?? 'General' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Reason / Infraction Title *</label>
                        <input type="text" name="reason_title" placeholder="e.g. Failure to wear mandatory safety helmet in plant" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Infraction Details & Investigation</label>
                        <textarea name="description" rows="3" placeholder="Provide context, supervisor notes, or incident specifics..." class="w-full text-xs rounded-lg border theme-input px-3 py-2"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Fine Penalty (₹) *</label>
                            <input type="number" step="0.01" name="amount" placeholder="e.g. 500.00" required min="1" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Incident Date *</label>
                            <input type="date" name="incident_date" required value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deduct in Payroll Year *</label>
                            <select name="deduct_year" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                                @for($y = 2024; $y <= 2028; $y++)
                                    <option value="{{ $y }}" {{ date('Y') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deduct in Payroll Month *</label>
                            <select name="deduct_month" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ date('n') == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 10)) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <p class="text-[11px] text-amber-500 bg-amber-500/10 p-2.5 rounded-lg border border-amber-500/20">
                        ⚡ <strong>Automatic Payroll Sync:</strong> The fine will be locked and automatically subtracted under statutory deductions during the target month's payroll processing.
                    </p>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('modal-issue-fine').classList.add('hidden')" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white">Record & Apply Fine</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.app>
