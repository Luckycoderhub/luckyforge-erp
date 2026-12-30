<x-layouts.app title="Products Catalogue" :breadcrumbs="['Master Data' => '#', 'Products' => '']">
    <div class="space-y-4">
        {{-- Secondary Nav Tabs --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs overflow-x-auto scrollbar-none">
            <a href="{{ route('master-data.products.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 pb-1">Products Catalogue</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.uoms.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Units of Measure</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.partners.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Partners (Customers & Suppliers)</a>
        </div>
        {{-- Search & Actions Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Products & Component Master</h2>
                <p class="text-[11px] theme-muted">Finished goods, raw materials, assemblies, and physical inventory items</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="products-filter-panel" :active="request()->hasAny(['search', 'type'])" :count="count(array_filter([request('search'), request('type')]))" />
                @can('master_data.products.manage')
                    <a href="{{ route('master-data.products.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded-md text-xs shadow-xs transition-colors">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Create Product</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="products-filter-panel" class="{{ request()->hasAny(['search', 'type']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('master-data.products.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Catalog</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by SKU, item name, or description..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full shadow-2xs">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Classification</label>
                    <select name="type" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full shadow-2xs">
                        <option value="">All Categories</option>
                        @foreach ($productTypes as $type)
                            <option value="{{ $type->value }}" {{ request('type') === $type->value ? 'selected' : '' }}>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'type']))
                        <a href="{{ route('master-data.products.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Products Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">Product Name</th>
                            <th class="py-2.5 px-3">Category</th>
                            <th class="py-2.5 px-3">UOM</th>
                            <th class="py-2.5 px-3 text-right">Standard Cost</th>
                            <th class="py-2.5 px-3 text-right">Selling Price</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            @canany(['master_data.products.manage', 'inventory.barcode.manage'])
                            <th class="py-2.5 px-3 text-right">Action</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($products as $prod)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3">
                                    <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400 block">{{ $prod->sku }}</span>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        @if ($prod->hsn_code)
                                            <span class="text-[9.5px] font-mono px-1 py-0.2 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-300 dark:border-slate-700" title="HSN / SAC Code">
                                                HSN: {{ $prod->hsn_code }}
                                            </span>
                                        @endif
                                        @if ($prod->taxRate)
                                            <span class="text-[9.5px] font-mono px-1 py-0.2 rounded bg-emerald-500/10 text-emerald-500 border border-emerald-500/20" title="{{ $prod->taxRate->name }}">
                                                {{ $prod->taxRate->code }} ({{ number_format($prod->taxRate->rate, 0) }}%)
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-medium text-slate-900 dark:text-slate-100 block">{{ $prod->name }}</span>
                                    <span class="theme-muted text-[11px] truncate max-w-xs block">{{ $prod->description ?? 'â€”' }}</span>
                                    @if ($prod->defaultWarrantyPlan)
                                        <span class="inline-flex items-center gap-1 text-[10px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            {{ $prod->defaultWarrantyPlan->name }} ({{ $prod->defaultWarrantyPlan->duration_months }}m)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <x-badge type="neutral">{{ $prod->type->label() }}</x-badge>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-700 dark:text-slate-300">
                                    {{ $prod->unitOfMeasure->symbol }} ({{ $prod->unitOfMeasure->code }})
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $currencySymbol }}{{ number_format((float)$prod->standard_cost, 2) }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-emerald-600 dark:text-emerald-400 font-semibold">
                                    {{ $currencySymbol }}{{ number_format((float)$prod->selling_price, 2) }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <x-badge type="{{ $prod->is_active ? 'success' : 'danger' }}">
                                        {{ $prod->is_active ? 'Active' : 'Disabled' }}
                                    </x-badge>
                                </td>
                                @canany(['master_data.products.manage', 'inventory.barcode.manage'])
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <a href="{{ route('inventory.barcode.print-product', $prod->id) }}" target="_blank" title="Print Barcode Label" class="text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 mr-2 text-[11px] font-mono">
                                        [Tag]
                                    </a>
                                    @can('master_data.products.manage')
                                        <a href="{{ route('master-data.products.edit', $prod->id) }}" class="group text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px] inline-flex items-center gap-1">
                                            <x-animated-icon name="edit" size="13" interaction="hover" class="text-indigo-500" />
                                            <span>Edit Item &rarr;</span>
                                        </a>
                                    @endcan
                                </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()?->canAny(['master_data.products.manage', 'inventory.barcode.manage']) ? 8 : 7 }}" class="py-8 text-center theme-muted">
                                    No products matching query parameters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="mt-3">
                    {{ $products->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>