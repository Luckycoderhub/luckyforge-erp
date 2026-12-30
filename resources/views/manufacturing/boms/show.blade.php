<x-layouts.app title="BOM: {{ $bom->bom_number }}" :breadcrumbs="['Manufacturing' => '#', 'BOMs' => route('manufacturing.boms.index'), $bom->bom_number => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        {{-- Overview Card --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $bom->bom_number }}</span>
                        <x-badge type="{{ $bom->status->value === 'approved' ? 'success' : 'neutral' }}">
                            {{ $bom->status->label() }}
                        </x-badge>
                        @if ($bom->is_active)
                            <x-badge type="brand">Active Master Revision</x-badge>
                        @endif
                    </div>
                    <p class="text-sm font-semibold">{{ $bom->product->name }} ({{ $bom->product->sku }})</p>
                    <p class="theme-muted text-[11px] mt-0.5 font-mono">Standard Output: {{ number_format((float)$bom->output_quantity, 2) }} {{ $bom->product->unitOfMeasure->symbol }} | Revision {{ $bom->revision }}</p>
                </div>

                <div class="flex items-center gap-2">
                    @if ($bom->status->canEdit())
                        @can('manufacturing.bom.edit')
                            <a href="{{ route('manufacturing.boms.edit', $bom->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border">Edit BOM</a>
                        @endcan
                        @can('manufacturing.bom.delete')
                            <form method="POST" action="{{ route('manufacturing.boms.destroy', $bom->id) }}" onsubmit="return confirm('Delete this draft BOM?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded text-xs border border-rose-300 text-rose-600">Delete</button>
                            </form>
                        @endcan
                    @endif
                    @if ($bom->status->value === 'draft')
                        @can('manufacturing.bom.approve')
                        <form method="POST" action="{{ route('manufacturing.boms.approve', $bom->id) }}">
                            @csrf
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-3 py-1.5 rounded text-xs shadow-xs">
                                Approve & Activate BOM
                            </button>
                        </form>
                        @endcan
                    @endif

                    @if ($bom->status->value === 'approved')
                        @can('manufacturing.work_orders.create')
                        <a href="{{ route('manufacturing.orders.create', ['product_id' => $bom->product_id]) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                            Release Manufacturing Order &rarr;
                        </a>
                        @endcan
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Material Breakdown Table --}}
        <x-card title="Recipe Bill of Components" subtitle="Quantities scaled per {{ number_format((float)$bom->output_quantity, 2) }} {{ $bom->product->unitOfMeasure->symbol }}">
            <div class="erp-table-scroll">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Item SKU</th>
                            <th class="py-2.5 px-3">Raw Material Description</th>
                            <th class="py-2.5 px-3 text-right">Gross Qty</th>
                            <th class="py-2.5 px-3 text-right">Scrap Rate</th>
                            <th class="py-2.5 px-3 text-right">Standard Cost</th>
                            <th class="py-2.5 px-3 text-right">Est. Extended Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @php $totalEstimatedCost = 0; @endphp
                        @foreach ($bom->items as $item)
                            @php
                                $lineCost = (float) $item->quantity * (float) $item->product->standard_cost * (1 + ((float)$item->scrap_percentage / 100));
                                $totalEstimatedCost += $lineCost;
                            @endphp
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono text-indigo-400 font-semibold">{{ $item->product->sku }}</td>
                                <td class="py-2 px-3">{{ $item->product->name }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format((float)$item->quantity, 4) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                                <td class="py-2 px-3 text-right font-mono theme-muted">{{ number_format((float)$item->scrap_percentage, 1) }}%</td>
                                <td class="py-2 px-3 text-right font-mono">{{ $currencySymbol }}{{ number_format((float)$item->product->standard_cost, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-medium">{{ $currencySymbol }}{{ number_format($lineCost, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-inherit font-semibold text-xs">
                            <td colspan="5" class="py-2 px-3 text-right">Calculated Recipe Cost Per Unit:</td>
                            <td class="py-2 px-3 text-right font-mono text-indigo-400 font-bold">{{ $currencySymbol }}{{ number_format($totalEstimatedCost, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>