<x-layouts.app title="Delivery Notes Registry" :breadcrumbs="['Sales' => route('sales.orders.index'), 'Delivery Notes' => '']">
    <div class="space-y-4">
        {{-- Search & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-100">Delivery Notes Registry</h2>
                <p class="text-[11px] theme-muted">Logistics dispatch slips, warehouse inventory decrements, and carrier consignments</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="deliveries-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
                <a href="{{ route('sales.reprint-requests.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Reprint Governance Queue</span>
                </a>
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="deliveries-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('sales.deliveries.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Deliveries</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by DN #, customer, tracking #..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Delivery Status</label>
                    <select name="status" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="dispatched" {{ request('status') === 'dispatched' ? 'selected' : '' }}>Dispatched</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('sales.deliveries.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Deliveries Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Delivery #</th>
                            <th class="py-2.5 px-3">Order #</th>
                            <th class="py-2.5 px-3">Client / Consignee</th>
                            <th class="py-2.5 px-3">Warehouse</th>
                            <th class="py-2.5 px-3">Dispatch Date</th>
                            <th class="py-2.5 px-3">Carrier &amp; Tracking</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            @canany(['deliveries.create', 'deliveries.dispatch', 'deliveries.gate_pass.verify', 'deliveries.reprint.request'])
                            <th class="py-2.5 px-3 text-right">Actions</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse($deliveries as $del)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-bold">
                                    <a href="{{ route('sales.deliveries.show', $del->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                        {{ $del->delivery_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3 font-mono">
                                    @if($del->salesOrder)
                                        <a href="{{ route('sales.orders.show', $del->sales_order_id) }}" class="hover:underline text-slate-700 dark:text-slate-300">
                                            {{ $del->salesOrder->so_number }}
                                        </a>
                                    @else
                                        <span class="theme-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-800 dark:text-slate-200">
                                    {{ $del->salesOrder->customer->name ?? '—' }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded font-mono font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 text-[10px]">
                                        {{ $del->warehouse->code ?? '—' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] theme-muted">
                                    {{ $del->delivery_date ? $del->delivery_date->format('Y-m-d') : '—' }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($del->shipping_carrier || $del->tracking_number)
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $del->shipping_carrier ?? 'Carrier' }}</div>
                                        <div class="theme-muted font-mono text-[10px]">{{ $del->tracking_number ?? 'No Tracking' }}</div>
                                    @elseif($del->eway_bill_no)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold">
                                            EWB: {{ $del->eway_bill_no }}
                                        </span>
                                    @else
                                        <span class="theme-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @php
                                        $val = $del->status instanceof \App\Enums\DeliveryNoteStatus ? $del->status->value : $del->status;
                                        $lbl = $del->status instanceof \App\Enums\DeliveryNoteStatus ? $del->status->label() : ucfirst($del->status ?? 'Draft');
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $val === 'dispatched' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' : ($val === 'cancelled' ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30' : 'bg-slate-500/15 text-slate-400 border border-slate-500/30') }}">
                                        {{ $lbl }}
                                    </span>
                                </td>
                                @canany(['deliveries.create', 'deliveries.dispatch', 'deliveries.gate_pass.verify', 'deliveries.reprint.request'])
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('documents.delivery.pdf', $del->id) }}" target="_blank" class="theme-card px-2 py-1 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1">
                                            <span>PDF</span>
                                        </a>
                                        <a href="{{ route('sales.deliveries.show', $del->id) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1 rounded text-xs shadow-xs transition-colors">
                                            View &rarr;
                                        </a>
                                    </div>
                                </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()?->canAny(['deliveries.create', 'deliveries.dispatch', 'deliveries.gate_pass.verify', 'deliveries.reprint.request']) ? 8 : 7 }}" class="py-8 text-center text-xs theme-muted">
                                    No delivery notes recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($deliveries->hasPages())
                <div class="pt-3 border-t border-inherit">
                    {{ $deliveries->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
