<x-layouts.app title="Field Service & Machine Breakdown Desk" :breadcrumbs="['Field Service' => route('services.tickets.index'), 'Breakdown Job Cards' => '']">
    <div class="space-y-5">
        {{-- Header & Create Action --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                    <span>Machine Breakdown Desk &amp; Field Work Orders</span>
                </h1>
                <p class="text-xs theme-muted mt-1">Field service telemetry, emergency line-down dispatching, labor and consumed spare parts tracking.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">🖨️</span><span>Print / PDF</span>
                </button>
                <button type="button" data-export-table="service-tickets-table" data-export-filename="service_tickets.csv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">📥</span><span>Export CSV</span>
                </button>
                @can('services.view')
                <a href="{{ route('services.equipment.index') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-amber-400 transition-all flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Customer Equipment</span>
                </a>
                @endcan
                @can('services.catalog.access')
                <a href="{{ route('services.catalog.index') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-indigo-400 transition-all flex items-center gap-1.5">
                    <span>Labor Catalog</span>
                </a>
                @endcan
                @can('services.tickets.create')
                <a href="{{ route('services.tickets.create') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-500 shadow-sm transition-all flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Log Breakdown Incident</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Flash notifications --}}
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
            </div>
        @endif

        {{-- Telemetry KPI Metrics --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Open</div>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total_open'] }}</div>
                <div class="text-[10px] theme-muted mt-0.5">Active field tickets</div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-sky-500">Dispatched</div>
                <div class="text-2xl font-black text-sky-600 dark:text-sky-400 mt-1">{{ $stats['dispatched'] }}</div>
                <div class="text-[10px] theme-muted mt-0.5">Technicians in transit</div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-500">In Progress</div>
                <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ $stats['in_progress'] }}</div>
                <div class="text-[10px] theme-muted mt-0.5">Active machine repairs</div>
            </div>
            <div class="theme-card p-4 rounded-xl border border-rose-200 dark:border-rose-900/50 bg-rose-50/20 shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-ping"></span>
                    <span>Line Down</span>
                </div>
                <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ $stats['line_down'] }}</div>
                <div class="text-[10px] theme-muted mt-0.5">Urgent plant stoppages</div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-500">Completed</div>
                <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['completed'] }}</div>
                <div class="text-[10px] theme-muted mt-0.5">Resolved &amp; Invoiced</div>
            </div>
        </div>

        @php
            $filterKeys = ['status', 'priority', 'customer_id', 'technician_id'];
            $activeFilterCount = count(array_filter(request()->only($filterKeys), fn ($value) => filled($value)));
        @endphp
        <div x-data="{ filtersOpen: {{ $activeFilterCount > 0 ? 'true' : 'false' }} }" class="space-y-3" data-print-hide>
            <div class="flex items-center justify-between gap-3">
                <form method="GET" action="{{ route('services.tickets.index') }}" class="relative w-full max-w-md">
                    <label for="ticket-search" class="sr-only">Search service tickets</label>
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">🔍</span>
                    <input id="ticket-search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search ticket #, machine, plant, customer..."
                           class="theme-input w-full rounded-xl py-2 pl-9 pr-3 text-xs">
                    @foreach(request()->only($filterKeys) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                </form>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        <span>Filters</span>
                        @if($activeFilterCount > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 font-mono text-[10px] text-white">{{ $activeFilterCount }}</span>
                        @endif
                    </button>
                </div>
            </div>

            <div x-show="filtersOpen" x-collapse x-cloak
                 class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/60">
                <form method="GET" action="{{ route('services.tickets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <div>
                        <label for="ticket-status" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Status</label>
                        <select id="ticket-status" name="status" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Statuses</option>
                            <option value="logged" @selected(request('status') === 'logged')>Logged</option>
                            <option value="technician_dispatched" @selected(request('status') === 'technician_dispatched')>Technician Dispatched</option>
                            <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                            <option value="invoiced" @selected(request('status') === 'invoiced')>Invoiced</option>
                        </select>
                    </div>
                    <div>
                        <label for="ticket-priority" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Priority</label>
                        <select id="ticket-priority" name="priority" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Priorities</option>
                            <option value="urgent_line_down" @selected(request('priority') === 'urgent_line_down')>🚨 Urgent Line Down</option>
                            <option value="high" @selected(request('priority') === 'high')>High Priority</option>
                            <option value="normal" @selected(request('priority') === 'normal')>Normal</option>
                        </select>
                    </div>
                    <div>
                        <label for="ticket-customer" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Customer</label>
                        <select id="ticket-customer" name="customer_id" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Customers</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ticket-technician" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Assigned Technician</label>
                        <select id="ticket-technician" name="technician_id" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Technicians</option>
                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected((string) request('technician_id') === (string) $technician->id)>{{ $technician->first_name }} {{ $technician->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200/60 pt-3 dark:border-slate-800 sm:col-span-2 lg:col-span-4">
                        <a href="{{ route('services.tickets.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">Reset</a>
                        <button type="submit" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-indigo-500">Apply Filters</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tickets Registry Table --}}
        <div class="theme-card border rounded-2xl overflow-hidden shadow-xs">
            <div class="erp-table-scroll">
                <table id="service-tickets-table" class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-inherit uppercase font-mono text-[10.5px] text-slate-500">
                        <tr>
                            <th class="py-3 px-4">Ticket Number</th>
                            <th class="py-3 px-4">Machine &amp; Site</th>
                            <th class="py-3 px-4">Customer Plant</th>
                            <th class="py-3 px-4">Priority</th>
                            <th class="py-3 px-4">Assigned Engineer</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Job Total</th>
                            <th data-export-exclude class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($tickets as $ticket)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors {{ $ticket->priority === 'urgent_line_down' && !in_array($ticket->status, ['completed', 'invoiced']) ? 'bg-rose-500/5' : '' }}">
                                <td class="py-3 px-4">
                                    <a href="{{ route('services.tickets.show', $ticket->id) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        {{ $ticket->ticket_number }}
                                    </a>
                                    <div class="text-[10px] font-mono text-slate-400">{{ $ticket->created_at->format('d M Y, H:i') }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $ticket->machine_name }}</div>
                                    @if($ticket->machine_serial_no)
                                        <div class="text-[10.5px] font-mono text-slate-500">S/N: {{ $ticket->machine_serial_no }}</div>
                                    @endif
                                    <div class="text-[10px] theme-muted truncate max-w-xs">{{ $ticket->site_location }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    @if($ticket->is_walkin_customer)
                                        <div class="font-semibold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-bold bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200">Walk-In</span>
                                            <span>{{ $ticket->walkin_customer_name ?: 'Outside Client' }}</span>
                                        </div>
                                    @else
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $ticket->customer?->name ?? 'Direct Client' }}</div>
                                    @endif
                                    @if($ticket->is_warranty_covered)
                                        <span class="inline-flex items-center gap-1 text-[9.5px] font-mono text-emerald-600 dark:text-emerald-400 font-bold">
                                            <span>🛡️</span><span>Warranty Covered</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($ticket->priority === 'urgent_line_down')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300 border border-rose-300 animate-pulse flex items-center gap-1 w-max">
                                            <span>🚨</span><span>Line Down</span>
                                        </span>
                                    @elseif($ticket->priority === 'high')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-300 w-max">
                                            High
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 w-max">
                                            Normal
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($ticket->technician)
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->technician->first_name }} {{ $ticket->technician->last_name }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ $ticket->technician->employee_code }}</div>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Unassigned</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-mono font-bold uppercase
                                        {{ $ticket->status === 'completed' || $ticket->status === 'invoiced' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300' :
                                           ($ticket->status === 'in_progress' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-300' :
                                           ($ticket->status === 'technician_dispatched' ? 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300 border border-sky-300' :
                                           'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-300')) }}">
                                        {{ str_replace('_', ' ', $ticket->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($ticket->grand_total, 2) }}
                                </td>
                                <td data-export-exclude class="py-3 px-4 text-right">
                                    <a href="{{ route('services.tickets.show', $ticket->id) }}"
                                       class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 font-semibold text-xs inline-flex items-center gap-1">
                                        <span>Cockpit</span>
                                        <span>&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-10 text-slate-400">
                                    No machine breakdown tickets found.
                                    @can('services.tickets.create')
                                        <span>Click "Log Breakdown Incident" to record a site visit.</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tickets->hasPages())
                <div class="p-4 border-t border-inherit">
                    {{ $tickets->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
