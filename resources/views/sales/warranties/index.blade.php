<x-layouts.app title="Customer Warranty Registry & Installed Base" :breadcrumbs="['Sales' => '#', 'Warranties & Service' => '']">
    <div class="space-y-4">
        <h1 class="sr-only">Customer Warranty Registry &amp; Installed Base</h1>
        {{-- Enterprise KPI Overview Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <x-card>
                <span class="text-[10px] uppercase font-semibold theme-muted block">Active Under Warranty</span>
                <span class="text-xl font-mono font-bold text-emerald-400">{{ $metrics['total_active'] }} Units</span>
            </x-card>
            <x-card>
                <span class="text-[10px] uppercase font-semibold theme-muted block">Expiring in 30 Days (Renewals)</span>
                <span class="text-xl font-mono font-bold text-amber-400">{{ $metrics['expiring_30_days'] }} Units</span>
            </x-card>
            <x-card>
                <span class="text-[10px] uppercase font-semibold theme-muted block">Open RMA / Service Tickets</span>
                <span class="text-xl font-mono font-bold text-indigo-400">{{ $metrics['open_claims'] }} Active</span>
            </x-card>
        </div>

        {{-- Warranties Table --}}
        <x-card title="Registered Customer Assets" subtitle="Hardware equipment actively covered under service and warranty contracts">
            <x-slot:headerAction>
                <x-filter-button target="warranties-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
            </x-slot:headerAction>

            <div id="warranties-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} mb-3 p-3 rounded-md theme-card border shadow-xs">
                <form method="GET" action="{{ route('sales.warranties.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[240px]">
                        <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Assets</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Warranty #, Serial #, Customer, or SKU..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                    <div class="w-full sm:w-48 min-w-[160px]">
                        <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Warranty Status</label>
                        <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="claimed" {{ request('status') === 'claimed' ? 'selected' : '' }}>Claim In Progress</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <span>Filter</span>
                        </button>
                        @if (request()->hasAny(['search', 'status']))
                            <a href="{{ route('sales.warranties.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                                Clear
                            </a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Warranty / Serial #</th>
                            <th class="py-2.5 px-3">Customer Account</th>
                            <th class="py-2.5 px-3">Covered Product</th>
                            <th class="py-2.5 px-3">Coverage Policy</th>
                            <th class="py-2.5 px-3">Validity Window</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($warranties as $war)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono">
                                    <span class="font-bold text-indigo-400 block">{{ $war->warranty_number }}</span>
                                    <span class="text-[10px] theme-muted">{{ $war->serial_number ?? 'No Serial' }}</span>
                                </td>
                                <td class="py-2 px-3 font-medium text-slate-200">
                                    {{ $war->customer->name }}
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium text-slate-200 block">{{ $war->product->name }}</span>
                                    <span class="font-mono text-[10px] theme-muted">{{ $war->product->sku }}</span>
                                </td>
                                <td class="py-2 px-3 text-[11px] theme-muted">
                                    {{ $war->plan->name }} ({{ $war->plan->duration_months }}m)
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px]">
                                    {{ $war->start_date->format('M d, Y') }} &rarr; 
                                    <span class="{{ $war->isExpired() ? 'text-rose-400 font-bold' : 'text-slate-300' }}">
                                        {{ $war->end_date->format('M d, Y') }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <x-badge type="{{ $war->status === 'active' ? ($war->isExpired() ? 'danger' : 'success') : 'neutral' }}">
                                        {{ $war->isExpired() ? 'Expired' : ucfirst($war->status) }}
                                    </x-badge>
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <a href="{{ route('sales.warranties.show', $war->id) }}" class="group text-indigo-400 hover:underline font-medium text-[11px] inline-flex items-center gap-1">
                                        <x-animated-icon name="shield" size="13" interaction="hover-replay" class="text-indigo-400" />
                                        <span>Service Cockpit &rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted">
                                    No customer warranties registered. Warranties auto-generate when delivery notes are dispatched.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($warranties->hasPages())
                <div class="mt-3">
                    {{ $warranties->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>