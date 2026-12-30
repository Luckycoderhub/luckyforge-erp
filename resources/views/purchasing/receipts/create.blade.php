<x-layouts.app title="Record Goods Receipt: {{ $order->po_number }}" :breadcrumbs="['Purchasing' => '#', 'PO' => route('purchasing.orders.show', $order->id), 'GRN Intake' => '']">
    <form method="POST" action="{{ route('purchasing.receipts.store', $order->id) }}" class="space-y-4 max-w-4xl mx-auto">
        @csrf

        {{-- Receipt Header --}}
        <x-card title="Physical Intake & Inspection Header" subtitle="Receiving goods against {{ $order->po_number }} from {{ $order->supplier->name }}">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">GRN Number *</label>
                    <input type="text" name="grn_number" value="{{ old('grn_number', 'GRN-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Intake Warehouse *</label>
                    <select name="warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Received Date *</label>
                    <input type="date" name="received_date" value="{{ old('received_date', date('Y-m-d')) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Vendor Delivery Note / Packing Slip #</label>
                    <input type="text" name="supplier_delivery_note_ref" value="{{ old('supplier_delivery_note_ref') }}" placeholder="e.g. DN-99482" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Receiving Remarks</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Package inspected for shipping damage" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>
        </x-card>

        {{-- Inspection Table: Accepted vs Rejected --}}
        <x-card title="Material Inspection Line Items" subtitle="Accepted units increase physical stock. Rejected units are quarantined.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Product / SKU</th>
                            <th class="py-2.5 px-3 text-right">Ordered</th>
                            <th class="py-2.5 px-3 text-right">Outstanding</th>
                            <th class="py-2.5 px-3 w-48">Destination Bin / Rack</th>
                            <th class="py-2.5 px-3 text-right w-28">Accepted *</th>
                            <th class="py-2.5 px-3 text-right w-24">Rejected</th>
                            <th class="py-2.5 px-3 w-40">Rejection Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($order->items as $index => $item)
                            @php $remaining = $item->outstanding_quantity; @endphp
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3">
                                    <span class="font-medium font-mono text-indigo-400">{{ $item->product->sku }}</span>
                                    <span class="theme-muted block text-[11px]">{{ $item->product->name }}</span>
                                    <input type="hidden" name="items[{{ $index }}][purchase_order_item_id]" value="{{ $item->id }}">
                                </td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format((float)$item->ordered_quantity, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-amber-400">{{ number_format($remaining, 2) }}</td>
                                <td class="py-2 px-3">
                                    <select name="items[{{ $index }}][warehouse_location_id]" class="theme-input rounded px-2 py-1 text-xs font-mono w-full bin-location-select">
                                        <option value="">No Specific Bin (General Floor)</option>
                                        @foreach ($locations as $loc)
                                            <option value="{{ $loc->id }}" data-warehouse="{{ $loc->warehouse_id }}" {{ old("items.{$index}.warehouse_location_id") == $loc->id ? 'selected' : '' }}>
                                                {{ $loc->code }} ({{ $loc->aisle ?? 'Zone' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <input type="number" step="0.0001" name="items[{{ $index }}][accepted_quantity]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" required class="theme-input rounded px-2 py-1 text-xs text-right font-mono w-full text-emerald-400 font-bold">
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <input type="number" step="0.0001" name="items[{{ $index }}][rejected_quantity]" value="0.0000" min="0" max="{{ $remaining }}" class="theme-input rounded px-2 py-1 text-xs text-right font-mono w-full text-rose-400">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" name="items[{{ $index }}][rejection_reason]" placeholder="Reason if scrap..." class="theme-input rounded px-2 py-1 text-[11px] w-full">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('purchasing.orders.show', $order->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                @can('purchasing.receipt.process')
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Post Goods Receipt (GRN)</button>
                @endcan
            </div>
        </x-card>
    </form>
</x-layouts.app>