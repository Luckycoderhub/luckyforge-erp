<x-layouts.app title="Physical Inventory Adjustment" :breadcrumbs="['Inventory' => '#', 'Warehouses' => route('inventory.warehouses.index'), 'New Adjustment' => '']">
    <form method="POST" action="{{ route('inventory.adjustments.store') }}" class="space-y-4 max-w-2xl mx-auto">
        @csrf

        <x-card title="Cycle Count & Physical Adjustment" subtitle="Reconcile variances, scrap damaged goods, or register manual warehouse transfers">
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Warehouse *</label>
                        <select name="warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Warehouse...</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                    {{ $wh->name }} ({{ $wh->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Product SKU *</label>
                        <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Item...</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}" {{ old('product_id') == $prod->id ? 'selected' : '' }}>
                                    {{ $prod->sku }} - {{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Target Storage Bin / Rack --}}
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Storage Bin / Rack (Optional)</label>
                    <select name="warehouse_location_id" id="warehouse_location_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        <option value="">No Specific Bin (General Warehouse Area)</option>
                        @foreach ($warehouses as $wh)
                            @foreach ($wh->locations->where('is_active', true) as $loc)
                                <option value="{{ $loc->id }}" data-warehouse="{{ $wh->id }}" class="loc-option" {{ old('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                                    [{{ $wh->code }}] {{ $loc->code }} ({{ $loc->aisle ?? 'Aisle' }})
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                    <span class="text-[9.5px] theme-muted block mt-0.5">Assigns the adjusted stock directly into this coordinate.</span>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const whSelect = document.querySelector('select[name="warehouse_id"]');
                        const locSelect = document.getElementById('warehouse_location_id');
                        if (whSelect && locSelect) {
                            function filterLocations() {
                                const selectedWh = whSelect.value;
                                Array.from(locSelect.querySelectorAll('.loc-option')).forEach(opt => {
                                    if (!selectedWh || opt.getAttribute('data-warehouse') === selectedWh) {
                                        opt.style.display = '';
                                    } else {
                                        opt.style.display = 'none';
                                        if (opt.selected) locSelect.value = '';
                                    }
                                });
                            }
                            whSelect.addEventListener('change', filterLocations);
                            filterLocations();
                        }
                    });
                </script>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Adjustment Flow *</label>
                        <select name="direction" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-bold">
                            <option value="in" {{ old('direction') === 'in' ? 'selected' : '' }} class="text-emerald-400">+ Inbound Surplus</option>
                            <option value="out" {{ old('direction') === 'out' ? 'selected' : '' }} class="text-rose-400">- Outbound Deficit / Scrap</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Adjustment Quantity *</label>
                        <input type="number" step="0.0001" name="quantity" value="{{ old('quantity', '1.0000') }}" min="0.0001" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-slate-900 dark:text-slate-100 font-bold text-right">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Unit Valuation ({{ $currencySymbol }})</label>
                        <input type="number" step="0.0001" name="unit_cost" value="{{ old('unit_cost') }}" placeholder="Std Cost" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Variance Reason / Audit Notes *</label>
                    <textarea name="notes" rows="3" placeholder="State reason: e.g. Annual physical count surplus reconciliation, or transit damage disposal..." required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('inventory.warehouses.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                @can('inventory.adjust')
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Post Ledger Adjustment</button>
                @endcan
            </div>
        </x-card>
    </form>
</x-layouts.app>