@extends('layouts.app')

@section('title', 'Commercial Activity & Deal Velocity Calendar')

@section('content')
{{-- FullCalendar Core & Plugins Bundle (Local package with CDN fallback, no external CSS required) --}}
<script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}" onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js';"></script>

<div x-data="crmCalendarComponent"
     data-events-url="{{ route('crm.calendar.events') }}"
     data-reschedule-url="{{ url('/crm/calendar/reschedule') }}"
     class="space-y-5">
    {{-- Top Bento Header & KPI Cards --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-fuchsia-500 animate-pulse"></span>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Commercial Activity & Deal Velocity Calendar</h1>
            </div>
            <p class="text-xs theme-muted mt-1">Cross-territory CRM schedule tracking client calls, product demos, site visits, and estimated closing horizons.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('crm.pipeline') }}" class="theme-card border px-3 py-1.5 rounded-lg text-xs font-medium hover:border-slate-500 transition-colors flex items-center gap-1.5">
                <span>📊</span> <span>Pipeline Kanban</span>
            </a>
            <a href="{{ route('crm.leads.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5">
                <span>+</span> <span>New Lead</span>
            </a>
        </div>
    </div>

    {{-- Top Metrics Overview --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="theme-card border p-3.5 rounded-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-500 text-lg shrink-0">
                🖥️
            </div>
            <div>
                <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Scheduled Demos This Month</div>
                <div class="text-lg font-black text-slate-900 dark:text-slate-100 mt-0.5" id="metric-demos-count">{{ $scheduledDemosMonth ?? 0 }}</div>
            </div>
        </div>

        <div class="theme-card border p-3.5 rounded-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-500 text-lg shrink-0">
                📅
            </div>
            <div>
                <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Meetings Due This Week</div>
                <div class="text-lg font-black text-slate-900 dark:text-slate-100 mt-0.5" id="metric-meetings-count">{{ $meetingsDueWeek ?? 0 }}</div>
            </div>
        </div>

        <div class="theme-card border p-3.5 rounded-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 text-lg shrink-0">
                💰
            </div>
            <div>
                <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Expected Pipeline Value Closing</div>
                <div class="text-lg font-black text-amber-600 dark:text-amber-400 mt-0.5" id="metric-closing-val">₹{{ number_format($expectedPipelineValue ?? 0, 0) }}</div>
            </div>
        </div>
    </div>

    {{-- Filter Bar & Interactive Legend --}}
    <div class="theme-card border p-3.5 rounded-xl space-y-3">
        {{-- Sales Rep Filter Pills (If Admin or Multi-rep manager) --}}
        @if (($canViewAllReps ?? false) || auth()->user()?->can('crm.lead.view_all') || auth()->user()?->isAdmin())
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-[10px] theme-muted font-bold uppercase tracking-wider mr-1">Filter Rep:</span>
                <button type="button" @click="filterByRep('')" 
                        :class="selectedRep === '' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'theme-card text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all cursor-pointer">
                    All Staff
                </button>
                @foreach ($salesReps ?? [] as $rep)
                    <button type="button" @click="filterByRep('{{ $rep->id }}')" 
                            :class="selectedRep === '{{ $rep->id }}' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'theme-card text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white'"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1 cursor-pointer">
                        <span>👤</span> <span>{{ $rep->name }}</span>
                    </button>
                @endforeach
            </div>
        @else
            <div class="text-xs theme-muted">Showing events assigned to: <strong class="text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</strong></div>
        @endif

        {{-- Activity Type Filter Pills (Clickable Filter Buttons) --}}
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-inherit text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] theme-muted font-bold uppercase tracking-wider mr-1">Filter Type:</span>
                <button type="button" @click="filterByType('')"
                        :class="selectedType === '' ? 'bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 font-bold shadow-xs' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-slate-400'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all cursor-pointer">
                    All Activities
                </button>
                <button type="button" @click="filterByType('meeting')"
                        :class="selectedType === 'meeting' ? 'bg-sky-600 text-white font-bold shadow-xs border-sky-600' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-sky-500'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> <span>Meeting</span>
                </button>
                <button type="button" @click="filterByType('call')"
                        :class="selectedType === 'call' ? 'bg-emerald-600 text-white font-bold shadow-xs border-emerald-600' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-emerald-500'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> <span>Call</span>
                </button>
                <button type="button" @click="filterByType('demo')"
                        :class="selectedType === 'demo' ? 'bg-purple-600 text-white font-bold shadow-xs border-purple-600' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-purple-500'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> <span>Demo</span>
                </button>
                <button type="button" @click="filterByType('site_visit')"
                        :class="selectedType === 'site_visit' ? 'bg-amber-600 text-white font-bold shadow-xs border-amber-600' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-amber-500'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> <span>Site Visit</span>
                </button>
                <button type="button" @click="filterByType('deal')"
                        :class="selectedType === 'deal' ? 'bg-yellow-600 text-white font-bold shadow-xs border-yellow-600' : 'theme-card text-slate-700 dark:text-slate-300 hover:border-yellow-600'"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700/60 text-[11px] transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-full bg-yellow-600"></span> <span>Close Target</span>
                </button>
            </div>

            <div class="text-[11px] theme-muted italic hidden sm:block">
                Click any filter pill or calendar event to inspect
            </div>
        </div>
    </div>

    {{-- Main Calendar Viewport --}}
    <div class="theme-card border rounded-2xl p-4 shadow-xl">
        <div id="calendar" class="min-h-[720px]"></div>
    </div>

    {{-- Sliding Event Detail Drawer (Hidden by Default via x-cloak, Matches Active ERP Theme) --}}
    <div x-cloak x-show="drawerOpen" class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="drawerOpen" 
             x-transition:enter="ease-in-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in-out duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeDrawer()" 
             class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity"></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div x-show="drawerOpen" 
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="pointer-events-auto w-screen max-w-md theme-card border-l shadow-2xl flex flex-col">
                
                {{-- Drawer Header --}}
                <div class="p-5 border-b flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20" x-text="activeEvent.badge || 'ACTIVITY'"></span>
                            <span class="text-xs theme-muted" x-show="activeEvent.startFormatted" x-text="activeEvent.startFormatted"></span>
                        </div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100" id="slide-over-title" x-text="activeEvent.title || 'Event Details'"></h2>
                    </div>
                    <button type="button" @click="closeDrawer()" class="theme-muted hover:text-slate-900 dark:hover:text-slate-100 p-1 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Drawer Body Content --}}
                <div class="p-5 overflow-y-auto flex-1 space-y-4 text-xs">
                    {{-- Status Banner --}}
                    <div class="p-3 rounded-xl border border-indigo-500/20 bg-indigo-500/5 space-y-1">
                        <div class="text-[11px] font-bold text-indigo-400" x-text="activeEvent.statusTitle"></div>
                        <div class="text-[11px] theme-muted" x-text="activeEvent.statusSub"></div>
                    </div>

                    {{-- Target Organization / Lead Link --}}
                    <div class="space-y-1">
                        <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Associated Corporate Lead</span>
                        <div class="p-3 rounded-lg theme-card border flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-900 dark:text-slate-100" x-text="activeEvent.companyName || '—'"></div>
                                <div class="text-[11px] theme-muted" x-show="activeEvent.leadNumber" x-text="'Ref: ' + activeEvent.leadNumber"></div>
                            </div>
                            <template x-if="activeEvent.leadId">
                                <a :href="'/crm/leads/' + activeEvent.leadId" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium text-xs flex items-center gap-1">
                                    <span>View Lead</span> <span>&rarr;</span>
                                </a>
                            </template>
                        </div>
                    </div>

                    {{-- Contact & Assignment Details --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-lg theme-card border space-y-0.5">
                            <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Contact Person</span>
                            <div class="font-medium text-slate-900 dark:text-slate-100" x-text="activeEvent.contactName || '—'"></div>
                        </div>
                        <div class="p-3 rounded-lg theme-card border space-y-0.5">
                            <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Account Executive</span>
                            <div class="font-medium text-slate-900 dark:text-slate-100" x-text="activeEvent.repName || '—'"></div>
                        </div>
                    </div>

                    {{-- Contact Channels --}}
                    <div class="grid grid-cols-2 gap-3" x-show="activeEvent.phone || activeEvent.email">
                        <div class="p-3 rounded-lg theme-card border space-y-0.5" x-show="activeEvent.phone">
                            <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Phone</span>
                            <div>
                                <a :href="'tel:' + activeEvent.phone" class="text-indigo-600 dark:text-indigo-400 hover:underline font-mono" x-text="activeEvent.phone"></a>
                            </div>
                        </div>
                        <div class="p-3 rounded-lg theme-card border space-y-0.5" x-show="activeEvent.email">
                            <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Email</span>
                            <div>
                                <a :href="'mailto:' + activeEvent.email" class="text-indigo-600 dark:text-indigo-400 hover:underline truncate block" x-text="activeEvent.email"></a>
                            </div>
                        </div>
                    </div>

                    {{-- Deal Value (If milestone close event) --}}
                    <template x-if="activeEvent.isDeal">
                        <div class="p-3 rounded-lg border border-amber-500/20 bg-amber-500/5 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Estimated Revenue</span>
                                <span class="text-sm font-black text-amber-600 dark:text-amber-400 font-mono" x-text="activeEvent.dealValueFormatted"></span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] theme-muted">
                                <span>Closing Probability</span>
                                <span class="font-mono font-semibold" x-text="activeEvent.probability + '%'"></span>
                            </div>
                        </div>
                    </template>

                    {{-- Notes / Agenda --}}
                    <div class="space-y-1" x-show="activeEvent.description">
                        <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Activity Agenda / Notes</span>
                        <div class="p-3 rounded-lg theme-card border text-[11px] theme-muted leading-relaxed" x-text="activeEvent.description"></div>
                    </div>

                    {{-- Reschedule Action Form --}}
                    <div class="pt-3 border-t space-y-2">
                        <span class="text-[10px] theme-muted uppercase font-bold tracking-wider">Quick Reschedule Event</span>
                        <div class="flex items-center gap-2">
                            <input type="datetime-local" x-model="newDateTime" class="theme-input rounded-lg px-2.5 py-1.5 text-xs w-full">
                            <button type="button" @click="submitReschedule()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shrink-0 transition-colors cursor-pointer">
                                Update
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Drawer Footer --}}
                <div class="p-4 border-t flex items-center justify-between gap-2">
                    <button type="button" @click="closeDrawer()" class="theme-card border px-3 py-1.5 rounded-lg text-xs font-medium hover:border-slate-500 transition-colors cursor-pointer">
                        Close
                    </button>
                    <template x-if="activeEvent.leadId">
                        <a :href="'/crm/leads/' + activeEvent.leadId" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-lg text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5">
                            <span>Open Lead Cockpit</span> <span>&rarr;</span>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    [x-cloak] {
        display: none !important;
    }

    /* Adaptive Theme Styling for FullCalendar */
    .fc {
        --fc-border-color: rgba(148, 163, 184, 0.25);
        --fc-page-bg-color: transparent;
        --fc-neutral-bg-color: rgba(148, 163, 184, 0.05);
        --fc-list-event-hover-bg-color: rgba(99, 102, 241, 0.1);
        --fc-today-bg-color: rgba(99, 102, 241, 0.08);
        font-family: inherit;
        color: inherit;
    }

    /* Dark Modes */
    html.dark .fc,
    html[data-theme="glass"] .fc,
    html[data-theme="clay"] .fc,
    html[data-theme="bento"] .fc,
    html[data-theme="swiss"] .fc {
        --fc-border-color: rgba(255, 255, 255, 0.1);
        --fc-neutral-bg-color: rgba(255, 255, 255, 0.03);
        --fc-today-bg-color: rgba(99, 102, 241, 0.15);
    }

    .fc .fc-toolbar-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: inherit;
    }

    /* FullCalendar Buttons */
    .fc .fc-button {
        background-color: #4f46e5 !important;
        border: 1px solid #4338ca !important;
        color: #ffffff !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        text-transform: capitalize;
        border-radius: 0.5rem !important;
        padding: 0.35rem 0.75rem !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05) !important;
        transition: background-color 0.15s ease, transform 0.05s ease;
        opacity: 1 !important;
    }

    .fc .fc-button:hover {
        background-color: #4338ca !important;
        border-color: #3730a3 !important;
    }

    .fc .fc-button-active {
        background-color: #3730a3 !important;
        border-color: #312e81 !important;
    }

    .fc .fc-button-primary:disabled {
        background-color: #94a3b8 !important;
        border-color: #94a3b8 !important;
        opacity: 0.6 !important;
        cursor: not-allowed;
    }

    /* Column Headers & Day Numbers */
    .fc .fc-col-header-cell-cushion {
        color: inherit;
        opacity: 0.75;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 8px 4px !important;
        text-decoration: none !important;
    }

    .fc .fc-daygrid-day-number {
        color: inherit;
        opacity: 0.85;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 6px !important;
        text-decoration: none !important;
    }

    .fc-theme-standard td, .fc-theme-standard th {
        border-color: var(--fc-border-color) !important;
    }

    .fc-theme-standard .fc-scrollgrid {
        border-color: var(--fc-border-color) !important;
    }

    /* Events Styling - Solid High-Contrast Badge Pills */
    .fc-event {
        cursor: pointer;
        border-radius: 6px;
        padding: 2px 6px;
        font-size: 0.72rem;
        font-weight: 600;
        border: none !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        transition: transform 0.1s ease, box-shadow 0.1s ease;
    }

    .fc-event:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.25);
    }

    .fc-event .fc-event-main,
    .fc-event .fc-event-title,
    .fc-event .fc-event-time,
    .fc-daygrid-block-event .fc-event-title,
    .fc-daygrid-block-event .fc-event-time {
        color: #ffffff !important;
        font-weight: 600;
    }

    .fc-daygrid-dot-event,
    .fc-daygrid-dot-event *,
    .fc-daygrid-dot-event .fc-event-title,
    .fc-daygrid-dot-event .fc-event-time {
        color: #0f172a !important;
    }
    html.dark .fc-daygrid-dot-event,
    html.dark .fc-daygrid-dot-event *,
    html.dark .fc-daygrid-dot-event .fc-event-title,
    html.dark .fc-daygrid-dot-event .fc-event-time {
        color: #f8fafc !important;
    }
</style>

@endsection
