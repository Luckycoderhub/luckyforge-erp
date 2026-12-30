<x-layouts.app title="Purchase Orders" :breadcrumbs="['Purchasing' => '#', 'Orders' => '']">
    <div class="space-y-4" x-data="{ filtersOpen: {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }} }">
        {{-- Search & Actions Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Purchase Orders Registry</h2>
                <p class="text-[11px] theme-muted">Vendor procurement commitments, goods intake, and inbound supplier tracking</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Print / PDF
                </button>
                <button type="button" data-export-table="purchase-orders-table" data-export-filename="purchase_orders.csv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Export CSV
                </button>
                <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                        class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition"
                        :class="filtersOpen ? 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                    <span aria-hidden="true">⚙️</span>
                    <span>Filters</span>
                    @if(request()->hasAny(['search', 'status']))
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 font-mono text-[10px] text-white">{{ count(array_filter([request('search'), request('status')])) }}</span>
                    @endif
                </button>
                @can('purchasing.order.manage')
                    <a href="{{ route('purchasing.orders.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Create Purchase Order</span>
                    </a>
                @endcan
            </div>
        </div>

        <div class="flex items-center justify-between gap-3" data-print-hide>
            <form method="GET" action="{{ route('purchasing.orders.index') }}" class="relative w-full max-w-md">
                <label for="purchase-order-search" class="sr-only">Search purchase orders</label>
                <input id="purchase-order-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search by PO # or Supplier name..." class="theme-input w-full rounded-xl px-3 py-2 text-xs">
                @if(request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
            </form>
        </div>

        {{-- Expandable Filter Panel --}}
        <div id="purchasing-orders-filter-panel" x-show="filtersOpen" x-collapse x-cloak data-print-hide class="theme-card rounded-xl border p-3 shadow-xs">
            <form method="GET" action="{{ route('purchasing.orders.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Order Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="partially_received" {{ request('status') === 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Apply Filters</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('purchasing.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density PO Registry Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table id="purchase-orders-table" class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">PO Number</th>
                            <th class="py-2.5 px-3">Supplier Name</th>
                            <th class="py-2.5 px-3">Order Date</th>
                            <th class="py-2.5 px-3 text-right">Order Value</th>
                            <th class="py-2.5 px-3 text-center">Receipt Status</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th data-export-exclude class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('purchasing.orders.show', $order->id) }}" class="hover:underline">
                                        {{ $order->po_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium">{{ $order->supplier->name }}</span>
                                    <span class="theme-muted block text-[11px] font-mono">{{ $order->supplier->partner_number }}</span>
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
                                        $totalReceived = $order->items->sum('received_quantity');
                                    @endphp
                                    <span class="{{ $totalReceived >= $totalOrdered ? 'text-emerald-600 dark:text-emerald-400 font-bold' : ($totalReceived > 0 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'theme-muted') }}">
                                        {{ number_format((float)$totalReceived, 1) }} / {{ number_format((float)$totalOrdered, 1) }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @if ($order->status->value === 'completed')
                                        <x-badge type="success">Closed</x-badge>
                                    @elseif ($order->status->value === 'partially_received')
                                        <x-badge type="warning">Partial GRN</x-badge>
                                    @elseif ($order->status->value === 'approved')
                                        <x-badge type="brand">Approved</x-badge>
                                    @else
                                        <x-badge type="neutral">Draft</x-badge>
                                    @endif
                                </td>
                                <td data-export-exclude class="py-2 px-3 text-right">
                                    <a href="{{ route('purchasing.orders.show', $order->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        View Details &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted">
                                    No purchase orders recorded. Click "+ Create Purchase Order" to raise one.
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