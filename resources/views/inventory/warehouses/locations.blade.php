<x-layouts.app title="Warehouse Storage Coordinates: {{ $warehouse->code }}" :breadcrumbs="['Inventory' => '#', 'Warehouses' => route('inventory.warehouses.index'), $warehouse->code => route('inventory.warehouses.show', $warehouse->id), 'Locations' => '']">
    <div class="space-y-4">
        {{-- Facility Summary Banner --}}
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-600 dark:text-indigo-400">{{ $warehouse->code }}</span>
                        <x-badge type="{{ $warehouse->is_active ? 'success' : 'neutral' }}">
                            {{ $warehouse->is_active ? 'Active Facility' : 'Inactive' }}
                        </x-badge>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $warehouse->name }}</h2>
                    <p class="theme-muted text-[11px] mt-0.5">{{ $warehouse->location ?? $warehouse->address ?? 'Standard storage facility' }}</p>
                </div>
                <div class="flex items-center gap-3 font-mono text-[11px]">
                    <span class="px-2.5 py-1 rounded theme-card border text-indigo-600 dark:text-indigo-400 font-bold">
                        {{ $warehouse->locations->count() }} Total Bins
                    </span>
                    <span class="px-2.5 py-1 rounded theme-card border text-emerald-600 dark:text-emerald-400 font-bold">
                        {{ $warehouse->locations->where('is_active', true)->count() }} Active
                    </span>
                    <a href="{{ route('inventory.warehouses.show', $warehouse->id) }}" class="theme-card px-3 py-1 rounded border hover:bg-black/5 dark:hover:bg-white/5 font-sans font-medium text-xs">
                        View Stock Balances &rarr;
                    </a>
                </div>
            </div>
        </x-card>

        {{-- Visual Guidance Callout: How Warehouse Coordinates & Capacity Work --}}
        <details class="theme-card rounded-lg border p-3.5 transition-all group open:pb-4" open>
            <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-xs text-slate-900 dark:text-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-xs">ℹ️</span>
                    <span>How Warehouse Coordinate Grids & Capacities Work</span>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-400 font-mono">Operations Standard</span>
                </div>
                <span class="text-xs text-indigo-400 group-open:rotate-180 transition-transform duration-200">▼</span>
            </summary>
            <div class="mt-3 pt-3 border-t border-inherit grid grid-cols-1 md:grid-cols-3 gap-3 text-xs leading-relaxed">
                <div class="p-2.5 rounded bg-black/5 dark:bg-white/5 border border-inherit space-y-1">
                    <div class="font-bold text-indigo-500 flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-indigo-500 text-white flex items-center justify-center text-[10px]">1</span>
                        Coordinate Structure
                    </div>
                    <p class="theme-muted text-[11px]">
                        Coordinates are structured as <code class="font-mono text-indigo-400 font-bold">Aisle - Rack - Shelf - Bin</code> (e.g. <span class="font-mono text-slate-800 dark:text-slate-200">A01-R01-S1-B01</span>), enabling fast physical put-away during goods receipt and optimized pick path navigation.
                    </p>
                </div>
                <div class="p-2.5 rounded bg-black/5 dark:bg-white/5 border border-inherit space-y-1">
                    <div class="font-bold text-amber-500 flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px]">2</span>
                        Capacity Meter & Overflow
                    </div>
                    <p class="theme-muted text-[11px]">
                        Green (&lt; 80%), Amber (80% - 99%), and Red (≥ 100%) progress bars indicate occupancy percentage. When a bin reaches 100% capacity, inbound put-away blocks new stock.
                    </p>
                </div>
                <div class="p-2.5 rounded bg-black/5 dark:bg-white/5 border border-inherit space-y-1">
                    <div class="font-bold text-emerald-500 flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px]">3</span>
                        Relocate Full Bins
                    </div>
                    <p class="theme-muted text-[11px]">
                        If a bin is full, allocate overflow to an adjacent bin or relocate stock anytime using the <span class="font-semibold text-slate-800 dark:text-slate-200">⇄ Move Bins</span> button on the warehouse overview page.
                    </p>
                </div>
            </div>
        </details>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            {{-- Left Column: Single Add + Fast Grid Generator --}}
            <div class="space-y-4">
                {{-- Card 1: Fast Bulk Grid Generator --}}
                <x-card title="Bulk Coordinate Generator" subtitle="Auto-generate complete aisles with racks, shelves, and bins">
                    @can('inventory.locations.manage')
                    <form method="POST" action="{{ route('inventory.warehouses.locations.bulk', $warehouse->id) }}" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Aisle Prefix *</label>
                            <input type="text" name="aisle_prefix" placeholder="e.g. A01 or AISLE-1" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <span class="text-[9.5px] theme-muted block mt-0.5">
                                Format e.g. A01, AISLE-1, or DOCK. This forms the first section of your coordinate code.
                            </span>
                        </div>

                        <div>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Racks</label>
                                    <input type="number" name="rack_count" value="4" min="1" max="20" required class="theme-input rounded px-2 py-1.5 text-xs w-full font-mono text-center">
                                </div>
                                <div>
                                    <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Shelves</label>
                                    <input type="number" name="shelf_count" value="3" min="1" max="10" required class="theme-input rounded px-2 py-1.5 text-xs w-full font-mono text-center">
                                </div>
                                <div>
                                    <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Bins</label>
                                    <input type="number" name="bin_count" value="2" min="1" max="10" required class="theme-input rounded px-2 py-1.5 text-xs w-full font-mono text-center">
                                </div>
                            </div>
                            <span class="text-[9.5px] theme-muted block mt-1">
                                Total bins created = Racks × Shelves × Bins. E.g. 4 × 3 × 2 = 24 unique storage locations.
                            </span>
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">
                                Default Capacity per Bin (Units / Kg) *
                            </label>
                            <input type="number" step="0.01" name="default_capacity" value="500.00" min="1" required 
                                   class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-indigo-400">
                            <span class="text-[9.5px] theme-muted block mt-0.5">
                                Every bin generated in this batch will be assigned this maximum storage volume.
                            </span>
                        </div>

                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 rounded text-xs shadow-xs mt-1">
                            Generate Coordinate Grid &rarr;
                        </button>
                    </form>
                    @else
                    <p class="text-xs theme-muted italic p-2">Read-only: Storage coordinate generation requires management privileges.</p>
                    @endcan
                </x-card>

                {{-- Card 2: Manual Single Bin Creation --}}
                <x-card title="Add Single Bin / Floor Zone" subtitle="Create specific overflow staging zones or pallet areas">
                    @can('inventory.locations.manage')
                    <form method="POST" action="{{ route('inventory.warehouses.locations.store', $warehouse->id) }}" class="space-y-2 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Location Code *</label>
                            <input type="text" name="code" placeholder="e.g. A01-R01-S1-B01 or DOCK-STAGE-1" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-indigo-600 dark:text-indigo-400">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] theme-muted uppercase mb-0.5">Aisle</label>
                                <input type="text" name="aisle" placeholder="A01" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] theme-muted uppercase mb-0.5">Rack</label>
                                <input type="text" name="rack" placeholder="R01" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] theme-muted uppercase mb-0.5">Shelf</label>
                                <input type="text" name="shelf" placeholder="S1" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] theme-muted uppercase mb-0.5">Bin</label>
                                <input type="text" name="bin" placeholder="B01" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] theme-muted uppercase mb-0.5">Max Capacity (Units/Kg)</label>
                            <input type="number" step="0.01" name="max_capacity" placeholder="e.g. 1000.00" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                        </div>

                        <button type="submit" class="w-full theme-card border font-medium py-1.5 rounded text-xs hover:bg-black/5 dark:hover:bg-white/5 mt-1">
                            + Save Single Location
                        </button>
                    </form>
                    @else
                    <p class="text-xs theme-muted italic p-2">Read-only: Creating storage locations requires management privileges.</p>
                    @endcan
                </x-card>
            </div>

            {{-- Right Column: Storage Bins Table --}}
            <div class="lg:col-span-2 space-y-3">
                <x-card title="Warehouse Storage Coordinate Grid" subtitle="Coordinates printed on pick-lists and goods receipt put-away slips">
                    <x-slot:headerAction>
                        <x-filter-button target="locations-filter-panel" :active="request()->hasAny(['search', 'aisle'])" :count="count(array_filter([request('search'), request('aisle')]))" />
                    </x-slot:headerAction>

                    {{-- Search & Aisle Filter Panel --}}
                    <div id="locations-filter-panel" class="{{ request()->hasAny(['search', 'aisle']) ? '' : 'hidden' }} mb-3 p-3 rounded-md theme-card border">
                        <form method="GET" action="{{ route('inventory.warehouses.locations.index', $warehouse->id) }}" class="flex flex-wrap items-end gap-3 text-xs">
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Coordinates</label>
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by bin code, aisle, rack..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            </div>

                            @if (isset($aisles) && $aisles->isNotEmpty())
                                <div class="w-40">
                                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Aisle / Zone</label>
                                    <select name="aisle" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                                        <option value="">All Aisles</option>
                                        @foreach ($aisles as $aisleCode)
                                            <option value="{{ $aisleCode }}" {{ request('aisle') === $aisleCode ? 'selected' : '' }}>
                                                Aisle {{ $aisleCode }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs">
                                    Filter
                                </button>
                                @if (request()->hasAny(['search', 'aisle']))
                                    <a href="{{ route('inventory.warehouses.locations.index', $warehouse->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted">
                                        Clear
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    @php $locList = $locations ?? $warehouse->locations; @endphp
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Bin Code</th>
                                    <th class="py-2.5 px-3">Coordinates (A-R-S-B)</th>
                                    <th class="py-2.5 px-3 text-right">Capacity</th>
                                    <th class="py-2.5 px-3 text-right">Stored Units</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($locList as $loc)
                                    @php $stored = $loc->getTotalStoredVolume(); @endphp
                                    <tr id="{{ $loc->code }}" class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors scroll-mt-20">
                                        <td class="py-2 px-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $loc->code }}
                                        </td>
                                        <td class="py-2 px-3 font-mono text-[11px] theme-muted">
                                            {{ $loc->aisle ?? '—' }} / {{ $loc->rack ?? '—' }} / {{ $loc->shelf ?? '—' }} / {{ $loc->bin ?? '—' }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono text-[11px] min-w-[130px]">
                                            @php
                                                $capacity = (float) ($loc->max_capacity ?? 0);
                                                $occupancyPct = $capacity > 0 ? min(100, round(($stored / $capacity) * 100, 1)) : 0;
                                                $barColor = $occupancyPct >= 100 ? 'bg-rose-500' : ($occupancyPct >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
                                            @endphp
                                            @if ($capacity > 0)
                                                <div class="font-bold text-slate-800 dark:text-slate-200">
                                                    {{ number_format($capacity, 0) }}
                                                </div>
                                                <div class="w-full bg-slate-800 rounded-full h-1.5 mt-1 overflow-hidden">
                                                    <div class="{{ $barColor }} h-1.5 rounded-full" style="width: {{ $occupancyPct }}%"></div>
                                                </div>
                                                <span class="text-[9px] theme-muted font-mono block text-right mt-0.5">
                                                    {{ $occupancyPct }}% of {{ number_format($capacity, 0) }} cap
                                                </span>
                                            @else
                                                <span class="theme-muted text-[11px]">— (No Limit)</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono">
                                            @php
                                                $storedMovements = $loc->stockMovements()
                                                    ->select('product_id')
                                                    ->distinct()
                                                    ->with('product.unitOfMeasure')
                                                    ->get();
                                                
                                                $itemsInBin = [];
                                                foreach($storedMovements as $sm) {
                                                    $pStock = $loc->getProductStock($sm->product);
                                                    if ($pStock > 0) {
                                                        $itemsInBin[] = ['product' => $sm->product, 'qty' => $pStock];
                                                    }
                                                }
                                            @endphp

                                            @if(count($itemsInBin) > 0)
                                                <div class="space-y-1 text-right">
                                                    @foreach($itemsInBin as $item)
                                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                                            {{ $item['product']->sku }}: {{ number_format($item['qty'], 0) }} {{ $item['product']->unitOfMeasure->symbol }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="theme-muted text-[11px]">0.00 (Empty)</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-center">
                                            <x-badge type="{{ $loc->is_active ? 'success' : 'neutral' }}">
                                                {{ $loc->is_active ? 'Active' : 'Locked' }}
                                            </x-badge>
                                        </td>
                                        <td class="py-2 px-3 text-right">
                                            <div class="flex items-center justify-end">
                                                @can('inventory.locations.manage')
                                                <button type="button" 
                                                        onclick="openEditLocationModal({{ $loc->id }}, '{{ $loc->code }}', '{{ $loc->aisle }}', '{{ $loc->rack }}', '{{ $loc->shelf }}', '{{ $loc->bin }}', {{ $loc->max_capacity ?? 100 }}, {{ $loc->is_active ? 'true' : 'false' }})" 
                                                        class="text-indigo-400 hover:underline font-medium text-[11px] mr-2">
                                                    Edit
                                                </button>
                                                @if ($stored <= 0)
                                                    <form method="POST" action="{{ route('inventory.warehouses.locations.destroy', [$warehouse->id, $loc->id]) }}" onsubmit="return confirm('Delete bin {{ $loc->code }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline font-medium text-[11px]">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                        Occupied
                                                    </span>
                                                @endif
                                                @else
                                                    <span class="text-[11px] theme-muted italic">—</span>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center theme-muted">
                                            No coordinates matching query. Use the generator on the left to set up aisles and bins.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (isset($locations) && $locations->hasPages())
                        <div class="mt-3 pt-2 border-t border-inherit">
                            {{ $locations->links() }}
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Edit Location Modal --}}
        <div id="edit-location-modal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
            <div class="theme-card rounded-lg border max-w-md w-full p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Edit Storage Location Coordinate
                        </h3>
                        <p class="theme-muted text-[11px]">Update coordinate indexing, maximum storage capacity, or active state</p>
                    </div>
                    <button type="button" onclick="closeEditLocationModal()" class="theme-muted hover:text-slate-100 text-lg leading-none font-bold">
                        &times;
                    </button>
                </div>

                <form id="edit-location-form" method="POST" action="" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Location Code *</label>
                        <input type="text" id="edit_code" name="code" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-indigo-400">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] theme-muted uppercase mb-0.5">Aisle</label>
                            <input type="text" id="edit_aisle" name="aisle" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] theme-muted uppercase mb-0.5">Rack</label>
                            <input type="text" id="edit_rack" name="rack" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] theme-muted uppercase mb-0.5">Shelf</label>
                            <input type="text" id="edit_shelf" name="shelf" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] theme-muted uppercase mb-0.5">Bin</label>
                            <input type="text" id="edit_bin" name="bin" class="theme-input rounded px-2 py-1 text-xs w-full font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Max Capacity (Units / Kg)</label>
                        <input type="number" step="0.01" id="edit_max_capacity" name="max_capacity" min="0" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-indigo-400">
                        <span class="text-[9.5px] theme-muted block mt-0.5">
                            Set maximum allowable volume. System rejects put-away inbound moves that exceed this threshold.
                        </span>
                    </div>

                    <div class="pt-1 flex items-center gap-2">
                        <input type="checkbox" id="edit_is_active" name="is_active" value="1" class="rounded text-indigo-600 focus:ring-indigo-500">
                        <label for="edit_is_active" class="text-xs font-medium cursor-pointer">
                            Coordinate is Active & Available for Storage Operations
                        </label>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-inherit">
                        <button type="button" onclick="closeEditLocationModal()" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditLocationModal(id, code, aisle, rack, shelf, bin, maxCapacity, isActive) {
                const modal = document.getElementById('edit-location-modal');
                const form = document.getElementById('edit-location-form');
                const baseAction = "{{ route('inventory.warehouses.locations.update', [$warehouse->id, ':id']) }}";
                form.action = baseAction.replace(':id', id);

                document.getElementById('edit_code').value = code || '';
                document.getElementById('edit_aisle').value = aisle || '';
                document.getElementById('edit_rack').value = rack || '';
                document.getElementById('edit_shelf').value = shelf || '';
                document.getElementById('edit_bin').value = bin || '';
                document.getElementById('edit_max_capacity').value = maxCapacity !== null && maxCapacity !== undefined ? maxCapacity : '';
                document.getElementById('edit_is_active').checked = !!isActive;

                modal.classList.remove('hidden');
            }

            function closeEditLocationModal() {
                document.getElementById('edit-location-modal').classList.add('hidden');
            }
        </script>
    </div>
</x-layouts.app>