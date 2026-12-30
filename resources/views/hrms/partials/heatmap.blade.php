{{-- 52-Week GitHub-Style Productivity & Attendance Heatmap with Month Headers and Day Inspector --}}
@php
    $weeksCount = count($heatmapData['weeks'] ?? []);
    $colWidthPx = 17; // 14px square + 3px gap
@endphp

<div id="hrms-heatmap-container" class="space-y-3">
    {{-- Heatmap Matrix Scroll Area --}}
    <div class="overflow-x-auto pb-2">
        <div class="inline-block min-w-full">
            {{-- Month Labels Row --}}
            <div class="flex items-center">
                {{-- Spacer for Weekday labels (Mon, Wed, Fri) --}}
                <div class="w-7 shrink-0"></div>

                {{-- Month Header Markers --}}
                <div class="relative h-4 text-[10px] font-semibold theme-muted select-none" style="width: {{ $weeksCount * $colWidthPx }}px;">
                    @foreach($heatmapData['months'] ?? [] as $m)
                        <span class="absolute tracking-wider uppercase text-[9.5px]" style="left: {{ $m['col'] * $colWidthPx }}px;">
                            {{ $m['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Heatmap Grid (7 rows x 52/53 columns) --}}
            <div class="flex items-start mt-1">
                {{-- Day-of-Week Side Labels --}}
                <div class="w-7 shrink-0 grid grid-rows-7 gap-[3px] text-[9px] font-semibold theme-muted pr-1.5 select-none leading-[14px]">
                    <span class="h-3.5 flex items-center">Mon</span>
                    <span class="h-3.5"></span>
                    <span class="h-3.5 flex items-center">Wed</span>
                    <span class="h-3.5"></span>
                    <span class="h-3.5 flex items-center">Fri</span>
                    <span class="h-3.5"></span>
                    <span class="h-3.5 flex items-center">Sun</span>
                </div>

                {{-- 52/53 Week Columns --}}
                <div class="flex gap-[3px]">
                    @foreach($heatmapData['weeks'] ?? [] as $weekIndex => $week)
                        <div class="grid grid-rows-7 gap-[3px] shrink-0">
                            @foreach($week as $dayIndex => $day)
                                @php
                                    $intensity = $day['intensity'] ?? 0;
                                    $colorClass = match($intensity) {
                                        1 => 'bg-emerald-500/30 border-emerald-500/40 hover:bg-emerald-500/45',
                                        2 => 'bg-emerald-500/55 border-emerald-500/60 hover:bg-emerald-500/70',
                                        3 => 'bg-emerald-500/80 border-emerald-500/90 hover:bg-emerald-500/95',
                                        4 => 'bg-emerald-500 border-emerald-400 shadow-2xs hover:brightness-110',
                                        default => 'bg-slate-200 dark:bg-slate-800/80 border-slate-300/50 dark:border-slate-700/60 hover:border-indigo-400',
                                    };

                                    if ($day['is_today'] ?? false) {
                                        $colorClass .= ' ring-2 ring-indigo-500 ring-offset-1 dark:ring-offset-slate-900';
                                    }
                                @endphp

                                <button type="button"
                                        class="w-3.5 h-3.5 rounded-[2px] border transition-transform duration-100 hover:scale-125 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer {{ $colorClass }}"
                                        data-day="{{ json_encode($day) }}"
                                        @click="inspectDay({{ json_encode($day) }})"
                                        onclick="openHrmsDayInspector(this)"
                                        title="{{ $day['tooltip'] ?? $day['date'] }}">
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Heatmap Footer: Legend & Metric Badges --}}
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs pt-2 border-t border-inherit">
        <div class="flex items-center gap-3">
            <span class="text-[11px] theme-muted font-medium">Daily Shift &amp; Task Velocity</span>
            <div class="flex items-center gap-1.5 text-[10px] theme-muted select-none">
                <span>Less</span>
                <span class="w-3 h-3 rounded-[2px] bg-slate-200 dark:bg-slate-800 border border-slate-300 dark:border-slate-700"></span>
                <span class="w-3 h-3 rounded-[2px] bg-emerald-500/30 border border-emerald-500/40"></span>
                <span class="w-3 h-3 rounded-[2px] bg-emerald-500/55 border border-emerald-500/60"></span>
                <span class="w-3 h-3 rounded-[2px] bg-emerald-500/80 border border-emerald-500/90"></span>
                <span class="w-3 h-3 rounded-[2px] bg-emerald-500 border border-emerald-400"></span>
                <span>More</span>
            </div>
        </div>

        <div class="flex items-center gap-2 text-[11px] font-mono">
            <span class="px-2 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-inherit">
                ⚡ {{ $heatmapData['stats']['total_logged_hours'] ?? 0 }}h logged
            </span>
            <span class="px-2 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-inherit">
                🔥 {{ $heatmapData['stats']['streak_days'] ?? 0 }} day streak
            </span>
            <span class="px-2 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-inherit">
                ✅ {{ $heatmapData['stats']['tasks_done'] ?? 0 }} tasks
            </span>
        </div>
    </div>
</div>

{{-- Slide-Over Day Inspector Drawer Modal --}}
<div id="modal-day-inspector" class="hidden fixed inset-0 z-50 overflow-hidden bg-black/60 backdrop-blur-xs flex justify-end transition-opacity">
    <div class="theme-card w-full max-w-md h-full shadow-2xl border-l flex flex-col justify-between overflow-y-auto transform transition-transform duration-200 p-6">
        <div class="space-y-5">
            {{-- Drawer Header --}}
            <div class="flex items-start justify-between pb-3 border-b border-inherit">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted">Shift Telemetry &amp; Deliverables Inspector</span>
                    <h3 id="inspector-date-banner" class="text-base font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                        Date Details
                    </h3>
                </div>
                <button type="button" onclick="closeHrmsDayInspector()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl font-bold leading-none cursor-pointer">
                    &times;
                </button>
            </div>

            {{-- Status Banner --}}
            <div id="inspector-status-card" class="p-3.5 rounded-xl border flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Attendance State</div>
                    <div id="inspector-status-label" class="text-sm font-bold mt-0.5 capitalize">
                        Present
                    </div>
                </div>
                <span id="inspector-status-badge" class="px-2.5 py-1 rounded-full text-[11px] font-bold font-mono">
                    Verified
                </span>
            </div>

            {{-- Shift Telemetry Bento --}}
            <div class="grid grid-cols-3 gap-2.5">
                <div class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit">
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted block">Punch In</span>
                    <span id="inspector-checkin" class="text-xs font-mono font-bold text-slate-900 dark:text-slate-100 mt-1 block">
                        --:--
                    </span>
                </div>

                <div class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit">
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted block">Punch Out</span>
                    <span id="inspector-checkout" class="text-xs font-mono font-bold text-slate-900 dark:text-slate-100 mt-1 block">
                        --:--
                    </span>
                </div>

                <div class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit">
                    <span class="text-[10px] font-bold uppercase tracking-wider theme-muted block">Shift Total</span>
                    <span id="inspector-hours" class="text-xs font-mono font-bold text-indigo-600 dark:text-indigo-400 mt-1 block">
                        0.0h
                    </span>
                </div>
            </div>

            {{-- Biometric / IP Audit Stamp --}}
            <div class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-sm">🌐</span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Audit IP / Terminal</div>
                        <div id="inspector-ip" class="font-mono text-slate-800 dark:text-slate-200 font-semibold mt-0.5">
                            Local Terminal
                        </div>
                    </div>
                </div>
                <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20 font-bold">
                    Logged
                </span>
            </div>

            {{-- Tasks Completed on this Date --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold uppercase tracking-wider text-[10px] theme-muted">Completed Deliverables</span>
                    <span id="inspector-tasks-count" class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5">
                        0 tasks
                    </span>
                </div>

                <div id="inspector-tasks-list" class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    {{-- Dynamically populated --}}
                </div>
            </div>

            {{-- Shift Notes & Audit Remarks --}}
            <div class="space-y-1">
                <span class="font-bold uppercase tracking-wider text-[10px] theme-muted block">Shift Remarks / Supervisor Notes</span>
                <div id="inspector-notes" class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit text-xs text-slate-700 dark:text-slate-300 italic min-h-[50px]">
                    No remarks recorded for this date.
                </div>
            </div>
        </div>

        {{-- Drawer Close Action --}}
        <div class="pt-4 border-t border-inherit mt-4">
            <button type="button" onclick="closeHrmsDayInspector()" class="w-full theme-card border py-2.5 px-4 rounded-xl text-xs font-bold hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                Close Inspector
            </button>
        </div>
    </div>
</div>

<script>
    function openHrmsDayInspector(btn) {
        try {
            const data = JSON.parse(btn.getAttribute('data-day'));
            if (!data) return;

            document.getElementById('inspector-date-banner').textContent = data.date_formatted || data.date;
            
            // Format status badge & style
            const statusCard = document.getElementById('inspector-status-card');
            const statusLabel = document.getElementById('inspector-status-label');
            const statusBadge = document.getElementById('inspector-status-badge');
            
            const rawStatus = (data.status || 'pending').toLowerCase();
            const statusDisplay = rawStatus.replace('_', ' ');
            statusLabel.textContent = statusDisplay;

            if (rawStatus === 'present') {
                statusBadge.textContent = 'Full Day Shift';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/5 flex items-center justify-between';
            } else if (rawStatus === 'late') {
                statusBadge.textContent = 'Late Arrival';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/5 flex items-center justify-between';
            } else if (rawStatus === 'half_day') {
                statusBadge.textContent = 'Half Day (<5h)';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-purple-500/15 text-purple-700 dark:text-purple-400 border border-purple-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-purple-500/30 bg-purple-500/5 flex items-center justify-between';
            } else if (rawStatus === 'rest_day') {
                statusBadge.textContent = 'Rest / Weekend';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-slate-500/30 bg-black/5 dark:bg-white/5 flex items-center justify-between';
            } else if (rawStatus === 'absent') {
                statusBadge.textContent = 'No Punch Record';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-rose-500/30 bg-rose-500/5 flex items-center justify-between';
            } else {
                statusBadge.textContent = 'Pending';
                statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold font-mono bg-slate-500/15 text-slate-700 dark:text-slate-400 border border-slate-500/30';
                statusCard.className = 'p-3.5 rounded-xl border border-inherit bg-black/5 dark:bg-white/5 flex items-center justify-between';
            }

            document.getElementById('inspector-checkin').textContent = data.check_in || '—';
            document.getElementById('inspector-checkout').textContent = data.check_out || '—';
            document.getElementById('inspector-hours').textContent = (parseFloat(data.total_hours) || 0).toFixed(1) + 'h';
            document.getElementById('inspector-ip').textContent = data.ip_address || 'System Punch / Remote';
            document.getElementById('inspector-notes').textContent = data.notes || 'No remarks recorded for this date.';

            // Render tasks list
            const tasksListEl = document.getElementById('inspector-tasks-list');
            tasksListEl.innerHTML = '';
            const tasks = data.tasks || [];
            document.getElementById('inspector-tasks-count').textContent = tasks.length + ' tasks';

            if (tasks.length === 0) {
                tasksListEl.innerHTML = '<p class="text-[11px] theme-muted italic p-2 rounded-lg bg-black/5 dark:bg-white/5">No completed sprint deliverables on this date.</p>';
            } else {
                tasks.forEach(t => {
                    const taskItem = document.createElement('div');
                    taskItem.className = 'p-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit flex items-start justify-between gap-2 text-xs';
                    taskItem.innerHTML = `
                        <div>
                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30">${t.code}</span>
                            <div class="font-semibold text-slate-900 dark:text-slate-100 mt-1">${t.title}</div>
                        </div>
                        <span class="text-[9px] font-mono uppercase px-1.5 py-0.5 rounded font-bold bg-slate-500/10 theme-muted">${t.priority || 'medium'}</span>
                    `;
                    tasksListEl.appendChild(taskItem);
                });
            }

            document.getElementById('modal-day-inspector').classList.remove('hidden');
        } catch (e) {
            console.error('Failed to open day inspector:', e);
        }
    }

    function closeHrmsDayInspector() {
        const modal = document.getElementById('modal-day-inspector');
        if (modal) modal.classList.add('hidden');
    }

    function inspectDay(data) {
        openHrmsDayInspector(data);
    }
    window.inspectDay = inspectDay;

    // Close on Escape or click outside
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeHrmsDayInspector();
    });
    document.getElementById('modal-day-inspector')?.addEventListener('click', function (e) {
        if (e.target === this) closeHrmsDayInspector();
    });
</script>
