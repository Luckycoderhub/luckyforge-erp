<x-layouts.app title="Stock Movement Ledger Explorer" :breadcrumbs="['Inventory' => '#', 'Ledger' => '']">
    <div class="space-y-4">
        {{-- Search & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Stock Movement Ledger</h2>
                <p class="text-[11px] theme-muted">Auditable double-entry transaction history across all warehouses, bins, and documents</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table class="inline-flex items-center gap-1.5 theme-card border px-3 py-1.5 rounded text-xs font-medium hover:bg-black/5 dark:hover:bg-white/5 transition-colors">Print / PDF</button>
                <button type="button" data-export-table="stock-movements-table" data-export-filename="stock_movement_ledger.csv" class="inline-flex items-center gap-1.5 theme-card border px-3 py-1.5 rounded text-xs font-medium hover:bg-black/5 dark:hover:bg-white/5 transition-colors">Export CSV</button>
                <x-filter-button target="ledger-filter-panel" :active="request()->hasAny(['search', 'warehouse_id', 'product_id', 'type', 'direction'])" :count="count(array_filter([request('search'), request('warehouse_id'), request('product_id'), request('type'), request('direction')]))" />
                <a href="{{ route('inventory.transfers.index') }}" class="inline-flex items-center gap-1.5 theme-card border px-3 py-1.5 rounded text-xs font-medium hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    <span>⇄ Bin Transfers</span>
                </a>
            </div>
        </div>

        {{-- Collapsible Filter Panel --}}
        <div id="ledger-filter-panel" data-print-hide class="{{ request()->hasAny(['search', 'warehouse_id', 'product_id', 'type', 'direction']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('inventory.ledger.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Search Keywords</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search SKU, name, notes..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Warehouse</label>
                    <select name="warehouse_id" class="theme-input rounded px-2 py-1.5 text-xs w-full">
                        <option value="">All Warehouses</option>
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                {{ $wh->name }} ({{ $wh->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Product SKU</label>
                    <select name="product_id" class="theme-input rounded px-2 py-1.5 text-xs w-full">
                        <option value="">All Products</option>
                        @foreach ($products as $prod)
                            <option value="{{ $prod->id }}" {{ request('product_id') == $prod->id ? 'selected' : '' }}>
                                {{ $prod->sku }} - {{ $prod->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Transaction Type</label>
                    <select name="type" class="theme-input rounded px-2 py-1.5 text-xs w-full">
                        <option value="">All Types</option>
                        @foreach ($movementTypes as $mType)
                            <option value="{{ $mType->value }}" {{ request('type') == $mType->value ? 'selected' : '' }}>
                                {{ $mType->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-1.5">
                    <div class="flex-1">
                        <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Direction</label>
                        <select name="direction" class="theme-input rounded px-2 py-1.5 text-xs w-full">
                            <option value="">Any</option>
                            <option value="in" {{ request('direction') === 'in' ? 'selected' : '' }}>+ IN</option>
                            <option value="out" {{ request('direction') === 'out' ? 'selected' : '' }}>- OUT</option>
                        </select>
                    </div>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shrink-0 cursor-pointer">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'warehouse_id', 'product_id', 'type', 'direction']))
                        <a href="{{ route('inventory.ledger.index') }}" class="theme-card px-2.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted shrink-0">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density Ledger Audit Table --}}
        <x-card title="Immutable Stock Movement Ledger" subtitle="Complete double-entry transaction record across all facilities">
            <div class="erp-table-scroll">
                <table id="stock-movements-table" class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Timestamp</th>
                            <th class="py-2.5 px-3">Warehouse</th>
                            <th class="py-2.5 px-3">SKU / Item</th>
                            <th class="py-2.5 px-3">Movement Type</th>
                            <th class="py-2.5 px-3 text-center">Flow</th>
                            <th class="py-2.5 px-3 text-right">Quantity</th>
                            <th class="py-2.5 px-3 text-right">Unit Valuation</th>
                            <th class="py-2.5 px-3 text-right">Total Valuation</th>
                            <th class="py-2.5 px-3">Audit Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($movements as $m)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono text-[11px] theme-muted whitespace-nowrap">
                                    {{ $m->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="py-2.5 px-3 font-mono font-medium text-slate-700 dark:text-slate-300">
                                    {{ $m->warehouse->code }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400">{{ $m->product->sku }}</span>
                                    <span class="theme-muted block text-[11px] truncate max-w-xs">{{ $m->product->name }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <x-badge type="neutral">{{ $m->type->label() }}</x-badge>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if ($m->direction === 'in')
                                        <span class="inline-flex items-center text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded font-mono font-bold text-[10px] border border-emerald-500/30">
                                            + IN
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-rose-600 dark:text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded font-mono font-bold text-[10px] border border-rose-500/30">
                                            - OUT
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                    {{ number_format((float)$m->quantity, 2) }} {{ $m->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-[11px] theme-muted whitespace-nowrap">
                                    {{ $currencySymbol }}{{ number_format((float)$m->unit_cost, 2) }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                    {{ $currencySymbol }}{{ number_format((float)$m->quantity * (float)$m->unit_cost, 2) }}
                                </td>
                                <td class="py-2 px-3 text-[11px] theme-muted max-w-xs truncate">
                                    {{ $m->notes ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center theme-muted">
                                    No stock movement records matching query parameters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($movements->hasPages())
                <div class="mt-3">
                    {{ $movements->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>