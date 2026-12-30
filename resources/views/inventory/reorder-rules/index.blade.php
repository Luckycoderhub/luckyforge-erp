<x-layouts.app title="Min-Max Reorder Rules & Low Stock Alerts" :breadcrumbs="['Inventory' => '#', 'Reorder Rules' => '']">
    <div class="space-y-4">
        {{-- Real-Time Low Stock Warning Banner --}}
        @if (!empty($alerts))
            <x-card>
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-rose-400">Critical Low Stock Threshold Alerts ({{ count($alerts) }} Breached)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2 px-3">Item SKU</th>
                                <th class="py-2 px-3">Warehouse</th>
                                <th class="py-2 px-3 text-right">Physical On-Hand</th>
                                <th class="py-2 px-3 text-right">Net Available</th>
                                <th class="py-2 px-3 text-right">Min Trigger</th>
                                <th class="py-2 px-3 text-right">Deficit</th>
                                <th class="py-2 px-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @foreach ($alerts as $alert)
                                <tr class="hover:bg-rose-500/5 transition-colors">
                                    <td class="py-2 px-3">
                                        <span class="font-mono font-bold text-rose-400">{{ $alert['product']->sku }}</span>
                                        <span class="theme-muted block text-[11px]">{{ $alert['product']->name }}</span>
                                    </td>
                                    <td class="py-2 px-3 font-mono font-medium text-slate-300">
                                        {{ $alert['warehouse']->code }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono text-slate-200">
                                        {{ number_format($alert['on_hand'], 2) }} {{ $alert['product']->unitOfMeasure->symbol }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-rose-400">
                                        {{ number_format($alert['available'], 2) }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-amber-400">
                                        {{ number_format($alert['reorder_point'], 2) }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-rose-400">
                                        -{{ number_format($alert['shortage'], 2) }}
                                    </td>
                                    <td class="py-2 px-3 text-right">
                                        <a href="{{ route('purchasing.orders.create') }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                            Create PO &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

        {{-- Configuration Grid: Quick Rule Builder + Registry --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Form Card --}}
            <x-card title="Configure Threshold Rule" subtitle="Set minimum safety buffer and suggested replenishment lot size">
                <form method="POST" action="{{ route('inventory.reorder-rules.save') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Product SKU *</label>
                        <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Item...</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->sku }} - {{ $prod->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Facility *</label>
                        <select name="warehouse_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Select Warehouse...</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->code }} ({{ $wh->name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Min Threshold *</label>
                            <input type="number" step="0.0001" name="reorder_point" placeholder="e.g. 50.00" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right text-rose-400 font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Replenish Lot *</label>
                            <input type="number" step="0.0001" name="reorder_quantity" placeholder="e.g. 100.00" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right text-emerald-400 font-bold">
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="is_auto_reorder_enabled" name="is_auto_reorder_enabled" value="1" checked class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <label for="is_auto_reorder_enabled" class="text-xs theme-muted cursor-pointer">Auto-generate Material Request when breached</label>
                    </div>

                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 rounded text-xs shadow-xs mt-2">
                        Save Reorder Rule
                    </button>
                </form>
            </x-card>

            {{-- Rules Table Card --}}
            <div class="lg:col-span-2">
                <x-card title="Active Safety Stock Rules" subtitle="Automated triggers evaluated after every inventory issue and dispatch">
                    <x-slot:headerAction>
                        <x-filter-button target="rules-filter-panel" :active="request()->hasAny(['search', 'warehouse_id'])" :count="count(array_filter([request('search'), request('warehouse_id')]))" />
                    </x-slot:headerAction>

                    <div id="rules-filter-panel" class="{{ request()->hasAny(['search', 'warehouse_id']) ? '' : 'hidden' }} mb-3">
                        <form method="GET" action="{{ route('inventory.reorder-rules.index') }}" class="p-3 rounded-md theme-card border flex flex-wrap items-end gap-3">
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Product</label>
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search SKU or item name..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            </div>
                            <div class="w-full sm:w-52 min-w-[170px]">
                                <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Warehouse Facility</label>
                                <select name="warehouse_id" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                                    <option value="">All Warehouses</option>
                                    @foreach ($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->name }} ({{ $wh->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs">
                                    Filter
                                </button>
                                @if (request()->hasAny(['search', 'warehouse_id']))
                                    <a href="{{ route('inventory.reorder-rules.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted">
                                        Clear
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Product</th>
                                    <th class="py-2.5 px-3">Warehouse</th>
                                    <th class="py-2.5 px-3 text-right">Min Trigger Point</th>
                                    <th class="py-2.5 px-3 text-right">Order Lot Qty</th>
                                    <th class="py-2.5 px-3 text-center">Auto-Reorder</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($rules as $rule)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2 px-3">
                                            <span class="font-mono font-bold text-indigo-400">{{ $rule->product->sku }}</span>
                                            <span class="theme-muted block text-[11px] truncate max-w-xs">{{ $rule->product->name }}</span>
                                        </td>
                                        <td class="py-2 px-3 font-mono font-medium text-slate-300">
                                            {{ $rule->warehouse->code }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-rose-400">
                                            {{ number_format((float)$rule->reorder_point, 2) }} {{ $rule->product->unitOfMeasure->symbol }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-emerald-400">
                                            {{ number_format((float)$rule->reorder_quantity, 2) }}
                                        </td>
                                        <td class="py-2 px-3 text-center">
                                            <x-badge type="{{ $rule->is_auto_reorder_enabled ? 'success' : 'neutral' }}">
                                                {{ $rule->is_auto_reorder_enabled ? 'Enabled' : 'Alert Only' }}
                                            </x-badge>
                                        </td>
                                        <td class="py-2 px-3 text-right">
                                            <form method="POST" action="{{ route('inventory.reorder-rules.destroy', $rule->id) }}" onsubmit="return confirm('Remove rule?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:underline font-medium text-[11px]">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center theme-muted">
                                            No automated reorder thresholds configured. Use the form on the left to add one.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($rules->hasPages())
                        <div class="mt-3">
                            {{ $rules->links() }}
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>