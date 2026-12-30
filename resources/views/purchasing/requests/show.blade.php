<x-layouts.app title="Requisition: {{ $request->request_number }}" :breadcrumbs="['Purchasing' => '#', 'Requests' => route('purchasing.requests.index'), $request->request_number => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $request->request_number }}</span>
                        <x-badge type="warning">{{ $request->status->label() }}</x-badge>
                    </div>
                    @if ($request->productionPlan)
                        <p class="text-sm font-semibold">Tied to Plan: {{ $request->productionPlan->plan_number }} ({{ $request->productionPlan->product->name }})</p>
                    @endif
                    <p class="theme-muted text-[11px]">Required by: {{ $request->required_by_date ? $request->required_by_date->format('Y-m-d') : 'ASAP' }}</p>
                </div>

                @php $mrId = ($materialRequest ?? $request)->id; @endphp
                <a href="{{ route('purchasing.orders.create', ['material_request_id' => $mrId]) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                    Create Vendor PO for Shortages &rarr;
                </a>
            </div>
        </x-card>

        <x-card title="Net Shortage Components" subtitle="Quantities determined by MRP engine after stock and reservation deductions">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-3">Item SKU</th>
                            <th class="py-2 px-3">Description</th>
                            <th class="py-2 px-3 text-right">Required Quantity</th>
                            <th class="py-2 px-3 text-right">Ordered So Far</th>
                            <th class="py-2 px-3 text-right">Received</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($request->items as $item)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">{{ $item->product->sku }}</td>
                                <td class="py-2 px-3">{{ $item->product->name }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-amber-400">
                                    {{ number_format((float)$item->required_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono theme-muted">
                                    {{ number_format((float)$item->ordered_quantity, 2) }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-emerald-400">
                                    {{ number_format((float)$item->received_quantity, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>