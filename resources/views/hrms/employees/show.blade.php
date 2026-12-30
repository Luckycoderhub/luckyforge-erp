<x-layouts.app title="Employee 360° Profile: {{ $employee->full_name }}" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Employees' => route('hrms.employees.index'), $employee->employee_code => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Employee Header Card --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-2xl border border-indigo-500/30 shrink-0 shadow-inner">
                    @if($employee->avatar_url)
                        <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-full h-full rounded-2xl object-cover">
                    @else
                        {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name, 0, 1)) }}
                    @endif
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ $employee->full_name }}</h1>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-500/10 text-slate-700 dark:text-slate-300 border border-slate-500/20">
                            {{ $employee->employee_code }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $employee->status->badgeClass() }}">
                            {{ $employee->status->label() }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $employee->employment_type->badgeClass() }}">
                            {{ $employee->employment_type->label() }}
                        </span>
                    </div>

                    <p class="text-xs theme-muted flex flex-wrap items-center gap-2 mt-1">
                        <span>Department: <strong class="text-slate-800 dark:text-slate-200">{{ $employee->department->name ?? 'General' }}</strong></span>
                        <span>•</span>
                        <span>Designation: <strong class="text-slate-800 dark:text-slate-200">{{ $employee->designation->name ?? 'Staff' }}</strong></span>
                        <span>•</span>
                        <span>Joined: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $employee->date_of_joining->format('M d, Y') }}</strong></span>
                        <span>•</span>
                        <span>Shift: <strong class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ $employee->shift ? $employee->shift->name . ' (' . \Carbon\Carbon::parse($employee->shift->start_time)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($employee->shift->end_time)->format('h:i A') . ')' : 'Default Shift' }}</strong></span>
                        @if($employee->user)
                            <span>•</span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Dual-Bound User: {{ $employee->user->email }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('hrms.employees.manage')
                    @if(in_array($employee->status->value ?? (string) $employee->status, ['resigned', 'terminated']))
                        <button type="button" onclick="document.getElementById('modal-rejoin').classList.remove('hidden')"
                                class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            <span>⚡ Re-Join &amp; Restore Access</span>
                        </button>
                    @else
                        <button type="button" onclick="document.getElementById('modal-resign').classList.remove('hidden')"
                                class="inline-flex items-center gap-1.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold px-3 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            <span>🚪 Process Exit / Resignation</span>
                        </button>
                    @endif
                    <a href="{{ route('hrms.employees.edit', $employee->id) }}" class="theme-card px-3.5 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                        Edit Profile
                    </a>
                @endcan
                @if(auth()->user()->can('hrms.salary_structure.manage') || auth()->user()->isAdmin())
                    <button type="button" onclick="document.getElementById('modal-salary-structure').classList.remove('hidden')"
                            class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-2 rounded-lg text-xs transition-colors cursor-pointer shadow-xs"
                            title="Configure Salary & CTC Package">
                        <span>💼 Configure Salary &amp; CTC</span>
                    </button>
                @endif
                <a href="{{ route('hrms.employees.index') }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border theme-muted hover:text-slate-200 transition-colors">
                    &larr; Directory
                </a>
            </div>
        </div>

        {{-- Bento Metrics Grid --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Annual Hours</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-indigo-600 dark:text-indigo-400 font-mono">
                        {{ $heatmapData['metrics']['total_hours'] }}
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">Hours</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Across {{ $heatmapData['metrics']['total_present_days'] }} working shifts
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Attendance Rate</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-emerald-600 dark:text-emerald-400 font-mono">
                        {{ $heatmapData['metrics']['attendance_rate'] }}%
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-500">Punctuality: {{ $heatmapData['metrics']['ontime_rate'] }}%</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Longest streak: {{ $heatmapData['metrics']['longest_streak'] }} days
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Completed Tasks</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-purple-600 dark:text-purple-400 font-mono">
                        {{ $heatmapData['metrics']['total_tasks_completed'] }}
                    </div>
                    <span class="text-[11px] font-semibold text-purple-500">Tasks</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Verified and approved
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Active Direct Reports</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $employee->subordinates->count() }}
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">Staff</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Subordinates in hierarchy
                </div>
            </div>
        </div>

        {{-- 360-Degree Tabbed Interface --}}
        <div x-data="{ activeTab: 'heatmap' }" class="space-y-4">
            {{-- Tab Buttons --}}
            <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs font-semibold">
                <button type="button" 
                        @click="activeTab = 'heatmap'" 
                        :class="activeTab === 'heatmap' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>🗓️ 52-Week Heatmap</span>
                </button>

                <button type="button" 
                        @click="activeTab = 'statutory'" 
                        :class="activeTab === 'statutory' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>📑 Statutory &amp; Banking</span>
                </button>

                <button type="button" 
                        @click="activeTab = 'tasks'" 
                        :class="activeTab === 'tasks' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>📋 Delegated Tasks</span>
                    <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-white/20 text-current">
                        {{ $tasks->count() }}
                    </span>
                </button>

                <button type="button" 
                        @click="activeTab = 'attendance'" 
                        :class="activeTab === 'attendance' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>🕒 Attendance History</span>
                </button>

                <button type="button" 
                        @click="activeTab = 'lifecycle'" 
                        :class="activeTab === 'lifecycle' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>🔄 Lifecycle &amp; Governance</span>
                    <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-white/20 text-current">
                        {{ $employee->lifecycleLogs->count() }}
                    </span>
                </button>

                <button type="button" 
                        @click="activeTab = 'salary'" 
                        :class="activeTab === 'salary' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>💰 Salary Structure</span>
                    @if($employee->salaryStructure)
                        <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-emerald-500/20 text-emerald-400 font-bold">
                            Custom
                        </span>
                    @endif
                </button>

                <button type="button" 
                        @click="activeTab = 'leaves'" 
                        :class="activeTab === 'leaves' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>🌴 Leave Balances</span>
                    <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-white/20 text-current">
                        {{ (float) $employee->leaveAllocations->sum('remaining_days') }}d left
                    </span>
                </button>
            </div>

            {{-- TAB 1: 52-Week Heatmap --}}
            <div x-show="activeTab === 'heatmap'" class="space-y-4">
                <div class="theme-card p-5 rounded-2xl border shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100">
                                52-Week Productivity &amp; Shift Matrix ({{ $selectedYear }})
                            </h3>
                            <p class="text-xs theme-muted">Yearly shift consistency and task completions</p>
                        </div>

                        <form method="GET" action="{{ route('hrms.employees.show', $employee->id) }}" class="flex items-center gap-2">
                            <label class="text-xs theme-muted font-semibold">Year:</label>
                            <select name="year" onchange="this.form.submit()" class="theme-input text-xs py-1 px-2 rounded font-mono font-bold">
                                @for($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--)
                                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </form>
                    </div>

                    {{-- 52-Week Grid Canvas with Month Headers & Day Inspector --}}
                    @include('hrms.partials.heatmap')
                </div>
            </div>

            {{-- TAB 2: Statutory & Banking Details --}}
            <div x-show="activeTab === 'statutory'" class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Statutory Card --}}
                    <x-card title="Statutory Identifiers & Emergency" subtitle="PAN, Aadhaar and emergency contact records">
                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">PAN Number:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $employee->pan_number ?? 'Not Recorded' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">Aadhaar ID:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $employee->aadhaar_number ?? 'Not Recorded' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">Emergency Contact:</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $employee->emergency_contact_name ?? '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">Emergency Phone:</span>
                                <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ $employee->emergency_contact_phone ?? '—' }}</span>
                            </div>
                        </div>
                    </x-card>

                    {{-- Banking Card --}}
                    <x-card title="Disbursement & Payroll Bank Details" subtitle="Direct bank account details for payroll settlement">
                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">Bank Name:</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100">{{ $employee->bank_name ?? 'Not Recorded' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">Account Number:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $employee->bank_account_number ?? 'Not Recorded' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">IFSC Code:</span>
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $employee->bank_ifsc_code ?? 'Not Recorded' }}</span>
                            </div>
                        </div>
                    </x-card>
                </div>
            </div>

            {{-- TAB 3: Delegated Tasks --}}
            <div x-show="activeTab === 'tasks'" class="space-y-4" style="display: none;">
                <x-card>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Task #</th>
                                    <th class="py-2.5 px-3">Title</th>
                                    <th class="py-2.5 px-3">Priority</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3">Due Date</th>
                                    <th class="py-2.5 px-3 text-right">Est. / Act. Hours</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse($tasks as $t)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-bold text-indigo-600">{{ $t->task_code }}</td>
                                        <td class="py-2.5 px-3 font-medium">{{ $t->title }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold border {{ $t->priority->badgeClass() }}">
                                                {{ $t->priority->label() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold border {{ $t->status->badgeClass() }}">
                                                {{ $t->status->label() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-[11px]">{{ $t->due_date ? $t->due_date->format('M d, Y') : 'Flexible' }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono">{{ $t->estimated_hours }}h / {{ $t->actual_hours }}h</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center theme-muted text-xs">No tasks currently assigned to this employee.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- TAB 4: Attendance History --}}
            <div x-show="activeTab === 'attendance'" class="space-y-4" style="display: none;">
                <x-card>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Date</th>
                                    <th class="py-2.5 px-3">Check-In</th>
                                    <th class="py-2.5 px-3">Check-Out</th>
                                    <th class="py-2.5 px-3 text-right">Logged Hours</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit font-medium">
                                @forelse($recentAttendances as $rec)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono">{{ $rec->date->format('D, M d, Y') }}</td>
                                        <td class="py-2.5 px-3 font-mono">{{ $rec->check_in ? $rec->check_in->format('h:i:s A') : '—' }}</td>
                                        <td class="py-2.5 px-3 font-mono">{{ $rec->check_out ? $rec->check_out->format('h:i:s A') : 'Active' }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold">{{ number_format($rec->total_hours, 2) }} hrs</td>
                                        <td class="py-2.5 px-3 text-center">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $rec->status->badgeClass() }}">
                                                {{ $rec->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center theme-muted text-xs">No attendance records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- TAB 5: Lifecycle & Governance History --}}
            <div x-show="activeTab === 'lifecycle'" class="space-y-4" style="display: none;">
                <x-card title="Workforce Lifecycle & Tenure Audits" subtitle="Chronological timeline of status transitions, resignations, exit clearances, and re-joining events">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Effective Date</th>
                                    <th class="py-2.5 px-3">Event Type</th>
                                    <th class="py-2.5 px-3">Authorized By</th>
                                    <th class="py-2.5 px-3">Reason / Context</th>
                                    <th class="py-2.5 px-3">Audit Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit font-medium">
                                @forelse($employee->lifecycleLogs as $log)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-bold">{{ $log->effective_date ? $log->effective_date->format('d-M-Y') : $log->created_at->format('d-M-Y') }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $log->eventBadgeClass() }}">
                                                {{ $log->eventLabel() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $log->actionBy->name ?? 'System' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">
                                            {{ $log->reason ?: '—' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px] font-mono theme-muted">
                                            @if($log->meta_data)
                                                @foreach($log->meta_data as $k => $v)
                                                    <span class="inline-block mr-2">{{ $k }}: {{ is_array($v) ? json_encode($v) : $v }}</span>
                                                @endforeach
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center theme-muted text-xs">
                                            No lifecycle events recorded yet. Active since {{ $employee->date_of_joining ? $employee->date_of_joining->format('d-M-Y') : 'joining' }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- TAB 6: Individualized Salary Structure --}}
            <div x-show="activeTab === 'salary'" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <span>Individualized Compensation &amp; Salary Structure</span>
                            @if($employee->salaryStructure)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30">
                                    Custom Structure Active
                                </span>
                            @else
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30">
                                    Base CTC Fallback (₹{{ number_format($employee->basic_salary ?? 0, 2) }})
                                </span>
                            @endif
                        </h3>
                        <p class="text-xs theme-muted">Per-employee monthly cost to company, earnings components, and statutory tax rules</p>
                    </div>

                    @if(auth()->user()->can('hrms.salary_structure.manage') || auth()->user()->isAdmin())
                        <button type="button" onclick="document.getElementById('modal-salary-structure').classList.remove('hidden')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors self-start sm:self-auto cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <span>{{ $employee->salaryStructure ? 'Configure / Adjust Structure' : 'Set Individual Structure' }}</span>
                        </button>
                    @endif
                </div>

                {{-- Compensation Overview Bento Cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    <div class="theme-card p-4 rounded-xl border shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Monthly CTC</span>
                        <div class="mt-1 text-2xl font-black font-mono text-indigo-600 dark:text-indigo-400">
                            ₹{{ number_format($employee->salaryStructure->monthly_ctc ?? $employee->basic_salary ?? 0, 2) }}
                        </div>
                        <div class="mt-1 text-[11px] theme-muted">
                            Annualized: ₹{{ number_format(($employee->salaryStructure ? $employee->salaryStructure->annual_ctc : ($employee->basic_salary ? $employee->basic_salary * 12 : 0)), 2) }}
                        </div>
                    </div>

                    <div class="theme-card p-4 rounded-xl border shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Basic Monthly Salary</span>
                        <div class="mt-1 text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">
                            ₹{{ number_format($employee->salaryStructure->basic_salary ?? $employee->basic_salary ?? 0, 2) }}
                        </div>
                        <div class="mt-1 text-[11px] theme-muted">
                            Base for PF computation
                        </div>
                    </div>

                    <div class="theme-card p-4 rounded-xl border shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Allowances</span>
                        <div class="mt-1 text-2xl font-black font-mono text-purple-600 dark:text-purple-400">
                            ₹{{ number_format(
                                ($employee->salaryStructure->hra ?? 0) + 
                                ($employee->salaryStructure->special_allowance ?? 0) + 
                                ($employee->salaryStructure->conveyance_allowance ?? 0), 2) }}
                        </div>
                        <div class="mt-1 text-[11px] theme-muted">
                            HRA, Special, Conveyance
                        </div>
                    </div>

                    <div class="theme-card p-4 rounded-xl border shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Gross Monthly Earnings</span>
                        <div class="mt-1 text-2xl font-black font-mono text-slate-900 dark:text-slate-100">
                            ₹{{ number_format($employee->salaryStructure->gross_monthly ?? $employee->basic_salary ?? 0, 2) }}
                        </div>
                        <div class="mt-1 text-[11px] theme-muted">
                            Before statutory deductions
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Component Breakdown --}}
                    <x-card title="Salary Components Breakdown" subtitle="Detailed monthly earnings distribution for this employee">
                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <span class="theme-muted">Basic Salary:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($employee->salaryStructure->basic_salary ?? $employee->basic_salary ?? 0, 2) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <span class="theme-muted">House Rent Allowance (HRA):</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($employee->salaryStructure->hra ?? 0, 2) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <span class="theme-muted">Special Allowance:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($employee->salaryStructure->special_allowance ?? 0, 2) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <span class="theme-muted">Conveyance Allowance:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($employee->salaryStructure->conveyance_allowance ?? 0, 2) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">Total Calculated Gross:</span>
                                <span class="font-mono font-black text-indigo-600 dark:text-indigo-400 text-sm">
                                    ₹{{ number_format($employee->salaryStructure->gross_monthly ?? $employee->basic_salary ?? 0, 2) }}
                                </span>
                            </div>
                        </div>
                    </x-card>

                    {{-- Statutory & Tax Configurations --}}
                    <x-card title="Statutory Applicability & Tax Withholding" subtitle="Rules evaluated by the monthly payroll generation engine">
                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">Provident Fund (PF - 12%)</div>
                                    <div class="text-[11px] theme-muted">Deducted from employee basic salary</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($employee->salaryStructure?->is_pf_applicable ?? true) ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30' }}">
                                    {{ ($employee->salaryStructure?->is_pf_applicable ?? true) ? 'Applicable' : 'Exempted' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">Employee State Insurance (ESIC - 0.75%)</div>
                                    <div class="text-[11px] theme-muted">For gross salary up to statutory thresholds</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($employee->salaryStructure?->is_esi_applicable ?? false) ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30' : 'bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30' }}">
                                    {{ ($employee->salaryStructure?->is_esi_applicable ?? false) ? 'Applicable' : 'Not Applicable' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pb-2 border-b border-inherit">
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">Professional Tax (PT - ₹200)</div>
                                    <div class="text-[11px] theme-muted">State monthly slab deduction</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($employee->salaryStructure?->is_pt_applicable ?? true) ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30' }}">
                                    {{ ($employee->salaryStructure?->is_pt_applicable ?? true) ? 'Applicable' : 'Exempted' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <div>
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">Custom Monthly TDS (Income Tax)</div>
                                    <div class="text-[11px] theme-muted">Fixed withholding instructed per declaration</div>
                                </div>
                                <span class="font-mono font-bold text-amber-600 dark:text-amber-400">
                                    ₹{{ number_format($employee->salaryStructure->custom_tds_monthly ?? 0, 2) }} / mo
                                </span>
                            </div>
                        </div>
                    </x-card>
                </div>
            </div>

            {{-- TAB 7: Leave Balances & History --}}
            <div x-show="activeTab === 'leaves'" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <span>Leave Quotas, Balances &amp; Applications</span>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-teal-500/10 text-teal-600 dark:text-teal-400 font-bold">
                                {{ $selectedYear }}
                            </span>
                        </h3>
                        <p class="text-xs theme-muted">Annual leave allowances, balance utilization, and historical requests for this staff member</p>
                    </div>

                    <a href="{{ route('hrms.leaves.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors self-start sm:self-auto cursor-pointer">
                        <span>Open Leave Registry &rarr;</span>
                    </a>
                </div>

                {{-- Annual Balances Grid --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    @forelse($employee->leaveAllocations as $alloc)
                        <div class="theme-card p-4 rounded-xl border shadow-2xs hover:border-slate-400/30 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $alloc->leaveType->name }}</span>
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded" style="background-color: {{ $alloc->leaveType->color }}20; color: {{ $alloc->leaveType->color }}">
                                    {{ $alloc->leaveType->code }}
                                </span>
                            </div>
                            <div class="mt-2 flex items-baseline justify-between">
                                <span class="text-2xl font-black font-mono text-slate-900 dark:text-slate-100">
                                    {{ (float) $alloc->remaining_days }}
                                </span>
                                <span class="text-[11px] theme-muted font-medium">days left</span>
                            </div>
                            <div class="mt-1 text-[10px] theme-muted flex justify-between pt-1 border-t border-inherit">
                                <span>Quota: {{ (float) $alloc->allocated_days }}d</span>
                                <span>Used: {{ (float) $alloc->used_days }}d</span>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full theme-card p-4 rounded-xl border text-center theme-muted text-xs">
                            No leave allocations recorded for {{ $selectedYear }}.
                        </div>
                    @endforelse
                </div>

                {{-- Employee Leave Requests Table --}}
                <x-card title="Leave Applications & Approvals History" subtitle="Registry of time-off requests submitted by this employee">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Request Code</th>
                                    <th class="py-2.5 px-3">Type</th>
                                    <th class="py-2.5 px-3">Dates</th>
                                    <th class="py-2.5 px-3">Days</th>
                                    <th class="py-2.5 px-3">Reason</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3">Actioned By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit font-medium">
                                @forelse($employee->leaveRequests as $req)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $req->request_code }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold" style="background-color: {{ $req->leaveType->color }}20; color: {{ $req->leaveType->color }}">
                                                {{ $req->leaveType->name }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono">
                                            {{ $req->start_date->format('d-M-Y') }} &rarr; {{ $req->end_date->format('d-M-Y') }}
                                        </td>
                                        <td class="py-2.5 px-3 font-mono font-bold">
                                            {{ (float) $req->total_days }}d
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300 max-w-xs truncate" title="{{ $req->reason }}">
                                            {{ $req->reason }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $req->statusBadgeClass() }}">
                                                {{ ucfirst($req->status) }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            @if($req->action_at)
                                                <div class="text-[11px] font-semibold text-slate-800 dark:text-slate-200">
                                                    {{ $req->actionBy->name ?? 'Supervisor' }}
                                                </div>
                                                <div class="text-[10px] theme-muted font-mono">
                                                    {{ $req->action_at->format('d-M-Y h:i A') }}
                                                </div>
                                                @if($req->manager_notes)
                                                    <div class="text-[10px] italic text-slate-500 mt-0.5">
                                                        "{{ $req->manager_notes }}"
                                                    </div>
                                                @endif
                                            @else
                                                <span class="theme-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center theme-muted text-xs">
                                            No leave requests recorded for this employee yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    </div>

    {{-- Resignation / Exit Clearance Modal --}}
    @can('hrms.employees.manage')
        <div id="modal-resign" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-lg rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Process Resignation &amp; Exit Clearance</h3>
                        <p class="text-xs theme-muted">Formally log departure, set notice period, and transition workforce status.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-resign').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.employees.resign', $employee->id) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Status Classification <span class="text-rose-500">*</span></label>
                            <select name="status" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="resigned" selected>Voluntary Resignation</option>
                                <option value="terminated">Involuntary Termination / Exit</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Notice / Resignation Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="resignation_date" value="{{ now()->toDateString() }}" required
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Last Working Day (Exit Date) <span class="text-rose-500">*</span></label>
                        <input type="date" name="last_working_day" value="{{ now()->addDays(30)->toDateString() }}" required
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Reason for Departure / Exit Interview Notes <span class="text-rose-500">*</span></label>
                        <textarea name="exit_reason" rows="3" required placeholder="Detailed reason for resignation, handover plan, or exit clearance notes..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center gap-2 p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit">
                        <input type="checkbox" name="deactivate_user" id="deactivate_user_check" value="1" checked class="rounded border-slate-300">
                        <label for="deactivate_user_check" class="text-xs font-medium text-slate-800 dark:text-slate-200">
                            Deactivate linked system user login ({{ $employee->user ? $employee->user->email : 'No linked user' }})
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-resign').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            Confirm Exit Clearance
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Re-join / Restore Access Modal --}}
        <div id="modal-rejoin" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-lg rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Re-Join Employee &amp; Restore Access</h3>
                        <p class="text-xs theme-muted">Re-activate employee master, reset status to Active, and restore tenure.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-rejoin').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.employees.rejoin', $employee->id) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Effective Re-joining Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="rejoined_at" value="{{ now()->toDateString() }}" required
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Department</label>
                            <select name="department_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                @foreach($allDepartments as $dept)
                                    <option value="{{ $dept->id }}" @selected($employee->department_id === $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Designation</label>
                            <select name="designation_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                @foreach($allDesignations as $desig)
                                    <option value="{{ $desig->id }}" @selected($employee->designation_id === $desig->id)>{{ $desig->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Re-hiring Mandate / Contract Notes</label>
                        <textarea name="reason" rows="3" placeholder="Contract extension, re-hiring authorization, or updated remuneration terms..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-rejoin').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors cursor-pointer">
                            Re-activate Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    {{-- Interactive Salary & CTC Package Modal --}}
    @if(auth()->user()->can('hrms.salary_structure.manage') || auth()->user()->isAdmin())
        <div id="modal-salary-structure" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div x-data="salaryPackageCalculator({
                     monthlyCtc: {{ (float) old('monthly_ctc', $employee->salaryStructure->monthly_ctc ?? $employee->basic_salary ?? 0) }},
                     basicSalary: {{ (float) old('basic_salary', $employee->salaryStructure->basic_salary ?? ($employee->basic_salary ? round($employee->basic_salary * 0.5, 2) : 0)) }},
                     hra: {{ (float) old('hra', $employee->salaryStructure->hra ?? 0) }},
                     specialAllowance: {{ (float) old('special_allowance', $employee->salaryStructure->special_allowance ?? 0) }},
                     conveyance: {{ (float) old('conveyance_allowance', $employee->salaryStructure->conveyance_allowance ?? 1600) }},
                     isPfApplicable: {{ old('is_pf_applicable', $employee->salaryStructure ? $employee->salaryStructure->is_pf_applicable : true) ? 'true' : 'false' }},
                     isEsiApplicable: {{ old('is_esi_applicable', $employee->salaryStructure ? $employee->salaryStructure->is_esi_applicable : false) ? 'true' : 'false' }},
                     isPtApplicable: {{ old('is_pt_applicable', $employee->salaryStructure ? $employee->salaryStructure->is_pt_applicable : true) ? 'true' : 'false' }},
                     customTds: {{ (float) old('custom_tds_monthly', $employee->salaryStructure->custom_tds_monthly ?? 0) }}
                 })"
                 class="theme-card w-full max-w-2xl rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <span>💼</span> Configure Salary &amp; CTC Package
                        </h3>
                        <p class="text-xs theme-muted">Live compensation calculator for {{ $employee->full_name }} ({{ $employee->employee_code }})</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-salary-structure').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                {{-- Real-Time Recalculations Hero Bar --}}
                <div class="mt-4 p-4 rounded-xl bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-emerald-500/10 border border-indigo-500/20 grid grid-cols-3 gap-3 text-center">
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-500">Gross Monthly</div>
                        <div class="text-lg font-black font-mono text-slate-900 dark:text-slate-100 mt-0.5" x-text="formatCurrency(grossEarnings)"></div>
                        <div class="text-[10px] theme-muted">Basic + Allowances</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-rose-500">Deductions</div>
                        <div class="text-lg font-black font-mono text-rose-600 dark:text-rose-400 mt-0.5" x-text="'-' + formatCurrency(totalDeductions)"></div>
                        <div class="text-[10px] theme-muted">PF + ESIC + PT + TDS</div>
                    </div>
                    <div>
                        <div class="text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400">Net Take-Home</div>
                        <div class="text-lg font-black font-mono text-emerald-600 dark:text-emerald-400 mt-0.5" x-text="formatCurrency(estimatedTakeHome)"></div>
                        <div class="text-[10px] theme-muted font-medium text-emerald-600">Disbursable / mo</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('hrms.employees.salary-structure', $employee->id) }}" class="mt-4 space-y-4">
                    @csrf

                    {{-- CTC Inputs (Annual & Monthly Synchronized) --}}
                    <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Cost To Company (CTC)</span>
                            <button type="button" @click="applyStandardSplit()" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                                ⚡ Auto-Split 50% Basic Standard
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Monthly CTC (₹) <span class="text-rose-500">*</span></label>
                                <input type="number" step="0.01" name="monthly_ctc" x-model.number="monthlyCtc" @input="onMonthlyCtcChange()" required
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Annual CTC (₹)</label>
                                <input type="number" step="0.01" x-model.number="annualCtc" @input="onAnnualCtcChange()"
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                            </div>
                        </div>
                    </div>

                    {{-- Earnings Components Breakdown --}}
                    <div>
                        <div class="text-xs font-bold text-slate-800 dark:text-slate-200 mb-2">Earnings Components Breakdown</div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Basic Salary (₹) <span class="text-rose-500">*</span></label>
                                <input type="number" step="0.01" name="basic_salary" x-model.number="basicSalary" required
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">HRA (₹)</label>
                                <input type="number" step="0.01" name="hra" x-model.number="hra"
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Conveyance (₹)</label>
                                <input type="number" step="0.01" name="conveyance_allowance" x-model.number="conveyance"
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Special / Other (₹)</label>
                                <input type="number" step="0.01" name="special_allowance" x-model.number="specialAllowance"
                                       class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono font-semibold">
                            </div>
                        </div>
                    </div>

                    {{-- Statutory Applicability Checkboxes --}}
                    <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 space-y-2.5">
                        <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Statutory Deductions Applicability</div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="flex items-center gap-2 cursor-pointer text-xs">
                                <input type="hidden" name="is_pf_applicable" value="0">
                                <input type="checkbox" name="is_pf_applicable" value="1" x-model="isPfApplicable" class="rounded text-indigo-600">
                                <div>
                                    <span class="font-semibold">Provident Fund (12%)</span>
                                    <div class="text-[10px] theme-muted font-mono" x-show="isPfApplicable" x-text="'-' + formatCurrency(pfAmount)"></div>
                                </div>
                            </label>

                            <label class="flex items-center gap-2 cursor-pointer text-xs">
                                <input type="hidden" name="is_esi_applicable" value="0">
                                <input type="checkbox" name="is_esi_applicable" value="1" x-model="isEsiApplicable" class="rounded text-indigo-600">
                                <div>
                                    <span class="font-semibold">ESIC (0.75%)</span>
                                    <div class="text-[10px] theme-muted font-mono" x-show="isEsiApplicable" x-text="'-' + formatCurrency(esiAmount)"></div>
                                </div>
                            </label>

                            <label class="flex items-center gap-2 cursor-pointer text-xs">
                                <input type="hidden" name="is_pt_applicable" value="0">
                                <input type="checkbox" name="is_pt_applicable" value="1" x-model="isPtApplicable" class="rounded text-indigo-600">
                                <div>
                                    <span class="font-semibold">Prof. Tax (₹200)</span>
                                    <div class="text-[10px] theme-muted font-mono" x-show="isPtApplicable" x-text="'-' + formatCurrency(ptAmount)"></div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Custom Monthly TDS / Withholding Tax (₹)</label>
                        <input type="number" step="0.01" name="custom_tds_monthly" x-model.number="customTds"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono" placeholder="0.00">
                        <p class="text-[11px] theme-muted mt-1">Directly withheld from employee monthly payslip during payroll run</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('modal-salary-structure').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg text-xs transition-colors cursor-pointer shadow-xs">
                            Save Compensation Package
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function salaryPackageCalculator(init) {
                return {
                    annualCtc: Math.round((init.monthlyCtc * 12) * 100) / 100,
                    monthlyCtc: init.monthlyCtc || 0,
                    basicSalary: init.basicSalary || 0,
                    hra: init.hra || 0,
                    specialAllowance: init.specialAllowance || 0,
                    conveyance: init.conveyance || 0,
                    isPfApplicable: init.isPfApplicable,
                    isEsiApplicable: init.isEsiApplicable,
                    isPtApplicable: init.isPtApplicable,
                    customTds: init.customTds || 0,

                    onAnnualCtcChange() {
                        this.monthlyCtc = Math.round((parseFloat(this.annualCtc || 0) / 12) * 100) / 100;
                        this.applyStandardSplit();
                    },

                    onMonthlyCtcChange() {
                        this.annualCtc = Math.round((parseFloat(this.monthlyCtc || 0) * 12) * 100) / 100;
                        this.applyStandardSplit();
                    },

                    applyStandardSplit() {
                        const m = parseFloat(this.monthlyCtc || 0);
                        this.basicSalary = Math.round((m * 0.50) * 100) / 100;
                        this.hra = Math.round((m * 0.20) * 100) / 100;
                        this.conveyance = 0;
                        this.specialAllowance = Math.round((m * 0.30) * 100) / 100;
                    },

                    get grossEarnings() {
                        return Math.round((parseFloat(this.basicSalary || 0) + parseFloat(this.hra || 0) + parseFloat(this.conveyance || 0) + parseFloat(this.specialAllowance || 0)) * 100) / 100;
                    },

                    get pfAmount() {
                        if (!this.isPfApplicable) return 0;
                        return Math.round((parseFloat(this.basicSalary || 0) * 0.12) * 100) / 100;
                    },

                    get esiAmount() {
                        if (!this.isEsiApplicable) return 0;
                        const gross = this.grossEarnings;
                        return gross <= 21000 ? Math.round((gross * 0.0075) * 100) / 100 : 0;
                    },

                    get ptAmount() {
                        if (!this.isPtApplicable) return 0;
                        return this.grossEarnings > 10000 ? 200 : 0;
                    },

                    get totalDeductions() {
                        return Math.round((this.pfAmount + this.esiAmount + this.ptAmount + parseFloat(this.customTds || 0)) * 100) / 100;
                    },

                    get estimatedTakeHome() {
                        const net = this.grossEarnings - this.totalDeductions;
                        return net > 0 ? Math.round(net * 100) / 100 : 0;
                    },

                    formatCurrency(val) {
                        return '₹' + (Number(val) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                };
            }
        </script>
    @endif
</x-layouts.app>
