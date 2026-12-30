<x-layouts.app title="Workforce Attendance & Timesheet Roster" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Attendance' => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar with Date Navigator & Manual Entry Trigger --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-emerald-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xl border border-indigo-500/30 shrink-0">
                    ⏱️
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Daily Attendance & Timesheet Roster</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30">
                            {{ \Carbon\Carbon::parse($selectedDate)->format('D, M d, Y') }}
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Audit daily punch clock logs, biometric/IP timestamps, active shifts, and manual attendance adjustments.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                {{-- Date Navigation --}}
                <div class="inline-flex items-center gap-1 theme-card border rounded-lg p-1">
                    <a href="{{ route('hrms.attendance.index', array_merge(request()->except('date'), ['date' => \Carbon\Carbon::parse($selectedDate)->subDay()->toDateString()])) }}"
                       class="px-2 py-1 rounded text-xs hover:bg-black/5 dark:hover:bg-white/5 transition-colors font-mono" title="Previous Day">
                        &larr;
                    </a>
                    <form method="GET" action="{{ route('hrms.attendance.index') }}" class="inline-flex items-center">
                        @foreach(request()->except('date') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                        <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()"
                               class="bg-transparent border-none text-xs font-semibold focus:ring-0 cursor-pointer py-1 px-2">
                    </form>
                    <a href="{{ route('hrms.attendance.index', array_merge(request()->except('date'), ['date' => \Carbon\Carbon::parse($selectedDate)->addDay()->toDateString()])) }}"
                       class="px-2 py-1 rounded text-xs hover:bg-black/5 dark:hover:bg-white/5 transition-colors font-mono" title="Next Day">
                        &rarr;
                    </a>
                    @if($selectedDate !== now()->toDateString())
                        <a href="{{ route('hrms.attendance.index', request()->except('date')) }}"
                           class="px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                            Today
                        </a>
                    @endif
                </div>

                @can('hrms.attendance.manage')
                    <button type="button" onclick="document.getElementById('manual-attendance-modal').classList.remove('hidden')"
                            class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors">
                        <span>+ Record Manual Punch</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Day Summary KPI Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Present</div>
                <div class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">
                    {{ $stats['total_present'] }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Checked in on {{ \Carbon\Carbon::parse($selectedDate)->format('M d') }}</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs relative overflow-hidden">
                <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 animate-ping"></span>
                    <span>Active Shifts</span>
                </div>
                <div class="mt-1 text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono">
                    {{ $stats['active_shifts'] }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Still on the clock</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Late Arrivals</div>
                <div class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400 font-mono">
                    {{ $stats['late'] }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Punched in after 09:30 AM</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Half Days</div>
                <div class="mt-1 text-2xl font-black text-purple-600 dark:text-purple-400 font-mono">
                    {{ $stats['half_day'] }}
                </div>
                <div class="text-[11px] theme-muted mt-0.5">&lt; 5.0 billable hours</div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Hours Logged</div>
                <div class="mt-1 text-2xl font-black text-slate-900 dark:text-slate-100 font-mono">
                    {{ number_format($stats['total_hours'], 1) }}h
                </div>
                <div class="text-[11px] theme-muted mt-0.5">Cumulative shift duration</div>
            </div>
        </div>

        @php
            $dailyAttendanceChartOptions = [
                'chart' => ['type' => 'donut', 'height' => 270],
                'series' => array_values($stats['status_counts']),
                'labels' => array_keys($stats['status_counts']),
                'colors' => ['#10b981', '#f59e0b', '#8b5cf6', '#f43f5e', '#38bdf8'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'plotOptions' => ['pie' => ['donut' => ['size' => '68%']]],
            ];
        @endphp
        <x-card title="Daily attendance status" subtitle="Status mix for the selected date, across all employees" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$dailyAttendanceChartOptions" label="Selected-day attendance counts by status" />
        </x-card>

        {{-- Search & Filter Toolbar --}}
        <div class="theme-card p-4 rounded-xl border shadow-2xs">
            <form method="GET" action="{{ route('hrms.attendance.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="date" value="{{ $selectedDate }}">

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Search Employee</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by name, code, or email..."
                           class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Department</label>
                    <select name="department_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Attendance Status</label>
                    <select name="status" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors flex-1">
                        Filter Roster
                    </button>
                    @if(request()->anyFilled(['search', 'department_id', 'status']))
                        <a href="{{ route('hrms.attendance.index', ['date' => $selectedDate]) }}"
                           class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Attendance Roster Table --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Timesheets & Punch Clock Log</h2>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-500/10 theme-muted font-mono font-semibold">
                        {{ $attendances->total() }} records
                    </span>
                </div>
            </div>

            <div class="erp-table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-black/5 dark:bg-white/5 uppercase tracking-wider text-[10px] theme-muted border-b">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Department & Designation</th>
                            <th class="px-4 py-3">Clock In</th>
                            <th class="px-4 py-3">Clock Out</th>
                            <th class="px-4 py-3">Duration</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">IP / Audit</th>
                            <th class="px-4 py-3">Notes</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse($attendances as $attendance)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 font-bold flex items-center justify-center text-xs shrink-0 border border-indigo-500/30">
                                            {{ substr($attendance->employee->first_name, 0, 1) }}{{ substr($attendance->employee->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('hrms.employees.show', $attendance->employee_id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                {{ $attendance->employee->full_name }}
                                            </a>
                                            <div class="text-[10px] font-mono theme-muted">{{ $attendance->employee->employee_code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $attendance->employee->department->name ?? '—' }}</div>
                                    <div class="text-[10px] theme-muted">{{ $attendance->employee->designation->name ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($attendance->check_in)
                                        <div class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                            {{ $attendance->check_in->format('h:i:s A') }}
                                        </div>
                                        @if($attendance->shift)
                                            <div class="mt-0.5">
                                                <span class="px-1.5 py-0.2 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-mono text-[9.5px] font-semibold border border-indigo-500/20">
                                                    {{ $attendance->shift->name }}
                                                </span>
                                            </div>
                                        @endif
                                    @else
                                        <span class="theme-muted">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($attendance->check_out)
                                        <div class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                            {{ $attendance->check_out->format('h:i:s A') }}
                                        </div>
                                    @elseif($attendance->check_in)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 px-2 py-0.5 rounded-full border border-indigo-500/20 animate-pulse">
                                            Shift Active
                                        </span>
                                    @else
                                        <span class="theme-muted">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold">
                                    @if($attendance->check_out)
                                        <span class="text-slate-900 dark:text-slate-100">{{ number_format($attendance->total_hours, 2) }}h</span>
                                    @elseif($attendance->check_in)
                                        @php
                                            $activeHours = round(now()->diffInMinutes($attendance->check_in) / 60, 2);
                                        @endphp
                                        <span class="text-indigo-600 dark:text-indigo-400">{{ $activeHours }}h (live)</span>
                                    @else
                                        <span class="theme-muted">0.00h</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $attendance->status->badgeClass() }}">
                                        {{ $attendance->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if($attendance->is_geofence_verified)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded border border-emerald-500/20">
                                            📍 Office Verified
                                        </span>
                                    @elseif($attendance->check_in_lat)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-500 bg-amber-500/10 px-1.5 py-0.5 rounded border border-amber-500/20">
                                            ⚠️ Outside Fence
                                        </span>
                                        <div class="text-[9px] font-mono text-slate-400 mt-0.5">
                                            {{ round($attendance->check_in_lat, 4) }}, {{ round($attendance->check_in_lng, 4) }}
                                        </div>
                                    @elseif($attendance->ip_address)
                                        <span class="font-mono text-[10.5px] px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-inherit">
                                            {{ $attendance->ip_address }}
                                        </span>
                                    @else
                                        <span class="theme-muted text-[11px]">System</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 max-w-xs truncate text-[11px] theme-muted" title="{{ $attendance->notes }}">
                                    {{ $attendance->notes ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('hrms.employees.show', $attendance->employee_id) }}" class="theme-card border px-2.5 py-1 rounded text-[11px] font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        360 Profile
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-12 text-center">
                                    <div class="text-3xl mb-2">📅</div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">No attendance logs found for this date.</div>
                                    <p class="text-xs theme-muted mt-1">Change the selected date or adjust filters above to view historical timesheets.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attendances->hasPages())
                <div class="p-4 border-t">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Manual Attendance Adjustment Modal --}}
    @can('hrms.attendance.manage')
        <div id="manual-attendance-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-lg rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Record / Adjust Attendance</h3>
                        <p class="text-xs theme-muted">Log past attendance or manually correct punch timestamps.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('manual-attendance-modal').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.attendance.manual') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Employee <span class="text-rose-500">*</span></label>
                        <select name="employee_id" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                            <option value="">Select Employee...</option>
                            @foreach($allEmployees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="date" value="{{ $selectedDate }}" required
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Status <span class="text-rose-500">*</span></label>
                            <select name="status" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                @foreach($statuses as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Check-In Time</label>
                            <input type="time" name="check_in" value="09:00"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Check-Out Time</label>
                            <input type="time" name="check_out" value="18:00"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Total Hours Override (Optional)</label>
                        <input type="number" step="0.1" min="0" max="24" name="total_hours" placeholder="e.g. 8.5"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Audit Notes / Reason</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Approved remote day, Biometric system sync adjustment..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('manual-attendance-modal').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors">
                            Save Attendance Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.app>
