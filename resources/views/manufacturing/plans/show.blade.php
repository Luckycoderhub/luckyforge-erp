<x-layouts.app title="Plan: {{ $plan->plan_number }}" :breadcrumbs="['Manufacturing' => '#', 'Plans' => route('manufacturing.plans.index'), $plan->plan_number => '']">
    <div class="space-y-4 max-w-5xl mx-auto">
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-600 dark:text-indigo-400">{{ $plan->plan_number }}</span>
                        <x-badge type="{{ $plan->status->value === 'completed' ? 'success' : 'brand' }}">
                            {{ $plan->status->label() }}
                        </x-badge>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $plan->product->name }} ({{ $plan->product->sku }})</p>
                    <p class="theme-muted text-[11px] font-mono">BOM: {{ $plan->bom->bom_number }} | Target: {{ number_format((float)$plan->target_quantity, 2) }} {{ $plan->product->unitOfMeasure->symbol }}</p>
                </div>

                <div class="flex items-center gap-2">
                    {{-- 1. Check Shortages & Raise Material Requisition --}}
                    @can('manufacturing.manage_plans')
                        <form method="POST" action="{{ route('manufacturing.plans.generate-requests', $plan->id) }}">
                            @csrf
                            <button type="submit" class="theme-card hover:bg-amber-600 hover:text-white px-3 py-1.5 rounded text-xs font-medium border transition-colors shadow-xs">
                                Run MRP Shortage Check
                            </button>
                        </form>
                    @endcan

                    {{-- 2. Release MO to Shop Floor --}}
                    @if ($plan->status->value !== 'completed')
                        @can('manufacturing.work_orders.create')
                        <button type="button" onclick="document.getElementById('release-mo-modal').classList.remove('hidden')" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                            Release MO to Floor &rarr;
                        </button>
                        @endcan
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Gross Material Requirements Calculation Table --}}
        <x-card title="Material Requirements Planning (MRP Breakdown)" subtitle="Gross component calculations scaled for {{ number_format((float)$plan->target_quantity, 2) }} units">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Item SKU</th>
                            <th class="py-2.5 px-3">Component Description</th>
                            <th class="py-2.5 px-3 text-right">Recipe Unit Qty</th>
                            <th class="py-2.5 px-3 text-right">Scrap Rate</th>
                            <th class="py-2.5 px-3 text-right font-bold">Gross Required</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($requirements as $req)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400">{{ $req['product']->sku }}</td>
                                <td class="py-2.5 px-3 font-medium text-slate-900 dark:text-slate-100">{{ $req['product']->name }}</td>
                                <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float)$req['unit_quantity'], 4) }}</td>
                                <td class="py-2.5 px-3 text-right font-mono theme-muted">{{ number_format((float)$req['scrap_percentage'], 1) }}%</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-amber-600 dark:text-amber-400">
                                    {{ number_format((float)$req['gross_quantity'], 2) }} {{ $req['product']->unitOfMeasure->symbol }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Released MOs & Material Requisitions Links --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-card title="Linked Manufacturing Orders" subtitle="Work orders released from this plan">
                <div class="space-y-2">
                    @forelse ($plan->manufacturingOrders as $mo)
                        <div class="flex items-center justify-between p-2 rounded theme-card border">
                            <div>
                                <a href="{{ route('manufacturing.orders.show', $mo->id) }}" class="font-mono font-bold text-indigo-400 hover:underline">
                                    {{ $mo->mo_number }}
                                </a>
                                <span class="theme-muted block text-[11px]">{{ number_format((float)$mo->planned_quantity, 1) }} units</span>
                            </div>
                            <x-badge type="{{ $mo->status->value === 'completed' ? 'success' : 'brand' }}">{{ $mo->status->label() }}</x-badge>
                        </div>
                    @empty
                        <span class="theme-muted text-[11px] block py-3 text-center">No MOs released yet.</span>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Linked Material Requisitions" subtitle="Procurement shortage tickets raised for this plan">
                <div class="space-y-2">
                    @forelse ($plan->materialRequests as $mr)
                        <div class="flex items-center justify-between p-2 rounded theme-card border">
                            <div>
                                <a href="{{ route('purchasing.requests.show', $mr->id) }}" class="font-mono font-bold text-amber-400 hover:underline">
                                    {{ $mr->request_number }}
                                </a>
                                <span class="theme-muted block text-[11px]">{{ $mr->items->count() }} shortage lines</span>
                            </div>
                            <x-badge type="warning">{{ $mr->status->label() }}</x-badge>
                        </div>
                    @empty
                        <span class="theme-muted text-[11px] block py-3 text-center">No shortage requisitions generated.</span>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>

    {{-- Release Modal Dialog --}}
    @can('manufacturing.work_orders.create')
    <div id="release-mo-modal" class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 hidden">
        <div class="theme-card rounded-lg max-w-md w-full p-4 border shadow-2xl">
            <h3 class="text-sm font-bold mb-2">Release Manufacturing Order</h3>
            <p class="text-[11px] theme-muted mb-4">Choose warehouse routing to spawn a shop-floor work order for {{ number_format((float)$plan->target_quantity, 1) }} units.</p>

            <form method="POST" action="{{ route('manufacturing.plans.release-orders', $plan->id) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Source Warehouse (Raw Components) *</label>
                    <select name="source_warehouse_id" required class="theme-input rounded px-2 py-1.5 text-xs w-full">
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                        @endforeach
                    </select>
                </div>
                @endcan

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Destination Warehouse (Finished Goods) *</label>
                    <select name="destination_warehouse_id" required class="theme-input rounded px-2 py-1.5 text-xs w-full">
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-inherit">
                    <button type="button" onclick="document.getElementById('release-mo-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border">Cancel</button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">Spawn Work Order</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>