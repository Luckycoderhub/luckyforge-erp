<x-layouts.app title="Shift Timings & Geofenced Perimeters" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Shifts & Geofences' => '']">
    {{-- Free map stack: Leaflet + OpenStreetMap (no API key, no billing) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        [x-cloak] { display: none !important; }
        .gf-map { background: #dbe4ee; font-family: inherit; z-index: 0; }
        .gf-map .leaflet-control-zoom { border: 0 !important; border-radius: 12px; overflow: hidden; box-shadow: 0 6px 20px rgba(2, 6, 23, .25); }
        .gf-map .leaflet-control-zoom a { width: 34px; height: 34px; line-height: 34px; color: #334155; }
        .gf-map .leaflet-popup-content-wrapper { border-radius: 14px; box-shadow: 0 12px 30px rgba(2, 6, 23, .3); }
        .gf-map .leaflet-popup-content { margin: 12px 14px; font-size: 12px; line-height: 1.45; }
        .gf-map .leaflet-control-attribution { font-size: 10px; background: rgba(255, 255, 255, .75); }
        .dark .gf-street-tiles { filter: invert(1) hue-rotate(180deg) brightness(.92) contrast(.92) saturate(.8); }
        .gf-pin-wrap { background: none; border: 0; }
        .gf-pin { width: 34px; height: 34px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: linear-gradient(135deg, #10b981, #0891b2); border: 3px solid #fff; box-shadow: 0 8px 18px rgba(2, 6, 23, .4); display: flex; align-items: center; justify-content: center; }
        .gf-pin span { width: 10px; height: 10px; border-radius: 50%; background: #fff; }
    </style>

    @php
        // Slim, safe payload for the map (does not touch your controller or models)
        $geofenceMapData = $geofences->map(fn ($g) => [
            'id'     => $g->id,
            'name'   => $g->name,
            'lat'    => (float) $g->latitude,
            'lng'    => (float) $g->longitude,
            'radius' => (int) $g->radius_meters,
            'active' => (bool) $g->is_active,
        ])->values();
    @endphp

    <div x-data="hrmsShiftMaster()" class="space-y-6">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-cyan-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xl border border-indigo-500/30 shrink-0">
                    ⏱️
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex flex-wrap items-center gap-2">
                        Shift Timings & Office Geofence Master
                        <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-semibold">Live map · Haversine</span>
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Set shift schedules and grace periods, assign staff, and draw GPS boundaries on a real map.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start md:self-auto">
                <button type="button" @click="createShiftModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>New Shift Timing</span>
                </button>
                <button type="button" @click="openCreateGeofence()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Establish Geofence</span>
                </button>
            </div>
        </div>

        {{-- Overview Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Configured Shifts</span>
                    <span class="text-indigo-500 font-bold">📋 Active</span>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                    {{ $shifts->count() }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    {{ $shifts->where('is_active', true)->count() }} shifts accepting attendance
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Geofenced Zones</span>
                    <span class="text-emerald-500 font-bold">📍 Boundaries</span>
                </div>
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $geofences->count() }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Office & plant perimeters active
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Standard Grace</span>
                    <span class="text-amber-500 font-bold">⏳ Cutoff</span>
                </div>
                <div class="text-2xl font-bold text-amber-500">
                    {{ $shifts->first()?->grace_period_minutes ?? 15 }} <span class="text-sm font-normal text-slate-500">mins</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Late arrival threshold buffer
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Validation Algorithm</span>
                    <span class="text-cyan-500 font-bold">🌐 Math</span>
                </div>
                <div class="text-lg font-bold text-slate-900 dark:text-slate-100">
                    Haversine Great-Circle
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Radius threshold: 200m allowance
                </div>
            </div>
        </div>

        {{-- Section 1: Shifts Master --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
            <div class="p-4 border-b flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/30">
                <div class="flex items-center gap-2">
                    <span class="text-lg">⏰</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Shift Timings & Half-Day Rules</h2>
                </div>
                <span class="text-xs text-slate-500">Configured shift profiles &amp; staff roster counts</span>
            </div>

            <div class="erp-table-scroll">
                <table class="w-full text-xs text-left">
                    <thead class="text-slate-500 dark:text-slate-400 font-semibold text-xs border-b bg-slate-50/80 dark:bg-slate-800/40">
                        <tr>
                            <th class="py-3 px-4">Shift name</th>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Working hours</th>
                            <th class="py-3 px-4">Late grace period</th>
                            <th class="py-3 px-4">Day duration thresholds</th>
                            <th class="py-3 px-4">Staff roster</th>
                            <th class="py-3 px-4">Attendance punches</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($shifts as $shift)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                <td class="py-3 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $shift->name }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-[11px]">
                                        {{ $shift->code }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5 font-medium">
                                        <span class="text-indigo-600 dark:text-indigo-400">{{ substr($shift->start_time, 0, 5) }}</span>
                                        <span class="text-slate-400">→</span>
                                        <span class="text-slate-600 dark:text-slate-300">{{ substr($shift->end_time, 0, 5) }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-500 border border-amber-500/20 font-semibold text-[11px]">
                                        +{{ $shift->grace_period_minutes }} mins
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-[11px] text-slate-600 dark:text-slate-400">
                                    <div>Full Day: <strong class="text-slate-900 dark:text-slate-100">{{ $shift->full_day_hours }}h</strong></div>
                                    <div>Half Day: <strong class="text-slate-900 dark:text-slate-100">{{ $shift->half_day_hours }}h</strong></div>
                                </td>
                                <td class="py-3 px-4">
                                    <button type="button"
                                            @click="openAssignStaff({{ json_encode($shift) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 font-semibold text-[11px] border border-indigo-200 dark:border-indigo-800/60 cursor-pointer transition-colors"
                                            title="View / assign employees to this shift">
                                        <span>👥</span>
                                        <span>{{ $shift->employees_count ?? 0 }} assigned</span>
                                    </button>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-500 font-semibold text-[11px]">
                                        {{ $shift->attendances_count }} logs
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($shift->is_active)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 font-semibold text-[10px]">
                                            ● Active
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-500/10 text-slate-500 border border-slate-500/20 font-semibold text-[10px]">
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        @can('hrms.shifts.manage')
                                            <button type="button"
                                                    @click="openAssignStaff({{ json_encode($shift) }})"
                                                    class="px-2.5 py-1 rounded bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-semibold text-[11px] transition-colors cursor-pointer border border-indigo-200 dark:border-indigo-800/60"
                                                    title="Assign Staff Roster">
                                                Roster
                                            </button>

                                            <button type="button"
                                                    @click="openEditShift({{ json_encode($shift) }})"
                                                    class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-[11px] transition-colors cursor-pointer border border-slate-300/40"
                                                    title="Edit shift timings">
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('hrms.shifts.destroy', $shift->id) }}" onsubmit="return confirm('{{ $shift->attendances_count > 0 ? 'Deactivate shift [' . addslashes($shift->name) . ']?' : 'Permanently delete shift [' . addslashes($shift->name) . ']?' }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded {{ $shift->attendances_count > 0 ? 'bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 border border-amber-500/30' : 'bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/30' }} font-semibold text-[11px] transition-colors cursor-pointer"
                                                        title="{{ $shift->attendances_count > 0 ? 'Deactivate Shift' : 'Delete Shift' }}">
                                                    {{ $shift->attendances_count > 0 ? 'Deactivate' : 'Delete' }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-6 text-center text-slate-400">
                                    No shifts configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Section 2: Geofence map + zone list --}}
        <div class="theme-card rounded-2xl border shadow-sm overflow-hidden">
            <div class="p-4 border-b flex flex-wrap items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-900/30">
                <div class="flex items-center gap-2">
                    <span class="text-lg">📍</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Authorized Office & Plant Geofence Perimeters</h2>
                        <p class="text-xs text-slate-500">Select a zone to fly to it. Each circle is the area where punches are accepted.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <div class="inline-flex p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">
                        <button type="button" @click="setOverviewLayer('street')"
                                :class="ovLayer === 'street' ? 'bg-white dark:bg-slate-700 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500'"
                                class="px-3 py-1.5 rounded-md transition-colors cursor-pointer">Street</button>
                        <button type="button" @click="setOverviewLayer('satellite')"
                                :class="ovLayer === 'satellite' ? 'bg-white dark:bg-slate-700 shadow-xs text-slate-900 dark:text-white' : 'text-slate-500'"
                                class="px-3 py-1.5 rounded-md transition-colors cursor-pointer">Satellite</button>
                    </div>
                    <button type="button" @click="fitAll(true)" class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                        Show all zones
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3">
                <div class="lg:col-span-2 relative isolate h-[360px] lg:h-[500px]">
                    <div x-ref="overviewMap" class="gf-map absolute inset-0"></div>

                    <div x-show="mapError" x-cloak class="absolute inset-0 z-[1000] flex items-center justify-center p-6 text-center bg-slate-100 dark:bg-slate-900 text-xs text-slate-500">
                        The map library could not load. Check your internet connection or whether unpkg.com is blocked, then reload the page.
                    </div>

                    @if($geofences->isEmpty())
                        <div class="pointer-events-none absolute inset-x-0 top-4 z-[1000] flex justify-center px-4">
                            <div class="rounded-xl bg-white/95 dark:bg-slate-900/90 backdrop-blur border shadow-lg px-4 py-3 text-xs text-slate-600 dark:text-slate-300 text-center">
                                No geofences yet. Choose <strong>Establish Geofence</strong> to draw your first perimeter.
                            </div>
                        </div>
                    @endif
                </div>

                <div class="border-t lg:border-t-0 lg:border-l max-h-[500px] overflow-y-auto p-3 space-y-2.5">
                    @forelse($geofences as $geofence)
                        <div class="rounded-xl border p-3 bg-slate-50/60 dark:bg-slate-800/30 hover:border-emerald-500/50 transition-colors cursor-pointer"
                             @click="focusGeofence({{ json_encode($geofence->id) }})">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-slate-900 dark:text-slate-100 text-sm truncate">{{ $geofence->name }}</h3>
                                    <p class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $geofence->latitude }}, {{ $geofence->longitude }}</p>
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $geofence->is_active ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/10 text-slate-500' }}">
                                    {{ $geofence->is_active ? '● Live' : 'Inactive' }}
                                </span>
                            </div>

                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 text-[11px] font-bold">
                                    {{ $geofence->radius_meters }} m radius
                                </span>

                                @can('hrms.shifts.manage')
                                    <div class="flex items-center gap-1.5" @click.stop>
                                        <button type="button"
                                                @click="openEditGeofence({{ json_encode($geofence) }})"
                                                class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-300 dark:hover:bg-slate-600 text-[11px] font-semibold transition-colors cursor-pointer border border-inherit">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('hrms.geofences.destroy', $geofence->id) }}" onsubmit="return confirm('Permanently remove geofence perimeter [{{ addslashes($geofence->name) }}]?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-0.5 rounded bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-500/20 text-[11px] font-semibold transition-colors cursor-pointer border border-rose-500/30">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-xs text-slate-400">
                            No geofences created yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Modal: Create Shift --}}
        <div x-show="createShiftModal"
             x-cloak
             id="modal-create-shift"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="createShiftModal = false"
             @keydown.escape.window="createShiftModal = false">
            <div @click.stop class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative">
                <button type="button" @click="createShiftModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-4">
                    <span>⏱️</span> Create Shift Timing
                </h2>

                <form method="POST" action="{{ route('hrms.shifts.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Shift Name *</label>
                            <input type="text" name="name" placeholder="e.g. Morning Plant Shift" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Shift Code *</label>
                            <input type="text" name="code" placeholder="e.g. S-MORN" required class="w-full text-xs rounded-lg border theme-input px-3 py-2 uppercase">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Start Time *</label>
                            <input type="time" name="start_time" required value="09:00" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">End Time *</label>
                            <input type="time" name="end_time" required value="18:00" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Grace Period *</label>
                            <input type="number" name="grace_period_minutes" required value="15" min="0" max="120" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Minutes</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Half Day Hours *</label>
                            <input type="number" step="0.5" name="half_day_hours" required value="4.5" min="1" max="12" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Hours</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Full Day Hours *</label>
                            <input type="number" step="0.5" name="full_day_hours" required value="8.5" min="4" max="18" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Hours</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" name="is_active" id="shift_active" value="1" checked class="rounded border-slate-300 text-indigo-600">
                        <label for="shift_active" class="text-xs text-slate-700 dark:text-slate-300">Set active for daily employee punch clock</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="createShiftModal = false" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white">Save Shift Timing</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Create / Edit Geofence (one modal, interactive map) --}}
        <div x-show="createGeofenceModal || editGeofenceModal"
             x-cloak
             id="modal-geofence"
             class="fixed inset-0 z-50 overflow-y-auto p-3 sm:p-6 bg-slate-950/70 backdrop-blur-sm flex items-start sm:items-center justify-center"
             @click.self="closeGeofenceModal()"
             @keydown.escape.window="closeGeofenceModal()">
            <div @click.stop class="theme-card max-w-6xl w-full rounded-2xl border shadow-xl p-5 sm:p-6 relative">
                <button type="button" @click="closeGeofenceModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer" aria-label="Close">&times;</button>

                <div class="mb-4 pr-8">
                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <span x-text="editGeofenceModal ? '✏️' : '📍'"></span>
                        <span x-text="editGeofenceModal ? 'Edit office / plant geofence' : 'Establish office / plant geofence'"></span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Search for a place, click the map to drop the pin, then drag the pin or the radius slider to fine-tune the zone.
                    </p>
                </div>

                <form method="POST" :action="geofenceFormAction" class="grid grid-cols-1 lg:grid-cols-5 gap-5">
                    @csrf
                    <template x-if="editGeofenceModal"><input type="hidden" name="_method" value="PUT"></template>

                    {{-- Map column --}}
                    <div class="lg:col-span-3 relative isolate rounded-2xl overflow-hidden border h-[360px] lg:h-auto lg:min-h-[540px]">
                        <div x-ref="pickerMap" class="gf-map absolute inset-0"></div>

                        <div x-show="mapError" x-cloak class="absolute inset-0 z-[1000] flex items-center justify-center p-6 text-center bg-slate-100 dark:bg-slate-900 text-xs text-slate-500">
                            The map could not load. You can still type the latitude, longitude and radius manually.
                        </div>

                        {{-- Search --}}
                        <div class="absolute top-3 left-3 right-3 z-[1000]" @keydown.enter.prevent="searchPlace()">
                            <div class="flex items-center gap-2 rounded-xl bg-white/95 dark:bg-slate-900/90 backdrop-blur border shadow-lg pl-3 pr-1.5 py-1.5">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                                <input type="text" x-model="geoQuery" placeholder="Search address, landmark, city, or paste lat, lng"
                                       class="flex-1 min-w-0 bg-transparent outline-none text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 py-1">
                                <button type="button" @click="searchPlace()" :disabled="geoSearching"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-[11px] font-semibold cursor-pointer transition-colors">
                                    <span x-text="geoSearching ? 'Searching…' : 'Search'"></span>
                                </button>
                            </div>

                            <div x-show="geoResults.length || geoSearchMsg" x-cloak class="mt-2 rounded-xl bg-white dark:bg-slate-900 border shadow-xl max-h-56 overflow-y-auto">
                                <template x-for="r in geoResults" :key="r.place_id">
                                    <button type="button" @click="pickResult(r)" class="w-full text-left px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 border-b last:border-b-0 cursor-pointer">
                                        <div class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate" x-text="r.name || String(r.display_name).split(',')[0]"></div>
                                        <div class="text-[11px] text-slate-500 truncate" x-text="r.display_name"></div>
                                    </button>
                                </template>
                                <div x-show="geoSearchMsg" class="px-3 py-2 text-[11px] text-slate-500" x-text="geoSearchMsg"></div>
                            </div>
                        </div>

                        {{-- Layer + locate --}}
                        <div class="absolute bottom-3 left-3 z-[1000] flex items-center gap-2">
                            <div class="inline-flex p-0.5 rounded-xl bg-white/95 dark:bg-slate-900/90 backdrop-blur border shadow-lg text-[11px] font-semibold">
                                <button type="button" @click="setPickerLayer('street')"
                                        :class="pkLayer === 'street' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'text-slate-600 dark:text-slate-300'"
                                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Street</button>
                                <button type="button" @click="setPickerLayer('satellite')"
                                        :class="pkLayer === 'satellite' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'text-slate-600 dark:text-slate-300'"
                                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Satellite</button>
                            </div>
                            <button type="button" @click="locateMe()" :disabled="geoLocating"
                                    class="px-3 py-2 rounded-xl bg-white/95 dark:bg-slate-900/90 backdrop-blur border shadow-lg text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-800 disabled:opacity-60 cursor-pointer transition-colors">
                                <span x-text="geoLocating ? 'Locating…' : 'Use my location'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Form column --}}
                    <div class="lg:col-span-2 flex flex-col gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Geofence Name *</label>
                            <input type="text" name="name" x-model="selectedGeofence.name" placeholder="e.g. Central Corporate Tower & IT Wing" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pin location *</span>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                      :class="hasPin ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400'"
                                      x-text="hasPin ? 'Pin placed' : 'Click the map to place a pin'"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <input type="number" step="0.0000001" name="latitude" x-model="selectedGeofence.latitude" placeholder="Latitude" required class="w-full text-xs font-mono rounded-lg border theme-input px-3 py-2">
                                    <span class="text-[10px] text-slate-400">GPS latitude</span>
                                </div>
                                <div>
                                    <input type="number" step="0.0000001" name="longitude" x-model="selectedGeofence.longitude" placeholder="Longitude" required class="w-full text-xs font-mono rounded-lg border theme-input px-3 py-2">
                                    <span class="text-[10px] text-slate-400">GPS longitude</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Authorized Radial Allowance *</label>
                                <span class="text-[11px] text-slate-500">Covers about <strong class="text-slate-800 dark:text-slate-200" x-text="coverageText"></strong></span>
                            </div>
                            <input type="range" min="10" max="2000" step="10" x-model="selectedGeofence.radius_meters" class="w-full accent-emerald-600">
                            <div class="flex items-center gap-2 mt-1">
                                <input type="number" name="radius_meters" x-model="selectedGeofence.radius_meters" min="10" max="10000" required class="w-28 text-xs rounded-lg border theme-input px-3 py-2">
                                <span class="text-[11px] text-slate-500">meters from the pin</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <template x-for="p in [50, 100, 200, 500, 1000]" :key="p">
                                    <button type="button" @click="selectedGeofence.radius_meters = p"
                                            :class="Number(selectedGeofence.radius_meters) === p ? 'bg-emerald-600 text-white border-emerald-600' : 'hover:bg-slate-100 dark:hover:bg-slate-800'"
                                            class="px-2.5 py-1 rounded-full border text-[11px] font-semibold transition-colors cursor-pointer"
                                            x-text="p + ' m'"></button>
                                </template>
                            </div>
                        </div>

                        <label class="flex items-center justify-between gap-3 rounded-xl border p-3 cursor-pointer">
                            <span>
                                <span class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Enforce on the live punch clock</span>
                                <span class="block text-[11px] text-slate-500">Turn off to pause this perimeter without deleting it.</span>
                            </span>
                            <span class="relative inline-flex shrink-0">
                                <input type="checkbox" name="is_active" id="geofence_active" value="1" :checked="selectedGeofence.is_active" class="peer sr-only">
                                <span class="w-10 h-6 rounded-full bg-slate-300 dark:bg-slate-700 peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 peer-focus-visible:ring-offset-2 transition-colors"></span>
                                <span class="absolute left-0.5 top-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-4"></span>
                            </span>
                        </label>

                        <p class="text-[10px] text-slate-400 leading-relaxed">
                            Map data &copy; OpenStreetMap contributors. Search by OpenStreetMap Nominatim. Satellite imagery by Esri.
                        </p>

                        <div class="flex justify-end gap-2 pt-3 border-t mt-auto">
                            <button type="button" @click="closeGeofenceModal()" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer"
                                    x-text="editGeofenceModal ? 'Save Changes' : 'Establish Geofence'"></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Edit Shift --}}
        <div x-show="editShiftModal"
             x-cloak
             id="modal-edit-shift"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="closeEditShift()"
             @keydown.escape.window="closeEditShift()">
            <div @click.stop class="theme-card max-w-lg w-full rounded-2xl border shadow-xl p-6 relative">
                <button type="button" @click="closeEditShift()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2 mb-4">
                    <span>✏️</span> Edit Shift Timing
                </h2>

                <form id="form-edit-shift" method="POST" :action="'{{ url('/hrms/shifts') }}/' + selectedShift.id" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Shift Name *</label>
                            <input type="text" name="name" x-model="selectedShift.name" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Shift Code *</label>
                            <input type="text" name="code" x-model="selectedShift.code" required class="w-full text-xs rounded-lg border theme-input px-3 py-2 uppercase">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Start Time *</label>
                            <input type="time" name="start_time" x-model="selectedShift.start_time" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">End Time *</label>
                            <input type="time" name="end_time" x-model="selectedShift.end_time" required class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Grace Period *</label>
                            <input type="number" name="grace_period_minutes" x-model="selectedShift.grace_period_minutes" required min="0" max="120" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Minutes</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Half Day Hours *</label>
                            <input type="number" step="0.5" name="half_day_hours" x-model="selectedShift.half_day_hours" required min="1" max="12" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Hours</span>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Full Day Hours *</label>
                            <input type="number" step="0.5" name="full_day_hours" x-model="selectedShift.full_day_hours" required min="4" max="18" class="w-full text-xs rounded-lg border theme-input px-3 py-2">
                            <span class="text-[10px] text-slate-400">Hours</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" name="is_active" id="edit-shift-active" value="1" :checked="selectedShift.is_active" class="rounded border-slate-300 text-indigo-600">
                        <label for="edit-shift-active" class="text-xs text-slate-700 dark:text-slate-300">Set active for daily employee punch clock</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="closeEditShift()" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Assign Staff Roster --}}
        <div x-show="assignStaffModal"
             x-cloak
             id="modal-assign-staff"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="assignStaffModal = false"
             @keydown.escape.window="assignStaffModal = false">
            <div @click.stop class="theme-card max-w-2xl w-full rounded-2xl border shadow-xl p-6 relative max-h-[90vh] flex flex-col">
                <button type="button" @click="assignStaffModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
                <div class="mb-4">
                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <span>👥</span> Assign Employees to Shift: <span class="text-indigo-600 dark:text-indigo-400" x-text="activeRosterShift.name"></span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Select employees enrolled in this work shift. Assigned employees will be evaluated against this shift's start/end hours and grace period.
                    </p>
                </div>

                <form method="POST" :action="'{{ url('/hrms/shifts') }}/' + activeRosterShift.id + '/assign-staff'" class="flex-1 flex flex-col min-h-0">
                    @csrf
                    <input type="hidden" name="sync_exclusive" value="1">

                    <div class="mb-2 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="selectAllEmployees()" class="text-indigo-600 hover:underline font-semibold">Select All</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" @click="deselectAllEmployees()" class="text-slate-500 hover:underline">Clear All</button>
                        </div>
                        <span class="text-slate-500 font-medium">Total available: {{ $allEmployees->count() }} employees</span>
                    </div>

                    <div class="flex-1 overflow-y-auto border rounded-xl divide-y divide-slate-100 dark:divide-slate-800 p-2 space-y-1 bg-slate-50/50 dark:bg-slate-900/20 max-h-80">
                        @forelse($allEmployees as $emp)
                            <label class="flex items-center justify-between p-2 rounded-lg hover:bg-white dark:hover:bg-slate-800 cursor-pointer transition-colors text-xs">
                                <div class="flex items-center gap-3">
                                    <input type="checkbox"
                                           name="employee_ids[]"
                                           value="{{ $emp->id }}"
                                           :checked="isAssigned({{ $emp->id }})"
                                           @change="toggleEmployee({{ $emp->id }})"
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-slate-100">
                                            {{ $emp->full_name }}
                                            <span class="font-mono text-[10.5px] text-slate-500">({{ $emp->employee_code }})</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ $emp->department->name ?? 'General' }}
                                        </div>
                                    </div>
                                </div>
                                <span class="text-[10.5px] font-mono px-2 py-0.5 rounded {{ $emp->shift_id ? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 border border-amber-200 dark:border-amber-800/40' }}">
                                    {{ $emp->shift->name ?? 'Default Company Shift' }}
                                </span>
                            </label>
                        @empty
                            <div class="text-center py-6 text-slate-400 text-xs">
                                No active employees found.
                            </div>
                        @endforelse
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t mt-4">
                        <button type="button" @click="assignStaffModal = false" class="px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs">Update Shift Roster</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function hrmsShiftMaster() {
            // ---- Map internals live outside Alpine's reactive state (Leaflet objects must not be proxied) ----
            const GF = @json($geofenceMapData);
            const DEFAULT_VIEW = { center: [20.5937, 78.9629], zoom: 5 };
            const gm = { ov: null, ovBase: null, ovGroup: null, ovShapes: {}, pk: null, pkBase: null, pkMarker: null, pkCircle: null, pkContext: null };
            let pkReady = false;
            let syncTimer = null;

            const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const makeBase = () => ({
                street: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    className: 'gf-street-tiles',
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
                }),
                satellite: L.layerGroup([
                    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                        maxZoom: 19, maxNativeZoom: 18,
                        attribution: 'Imagery &copy; Esri, Maxar, Earthstar Geographics'
                    }),
                    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                        maxZoom: 19, maxNativeZoom: 18
                    })
                ])
            });

            const swapBase = (map, base, kind) => {
                Object.values(base).forEach((l) => { if (map.hasLayer(l)) map.removeLayer(l); });
                base[kind].addTo(map);
            };

            const newMap = (el) => {
                const map = L.map(el, { zoomControl: false, zoomSnap: 0.5, worldCopyJump: true });
                L.control.zoom({ position: 'bottomright' }).addTo(map);
                map.attributionControl.setPrefix(false);
                map.setView(DEFAULT_VIEW.center, DEFAULT_VIEW.zoom);
                if (window.ResizeObserver) {
                    new ResizeObserver(() => map.invalidateSize()).observe(el);
                }
                return map;
            };

            const pinIcon = () => L.divIcon({
                className: 'gf-pin-wrap',
                html: '<div class="gf-pin"><span></span></div>',
                iconSize: [34, 34],
                iconAnchor: [17, 41]
            });

            const popupHtml = (g) =>
                '<div style="min-width:170px">' +
                '<div style="font-weight:700;font-size:13px;margin-bottom:2px">' + esc(g.name) + '</div>' +
                '<div style="color:#64748b;font-family:ui-monospace,monospace;font-size:11px">' + g.lat.toFixed(6) + ', ' + g.lng.toFixed(6) + '</div>' +
                '<div style="margin-top:6px;font-size:11px">Radius <b>' + g.radius + ' m</b> &middot; ' + (g.active ? 'Live' : 'Inactive') + '</div>' +
                '</div>';

            return {
                createShiftModal: false,
                createGeofenceModal: false,
                editShiftModal: false,
                editGeofenceModal: false,
                assignStaffModal: false,
                assignedIds: [],
                allEmpIds: {{ json_encode($allEmployees->pluck('id')) }},
                selectedShift: {
                    id: '',
                    name: '',
                    code: '',
                    start_time: '',
                    end_time: '',
                    grace_period_minutes: 15,
                    half_day_hours: 4.5,
                    full_day_hours: 8.5,
                    is_active: 1
                },
                selectedGeofence: {
                    id: '',
                    name: '',
                    latitude: '',
                    longitude: '',
                    radius_meters: 200,
                    is_active: 1
                },
                activeRosterShift: { id: '', name: '', employees: [] },

                // map UI state
                mapError: false,
                ovLayer: 'street',
                pkLayer: 'street',
                geoQuery: '',
                geoResults: [],
                geoSearchMsg: '',
                geoSearching: false,
                geoLocating: false,

                // ---------- lifecycle ----------
                init() {
                    if (typeof L === 'undefined') {
                        this.mapError = true;
                        return;
                    }
                    this.$nextTick(() => this.mountOverview());
                    this.$watch('createGeofenceModal', (v) => { if (v) this.mountPicker(); });
                    this.$watch('editGeofenceModal', (v) => { if (v) this.mountPicker(); });
                    this.$watch('selectedGeofence.radius_meters', () => this.syncRadius());
                    const queueSync = () => {
                        clearTimeout(syncTimer);
                        syncTimer = setTimeout(() => this.syncFromFields(), 450);
                    };
                    this.$watch('selectedGeofence.latitude', queueSync);
                    this.$watch('selectedGeofence.longitude', queueSync);
                },

                // ---------- shifts (unchanged behaviour) ----------
                openEditShift(shift) {
                    this.selectedShift = Object.assign({}, shift);
                    if (this.selectedShift.start_time) {
                        this.selectedShift.start_time = this.selectedShift.start_time.substring(0, 5);
                    }
                    if (this.selectedShift.end_time) {
                        this.selectedShift.end_time = this.selectedShift.end_time.substring(0, 5);
                    }
                    this.editShiftModal = true;
                },
                closeEditShift() {
                    this.editShiftModal = false;
                },

                // ---------- geofence modal ----------
                get geofenceFormAction() {
                    return this.editGeofenceModal
                        ? '{{ url('/hrms/geofences') }}/' + this.selectedGeofence.id
                        : '{{ route('hrms.geofences.store') }}';
                },
                get hasPin() {
                    return this.validLL(parseFloat(this.selectedGeofence.latitude), parseFloat(this.selectedGeofence.longitude));
                },
                get coverageText() {
                    const r = parseFloat(this.selectedGeofence.radius_meters) || 0;
                    const area = Math.PI * r * r;
                    return area >= 10000 ? (area / 10000).toFixed(2) + ' hectares' : Math.round(area) + ' m²';
                },

                openCreateGeofence() {
                    this.selectedGeofence = { id: '', name: '', latitude: '', longitude: '', radius_meters: 200, is_active: 1 };
                    this.resetSearch();
                    this.createGeofenceModal = true;
                },
                openEditGeofence(geo) {
                    this.selectedGeofence = Object.assign({}, geo);
                    this.resetSearch();
                    this.editGeofenceModal = true;
                },
                closeGeofenceModal() {
                    pkReady = false;
                    this.createGeofenceModal = false;
                    this.editGeofenceModal = false;
                    this.resetSearch();
                },
                closeEditGeofence() {
                    this.closeGeofenceModal();
                },
                resetSearch() {
                    this.geoQuery = '';
                    this.geoResults = [];
                    this.geoSearchMsg = '';
                },

                // ---------- overview map ----------
                mountOverview() {
                    const el = this.$refs.overviewMap;
                    if (typeof L === 'undefined' || !el || gm.ov) return;
                    gm.ov = newMap(el);
                    gm.ovBase = makeBase();
                    gm.ovBase.street.addTo(gm.ov);
                    gm.ovGroup = L.featureGroup().addTo(gm.ov);

                    GF.forEach((g) => {
                        const color = g.active ? '#10b981' : '#64748b';
                        const circle = L.circle([g.lat, g.lng], {
                            radius: g.radius, color: color, weight: 2, fillColor: color, fillOpacity: 0.18,
                            dashArray: g.active ? null : '6 6'
                        });
                        const dot = L.circleMarker([g.lat, g.lng], { radius: 5, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 });
                        circle.bindPopup(popupHtml(g));
                        dot.bindPopup(popupHtml(g));
                        gm.ovGroup.addLayer(circle);
                        gm.ovGroup.addLayer(dot);
                        gm.ovShapes[g.id] = { circle: circle, dot: dot };
                    });
                    this.fitAll(false);
                },
                setOverviewLayer(kind) {
                    this.ovLayer = kind;
                    if (gm.ov) swapBase(gm.ov, gm.ovBase, kind);
                },
                fitAll(animate) {
                    if (!gm.ov) return;
                    if (GF.length) {
                        gm.ov.fitBounds(gm.ovGroup.getBounds(), { padding: [50, 50], maxZoom: 17, animate: !!animate });
                    } else {
                        gm.ov.setView(DEFAULT_VIEW.center, DEFAULT_VIEW.zoom);
                    }
                },
                focusGeofence(id) {
                    const s = gm.ovShapes[id];
                    if (!s || !gm.ov) return;
                    this.$refs.overviewMap.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    gm.ov.flyToBounds(s.circle.getBounds(), { padding: [60, 60], maxZoom: 18, duration: 0.8 });
                    setTimeout(() => s.dot.openPopup(), 900);
                },

                // ---------- picker map (inside modal) ----------
                mountPicker() {
                    if (typeof L === 'undefined') return;
                    pkReady = false;
                    setTimeout(() => {
                        const el = this.$refs.pickerMap;
                        if (!el) return;
                        if (!gm.pk) {
                            gm.pk = newMap(el);
                            gm.pkBase = makeBase();
                            gm.pkContext = L.layerGroup().addTo(gm.pk);
                            gm.pk.on('click', (e) => {
                                const p = e.latlng.wrap();
                                this.applyPin(p.lat, p.lng, { fly: false });
                            });
                        }
                        swapBase(gm.pk, gm.pkBase, this.pkLayer);
                        gm.pk.invalidateSize();
                        this.drawContext();

                        const lat = parseFloat(this.selectedGeofence.latitude);
                        const lng = parseFloat(this.selectedGeofence.longitude);
                        if (this.validLL(lat, lng)) {
                            this.applyPin(lat, lng, { fly: false, fields: false, fit: true });
                        } else {
                            this.clearPin();
                            if (GF.length) {
                                gm.pk.fitBounds(gm.pkContext.getLayers().length ? L.featureGroup(gm.pkContext.getLayers()).getBounds() : L.latLngBounds([DEFAULT_VIEW.center, DEFAULT_VIEW.center]), { padding: [50, 50], maxZoom: 15, animate: false });
                            } else {
                                gm.pk.setView(DEFAULT_VIEW.center, DEFAULT_VIEW.zoom, { animate: false });
                            }
                        }
                        pkReady = true;
                    }, 80);
                },
                setPickerLayer(kind) {
                    this.pkLayer = kind;
                    if (gm.pk) swapBase(gm.pk, gm.pkBase, kind);
                },
                drawContext() {
                    gm.pkContext.clearLayers();
                    GF.filter((g) => String(g.id) !== String(this.selectedGeofence.id)).forEach((g) => {
                        L.circle([g.lat, g.lng], {
                            radius: g.radius, color: '#64748b', weight: 1.5, dashArray: '5 6',
                            fillColor: '#64748b', fillOpacity: 0.08, interactive: false
                        }).addTo(gm.pkContext);
                    });
                },
                clearPin() {
                    if (gm.pkMarker) { gm.pk.removeLayer(gm.pkMarker); gm.pkMarker = null; }
                    if (gm.pkCircle) { gm.pk.removeLayer(gm.pkCircle); gm.pkCircle = null; }
                },
                validLL(lat, lng) {
                    return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
                },
                radiusValue() {
                    const r = parseFloat(this.selectedGeofence.radius_meters);
                    return Math.min(10000, Math.max(10, Number.isFinite(r) ? r : 200));
                },
                setFields(lat, lng) {
                    const w = L.latLng(lat, lng).wrap();
                    this.selectedGeofence.latitude = w.lat.toFixed(7);
                    this.selectedGeofence.longitude = w.lng.toFixed(7);
                },
                applyPin(lat, lng, opts) {
                    if (!gm.pk) return;
                    const o = Object.assign({ fly: true, fields: true, fit: false }, opts || {});
                    const ll = L.latLng(lat, lng);

                    if (!gm.pkCircle) {
                        gm.pkCircle = L.circle(ll, {
                            radius: this.radiusValue(), color: '#10b981', weight: 2.5,
                            fillColor: '#10b981', fillOpacity: 0.2
                        }).addTo(gm.pk);
                    } else {
                        gm.pkCircle.setLatLng(ll);
                        gm.pkCircle.setRadius(this.radiusValue());
                    }

                    if (!gm.pkMarker) {
                        gm.pkMarker = L.marker(ll, { draggable: true, autoPan: true, icon: pinIcon() }).addTo(gm.pk);
                        gm.pkMarker.on('drag', (e) => {
                            const p = e.target.getLatLng();
                            gm.pkCircle.setLatLng(p);
                            this.setFields(p.lat, p.lng);
                        });
                    } else {
                        gm.pkMarker.setLatLng(ll);
                    }

                    if (o.fields) this.setFields(lat, lng);

                    if (o.fit) {
                        gm.pk.fitBounds(gm.pkCircle.getBounds(), { padding: [50, 50], maxZoom: 18, animate: false });
                    } else if (o.fly) {
                        gm.pk.flyTo(ll, Math.max(gm.pk.getZoom(), 17), { duration: 0.8 });
                    }
                },
                syncRadius() {
                    if (!gm.pkCircle || !gm.pk) return;
                    gm.pkCircle.setRadius(this.radiusValue());
                    if (!gm.pk.getBounds().contains(gm.pkCircle.getBounds())) {
                        gm.pk.fitBounds(gm.pkCircle.getBounds(), { padding: [50, 50], maxZoom: 18 });
                    }
                },
                syncFromFields() {
                    if (!pkReady || !gm.pk) return;
                    const lat = parseFloat(this.selectedGeofence.latitude);
                    const lng = parseFloat(this.selectedGeofence.longitude);
                    if (!this.validLL(lat, lng)) return;
                    if (gm.pkMarker) {
                        const p = gm.pkMarker.getLatLng();
                        if (Math.abs(p.lat - lat) < 1e-6 && Math.abs(p.lng - lng) < 1e-6) return;
                    }
                    this.applyPin(lat, lng, { fly: true, fields: false });
                },

                // ---------- search (OpenStreetMap Nominatim, free) ----------
                async searchPlace() {
                    const q = this.geoQuery.trim();
                    this.geoSearchMsg = '';
                    this.geoResults = [];
                    if (q.length < 3) {
                        this.geoSearchMsg = 'Type at least 3 characters to search.';
                        return;
                    }

                    // Pasted coordinates such as "22.7196, 75.8577" skip the search entirely
                    const m = q.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
                    if (m && this.validLL(parseFloat(m[1]), parseFloat(m[2]))) {
                        this.applyPin(parseFloat(m[1]), parseFloat(m[2]), { fly: true });
                        return;
                    }

                    this.geoSearching = true;
                    try {
                        const res = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=6&q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) throw new Error('bad status');
                        const data = await res.json();
                        this.geoResults = data;
                        if (!data.length) {
                            this.geoSearchMsg = 'No places found. Try adding the city or a nearby landmark.';
                        }
                    } catch (e) {
                        this.geoSearchMsg = 'Search is unavailable right now. You can still click the map or enter coordinates.';
                    } finally {
                        this.geoSearching = false;
                    }
                },
                pickResult(r) {
                    const lat = parseFloat(r.lat);
                    const lng = parseFloat(r.lon);
                    this.geoResults = [];
                    this.geoSearchMsg = '';
                    if (!this.validLL(lat, lng)) return;
                    if (!this.selectedGeofence.name) {
                        this.selectedGeofence.name = String(r.name || String(r.display_name).split(',')[0]).trim();
                    }
                    this.applyPin(lat, lng, { fly: true });
                },
                locateMe() {
                    if (!navigator.geolocation) {
                        this.geoSearchMsg = 'Your browser does not support location access.';
                        return;
                    }
                    this.geoLocating = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.geoLocating = false;
                            this.applyPin(pos.coords.latitude, pos.coords.longitude, { fly: true });
                        },
                        () => {
                            this.geoLocating = false;
                            this.geoSearchMsg = 'Location permission was denied or unavailable (HTTPS is required).';
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                },

                // ---------- roster (unchanged behaviour) ----------
                openAssignStaff(shift) {
                    this.activeRosterShift = shift;
                    this.assignedIds = (shift.employees || []).map(e => e.id);
                    this.assignStaffModal = true;
                },

                isAssigned(id) {
                    return this.assignedIds.includes(id);
                },

                toggleEmployee(id) {
                    const idx = this.assignedIds.indexOf(id);
                    if (idx > -1) {
                        this.assignedIds.splice(idx, 1);
                    } else {
                        this.assignedIds.push(id);
                    }
                },

                selectAllEmployees() {
                    this.assignedIds = [...this.allEmpIds];
                },

                deselectAllEmployees() {
                    this.assignedIds = [];
                }
            };
        }
    </script>
</x-layouts.app>