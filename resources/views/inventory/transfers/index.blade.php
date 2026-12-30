<x-layouts.app title="Internal Stock Relocation & Bin Transfers" :breadcrumbs="['Inventory' => '#', 'Warehouses' => route('inventory.warehouses.index'), 'Bin Transfers' => '']">
    <div class="space-y-4">
        {{-- Header Section --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-100">Internal Stock Relocation Cockpit</h2>
                <p class="text-[11px] theme-muted">Move inventory between warehouse bins, racks, and overflow floor zones without altering total facility balances</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('inventory.ledger.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                    Audit Global Ledger &rarr;
                </a>
                <a href="{{ route('inventory.warehouses.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                    Manage Warehouses &rarr;
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            {{-- Left Column: Transfer Initiation Form --}}
            <div class="lg:col-span-1">
                <x-card title="Execute Bin-to-Bin Move" subtitle="Atomic double-entry movement between coordinates in the same facility">
                    <form method="POST" action="{{ route('inventory.transfers.store') }}" class="space-y-3 text-xs" id="transfer-form">
                        @csrf

                        {{-- Warehouse Selection --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Facility Warehouse *</label>
                            <select name="warehouse_id" id="transfer_warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                        {{ $wh->name }} ({{ $wh->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Product Selection --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Product SKU to Move *</label>
                            <select name="product_id" id="transfer_product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                                <option value="">Select a Product SKU...</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}" {{ old('product_id') == $prod->id ? 'selected' : '' }}>
                                        {{ $prod->sku }} - {{ $prod->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Source Location --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold text-rose-600 dark:text-rose-400 uppercase mb-1">Source Coordinate (From) *</label>
                            <select name="source_location_id" id="transfer_source_id" required class="theme-input rounded px-2.5 py-1.5 text-xs font-mono w-full">
                                <option value="">Select Origin Bin...</option>
                                @foreach ($warehouses as $wh)
                                    @foreach ($wh->locations as $loc)
                                        <option value="{{ $loc->id }}" data-warehouse="{{ $wh->id }}" {{ old('source_location_id') == $loc->id ? 'selected' : '' }}>
                                            {{ $loc->code }} ({{ $loc->aisle ?? 'Zone' }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        {{-- Destination Location --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold text-emerald-600 dark:text-emerald-400 uppercase mb-1">Destination Coordinate (To) *</label>
                            <select name="destination_location_id" id="transfer_destination_id" required class="theme-input rounded px-2.5 py-1.5 text-xs font-mono w-full">
                                <option value="">Select Target Bin...</option>
                                @foreach ($warehouses as $wh)
                                    @foreach ($wh->locations as $loc)
                                        <option value="{{ $loc->id }}" data-warehouse="{{ $wh->id }}" {{ old('destination_location_id') == $loc->id ? 'selected' : '' }}>
                                            {{ $loc->code }} ({{ $loc->aisle ?? 'Zone' }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        {{-- Quantity to Relocate --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Quantity to Move *</label>
                            <input type="number" step="0.0001" min="0.0001" name="quantity" value="{{ old('quantity') }}" required placeholder="0.00" class="theme-input rounded px-2.5 py-1.5 text-xs font-mono w-full font-bold">
                        </div>

                        {{-- Operational Notes --}}
                        <div>
                            <label class="block text-[10.5px] font-semibold theme-muted uppercase mb-1">Relocation Reason / Forklift Task #</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Consolidation for fast picking, overflow re-slotting" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        </div>

                        @can('inventory.transfer')
                            <button type="submit" class="group w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded text-xs shadow-xs mt-2 flex items-center justify-center gap-1.5 cursor-pointer">
                                <x-animated-icon name="archive" size="14" interaction="hover" class="text-white" />
                                <span>Transfer Stock Between Bins &rarr;</span>
                            </button>
                        @else
                            <div class="mt-2 p-2 rounded bg-amber-500/10 border border-amber-500/30 text-amber-400 text-center text-xs">
                                Restricted: Permission required to initiate transfers
                            </div>
                        @endcan
                    </form>
                </x-card>
            </div>

            {{-- Right Column: Audit Ledger of Recent Relocations --}}
            <div class="lg:col-span-2 space-y-3">
                <x-card title="Internal Relocation Audit Trail" subtitle="Verified double-entry transaction pairs recorded in the immutable inventory ledger">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Date / Time</th>
                                    <th class="py-2.5 px-3">Facility</th>
                                    <th class="py-2.5 px-3">Product SKU</th>
                                    <th class="py-2.5 px-3">Bin Coordinate</th>
                                    <th class="py-2.5 px-3 text-right">Movement</th>
                                    <th class="py-2.5 px-3">Ledger Memo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($recentTransfers as $txn)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2 px-3 font-mono text-[11px] theme-muted whitespace-nowrap">
                                            {{ $txn->created_at->format('Y-m-d H:i') }}
                                        </td>
                                        <td class="py-2 px-3 font-mono text-xs font-semibold">
                                            {{ $txn->warehouse->code }}
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $txn->product->sku }}</span>
                                            <span class="block text-[10px] theme-muted truncate max-w-[140px]">{{ $txn->product->name }}</span>
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 rounded font-mono font-bold text-[11px] {{ $txn->direction === 'in' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/30' }}">
                                                {{ $txn->warehouseLocation->code ?? 'Floor' }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold whitespace-nowrap {{ $txn->direction === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $txn->direction === 'in' ? '+' : '-' }}{{ number_format((float)$txn->quantity, 2) }} {{ $txn->product->unitOfMeasure->symbol }}
                                        </td>
                                        <td class="py-2 px-3 text-[11px] theme-muted truncate max-w-xs" title="{{ $txn->notes }}">
                                            {{ $txn->notes }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center theme-muted">
                                            No bin-to-bin relocation transactions recorded yet. Use the cockpit on the left to initiate an internal transfer.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($recentTransfers->hasPages())
                        <div class="mt-3 pt-2 border-t border-inherit">
                            {{ $recentTransfers->links() }}
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>

    {{-- Dynamic Warehouse & Bin Filtering Script --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const whSelect = document.getElementById('transfer_warehouse_id');
            const sourceSelect = document.getElementById('transfer_source_id');
            const destSelect = document.getElementById('transfer_destination_id');

            function filterBins() {
                const selectedWh = whSelect.value;

                [sourceSelect, destSelect].forEach(select => {
                    const currentVal = select.value;
                    let hasSelected = false;

                    Array.from(select.options).forEach(opt => {
                        if (!opt.value) return; // Keep placeholder
                        const optWh = opt.getAttribute('data-warehouse');
                        if (optWh === selectedWh) {
                            opt.style.display = '';
                            opt.disabled = false;
                            if (opt.value === currentVal) hasSelected = true;
                        } else {
                            opt.style.display = 'none';
                            opt.disabled = true;
                        }
                    });

                    if (!hasSelected && select.value !== '') {
                        select.value = '';
                    }
                });
            }

            if (whSelect) {
                whSelect.addEventListener('change', filterBins);
                filterBins();
            }
        });
    </script>
</x-layouts.app>
