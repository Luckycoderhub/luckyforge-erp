<x-layouts.app title="Leads & Commercial Accounts" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Leads' => '']">
    <div class="space-y-4">
        {{-- Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Leads & Commercial Accounts</h2>
                <p class="text-xs theme-muted">Track prospective deals, customer engagement history, and sales rep attribution</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">🖨️</span><span>Print / PDF</span>
                </button>
                <button type="button" data-export-table="crm-leads-table" data-export-filename="crm_leads.csv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">📥</span><span>Export CSV</span>
                </button>
                <a href="{{ route('crm.pipeline') }}" class="group theme-card px-3 py-1.5 rounded-md text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors shadow-xs flex items-center gap-1.5">
                    <x-animated-icon name="activity" size="14" interaction="hover-replay" class="text-indigo-400" />
                    <span>Deals Pipeline (Kanban) &rarr;</span>
                </a>
                @can('crm.lead.create')
                <a href="{{ route('crm.leads.create') }}" class="group bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-1.5 rounded-md text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>New Lead</span>
                </a>
                @endcan
            </div>
        </div>

        @php
            $displayedLeads = $leads->getCollection();
            $leadStatusChartOptions = [
                'chart' => ['type' => 'bar', 'height' => 270],
                'series' => [[
                    'name' => 'Leads on this page',
                    'data' => collect($statuses)->map(fn ($status) => $displayedLeads->filter(
                        fn ($lead) => $lead->status->value === $status->value
                    )->count())->values()->all(),
                ]],
                'xaxis' => ['categories' => collect($statuses)->map(fn ($status) => $status->label())->values()->all()],
                'plotOptions' => ['bar' => ['borderRadius' => 5, 'columnWidth' => '48%']],
                'colors' => ['#818cf8'],
                'dataLabels' => ['enabled' => false],
                'yaxis' => ['min' => 0, 'forceNiceScale' => true],
                'grid' => ['strokeDashArray' => 4],
            ];
        @endphp
        <x-card title="Lead stage distribution" subtitle="Status counts on the current page of the filtered leads register" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$leadStatusChartOptions" label="Filtered CRM lead counts by sales stage" />
        </x-card>

        @php
            $filterKeys = ['status', 'priority', 'assigned_to', 'source', 'partner_id'];
            $activeFilterCount = count(array_filter(request()->only($filterKeys), fn ($value) => filled($value)));
        @endphp
        <div x-data="{ filtersOpen: {{ $activeFilterCount > 0 ? 'true' : 'false' }} }" class="mb-6 space-y-3" data-print-hide>
            <div class="flex items-center justify-between gap-3">
                <form method="GET" action="{{ route('crm.leads.index') }}" class="relative flex-1 max-w-md">
                    <label for="lead-search" class="sr-only">Search leads</label>
                    <input id="lead-search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search lead #, company, contact..."
                           class="theme-input w-full rounded-xl py-2 pl-9 pr-3 text-xs shadow-sm">
                    <span class="absolute left-3 top-2.5 text-slate-400" aria-hidden="true">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    </span>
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
                <form method="GET" action="{{ route('crm.leads.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <div>
                        <label for="lead-status" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Stage Status</label>
                        <select id="lead-status" name="status" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Stages</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lead-priority" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Priority</label>
                        <select id="lead-priority" name="priority" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Priorities</option>
                            @foreach ($priorities as $pr)
                                <option value="{{ $pr->value }}" @selected(request('priority') === $pr->value)>{{ $pr->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lead-assigned-to" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Sales Rep</label>
                        <select id="lead-assigned-to" name="assigned_to" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Representatives</option>
                            @foreach ($salesReps as $rep)
                                <option value="{{ $rep->id }}" @selected((string) request('assigned_to') === (string) $rep->id)>{{ $rep->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lead-source" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Source</label>
                        <select id="lead-source" name="source" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Sources</option>
                            @foreach ($sources as $source)
                                <option value="{{ $source->value }}" @selected(request('source') === $source->value)>{{ $source->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lead-partner" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Partner</label>
                        <select id="lead-partner" name="partner_id" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Partners</option>
                            @foreach ($partners as $p)
                                <option value="{{ $p->id }}" @selected((string) request('partner_id') === (string) $p->id)>{{ $p->name }} ({{ $p->partner_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200/60 pt-3 dark:border-slate-800 sm:col-span-2 md:col-span-3 lg:col-span-5">
                        <a href="{{ route('crm.leads.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">Reset</a>
                        <button type="submit" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-indigo-500">Apply Filters</button>
                    </div>
                </form>
            </div>
        </div>

        @if($selectedPartner)
            <div class="flex items-center justify-between p-2.5 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-xs">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-indigo-700 dark:text-indigo-300">🏢 Filtered by Partner:</span>
                    <a href="{{ route('master-data.partners.show', $selectedPartner->id) }}" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        {{ $selectedPartner->name }} ({{ $selectedPartner->partner_number }})
                    </a>
                </div>
                <a href="{{ route('crm.leads.index', request()->except('partner_id')) }}" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                    Clear partner filter &times;
                </a>
            </div>
        @endif

        {{-- Leads Table --}}
        <div class="theme-card rounded-xl border shadow-xs overflow-hidden">
            @if($leads->isEmpty())
                <div class="py-16 text-center text-xs theme-muted">
                    No leads found matching your search criteria.
                    <div class="mt-2">
                        <a href="{{ route('crm.leads.create') }}" class="text-indigo-600 font-semibold hover:underline">
                            + Create a new lead now
                        </a>
                    </div>
                </div>
            @else
                <div class="erp-table-scroll">
                    <table id="crm-leads-table" class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-inherit text-[11px] font-bold uppercase tracking-wider theme-muted bg-slate-500/5">
                                <th class="py-3 px-3.5">Lead #</th>
                                <th class="py-3 px-3.5">Company & Contact</th>
                                <th class="py-3 px-3.5">Stage</th>
                                <th class="py-3 px-3.5">Priority</th>
                                <th class="py-3 px-3.5 text-right">Estimated Deal</th>
                                <th class="py-3 px-3.5">Assigned Rep</th>
                                <th class="py-3 px-3.5">Source</th>
                                @canany(['crm.lead.create', 'crm.lead.edit', 'crm.lead.convert', 'crm.lead.delete'])
                                <th data-export-exclude class="py-3 px-3.5 text-right">Actions</th>
                                @endcanany
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit font-medium">
                            @foreach ($leads as $lead)
                                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-3 px-3.5 font-mono font-bold">
                                        <a href="{{ route('crm.leads.show', $lead->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $lead->lead_number }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-3.5">
                                        <div class="font-bold text-slate-900 dark:text-slate-100">{{ $lead->company_name }}</div>
                                        <div class="text-[11px] theme-muted flex items-center gap-1.5 mt-0.5">
                                            <span>{{ $lead->contact_name }}</span>
                                            @if($lead->phone)
                                                <span>•</span>
                                                <span>{{ $lead->phone }}</span>
                                            @endif
                                        </div>
                                        @if($lead->associated_partner)
                                            <div class="mt-1">
                                                <a href="{{ route('master-data.partners.show', $lead->associated_partner->id) }}" class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    <span>🏢</span> {{ $lead->associated_partner->name }}
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $lead->status->badgeClass() }}">
                                            {{ $lead->status->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $lead->priority->badgeClass() }}">
                                            {{ $lead->priority->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-mono">
                                        <div class="font-bold text-slate-900 dark:text-slate-100">
                                            {{ $currencySymbol ?? '$' }}{{ number_format($lead->estimated_value, 2) }}
                                        </div>
                                        <div class="text-[10px] theme-muted">
                                            {{ $lead->probability_percent }}% (Wt: {{ $currencySymbol ?? '$' }}{{ number_format($lead->weighted_value, 0) }})
                                        </div>
                                    </td>
                                    <td class="py-3 px-3.5">
                                        <div class="flex items-center gap-1.5">
                                            @if($lead->assignedTo?->photo_url)
                                                <img src="{{ $lead->assignedTo->photo_url }}" alt="{{ $lead->assignedTo->name }}" class="w-5 h-5 rounded-full object-cover">
                                            @else
                                                <span class="w-5 h-5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 font-bold text-[9px] flex items-center justify-center">
                                                    {{ strtoupper(substr($lead->assignedTo->name ?? 'U', 0, 1)) }}
                                                </span>
                                            @endif
                                            <span class="text-xs">{{ $lead->assignedTo->name ?? 'Unassigned' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3.5 text-[11px] theme-muted capitalize">
                                        {{ str_replace('_', ' ', $lead->source->value) }}
                                    </td>
                                    @canany(['crm.lead.create', 'crm.lead.edit', 'crm.lead.convert', 'crm.lead.delete'])
                                    <td data-export-exclude class="py-3 px-3.5 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @if(!$lead->converted_sales_order_id)
                                                @can('crm.lead.convert')
                                                <form method="POST" action="{{ route('crm.leads.convert', $lead->id) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" title="1-Click Convert to Sales Order" class="px-2 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10.5px] transition-colors shadow-xs">
                                                        Convert
                                                    </button>
                                                </form>
                                                @endcan
                                            @else
                                                <a href="{{ route('sales.orders.show', $lead->converted_sales_order_id) }}" title="View Sales Order" class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold text-[10.5px] border border-emerald-500/30">
                                                    SO #{{ $lead->convertedSalesOrder?->so_number }}
                                                </a>
                                            @endif
                                            <a href="{{ route('crm.leads.show', $lead->id) }}" class="p-1 rounded theme-card border hover:text-indigo-600" title="Cockpit Details">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                            @can('crm.lead.edit')
                                            <a href="{{ route('crm.leads.edit', $lead->id) }}" class="p-1 rounded theme-card border hover:text-indigo-600" title="Edit Lead">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                    @endcanany
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="p-3 border-t border-inherit">
                    {{ $leads->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
