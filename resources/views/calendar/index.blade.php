<x-layouts.app title="Master Operational Schedule" :breadcrumbs="['Operations' => '#', 'Calendar' => '']">
    <div class="space-y-4">
        {{-- Interactive Filter & Legend Bar --}}
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-4">
                    <span class="font-semibold uppercase tracking-wider text-[11px] theme-muted">Visible Feeds:</span>
                    @if ($canViewManufacturing)
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="filter-manufacturing" checked class="rounded text-indigo-600 focus:ring-0">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                            <span class="font-medium text-slate-200">Work Orders (MO)</span>
                        </label>
                    @endif
                    @if ($canViewSales)
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="filter-sales" checked class="rounded text-emerald-600 focus:ring-0">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                            <span class="font-medium text-slate-200">Sales Dispatches</span>
                        </label>
                    @endif
                    @if ($canViewPurchasing)
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="filter-purchasing" checked class="rounded text-amber-600 focus:ring-0">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-600"></span>
                            <span class="font-medium text-slate-200">PO Deliveries</span>
                        </label>
                    @endif
                    @if ($canViewProjects)
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="filter-projects" checked class="rounded text-sky-600 focus:ring-0">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-sky-600"></span>
                            <span class="font-medium text-slate-200">Milestones</span>
                        </label>
                    @endif
                    @if (! $canViewManufacturing && ! $canViewSales && ! $canViewPurchasing && ! $canViewProjects)
                        <span class="theme-muted italic text-[11px]">No operational feeds assigned to your role</span>
                    @endif
                </div>

                <div class="theme-muted text-[11px]">
                    Click any scheduled item to open its direct operational cockpit.
                </div>
            </div>
        </x-card>

        {{-- Calendar Canvas Card --}}
        <x-card>
            <div id="calendar-container" class="min-h-[700px] text-xs"></div>
        </x-card>
    </div>

    {{-- FullCalendar Assets --}}
    <script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}" onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js';"></script>
    <style>
        .fc { --fc-border-color: rgba(148, 163, 184, 0.2); }
        .fc .fc-toolbar-title { font-size: 1rem; font-weight: 700; color: inherit; }
        .fc .fc-button-primary { background-color: #4f46e5; border-color: #4338ca; font-size: 11px; text-transform: uppercase; font-weight: 600; padding: 4px 10px; }
        .fc .fc-button-primary:hover { background-color: #4338ca; }
        .fc .fc-button-primary:disabled { background-color: #94a3b8; border-color: #94a3b8; }
        .fc-event { border-radius: 4px; padding: 2px 4px; font-size: 10.5px; cursor: pointer; transition: transform 0.1s ease; }
        .fc-event:hover { transform: scale(1.02); }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('calendar-container');
            let allEvents = [];

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: '{{ route('calendar.events') }}',
                eventClick: function(info) {
                    if (info.event.url) {
                        info.jsEvent.preventDefault();
                        window.location.href = info.event.url;
                    }
                },
                eventDidMount: function(info) {
                    // Filter handling
                    const domain = info.event.extendedProps.domain;
                    const checkbox = document.getElementById(`filter-${domain}`);
                    if (checkbox && !checkbox.checked) {
                        info.el.style.display = 'none';
                    }
                }
            });

            calendar.render();

            // Bind filter toggle listeners
            ['manufacturing', 'sales', 'purchasing', 'projects'].forEach(domain => {
                const cb = document.getElementById(`filter-${domain}`);
                if (cb) {
                    cb.addEventListener('change', () => calendar.refetchEvents());
                }
            });
        });
    </script>
</x-layouts.app>