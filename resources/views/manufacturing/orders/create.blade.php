<x-layouts.app title="Schedule Manufacturing Order" :breadcrumbs="['Manufacturing' => '#', 'Orders' => route('manufacturing.orders.index'), 'New' => '']">
    <form method="POST" action="{{ route('manufacturing.orders.store') }}" class="space-y-4 max-w-2xl mx-auto">
        @csrf

        <x-card title="Production Batch Specifications" subtitle="Select product with active BOM and allocate warehouse routing">
            <div class="space-y-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Manufacturing Order # *</label>
                    <input type="text" name="mo_number" value="{{ old('mo_number', 'MO-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Product to Manufacture (Approved BOM Required) *</label>
                    <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">Select Manufacturable Product...</option>
                        @foreach ($manufacturableProducts as $prod)
                            <option value="{{ $prod->id }}" {{ (old('product_id', $selectedProductId) == $prod->id) ? 'selected' : '' }}>
                                {{ $prod->name }} ({{ $prod->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Source Warehouse (Raw Materials) *</label>
                        <select name="source_warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Destination Warehouse (Finished Goods) *</label>
                        <select name="destination_warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Planned Production Quantity *</label>
                        <input type="number" step="0.0001" name="planned_quantity" value="{{ old('planned_quantity', '70.0000') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Completion Date</label>
                        <input type="date" name="planned_end_date" value="{{ old('planned_end_date', date('Y-m-d', strtotime('+7 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Shop Floor Instructions</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Expedited priority run for client delivery" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('manufacturing.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Confirm & Schedule MO</button>
            </div>
        </x-card>
    </form>
</x-layouts.app>