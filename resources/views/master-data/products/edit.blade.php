<x-layouts.app title="Edit Product: {{ $product->sku }}" :breadcrumbs="['Master Data' => '#', 'Products' => route('master-data.products.index'), $product->sku => '']">
    <form method="POST" action="{{ route('master-data.products.update', $product->id) }}" class="space-y-4 max-w-2xl mx-auto">
        @csrf
        @method('PUT')

        <x-card title="Edit Product Details" subtitle="Update item classification, costs, selling prices, and active state">
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">SKU / Item Code *</label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Classification Type *</label>
                        <select name="type" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($productTypes as $type)
                                <option value="{{ $type->value }}" {{ old('type', $product->type->value) === $type->value ? 'selected' : '' }}>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Item Description / Name *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Stocking UOM *</label>
                        <select name="unit_of_measure_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($uoms as $uom)
                                <option value="{{ $uom->id }}" {{ old('unit_of_measure_id', $product->unit_of_measure_id) == $uom->id ? 'selected' : '' }}>
                                    {{ $uom->name }} ({{ $uom->symbol }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Default Warranty Policy</label>
                        <select name="warranty_plan_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">No Default Warranty</option>
                            @foreach ($warrantyPlans as $plan)
                                <option value="{{ $plan->id }}" {{ old('warranty_plan_id', $product->warranty_plan_id) == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} ({{ $plan->code }} &bull; {{ $plan->duration_months }}m)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Default Put-Away Bin</label>
                        <select name="default_warehouse_location_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <option value="">No Default Bin (Auto/Manual)</option>
                            @foreach ($warehouseLocations ?? [] as $loc)
                                <option value="{{ $loc->id }}" {{ old('default_warehouse_location_id', $product->default_warehouse_location_id) == $loc->id ? 'selected' : '' }}>
                                    [{{ $loc->warehouse->code ?? 'WH' }}] {{ $loc->code }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Standard Cost ({{ $currencySymbol }}) *</label>
                        <input type="number" step="0.0001" name="standard_cost" value="{{ old('standard_cost', $product->standard_cost) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Selling Price ({{ $currencySymbol }})</label>
                        <input type="number" step="0.0001" name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-right text-emerald-400">
                    </div>
                </div>

                {{-- Statutory GST & Taxation Compliance --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-inherit">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">HSN / SAC Code</label>
                        <input type="text" name="hsn_code" value="{{ old('hsn_code', $product->hsn_code ?: '8418') }}" placeholder="e.g. 8418" maxlength="10" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        <span class="text-[10px] theme-muted">Statutory Harmonized System code for GST & E-Invoicing</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">GST Tax Slab</label>
                        <select name="tax_rate_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                            <option value="">Default System Rate (Inherit / 18%)</option>
                            @foreach ($taxRates ?? [] as $slab)
                                <option value="{{ $slab->id }}" {{ old('tax_rate_id', $product->tax_rate_id) == $slab->id ? 'selected' : '' }}>
                                    {{ $slab->name }} ({{ number_format($slab->rate, 2) }}% - {{ $slab->code }})
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[10px] theme-muted">Applies standard statutory GST split (CGST+SGST / IGST)</span>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Engineering Notes</label>
                    <textarea name="description" rows="2" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                    <label for="is_active" class="text-xs theme-muted cursor-pointer">Active and available for transactions</label>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('master-data.products.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                @can('master_data.products.manage')
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Save Changes</button>
                @endcan
            </div>
        </x-card>
    </form>
</x-layouts.app>