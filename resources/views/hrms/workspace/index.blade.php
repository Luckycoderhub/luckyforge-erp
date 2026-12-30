<x-layouts.app title="My Workspace & Shift Cockpit" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'My Workspace' => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Workspace Header & Welcome Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-2xl border border-indigo-500/30 shrink-0 shadow-inner">
                    @if($employee->avatar_url)
                        <img src="{{ $employee->avatar_url }}" alt="{{ $employee->full_name }}" class="w-full h-full rounded-2xl object-cover">
                    @else
                        {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Welcome, {{ $employee->first_name }}!</h1>
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20">
                            {{ $employee->employee_code }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $employee->status->badgeClass() }}">
                            {{ $employee->status->label() }}
                        </span>
                        @if($employee->user)
                            <span class="text-[10.5px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded-full flex items-center gap-1">
                                <span>🔒 Dual-Bound:</span>
                                <strong>{{ $employee->user->email }}</strong>
                            </span>
                        @endif
                    </div>
                    <p class="text-xs theme-muted flex flex-wrap items-center gap-2 mt-1">
                        <span>Department: <strong class="text-slate-800 dark:text-slate-200">{{ $employee->department->name ?? 'General' }}</strong></span>
                        <span>•</span>
                        <span>Designation: <strong class="text-slate-800 dark:text-slate-200">{{ $employee->designation->name ?? 'Specialist' }}</strong></span>
                        @if($employee->reportingManager)
                            <span>•</span>
                            <span>Manager: <strong class="text-slate-800 dark:text-slate-200">{{ $employee->reportingManager->full_name }}</strong></span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('hrms.employees.show', $employee->id) }}" class="theme-card px-3.5 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    360° My Profile &rarr;
                </a>
            </div>
        </div>

        @if ($errors->has('geofence'))
            <div class="mb-4 flex animate-pulse items-start gap-3 rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs font-semibold text-rose-800 shadow-sm dark:border-rose-800 dark:bg-rose-950/70 dark:text-rose-200">
                <span class="text-base leading-none">📍</span>
                <div>
                    <div class="font-bold text-rose-900 dark:text-rose-100">
                        {{ str_starts_with($errors->first('geofence'), 'Location access is required') ? 'Location Access Required' : 'Outside Workplace Perimeter' }}
                    </div>
                    <div class="mt-0.5">{{ $errors->first('geofence') }}</div>
                </div>
            </div>
        @endif

        {{-- Live Shift Punch Clock & Active Stopwatch Card --}}
        <div id="punch-clock-card" class="theme-card p-5 rounded-2xl border shadow-sm relative overflow-hidden transition-all duration-300">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                {{-- Left: Live Stopwatch Counter --}}
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center shrink-0 border {{ $isCheckedIn ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30' : 'bg-slate-500/10 text-slate-500 border-slate-500/20' }}">
                        <svg class="w-8 h-8 {{ $isCheckedIn ? 'animate-spin' : '' }}" style="animation-duration: 8s" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>

                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Live Shift Stopwatch</span>
                            @if($isCheckedIn)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                                    <span>ON SHIFT</span>
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-500/10 text-slate-600 dark:text-slate-400 border border-slate-500/20">
                                    OFF DUTY
                                </span>
                            @endif
                        </div>

                        {{-- Stopwatch Digits --}}
                        <div class="mt-1 flex items-baseline gap-2">
                            <div id="stopwatch-display" class="text-3xl sm:text-4xl font-black font-mono tracking-tight text-slate-900 dark:text-slate-100">
                                00:00:00
                            </div>
                            <span class="text-xs theme-muted font-medium">today</span>
                        </div>

                        {{-- Shift Meta Details --}}
                        <p class="text-xs theme-muted mt-1 flex flex-wrap items-center gap-2">
                            @if($todayAttendance && $todayAttendance->check_in)
                                <span>Punched In at: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $todayAttendance->check_in->format('h:i:s A') }}</strong></span>
                                @if($todayAttendance->check_out)
                                    <span>•</span>
                                    <span>Punched Out at: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $todayAttendance->check_out->format('h:i:s A') }}</strong></span>
                                    <span>•</span>
                                    <span>Total Logged: <strong class="font-mono text-emerald-600 dark:text-emerald-400 font-bold">{{ number_format($todayAttendance->total_hours, 2) }} hrs</strong></span>
                                @endif

                                @if($todayAttendance->is_geofence_verified)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[10px] font-bold">
                                        📍 GPS Boundary Verified
                                    </span>
                                @elseif($todayAttendance->check_in_lat)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-500 border border-amber-500/20 text-[10px] font-bold">
                                        ⚠️ Outside Geofence
                                    </span>
                                @endif
                            @else
                                <span>No check-in recorded yet for today. Start your shift when you begin work.</span>
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Right: Punch In / Punch Out Action Button --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                    @if(!$isCheckedIn)
                        <form method="POST" action="{{ route('hrms.attendance.check-in') }}" id="punch-in-form">
                            @csrf
                            <input type="hidden" name="check_in_lat" id="check_in_lat" value="">
                            <input type="hidden" name="check_in_lng" id="check_in_lng" value="">
                            <input type="hidden" name="latitude" id="latitude" value="">
                            <input type="hidden" name="longitude" id="longitude" value="">
                            <button type="submit" id="punch-in-btn" @disabled($activeGeofences->isNotEmpty()) class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold px-6 py-3 rounded-xl text-sm shadow-md hover:shadow-lg transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                </svg>
                                <span>Punch In (Start Shift)</span>
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('hrms.attendance.check-out') }}" id="punch-out-form">
                            @csrf
                            <input type="hidden" name="latitude" value="">
                            <input type="hidden" name="longitude" value="">
                            <button type="submit" id="punch-out-btn" @disabled($activeGeofences->isNotEmpty()) class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold px-6 py-3 rounded-xl text-sm shadow-md hover:shadow-lg transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Punch Out (End Shift)</span>
                            </button>
                        </form>
                    @endif
                    <p id="punch-location-caption" role="status" aria-live="polite" class="hidden max-w-xs text-[11px] font-semibold text-rose-700 dark:text-rose-300"></p>
                </div>
            </div>
        </div>

        {{-- Monthly Performance Quick Bento Badges --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Days Present This Month</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">
                        {{ $monthlyStats['present'] }}
                    </span>
                    <span class="text-[11px] theme-muted font-medium">Days</span>
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Logged Hours This Month</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-indigo-600 dark:text-indigo-400">
                        {{ $monthlyStats['total_hours'] }}
                    </span>
                    <span class="text-[11px] theme-muted font-medium">Hours</span>
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Average Daily Hours</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-slate-900 dark:text-slate-100">
                        {{ $monthlyStats['avg_daily_hours'] }}
                    </span>
                    <span class="text-[11px] theme-muted font-medium">h / day</span>
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Late Punches</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">
                        {{ $monthlyStats['late'] }}
                    </span>
                    <span class="text-[11px] theme-muted font-medium">After 9:30 AM</span>
                </div>
            </div>
        </div>

        @php
            $attendanceStatusChartOptions = [
                'chart' => ['type' => 'donut', 'height' => 270],
                'series' => array_values($monthlyStats['attendance_statuses']),
                'labels' => array_keys($monthlyStats['attendance_statuses']),
                'colors' => ['#10b981', '#f59e0b', '#8b5cf6', '#f43f5e', '#38bdf8'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'plotOptions' => ['pie' => ['donut' => ['size' => '68%']]],
            ];
        @endphp
        <x-card title="Monthly attendance status" subtitle="Recorded attendance entries for the current month" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$attendanceStatusChartOptions" label="Current month attendance entries by status" />
        </x-card>

        {{-- Field Service Dispatch & On-Site Quick-Action Stepper --}}
        @if(isset($assignedServiceTickets) && $assignedServiceTickets->count() > 0)
            <div class="theme-card p-5 rounded-2xl border shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-base border border-amber-500/20">
                            🔧
                        </div>
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                <span>Field Service On-Site Quick Actions</span>
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold">
                                    {{ $assignedServiceTickets->count() }} Active Work Orders
                                </span>
                            </h3>
                            <p class="text-xs theme-muted">One-click on-site progress tracker (Start Travel &rarr; Mark Arrived &rarr; Log Work &rarr; Complete Repair)</p>
                        </div>
                    </div>
                    <a href="{{ route('services.tickets.index') }}" class="text-xs font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                        View All Work Orders &rarr;
                    </a>
                </div>

                <div class="space-y-4">
                    @foreach($assignedServiceTickets as $ticket)
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('services.tickets.show', $ticket) }}" class="font-mono font-bold text-amber-600 dark:text-amber-400 hover:underline text-xs">
                                            {{ $ticket->ticket_number }}
                                        </a>
                                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $ticket->machine_name }}</span>
                                        @if($ticket->is_warranty_covered)
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 font-bold uppercase">Warranty</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 flex items-center gap-1 mt-0.5">
                                        <span>🏢 {{ $ticket->customer_display_name }}</span>
                                        <span>•</span>
                                        <span>📍 {{ $ticket->site_location }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('services.tickets.show', $ticket) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition">
                                        Inspect Job Card
                                    </a>
                                </div>
                            </div>

                            {{-- 4-Stage Visual Progress Bar --}}
                            @php
                                $stage = match($ticket->status) {
                                    'logged' => 0,
                                    'technician_dispatched' => 1,
                                    'in_progress' => ($ticket->work_started_at ? 3 : 2),
                                    'completed', 'invoiced' => 4,
                                    default => 0,
                                };
                            @endphp

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1 text-xs">
                                {{-- Step 1: Start Travel --}}
                                <div class="p-2.5 rounded-lg border {{ $stage >= 1 ? 'bg-blue-500/10 border-blue-500/30 text-blue-700 dark:text-blue-300 font-bold' : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 uppercase font-mono">
                                        <span>Stage 1</span>
                                        @if($stage >= 1) <span>✓ Done</span> @endif
                                    </div>
                                    <div class="text-xs font-semibold mt-1">🚗 Start Travel</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ $ticket->travel_started_at ? $ticket->travel_started_at->format('h:i A') : 'Pending' }}</div>
                                    @if($stage === 0)
                                        <form action="{{ route('services.tickets.step', $ticket) }}" method="POST" class="mt-2">
                                            @csrf
                                            <input type="hidden" name="action" value="start_travel">
                                            <button type="submit" class="w-full py-1 rounded bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold shadow-xs">
                                                Start Travel
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                {{-- Step 2: Mark Arrived --}}
                                <div class="p-2.5 rounded-lg border {{ $stage >= 2 ? 'bg-amber-500/10 border-amber-500/30 text-amber-700 dark:text-amber-300 font-bold' : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 uppercase font-mono">
                                        <span>Stage 2</span>
                                        @if($stage >= 2) <span>✓ Done</span> @endif
                                    </div>
                                    <div class="text-xs font-semibold mt-1">📍 Mark Arrived</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ $ticket->arrived_at ? $ticket->arrived_at->format('h:i A') : 'Pending' }}</div>
                                    @if($stage === 1)
                                        <form action="{{ route('services.tickets.step', $ticket) }}" method="POST" class="mt-2">
                                            @csrf
                                            <input type="hidden" name="action" value="arrived">
                                            <button type="submit" class="w-full py-1 rounded bg-amber-500 hover:bg-amber-600 text-slate-950 text-[11px] font-bold shadow-xs">
                                                Mark Arrived
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                {{-- Step 3: Log Work / In Progress --}}
                                <div class="p-2.5 rounded-lg border {{ $stage >= 3 ? 'bg-purple-500/10 border-purple-500/30 text-purple-700 dark:text-purple-300 font-bold' : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 uppercase font-mono">
                                        <span>Stage 3</span>
                                        @if($stage >= 3) <span>✓ Done</span> @endif
                                    </div>
                                    <div class="text-xs font-semibold mt-1">🔧 Log Work</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ $ticket->work_started_at ? $ticket->work_started_at->format('h:i A') : 'Pending' }}</div>
                                    @if($stage === 2)
                                        <form action="{{ route('services.tickets.step', $ticket) }}" method="POST" class="mt-2">
                                            @csrf
                                            <input type="hidden" name="action" value="start_work">
                                            <button type="submit" class="w-full py-1 rounded bg-purple-600 hover:bg-purple-500 text-white text-[11px] font-bold shadow-xs">
                                                Start Repair
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                {{-- Step 4: Complete Repair --}}
                                <div class="p-2.5 rounded-lg border {{ $stage >= 4 ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold' : 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700' }}">
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 uppercase font-mono">
                                        <span>Stage 4</span>
                                        @if($stage >= 4) <span>✓ Done</span> @endif
                                    </div>
                                    <div class="text-xs font-semibold mt-1">✅ Complete</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ $ticket->completed_at ? $ticket->completed_at->format('h:i A') : 'Pending' }}</div>
                                    @if($stage === 3)
                                        <a href="{{ route('services.tickets.show', $ticket) }}" class="mt-2 block w-full text-center py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold shadow-xs">
                                            Sign &amp; Complete &rarr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Leave Balances & Time-Off Widget --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-base border border-teal-500/20">
                        🌴
                    </div>
                    <div>
                        <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <span>Leave Balances &amp; Time-Off</span>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-teal-500/10 text-teal-600 dark:text-teal-400 font-bold">
                                {{ $selectedYear }}
                            </span>
                        </h3>
                        <p class="text-xs theme-muted">Annual leave quota, balance utilization, and self-service time-off</p>
                    </div>
                </div>

                <a href="{{ route('hrms.leaves.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors self-start sm:self-auto cursor-pointer">
                    <span>Apply / Manage Leave &rarr;</span>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @forelse($leaveAllocations as $alloc)
                    <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 hover:border-slate-400/40 transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $alloc->leaveType->name }}</span>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded" style="background-color: {{ $alloc->leaveType->color }}20; color: {{ $alloc->leaveType->color }}">
                                {{ $alloc->leaveType->code }}
                            </span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span class="text-xl font-black font-mono text-slate-900 dark:text-slate-100">
                                {{ $alloc->remaining_days }}
                            </span>
                            <span class="text-[11px] theme-muted font-medium">days left</span>
                        </div>
                        <div class="mt-1 text-[10px] theme-muted flex justify-between">
                            <span>Quota: {{ (float) $alloc->allocated_days }}d</span>
                            <span>Used: {{ (float) $alloc->used_days }}d</span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-4 text-center theme-muted text-xs">
                        No leave policies currently allocated for {{ $selectedYear }}.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Field Service & Site Breakdown Tasks (Technician Work Orders) --}}
        @php
            $assignedServiceTickets = $employee->serviceTickets()->whereIn('status', ['technician_dispatched', 'in_progress'])->with('customer')->latest()->take(3)->get();
        @endphp
        @if($assignedServiceTickets->isNotEmpty())
            <div class="theme-card p-5 rounded-2xl border shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-base border border-amber-500/20">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                <span>Active Field Service &amp; Machine Breakdown Tasks</span>
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold">
                                    {{ $assignedServiceTickets->count() }} Dispatched
                                </span>
                            </h3>
                            <p class="text-xs theme-muted">On-site industrial machine repair work orders assigned to you</p>
                        </div>
                    </div>

                    <a href="{{ route('services.tickets.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold shadow-xs transition-colors self-start sm:self-auto cursor-pointer">
                        <span>Service Desk &rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach($assignedServiceTickets as $ticket)
                        <div class="p-3.5 rounded-xl border border-inherit bg-slate-500/5 hover:border-amber-500/40 transition-colors flex flex-col justify-between space-y-2">
                            <div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-mono font-bold text-amber-600 dark:text-amber-400">{{ $ticket->ticket_number }}</span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded uppercase {{ $ticket->priority === 'urgent_line_down' ? 'bg-rose-500/20 text-rose-600 dark:text-rose-400' : 'bg-amber-500/20 text-amber-600 dark:text-amber-400' }}">
                                        {{ str_replace('_', ' ', $ticket->priority) }}
                                    </span>
                                </div>
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-200 mt-1">{{ $ticket->machine_name }}</div>
                                <div class="text-[11px] theme-muted mt-0.5">{{ $ticket->customer?->name }} &bull; {{ $ticket->site_location }}</div>
                            </div>
                            <div class="pt-2 border-t border-inherit flex items-center justify-between text-xs">
                                <span class="theme-muted">{{ $ticket->scheduled_at ? $ticket->scheduled_at->format('d M, H:i') : 'Immediate' }}</span>
                                <a href="{{ route('services.tickets.show', $ticket) }}" class="font-bold text-amber-600 dark:text-amber-400 hover:underline">
                                    Open Cockpit &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Interactive 52-Week GitHub-Style Productivity & Attendance Heatmap --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                <div>
                    <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <span>🗓️ 52-Week Attendance &amp; Task Velocity Heatmap</span>
                        <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-bold">
                            {{ $selectedYear }}
                        </span>
                    </h3>
                    <p class="text-xs theme-muted">
                        Visual activity matrix mapping shift duration and task completions over 52 rolling weeks.
                    </p>
                </div>

                {{-- Year Filter Form --}}
                <form method="GET" action="{{ route('hrms.my-workspace') }}" class="flex items-center gap-2">
                    <label class="text-xs theme-muted font-semibold">Calendar Year:</label>
                    <select name="year" onchange="this.form.submit()" class="theme-input text-xs py-1 px-2.5 rounded font-mono font-bold">
                        @for($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
            </div>

            {{-- Heatmap Summary Metrics Bar --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs bg-black/5 dark:bg-white/5 p-3 rounded-xl border border-inherit">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total Present Days</span>
                    <div class="font-mono font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5">
                        {{ $heatmapData['metrics']['total_present_days'] }} days
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Annual Logged Hours</span>
                    <div class="font-mono font-bold text-indigo-600 dark:text-indigo-400 text-sm mt-0.5">
                        {{ $heatmapData['metrics']['total_hours'] }} hrs
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Attendance Rate</span>
                    <div class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm mt-0.5">
                        {{ $heatmapData['metrics']['attendance_rate'] }}%
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Tasks Completed</span>
                    <div class="font-mono font-bold text-purple-600 dark:text-purple-400 text-sm mt-0.5">
                        {{ $heatmapData['metrics']['total_tasks_completed'] }} tasks
                    </div>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Longest Attendance Streak</span>
                    <div class="font-mono font-bold text-amber-600 dark:text-amber-400 text-sm mt-0.5">
                        {{ $heatmapData['metrics']['longest_streak'] }} days
                    </div>
                </div>
            </div>

            {{-- Interactive 52-Week Grid Canvas with Month Headers & Day Inspector --}}
            @include('hrms.partials.heatmap')
        </div>

        {{-- My Delegated Tasks Board Section --}}
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <span>📋 My Tasks &amp; Daily Velocity</span>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-700 dark:text-purple-300">
                            {{ $myTasks->count() }} Total
                        </span>
                    </h2>
                    <p class="text-xs theme-muted">Manage assigned deliverables, track time, advance statuses, or log self-assigned work</p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <button type="button" onclick="document.getElementById('modal-self-task').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Log Self-Assigned Task</span>
                    </button>
                    <a href="{{ route('hrms.grievances.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        <span>🛡️ Grievance Desk</span>
                    </a>
                </div>
            </div>

            {{-- 4 Columns Task Delegation Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Column 1: To-Do --}}
                <div class="theme-card p-3.5 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span>
                            <span>To-Do</span>
                        </span>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-slate-500/10">
                            {{ $tasksByStatus['todo']->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($tasksByStatus['todo'] as $task)
                            <div class="p-3 rounded-lg border border-inherit bg-black/5 dark:bg-white/5 space-y-2 hover:border-indigo-500/50 transition-colors">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[10.5px] font-bold text-indigo-600 dark:text-indigo-400">{{ $task->task_code }}</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold border {{ $task->priority->badgeClass() }}">
                                        {{ $task->priority->label() }}
                                    </span>
                                </div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-tight">{{ $task->title }}</h4>
                                @if($task->description)
                                    <p class="text-[11px] theme-muted line-clamp-2">{{ $task->description }}</p>
                                @endif
                                <div class="flex items-center justify-between text-[10.5px] theme-muted pt-1 border-t border-inherit">
                                    <span>Due: {{ $task->due_date ? $task->due_date->format('M d') : 'Flexible' }}</span>
                                    <form method="POST" action="{{ route('hrms.tasks.update-status', $task->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="text-indigo-600 dark:text-indigo-400 font-bold hover:underline cursor-pointer">
                                            Start Work &rarr;
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs theme-muted text-center py-4">No tasks in To-Do queue.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Column 2: In Progress --}}
                <div class="theme-card p-3.5 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>In Progress</span>
                        </span>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-amber-500/10 text-amber-600">
                            {{ $tasksByStatus['in_progress']->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($tasksByStatus['in_progress'] as $task)
                            <div class="p-3 rounded-lg border border-amber-500/30 bg-amber-500/5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[10.5px] font-bold text-amber-600">{{ $task->task_code }}</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold border {{ $task->priority->badgeClass() }}">
                                        {{ $task->priority->label() }}
                                    </span>
                                </div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-tight">{{ $task->title }}</h4>
                                <div class="flex items-center justify-between text-[10.5px] theme-muted pt-1 border-t border-inherit">
                                    <span>Est: {{ $task->estimated_hours }}h</span>
                                    <form method="POST" action="{{ route('hrms.tasks.update-status', $task->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="review">
                                        <button type="submit" class="text-purple-600 dark:text-purple-400 font-bold hover:underline cursor-pointer">
                                            Submit QA &rarr;
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs theme-muted text-center py-4">No tasks currently in progress.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Column 3: Review / QA --}}
                <div class="theme-card p-3.5 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                            <span>Review / QA</span>
                        </span>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-purple-500/10 text-purple-600">
                            {{ $tasksByStatus['review']->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($tasksByStatus['review'] as $task)
                            <div class="p-3 rounded-lg border border-purple-500/30 bg-purple-500/5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[10.5px] font-bold text-purple-600">{{ $task->task_code }}</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold border {{ $task->priority->badgeClass() }}">
                                        {{ $task->priority->label() }}
                                    </span>
                                </div>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-tight">{{ $task->title }}</h4>
                                <div class="flex items-center justify-between text-[10.5px] theme-muted pt-1 border-t border-inherit">
                                    <span>Assigned by: {{ $task->assignedBy->name ?? 'Admin' }}</span>
                                    <form method="POST" action="{{ route('hrms.tasks.update-status', $task->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="text-emerald-600 dark:text-emerald-400 font-bold hover:underline cursor-pointer">
                                            ✓ Complete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs theme-muted text-center py-4">No tasks in review stage.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Column 4: Completed --}}
                <div class="theme-card p-3.5 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <span>Completed</span>
                        </span>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600">
                            {{ $tasksByStatus['completed']->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($tasksByStatus['completed']->take(5) as $task)
                            <div class="p-3 rounded-lg border border-emerald-500/20 bg-emerald-500/5 space-y-1.5 opacity-90">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[10.5px] font-bold text-emerald-600 line-through">{{ $task->task_code }}</span>
                                    <span class="text-[9.5px] text-emerald-700 dark:text-emerald-300 font-bold">✓ Done</span>
                                </div>
                                <h4 class="text-xs font-medium text-slate-700 dark:text-slate-300 line-through">{{ $task->title }}</h4>
                                <div class="text-[10px] theme-muted">
                                    Completed {{ $task->completed_at ? $task->completed_at->format('M d, H:i') : '' }}
                                </div>
                            </div>
                        @empty
                            <p class="text-xs theme-muted text-center py-4">No completed tasks yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Self-Assigned Task --}}
    <div id="modal-self-task" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative">
            <button type="button" onclick="document.getElementById('modal-self-task').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-1">
                <span>📋</span> Log Self-Assigned Work Item
            </h2>
            <p class="text-xs text-slate-500 mb-4">Create your own deliverable to track progress and report daily velocity.</p>

            <form method="POST" action="{{ route('hrms.tasks.store-self') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Task Title *</label>
                    <input type="text" name="title" placeholder="e.g. Inspect hydraulic valves on line B-2" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Priority Level *</label>
                        <select name="priority" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="low">Low Priority</option>
                            <option value="medium" selected>Medium Priority</option>
                            <option value="high">High Priority</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Initial Status *</label>
                        <select name="status" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <option value="todo">To-Do</option>
                            <option value="in_progress" selected>In Progress</option>
                            <option value="review">Review / QA</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Due Date</label>
                        <input type="date" name="due_date" value="{{ date('Y-m-d') }}" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Estimated Hours *</label>
                        <input type="number" step="0.25" name="estimated_hours" value="2.0" min="0.25" max="500" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Detailed Description & Notes</label>
                    <textarea name="description" rows="3" placeholder="Context, scope of work, or customer requirement..." class="w-full text-xs rounded-lg border theme-input px-3 py-2"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" onclick="document.getElementById('modal-self-task').classList.add('hidden')" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white">Save Task</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Real-Time Client-Side Stopwatch & Geolocation Script --}}
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const isCheckedIn = @json($isCheckedIn);
            let activeSeconds = parseInt(@json($activeShiftSeconds)) || 0;
            const displayEl = document.getElementById('stopwatch-display');

            function formatTime(totalSec) {
                const hours = Math.floor(totalSec / 3600);
                const minutes = Math.floor((totalSec % 3600) / 60);
                const seconds = totalSec % 60;
                return [hours, minutes, seconds]
                    .map(v => String(v).padStart(2, '0'))
                    .join(':');
            }

            // Initial render
            if (displayEl) {
                displayEl.textContent = formatTime(activeSeconds);
            }

            if (isCheckedIn && displayEl) {
                // Tick every 1000ms
                setInterval(function () {
                    activeSeconds++;
                    displayEl.textContent = formatTime(activeSeconds);
                }, 1000);
            }

            const activeGeofences = @json($activeGeofences);
            const punchForms = ['punch-in-form', 'punch-out-form']
                .map(id => document.getElementById(id))
                .filter(Boolean);
            const locationCaption = document.getElementById('punch-location-caption');

            function distanceMeters(lat1, lng1, lat2, lng2) {
                const earthRadius = 6371000;
                const toRadians = value => value * Math.PI / 180;
                const latitudeDelta = toRadians(lat2 - lat1);
                const longitudeDelta = toRadians(lng2 - lng1);
                const haversine = Math.sin(latitudeDelta / 2) ** 2
                    + Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2))
                    * Math.sin(longitudeDelta / 2) ** 2;
                return 2 * earthRadius * Math.asin(Math.sqrt(haversine));
            }

            function setLocationStatus(message, isBlocked) {
                if (locationCaption) {
                    locationCaption.textContent = message;
                    locationCaption.classList.toggle('hidden', !message);
                }

                punchForms.forEach(function (form) {
                    const button = form.querySelector('button[type="submit"]');
                    if (button) {
                        button.disabled = isBlocked;
                        button.classList.toggle('opacity-50', isBlocked);
                        button.classList.toggle('cursor-not-allowed', isBlocked);
                    }
                });
            }

            function recordCoordinates(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const isInside = activeGeofences.some(function (fence) {
                    return distanceMeters(lat, lng, fence.latitude, fence.longitude) <= fence.radius_meters;
                });

                punchForms.forEach(function (form) {
                    const latitudeInput = form.querySelector('[name="latitude"]');
                    const longitudeInput = form.querySelector('[name="longitude"]');
                    if (latitudeInput) latitudeInput.value = lat;
                    if (longitudeInput) longitudeInput.value = lng;

                    const checkInLatitude = form.querySelector('[name="check_in_lat"]');
                    const checkInLongitude = form.querySelector('[name="check_in_lng"]');
                    if (checkInLatitude) checkInLatitude.value = lat;
                    if (checkInLongitude) checkInLongitude.value = lng;
                });

                setLocationStatus(
                    isInside
                        ? ''
                        : '📍 You are outside the designated work perimeter. Check-in and check-out are disabled until you enter the workplace zone.',
                    !isInside
                );

                return isInside;
            }

            function locationUnavailable() {
                setLocationStatus(
                    '📍 Location access is required. Please enable GPS permissions to check in or check out.',
                    true
                );
            }

            if (activeGeofences.length > 0) {
                if (!navigator.geolocation) {
                    locationUnavailable();
                } else {
                    setLocationStatus('📍 Checking your workplace location...', true);
                    navigator.geolocation.watchPosition(
                        recordCoordinates,
                        locationUnavailable,
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );

                    punchForms.forEach(function (form) {
                        form.addEventListener('submit', function (event) {
                            event.preventDefault();
                            setLocationStatus('📍 Verifying your workplace location...', true);
                            navigator.geolocation.getCurrentPosition(
                                function (position) {
                                    if (recordCoordinates(position)) {
                                        form.submit();
                                    }
                                },
                                locationUnavailable,
                                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                            );
                        });
                    });
                }
            }
        });
    </script>
    @endpush
</x-layouts.app>
