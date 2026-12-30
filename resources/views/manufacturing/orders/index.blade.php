<x-layouts.app title="Manufacturing Orders" :breadcrumbs="['Manufacturing' => '#', 'Work Orders' => '']">
    <div class="space-y-4">
        {{-- Filter & Actions Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Work Orders & Shop Floor Execution</h2>
                <p class="text-[11px] theme-muted">Track production progress, work center dispatches, and material consumption</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="manufacturing-orders-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
                @can('manufacturing.work_orders.create')
                <a href="{{ route('manufacturing.orders.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>Schedule Work Order</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="manufacturing-orders-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('manufacturing.orders.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Work Orders</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by MO # or Finished Product..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Execution Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('manufacturing.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density Table --}}
        @php
            $displayedOrders = $orders->getCollection();
            $orderChartOptions = [
                'chart' => ['type' => 'bar', 'height' => 290, 'stacked' => true],
                'series' => [
                    ['name' => 'Produced', 'data' => $displayedOrders->map(fn ($order) => (float) $order->completed_quantity)->values()->all()],
                    ['name' => 'Remaining to plan', 'data' => $displayedOrders->map(fn ($order) => max(0, (float) $order->planned_quantity - (float) $order->completed_quantity))->values()->all()],
                ],
                'xaxis' => ['categories' => $displayedOrders->map(fn ($order) => $order->mo_number)->values()->all()],
                'plotOptions' => ['bar' => ['horizontal' => true, 'borderRadius' => 4, 'barHeight' => '55%']],
                'colors' => ['#10b981', '#cbd5e1'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'grid' => ['strokeDashArray' => 4],
            ];
        @endphp
        <x-card title="Work order production progress" subtitle="Produced and remaining planned quantities for work orders on this page" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$orderChartOptions" label="Produced and remaining planned quantities by work order" />
        </x-card>
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Order Number</th>
                            <th class="py-2.5 px-3">Product / SKU</th>
                            <th class="py-2.5 px-3">Source -> Dest Warehouse</th>
                            <th class="py-2.5 px-3 text-right">Planned</th>
                            <th class="py-2.5 px-3 text-right">Produced (QC Accepted)</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('manufacturing.orders.show', $order->id) }}" class="hover:underline">
                                        {{ $order->mo_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium">{{ $order->product->name }}</span>
                                    <span class="theme-muted block text-[11px] font-mono">{{ $order->product->sku }}</span>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px] theme-muted">
                                    {{ $order->sourceWarehouse->code }} &rarr; <span class="font-medium text-emerald-400">{{ $order->destinationWarehouse->code }}</span>
                                </td>
                                <td class="py-2 px-3 text-right font-mono">
                                    {{ number_format((float)$order->planned_quantity, 2) }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-semibold text-emerald-400">
                                    {{ number_format((float)$order->completed_quantity, 2) }}
                                    @if ((float)$order->rejected_quantity > 0)
                                        <span class="text-rose-400 block text-[10px]">(-{{ number_format((float)$order->rejected_quantity, 2) }} scrap)</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @if ($order->status->value === 'completed')
                                        <x-badge type="success">Completed</x-badge>
                                    @elseif ($order->status->value === 'in_progress')
                                        <x-badge type="warning">In Progress</x-badge>
                                    @else
                                        <x-badge type="brand">Confirmed</x-badge>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <a href="{{ route('manufacturing.orders.show', $order->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        Execute &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted">
                                    No Manufacturing Orders currently scheduled.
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