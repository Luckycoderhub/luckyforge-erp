<x-layouts.app title="GRN: {{ $receipt->grn_number }}" :breadcrumbs="['Purchasing' => '#', 'PO' => route('purchasing.orders.show', $receipt->purchase_order_id), $receipt->grn_number => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-emerald-400">{{ $receipt->grn_number }}</span>
                        <x-badge type="success">Posted to Stock Ledger</x-badge>
                    </div>
                    <p class="text-sm font-semibold">Credited to: {{ $receipt->warehouse->name }} ({{ $receipt->warehouse->code }})</p>
                    <p class="theme-muted text-[11px] font-mono">Date: {{ $receipt->received_date->format('Y-m-d') }} | Delivery Note: {{ $receipt->supplier_delivery_note_ref ?? 'None' }}</p>
                </div>

                <a href="{{ route('purchasing.orders.show', $receipt->purchase_order_id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                    &larr; Back to Order {{ $receipt->purchaseOrder->po_number }}
                </a>
            </div>
        </x-card>

        <x-card title="Accepted Inventory Transactions" subtitle="Quantities posted to the immutable ledger">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-3">Item SKU</th>
                            <th class="py-2 px-3">Description</th>
                            <th class="py-2 px-3">Destination Bin</th>
                            <th class="py-2 px-3 text-right">Accepted Quantity</th>
                            <th class="py-2 px-3 text-right">Rejected Quantity</th>
                            <th class="py-2 px-3">Rejection Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($receipt->items as $item)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">{{ $item->product->sku }}</td>
                                <td class="py-2 px-3">{{ $item->product->name }}</td>
                                <td class="py-2 px-3">
                                    @if ($item->warehouseLocation)
                                        <span class="px-2 py-0.5 rounded font-mono font-bold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/30 text-[11px]">
                                            {{ $item->warehouseLocation->code }}
                                        </span>
                                    @else
                                        <span class="theme-muted font-mono text-[11px]">Floor Area</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-400">
                                    +{{ number_format((float)$item->accepted_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-rose-400">
                                    {{ number_format((float)$item->rejected_quantity, 2) }}
                                </td>
                                <td class="py-2 px-3 theme-muted text-[11px]">
                                    {{ $item->rejection_reason ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>