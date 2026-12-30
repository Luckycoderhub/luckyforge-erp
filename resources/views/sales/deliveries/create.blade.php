<x-layouts.app title="Dispatch Delivery: {{ $order->so_number }}" :breadcrumbs="['Sales' => '#', 'SO' => route('sales.orders.show', $order->id), 'Dispatch' => '']">
    <form method="POST" action="{{ route('sales.orders.deliveries.store', $order->id) }}" class="space-y-4 max-w-4xl mx-auto">
        @csrf

        {{-- Delivery Header --}}
        <x-card title="Physical Dispatch Specifications" subtitle="Shipping carrier, origin warehouse, and tracking numbers">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Delivery # *</label>
                    <input type="text" name="delivery_number" value="{{ old('delivery_number', 'DN-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Dispatching Warehouse *</label>
                    <select name="warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Dispatch Date *</label>
                    <input type="date" name="delivery_date" value="{{ old('delivery_date', date('Y-m-d')) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Logistics / Freight Carrier</label>
                    <input type="text" name="shipping_carrier" value="{{ old('shipping_carrier') }}" placeholder="e.g. Metro Freight Express" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Waybill / Tracking Number</label>
                    <input type="text" name="tracking_number" value="{{ old('tracking_number') }}" placeholder="e.g. TRK-9948210" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>
            </div>
        </x-card>

        {{-- Line Items Dispatch Table --}}
        <x-card title="Line Items Dispatch" subtitle="Quantities will be debited out of the selected warehouse stock ledger immediately">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Product Description</th>
                            <th class="py-2.5 px-3 text-right">Ordered</th>
                            <th class="py-2.5 px-3 text-right">Already Dispatched</th>
                            <th class="py-2.5 px-3 text-right">Remaining Balance</th>
                            <th class="py-2.5 px-3 text-right w-32">Dispatch Now *</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($order->items as $index => $item)
                            @php $remaining = $item->outstanding_quantity; @endphp
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3">
                                    <span class="font-medium font-mono text-indigo-400">{{ $item->product->sku }}</span>
                                    <span class="theme-muted block text-[11px]">{{ $item->product->name }}</span>
                                    <input type="hidden" name="items[{{ $index }}][sales_order_item_id]" value="{{ $item->id }}">
                                </td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format((float)$item->ordered_quantity, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono text-slate-400">{{ number_format((float)$item->delivered_quantity, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-amber-400">{{ number_format($remaining, 2) }}</td>
                                <td class="py-2 px-3 text-right">
                                    <input type="number" step="0.0001" name="items[{{ $index }}][quantity]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" required class="theme-input rounded px-2 py-1 text-xs text-right font-mono w-full text-emerald-400 font-bold">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('sales.orders.show', $order->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Post Delivery Dispatch</button>
            </div>
        </x-card>
    </form>
</x-layouts.app>