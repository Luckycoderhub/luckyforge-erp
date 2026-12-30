<x-layouts.app title="Visual Shift Roster & Plant Deployment" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Shifts & Geofences' => route('hrms.shifts.index'), 'Shift Roster' => '']">
    <div x-data="hrmsRosterBoard()" class="space-y-6">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xl border border-indigo-500/30 shrink-0 shadow-inner">
                    📅
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2">
                        Visual Shift Roster &amp; Plant Deployment
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500 border border-indigo-500/20 font-semibold">Live Allocation</span>
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                        Manage workforce deployment across operational shifts, monitor unassigned personnel, and reassign schedules in real time.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                {{-- Quick Department Filter --}}
                <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800/80 px-2.5 py-1.5 rounded-xl border border-inherit text-xs">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Filter Dept:</span>
                    <select x-model="selectedDept" class="bg-transparent font-semibold text-slate-800 dark:text-slate-200 outline-none cursor-pointer">
                        <option value="all">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <a href="{{ route('hrms.shifts.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <span>⏱️</span>
                    <span>Configure Shift Master</span>
                </a>
            </div>
        </div>

        @php
            $totalAssigned = $shifts->sum(fn($s) => $s->employees->count());
            $totalEmployees = $totalAssigned + $unassignedEmployees->count();
            $coveragePct = $totalEmployees > 0 ? round(($totalAssigned / $totalEmployees) * 100) : 100;
        @endphp

        {{-- Overview Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Rostered Workforce</span>
                    <span class="text-indigo-500 font-bold">👥 Active Deployment</span>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $totalAssigned }} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">employees</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Deployed across {{ $shifts->count() }} active shifts
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Unassigned Pool</span>
                    <span class="{{ $unassignedEmployees->count() > 0 ? 'text-amber-500' : 'text-emerald-500' }} font-bold">⚠️ Needs Allocation</span>
                </div>
                <div class="text-2xl font-bold {{ $unassignedEmployees->count() > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                    {{ $unassignedEmployees->count() }} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">staff</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Defaulting to company master shift
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Deployment Coverage</span>
                    <span class="text-emerald-500 font-bold">📈 Roster Rate</span>
                </div>
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $coveragePct }}%
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Of total active organization personnel
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Operational Shifts</span>
                    <span class="text-cyan-500 font-bold">⏱️ Clock Windows</span>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $shifts->count() }} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">tiers</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Active timing profiles configured
                </div>
            </div>
        </div>

        {{-- Shift Bento Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @forelse($shifts as $shift)
                <div class="theme-card rounded-2xl border shadow-sm overflow-hidden flex flex-col">
                    {{-- Shift Card Header --}}
                    <div class="p-4 border-b bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-base border border-indigo-500/20 shrink-0">
                                ⏱️
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                        {{ $shift->name }}
                                    </h3>
                                    <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-300">
                                        {{ $shift->code }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    <span class="font-semibold text-indigo-600 dark:text-indigo-400">
                                        {{ substr($shift->start_time, 0, 5) }} &rarr; {{ substr($shift->end_time, 0, 5) }}
                                    </span>
                                    <span>•</span>
                                    <span class="text-amber-600 dark:text-amber-400">+{{ $shift->grace_period_minutes }}m grace</span>
                                    <span>•</span>
                                    <span>Full: {{ $shift->full_day_hours }}h</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                {{ $shift->employees->count() }} Rostered
                            </span>
                        </div>
                    </div>

                    {{-- Staff Roster in this Shift --}}
                    <div class="p-4 flex-1 overflow-y-auto max-h-96 space-y-2">
                        @php
                            $shiftEmployees = $shift->employees;
                        @endphp

                        @if($shiftEmployees->isEmpty())
                            <div class="py-10 text-center text-slate-400 dark:text-slate-500 text-xs">
                                <div class="text-2xl mb-1">📋</div>
                                <p class="font-medium text-slate-600 dark:text-slate-400">No personnel assigned to this shift schedule.</p>
                                <p class="text-[11px] mt-0.5">Use the assignment tool or employee profile to roster workers here.</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($shiftEmployees as $emp)
                                    <div x-show="selectedDept === 'all' || selectedDept == {{ $emp->department_id ?? 0 }}"
                                         class="p-2.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-white/60 dark:bg-slate-900/40 hover:border-indigo-500/40 transition-all flex flex-col justify-between gap-2 shadow-2xs">
                                        <div class="flex items-start gap-2.5">
                                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center justify-center shrink-0 border border-indigo-500/20">
                                                {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-bold text-slate-900 dark:text-white truncate">
                                                    {{ $emp->full_name }}
                                                </div>
                                                <div class="text-[10.5px] font-mono text-slate-500 dark:text-slate-400">
                                                    {{ $emp->employee_code }}
                                                </div>
                                                <div class="text-[10.5px] text-slate-600 dark:text-slate-300 truncate mt-0.5">
                                                    {{ $emp->designation->name ?? $emp->department->name ?? 'Staff' }}
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Inline Shift Reassign Dropdown --}}
                                        <div class="pt-1.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between gap-1 text-[10.5px]">
                                            <span class="text-slate-400">Shift:</span>
                                            <form method="POST" action="{{ route('hrms.shifts.assign-staff', $shift->id) }}" class="inline-flex items-center">
                                                @csrf
                                                <input type="hidden" name="employee_ids[]" value="{{ $emp->id }}">
                                                <select onchange="if(this.value && this.value != {{ $shift->id }}) { this.form.action = '{{ url('/hrms/shifts') }}/' + this.value + '/assign-staff'; this.form.submit(); }"
                                                        class="text-[10px] font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-inherit rounded px-1.5 py-0.5 cursor-pointer hover:border-indigo-500">
                                                    <option value="{{ $shift->id }}" selected>✓ {{ $shift->name }}</option>
                                                    @foreach($shifts as $otherShift)
                                                        @if($otherShift->id !== $shift->id)
                                                            <option value="{{ $otherShift->id }}">&rarr; Move to {{ $otherShift->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-2 theme-card p-12 text-center text-slate-400 dark:text-slate-500 rounded-2xl border">
                    <p class="font-semibold text-slate-700 dark:text-slate-300">No active work shifts configured.</p>
                    <a href="{{ route('hrms.shifts.index') }}" class="inline-block mt-3 px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">
                        Create First Shift Timing
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Unassigned Personnel Pool Card --}}
        <div class="theme-card rounded-2xl border border-amber-300/60 dark:border-amber-700/50 shadow-sm overflow-hidden bg-amber-500/5">
            <div class="p-4 border-b border-amber-200/80 dark:border-amber-800/60 bg-amber-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="text-xl">⚠️</span>
                    <div>
                        <h2 class="text-sm font-bold text-amber-900 dark:text-amber-200 flex items-center gap-2">
                            Unassigned Personnel Pool
                            <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-500/20 text-amber-800 dark:text-amber-300">
                                {{ $unassignedEmployees->count() }} Workers
                            </span>
                        </h2>
                        <p class="text-xs text-amber-800/80 dark:text-amber-300/80 mt-0.5">
                            Employees not mapped to a specific shift schedule. They automatically evaluate against the default corporate shift (09:00 - 18:00).
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-4">
                @if($unassignedEmployees->isEmpty())
                    <div class="py-6 text-center text-emerald-600 dark:text-emerald-400 text-xs font-semibold flex items-center justify-center gap-2">
                        <span>✓</span>
                        <span>Full Deployment! All active workforce personnel are assigned to shift schedules.</span>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                        @foreach($unassignedEmployees as $emp)
                            <div x-show="selectedDept === 'all' || selectedDept == {{ $emp->department_id ?? 0 }}"
                                 class="p-3 rounded-xl border border-amber-200 dark:border-amber-800/50 bg-white dark:bg-slate-900 flex flex-col justify-between gap-3 shadow-2xs">
                                <div class="flex items-start gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-400 font-bold text-xs flex items-center justify-center shrink-0 border border-amber-500/20">
                                        {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-900 dark:text-white truncate">
                                            {{ $emp->full_name }}
                                        </div>
                                        <div class="text-[10.5px] font-mono text-slate-500 dark:text-slate-400">
                                            {{ $emp->employee_code }}
                                        </div>
                                        <div class="text-[10.5px] text-slate-600 dark:text-slate-300 truncate mt-0.5">
                                            {{ $emp->department->name ?? 'General' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Quick 1-Click Shift Assignment --}}
                                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-1 text-[10.5px]">
                                    <span class="text-amber-600 dark:text-amber-400 font-semibold">Assign:</span>
                                    <form method="POST" action="" class="inline-flex items-center">
                                        @csrf
                                        <input type="hidden" name="employee_ids[]" value="{{ $emp->id }}">
                                        <select onchange="if(this.value) { this.form.action = '{{ url('/hrms/shifts') }}/' + this.value + '/assign-staff'; this.form.submit(); }"
                                                class="text-[10.5px] font-semibold text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-1 cursor-pointer hover:border-indigo-500">
                                            <option value="">Choose Shift...</option>
                                            @foreach($shifts as $s)
                                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        function hrmsRosterBoard() {
            return {
                selectedDept: 'all',
            };
        }
    </script>
</x-layouts.app>
