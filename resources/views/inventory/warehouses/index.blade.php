<x-layouts.app title="Warehouses & Inventory Locations" :breadcrumbs="['Inventory' => '#', 'Warehouses' => '']">
    <div class="space-y-4">
        {{-- Actions Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-100">Storage Facilities & Locations</h2>
                <p class="text-[11px] theme-muted">Live on-hand balance, allocations, and physical site registries</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="warehouse-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
                <a href="{{ route('inventory.ledger.index') }}" class="group theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5">
                    <x-animated-icon name="activity" size="14" interaction="hover-replay" class="text-indigo-400" />
                    <span>Audit Stock Ledger &rarr;</span>
                </a>
                @can('inventory.adjust')
                    <a href="{{ route('inventory.adjustments.create') }}" class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>New Stock Adjustment</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Search & Filter Bar --}}
        <div id="warehouse-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border">
            <form method="GET" action="{{ route('inventory.warehouses.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Facilities</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by warehouse code, facility name, address..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Operating Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('inventory.warehouses.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>
        {{-- Warehouse Location Cards Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($warehouses as $wh)
                @php $stats = $warehouseStats[$wh->id] ?? ['total_on_hand' => 0, 'total_reserved' => 0, 'total_available' => 0]; @endphp
                <x-card>
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold font-mono text-indigo-600 dark:text-indigo-400">{{ $wh->code }}</span>
                                <x-badge type="{{ $wh->is_active ? 'success' : 'neutral' }}">
                                    {{ $wh->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                                @if (isset($wh->locations_count) && $wh->locations_count > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                        {{ $wh->locations_count }} {{ Str::plural('Bin', $wh->locations_count) }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 mt-1">{{ $wh->name }}</h3>
                            <p class="text-[11px] theme-muted mt-0.5 truncate max-w-xs" title="{{ $wh->location ?? $wh->address ?? 'No physical address specified' }}">{{ $wh->location ?? $wh->address ?? 'No physical address specified' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-inherit text-center">
                        <div class="p-2 rounded theme-card border">
                            <span class="text-[10px] theme-muted uppercase block">Physical Stock</span>
                            <span class="font-bold font-mono text-xs text-slate-900 dark:text-slate-100">{{ number_format($stats['total_on_hand'], 1) }}</span>
                        </div>
                        <div class="p-2 rounded theme-card border">
                            <span class="text-[10px] text-amber-600 dark:text-amber-400 font-semibold uppercase block">Reserved</span>
                            <span class="font-bold font-mono text-xs text-amber-600 dark:text-amber-400">{{ number_format($stats['total_reserved'], 1) }}</span>
                        </div>
                        <div class="p-2 rounded theme-card border">
                            <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold uppercase block">Available</span>
                            <span class="font-bold font-mono text-xs text-emerald-600 dark:text-emerald-400">{{ number_format($stats['total_available'], 1) }}</span>
                        </div>
                    </div>

                    <div class="mt-3 pt-2 border-t border-inherit flex items-center justify-between text-[11px]">
                        <span class="theme-muted font-mono">{{ $wh->stock_movements_count }} total movements</span>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('inventory.warehouses.locations.index', $wh->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">
                                Coordinates & Bins ({{ $wh->locations_count ?? 0 }}) &rarr;
                            </a>
                            <a href="{{ route('inventory.warehouses.show', $wh->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">
                                Inspect SKU Balances &rarr;
                            </a>
                        </div>
                    </div>
                </x-card>
            @empty
                <div class="col-span-3 py-8 text-center theme-muted">
                    No warehouses matching query parameters.
                </div>
            @endforelse
        </div>

        @if ($warehouses->hasPages())
            <div class="mt-3">
                {{ $warehouses->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>