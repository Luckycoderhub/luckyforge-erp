<x-layouts.app title="Sales Orders" :breadcrumbs="['Sales' => '#', 'Orders' => '']">
    <div class="space-y-4" x-data="{ filtersOpen: {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }} }">
        {{-- Search & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Sales Orders Registry</h2>
                <p class="text-[11px] theme-muted">Commercial sales contracts, allocation status, and dispatch progress</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">🖨️</span><span>Print / PDF</span>
                </button>
                <button type="button" data-export-table="sales-orders-table" data-export-filename="sales_orders.csv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">📥</span><span>Export CSV</span>
                </button>
                @can('sales.order.create')
                <a href="{{ route('sales.orders.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>Create Sales Order</span>
                </a>
                @endcan
            </div>
        </div>

        <div class="flex items-center justify-between gap-3" data-print-hide>
            <form method="GET" action="{{ route('sales.orders.index') }}" class="relative w-full max-w-md">
                <label for="sales-order-search" class="sr-only">Search sales orders</label>
                <input id="sales-order-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search by SO # or Customer name..." class="theme-input w-full rounded-xl px-3 py-2 text-xs">
                @if(request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
            </form>
            <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <x-animated-icon name="filter" size="14" interaction="hover" class="text-slate-500" />
                <span>Filters</span>
                @if(request()->hasAny(['search', 'status']))
                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 font-mono text-[10px] text-white">{{ count(array_filter([request('search'), request('status')])) }}</span>
                @endif
            </button>
        </div>

        {{-- Expandable Filter Panel --}}
        <div id="sales-orders-filter-panel" x-show="filtersOpen" x-collapse x-cloak data-print-hide class="theme-card rounded-xl border p-3 shadow-xs">
            <form method="GET" action="{{ route('sales.orders.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Order Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="partially_delivered" {{ request('status') === 'partially_delivered' ? 'selected' : '' }}>Partially Delivered</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Apply Filters</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('sales.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density SO Registry Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table id="sales-orders-table" class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">SO Number</th>
                            <th class="py-2.5 px-3">Client / Customer</th>
                            <th class="py-2.5 px-3">Order Date</th>
                            <th class="py-2.5 px-3 text-right">Contract Amount</th>
                            <th class="py-2.5 px-3 text-center">Dispatch Progress</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            @canany(['sales.order.create', 'sales.order.edit', 'sales.order.confirm'])
                            <th data-export-exclude class="py-2.5 px-3 text-right">Action</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('sales.orders.show', $order->id) }}" class="hover:underline">
                                        {{ $order->so_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium">{{ $order->customer->name }}</span>
                                    <span class="theme-muted block text-[11px] font-mono">{{ $order->customer->partner_number }}</span>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px] theme-muted">
                                    {{ $order->order_date->format('Y-m-d') }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $currencySymbol }}{{ number_format((float)$order->total_amount, 2) }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono text-[11px]">
                                    @php
                                        $totalOrdered = $order->items->sum('ordered_quantity');
                                        $totalDelivered = $order->items->sum('delivered_quantity');
                                    @endphp
                                    <span class="{{ $totalDelivered >= $totalOrdered && $totalOrdered > 0 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : ($totalDelivered > 0 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'theme-muted') }}">
                                        {{ number_format((float)$totalDelivered, 1) }} / {{ number_format((float)$totalOrdered, 1) }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @if ($order->status->value === 'delivered')
                                        <x-badge type="success">Delivered</x-badge>
                                    @elseif ($order->status->value === 'partially_delivered')
                                        <x-badge type="warning">Partial Dispatch</x-badge>
                                    @elseif ($order->status->value === 'confirmed')
                                        <x-badge type="brand">Confirmed</x-badge>
                                    @else
                                        <x-badge type="neutral">Draft</x-badge>
                                    @endif
                                </td>
                                @canany(['sales.order.create', 'sales.order.edit', 'sales.order.confirm'])
                                <td data-export-exclude class="py-2 px-3 text-right">
                                    <a href="{{ route('sales.orders.show', $order->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        View Order &rarr;
                                    </a>
                                </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()?->canAny(['sales.order.create', 'sales.order.edit', 'sales.order.confirm']) ? 7 : 6 }}" class="py-8 text-center theme-muted">
                                    No sales orders registered. @can('sales.order.create')Click "Create Sales Order" to start demand intake.@endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="mt-3">
                    {{ $orders->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>