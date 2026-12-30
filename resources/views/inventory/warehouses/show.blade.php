<x-layouts.app title="Warehouse: {{ $warehouse->code }}" :breadcrumbs="['Inventory' => '#', 'Warehouses' => route('inventory.warehouses.index'), $warehouse->code => '']">
    <div class="space-y-4 max-w-5xl mx-auto">
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-600 dark:text-indigo-400">{{ $warehouse->code }}</span>
                        <x-badge type="success">Active Facility</x-badge>
                    </div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $warehouse->name }}</h2>
                    <p class="theme-muted text-[11px]">{{ $warehouse->location ?? $warehouse->address ?? 'Main logistics and storage premises' }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('inventory.warehouses.locations.index', $warehouse->id) }}" class="theme-card px-3.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5">
                        <span>Manage Storage Coordinates</span>
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                            {{ $warehouse->locations->count() }}
                        </span>
                    </a>
                    @can('inventory.adjust')
                    <button type="button" onclick="document.getElementById('adjust-stock-modal').classList.remove('hidden')" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                        Adjust Stock in this Facility
                    </button>
                    @endcan
                </div>
            </div>
        </x-card>

        {{-- Product Stock Levels Table --}}
        <x-card title="Product SKU Balances" subtitle="Physical on-hand balances compared against active allocations and reservations in this facility">
            <x-slot:headerAction>
                <x-filter-button target="products-filter-panel" :active="request()->hasAny(['search', 'type'])" :count="count(array_filter([request('search'), request('type')]))" />
            </x-slot:headerAction>

            {{-- Search & Filter Bar --}}
            <div id="products-filter-panel" class="{{ request()->hasAny(['search', 'type']) ? '' : 'hidden' }} mb-3 p-3 rounded-md theme-card border">
                <form method="GET" action="{{ route('inventory.warehouses.show', $warehouse->id) }}" class="flex flex-wrap items-end gap-3">
                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Products</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by SKU, item name, specification..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="w-full sm:w-48 min-w-[160px]">
                        <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Classification Type</label>
                        <select name="type" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">All Classifications</option>
                            @foreach ($productTypes as $pType)
                                <option value="{{ $pType->value }}" {{ request('type') === $pType->value ? 'selected' : '' }}>
                                    {{ $pType->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs">
                            Filter
                        </button>
                        @if (request()->hasAny(['search', 'type']))
                            <a href="{{ route('inventory.warehouses.show', $warehouse->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted">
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
                            <th class="py-2.5 px-3 whitespace-nowrap">Item SKU</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Description</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Category / Type</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">STORAGE BIN / RACK</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Physical On-Hand</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Allocated / Reserved</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Net Available</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($stockMatrix as $row)
                            @php
                                $prod = $row['product'];
                                $product = $prod;
                                $onHand = max(0.0, (float)$row['on_hand']);
                                $reserved = max(0.0, (float)$row['reserved']);
                                $available = max(0.0, (float)$row['available']);
                            @endphp
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                                    {{ $prod->sku }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-medium text-slate-900 dark:text-slate-100">{{ $prod->name }}</span>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <x-badge type="neutral">{{ $prod->type->label() }}</x-badge>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px]">
                                    @php
                                        // Find all active bins in this warehouse that hold this product
                                        $productBins = $warehouse->locations()
                                            ->whereHas('stockMovements', fn($q) => $q->where('product_id', $product->id))
                                            ->get()
                                            ->filter(fn($loc) => $loc->getProductStock($product) > 0);
                                    @endphp

                                    @forelse ($productBins as $binLoc)
                                        <a href="{{ route('inventory.warehouses.locations.index', $warehouse->id) }}#{{ $binLoc->code }}" 
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10.5px] font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/30 hover:bg-indigo-500/20 mr-1 mb-1" 
                                           title="Aisle: {{ $binLoc->aisle }}, Rack: {{ $binLoc->rack }}, Shelf: {{ $binLoc->shelf }}, Bin: {{ $binLoc->bin }}">
                                            <span>📍 {{ $binLoc->code }}</span>
                                            <span class="text-slate-300 font-normal">({{ number_format($binLoc->getProductStock($product), 0) }})</span>
                                        </a>
                                    @empty
                                        <span class="text-amber-400 text-[10px] italic">Unassigned (Floor Staging)</span>
                                    @endforelse
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                    {{ number_format((float)$onHand, 2) }} {{ $prod->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                    @if ($reserved > 0)
                                        <button type="button" 
                                                onclick="openReservationModal('{{ $prod->sku }}', '{{ addslashes($prod->name) }}', {{ json_encode($reservationDetails[$prod->id] ?? []) }})" 
                                                class="px-2 py-0.5 rounded font-mono font-bold text-xs bg-amber-500/10 text-amber-400 border border-amber-500/30 hover:bg-amber-500/20">
                                            {{ number_format((float)$reserved, 2) }} ℹ️
                                        </button>
                                    @else
                                        <span class="theme-muted font-semibold">0.00</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-400 whitespace-nowrap">
                                    {{ number_format((float)$available, 2) }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap space-y-1">
                                    <a href="{{ route('inventory.ledger.index', ['warehouse_id' => $warehouse->id, 'product_id' => $prod->id]) }}" class="text-indigo-400 hover:underline font-medium text-[11px] block">
                                        View Movements &rarr;
                                    </a>
                                    @can('inventory.relocate_bins')
                                    <button type="button" 
                                            onclick="openQuickRelocateModal('{{ $prod->id }}', '{{ $prod->sku }}', '{{ addslashes($prod->name) }}', {{ json_encode($productBinMap[$prod->id] ?? []) }})" 
                                            class="text-indigo-400 hover:underline font-medium text-[11px] block">
                                        ⇄ Move Bins
                                    </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center theme-muted">
                                    No products matching search parameters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="mt-3">
                    {{ $products->links() }}
                </div>
            @endif
        </x-card>

        {{-- Adjust Stock in this Facility Modal --}}
        <div id="adjust-stock-modal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
            <div class="theme-card rounded-lg border max-w-lg w-full p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Adjust Stock in {{ $warehouse->code }}</h3>
                        <p class="theme-muted text-[11px]">{{ $warehouse->name }} &bull; Physical Count & Bin Adjustment</p>
                    </div>
                    <button type="button" onclick="document.getElementById('adjust-stock-modal').classList.add('hidden')" class="theme-muted hover:text-slate-900 dark:hover:text-slate-100 text-sm font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('inventory.adjustments.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Product SKU *</label>
                        <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Item...</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Target Storage Bin / Rack --}}
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Target Storage Bin / Rack (Optional)</label>
                        <select name="warehouse_location_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <option value="">No Specific Bin (General Warehouse Area)</option>
                            @foreach($warehouse->locations->where('is_active', true) as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->code }} ({{ $loc->aisle ?? 'Aisle' }})</option>
                            @endforeach
                        </select>
                        <span class="text-[9.5px] theme-muted block mt-0.5">Assigns the adjusted stock directly into this coordinate.</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Adjustment Flow *</label>
                            <select name="direction" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-bold">
                                <option value="in" class="text-emerald-400">+ Inbound Surplus</option>
                                <option value="out" class="text-rose-400">- Outbound Deficit / Scrap</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Adjustment Quantity *</label>
                            <input type="number" step="0.0001" name="quantity" value="1.0000" min="0.0001" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-right">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Unit Valuation (Optional)</label>
                        <input type="number" step="0.0001" name="unit_cost" placeholder="Standard Cost" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right">
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Variance Reason / Audit Notes *</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Initial bin assignment, cycle count discrepancy..." required class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('adjust-stock-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                            Cancel
                        </button>
                        @can('inventory.adjust')
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">
                                Post Ledger Adjustment
                            </button>
                        @endcan
                    </div>
                </form>
            </div>
        </div>

        {{-- Active Stock Reservations Breakdown Modal --}}
        <div id="reservation-breakdown-modal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
            <div class="theme-card rounded-lg border max-w-2xl w-full p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 id="reservation-modal-title" class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Active Stock Reservations
                        </h3>
                        <p class="theme-muted text-[11px]">Traceability breakdown of active order allocations in this warehouse</p>
                    </div>
                    <button type="button" onclick="closeReservationModal()" class="theme-muted hover:text-slate-900 dark:hover:text-slate-100 text-sm font-bold">
                        &times;
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2.5 px-3">Order Number</th>
                                <th class="py-2.5 px-3">Type</th>
                                <th class="py-2.5 px-3">Customer / Assembly Target</th>
                                <th class="py-2.5 px-3 text-right">Reserved Qty</th>
                                <th class="py-2.5 px-3 text-right">Order Date</th>
                            </tr>
                        </thead>
                        <tbody id="reservation-modal-body" class="divide-y divide-inherit font-mono">
                            <!-- Populated dynamically via openReservationModal() -->
                        </tbody>
                    </table>
                </div>

                <div class="pt-2 flex justify-end border-t border-inherit">
                    <button type="button" onclick="closeReservationModal()" class="theme-card px-3.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                        Close
                    </button>
                </div>
            </div>
        </div>

        {{-- Quick Relocate Bins Modal --}}
        <div id="quick-relocate-modal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
            <div class="theme-card rounded-lg border max-w-lg w-full p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Quick Relocate Stock Between Bins</h3>
                        <p class="theme-muted text-[11px]">{{ $warehouse->name }} ({{ $warehouse->code }})</p>
                    </div>
                    <button type="button" onclick="closeQuickRelocateModal()" class="theme-muted hover:text-slate-900 dark:hover:text-slate-100 text-sm font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('inventory.transfers.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">
                    <input type="hidden" name="product_id" id="quick-move-product-id" value="">

                    {{-- Selected Product (Read-only text) --}}
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Selected Product</label>
                        <div id="quick-move-product-display" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-indigo-400 bg-black/10">
                            -
                        </div>
                    </div>

                    {{-- Source Bin --}}
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Source Bin (Available Stock) *</label>
                        <select name="source_location_id" id="quick-move-source-bin" required onchange="onSourceBinChanged()" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <option value="">Select source bin holding stock...</option>
                        </select>
                        <span id="quick-move-source-help" class="text-[9.5px] text-amber-400 block mt-0.5"></span>
                    </div>

                    {{-- Destination Bin --}}
                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Destination Bin *</label>
                        <select name="destination_location_id" id="quick-move-dest-bin" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <option value="">Select target coordinate...</option>
                            @foreach ($warehouse->locations->where('is_active', true) as $destLoc)
                                <option value="{{ $destLoc->id }}" class="dest-bin-opt" data-id="{{ $destLoc->id }}">
                                    {{ $destLoc->code }} ({{ $destLoc->aisle ?? 'Aisle' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Quantity to Move --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase">Quantity to Move *</label>
                            <span id="quick-move-max-badge" class="text-[10px] font-mono text-emerald-400"></span>
                        </div>
                        <input type="number" step="0.0001" min="0.0001" name="quantity" id="quick-move-quantity" value="1.0000" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-right">
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Relocation Reason / Notes (Optional)</label>
                        <input type="text" name="notes" placeholder="e.g. Shelf re-slotting, fast-pick replenishment" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-inherit">
                        <button type="button" onclick="closeQuickRelocateModal()" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                            Cancel
                        </button>
                        @can('inventory.transfer')
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">
                                Execute Relocation
                            </button>
                        @endcan
                    </div>
                </form>
            </div>
        </div>

        <script>
        let currentProductBins = [];

        function openReservationModal(sku, name, details) {
            document.getElementById('reservation-modal-title').textContent = 'Active Stock Reservations: ' + sku + ' — ' + name;
            const tbody = document.getElementById('reservation-modal-body');
            tbody.innerHTML = '';

            if (!details || details.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-xs theme-muted">No individual reservation breakdown found.</td></tr>';
            } else {
                details.forEach(item => {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-black/5 dark:hover:bg-white/5 transition-colors';
                    tr.innerHTML = `
                        <td class="py-2 px-3 font-bold text-indigo-400 whitespace-nowrap">${item.order_number}</td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-sans font-medium ${item.reference_type === 'Sales Order' ? 'bg-blue-500/10 text-blue-400 border border-blue-500/30' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30'}">
                                ${item.reference_type}
                            </span>
                        </td>
                        <td class="py-2 px-3 font-sans text-slate-300">${item.customer_or_plan}</td>
                        <td class="py-2 px-3 text-right font-bold text-amber-400">${parseFloat(item.quantity).toFixed(2)}</td>
                        <td class="py-2 px-3 text-right theme-muted text-[11px]">${item.date}</td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            document.getElementById('reservation-breakdown-modal').classList.remove('hidden');
        }

        function closeReservationModal() {
            document.getElementById('reservation-breakdown-modal').classList.add('hidden');
        }

        function openQuickRelocateModal(productId, sku, name, bins) {
            document.getElementById('quick-move-product-id').value = productId;
            document.getElementById('quick-move-product-display').textContent = sku + ' — ' + name;
            currentProductBins = bins || [];

            const sourceSelect = document.getElementById('quick-move-source-bin');
            sourceSelect.innerHTML = '<option value="">Select source bin holding stock...</option>';

            if (currentProductBins.length === 0) {
                const opt = document.createElement('option');
                opt.value = "";
                opt.disabled = true;
                opt.textContent = "No stock located in any bin for this item (Floor staging)";
                sourceSelect.appendChild(opt);
                document.getElementById('quick-move-source-help').textContent = "This product has no active bin coordinates in this warehouse.";
            } else {
                currentProductBins.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.code + ' (' + b.aisle + ') — ' + parseFloat(b.stock).toFixed(2) + ' on hand';
                    opt.dataset.stock = b.stock;
                    sourceSelect.appendChild(opt);
                });
                document.getElementById('quick-move-source-help').textContent = "";
                if (currentProductBins.length === 1) {
                    sourceSelect.selectedIndex = 1;
                }
            }

            onSourceBinChanged();
            document.getElementById('quick-relocate-modal').classList.remove('hidden');
        }

        function closeQuickRelocateModal() {
            document.getElementById('quick-relocate-modal').classList.add('hidden');
        }

        function onSourceBinChanged() {
            const sourceSelect = document.getElementById('quick-move-source-bin');
            const selectedOption = sourceSelect.options[sourceSelect.selectedIndex];
            const qtyInput = document.getElementById('quick-move-quantity');
            const maxBadge = document.getElementById('quick-move-max-badge');
            const destSelect = document.getElementById('quick-move-dest-bin');

            const selectedSourceId = sourceSelect.value;

            // Filter destination select so source bin cannot be selected as destination
            Array.from(destSelect.options).forEach(opt => {
                if (opt.value && opt.value === selectedSourceId) {
                    opt.disabled = true;
                    if (opt.selected) destSelect.value = '';
                } else {
                    opt.disabled = false;
                }
            });

            if (selectedOption && selectedOption.dataset && selectedOption.dataset.stock) {
                const maxStock = parseFloat(selectedOption.dataset.stock);
                qtyInput.max = maxStock;
                qtyInput.value = Math.min(1.0, maxStock);
                maxBadge.textContent = 'Available in bin: ' + maxStock.toFixed(2);
            } else {
                qtyInput.removeAttribute('max');
                maxBadge.textContent = '';
            }
        }
        </script>
    </div>
</x-layouts.app>