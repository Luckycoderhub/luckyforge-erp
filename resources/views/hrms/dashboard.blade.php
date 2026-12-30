<x-layouts.app title="HR Command Center & Workforce Analytics" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Command Center' => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Cockpit Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xl border border-indigo-500/30 shrink-0">
                    👥
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Enterprise HR Command Center</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live Workforce Roster
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Real-time headcount attendance, live shift monitoring, task throughput, and organizational governance.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('hrms.my-workspace') }}" class="inline-flex items-center gap-1.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-all">
                    <span>⚡ My Workspace</span>
                </a>
                @can('hrms.employees.manage')
                    <a href="{{ route('hrms.employees.create') }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors">
                        <span>+ Register Employee</span>
                    </a>
                @endcan
                @can('hrms.tasks.manage')
                    <a href="{{ route('hrms.tasks.index') }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                        <span>📋 Task Delegation Board</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Executive Bento Grid --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
            {{-- Metric 1: Total Workforce --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Headcount</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $metrics['total_employees'] }}
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                        {{ $metrics['active_employees'] }} active
                    </span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Full enterprise registry
                </div>
            </div>

            {{-- Metric 2: Today's Present --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Present Today</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-emerald-600 dark:text-emerald-400 font-mono">
                        {{ $metrics['today_present'] }}
                    </div>
                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold">
                        {{ $metrics['attendance_rate_today'] }}%
                    </span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Punched in for duty
                </div>
            </div>

            {{-- Metric 3: Active Shifts Right Now --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 animate-ping"></span>
                    <span>Clocked In Now</span>
                </div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-indigo-600 dark:text-indigo-400 font-mono">
                        {{ $metrics['active_shifts_now'] }}
                    </div>
                    <span class="text-[10.5px] font-semibold text-indigo-500">Live</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Active stopwatch shifts
                </div>
            </div>

            {{-- Metric 4: Late Arrivals --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Late Arrivals</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-amber-600 dark:text-amber-400 font-mono">
                        {{ $metrics['today_late'] }}
                    </div>
                    <span class="text-[10.5px] font-semibold text-slate-500">After 9:30 AM</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Shift punctuality flag
                </div>
            </div>

            {{-- Metric 5: Active Delegated Tasks --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Open Tasks</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-purple-600 dark:text-purple-400 font-mono">
                        {{ $metrics['tasks_metrics']['total_active'] }}
                    </div>
                    <span class="text-[10.5px] font-semibold text-purple-500">In Flight</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Across all departments
                </div>
            </div>

            {{-- Metric 6: On Leave / Absent --}}
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">On Leave</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $metrics['today_on_leave'] }}
                    </div>
                    <span class="text-[10.5px] font-semibold text-slate-500">Approved</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Scheduled absence
                </div>
            </div>
        </div>

        {{-- Main Two-Column Analytics Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Column 1: Live Attendance Roster Today (2 Cols) --}}
            <div class="lg:col-span-2 space-y-4">
                <x-card>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Today's Real-Time Attendance Roster</span>
                            </h3>
                            <p class="text-xs theme-muted">Live employee punch log and stopwatch status for {{ now()->format('l, F j, Y') }}</p>
                        </div>
                        <a href="{{ route('hrms.attendance.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                            View Full Roster &rarr;
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Employee</th>
                                    <th class="py-2.5 px-3">Department</th>
                                    <th class="py-2.5 px-3">Check-In</th>
                                    <th class="py-2.5 px-3">Check-Out</th>
                                    <th class="py-2.5 px-3 text-right">Logged Hours</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit font-medium">
                                @forelse ($metrics['recent_attendances'] as $att)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 font-bold text-[10px] flex items-center justify-center shrink-0">
                                                    {{ strtoupper(substr($att->employee->first_name, 0, 1) . substr($att->employee->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <a href="{{ route('hrms.employees.show', $att->employee->id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400">
                                                        {{ $att->employee->full_name }}
                                                    </a>
                                                    <span class="theme-muted text-[10.5px] block font-mono">{{ $att->employee->employee_code }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px]">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ $att->employee->department->name ?? '—' }}</span>
                                            <span class="theme-muted block text-[10px]">{{ $att->employee->designation->name ?? '' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-[11px]">
                                            {{ $att->check_in ? $att->check_in->format('h:i:s A') : '—' }}
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-[11px]">
                                            @if($att->check_out)
                                                {{ $att->check_out->format('h:i:s A') }}
                                            @else
                                                <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                    <span>Active Shift</span>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold">
                                            {{ number_format($att->total_hours, 2) }} hrs
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $att->status->badgeClass() }}">
                                                {{ $att->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center theme-muted text-xs">
                                            No employee check-ins recorded yet today.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- Column 2: Department Distribution & Task Velocity (1 Col) --}}
            <div class="space-y-4">
                {{-- Department Breakdown Card --}}
                <div class="theme-card p-4 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            Departmental Structure
                        </h3>
                        <a href="{{ route('hrms.departments.index') }}" class="text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline">
                            Manage &rarr;
                        </a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($metrics['departments'] as $dept)
                            <div class="flex items-center justify-between p-2 rounded-lg bg-black/5 dark:bg-white/5 border border-inherit text-xs">
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $dept->name }}</span>
                                    <span class="theme-muted block text-[10.5px]">
                                        Manager: {{ $dept->manager?->name ?? 'Unassigned' }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400 px-2 py-0.5 rounded bg-indigo-500/10">
                                        {{ $dept->employees_count }} staff
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs theme-muted py-2 text-center">No departments registered.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Task Velocity Breakdown Card --}}
                <div class="theme-card p-4 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                            Workforce Task Velocity
                        </h3>
                        <a href="{{ route('hrms.tasks.index') }}" class="text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline">
                            Kanban &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg border border-slate-500/20 bg-slate-500/5">
                            <span class="text-[10px] theme-muted uppercase font-bold">To-Do</span>
                            <div class="text-lg font-bold font-mono mt-0.5 text-slate-700 dark:text-slate-300">
                                {{ $metrics['tasks_metrics']['todo'] }}
                            </div>
                        </div>
                        <div class="p-2.5 rounded-lg border border-amber-500/20 bg-amber-500/5">
                            <span class="text-[10px] text-amber-600 uppercase font-bold">In Progress</span>
                            <div class="text-lg font-bold font-mono mt-0.5 text-amber-600">
                                {{ $metrics['tasks_metrics']['in_progress'] }}
                            </div>
                        </div>
                        <div class="p-2.5 rounded-lg border border-purple-500/20 bg-purple-500/5">
                            <span class="text-[10px] text-purple-600 uppercase font-bold">Review / QA</span>
                            <div class="text-lg font-bold font-mono mt-0.5 text-purple-600">
                                {{ $metrics['tasks_metrics']['review'] }}
                            </div>
                        </div>
                        <div class="p-2.5 rounded-lg border border-emerald-500/20 bg-emerald-500/5">
                            <span class="text-[10px] text-emerald-600 uppercase font-bold">Done This Month</span>
                            <div class="text-lg font-bold font-mono mt-0.5 text-emerald-600">
                                {{ $metrics['tasks_metrics']['completed_month'] }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
