@php($isEditing = isset($bom))
<x-layouts.app :title="$isEditing ? 'Edit Bill of Materials (BOM)' : 'Create Bill of Materials (BOM)'" :breadcrumbs="['Manufacturing' => '#', 'BOMs' => route('manufacturing.boms.index'), ($isEditing ? 'Edit' : 'Create') => '']">
    <form method="POST" action="{{ $isEditing ? route('manufacturing.boms.update', $bom->id) : route('manufacturing.boms.store') }}" class="space-y-4 max-w-4xl mx-auto">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        {{-- Header Configuration Card --}}
        <x-card title="BOM Header Information" subtitle="Define target product output and versioning">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">BOM Number *</label>
                    <input type="text" name="bom_number" value="{{ old('bom_number', $isEditing ? $bom->bom_number : 'BOM-' . strtoupper(Str::random(6))) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Finished / Subassembly Product *</label>
                    <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">Select Target Product...</option>
                        @foreach ($finishedProducts as $prod)
                            <option value="{{ $prod->id }}" {{ old('product_id', $isEditing ? $bom->product_id : '') == $prod->id ? 'selected' : '' }}>
                                {{ $prod->name }} ({{ $prod->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Standard Output Quantity *</label>
                    <input type="number" step="0.0001" name="output_quantity" value="{{ old('output_quantity', $isEditing ? $bom->output_quantity : '1.0000') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>
            </div>

            <div class="mt-3">
                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Engineering Notes</label>
                <input type="text" name="notes" value="{{ old('notes', $isEditing ? $bom->notes : '') }}" placeholder="e.g. Standard enclosure assembly tolerances" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
            </div>
        </x-card>

        {{-- Dynamic Items Card --}}
        <x-card title="Component Materials Formulation" subtitle="Raw materials and consumables required for the output quantity specified">
            <x-slot:headerAction>
                <button type="button" id="add-bom-item-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1 rounded text-xs flex items-center gap-1 shadow-xs">
                    <span>+ Add Material</span>
                </button>
            </x-slot:headerAction>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-2 w-1/2">Raw Material Component *</th>
                            <th class="py-2 px-2 text-right w-1/4">Quantity *</th>
                            <th class="py-2 px-2 text-right w-1/6">Scrap %</th>
                            <th class="py-2 px-2 text-center w-12">Action</th>
                        </tr>
                    </thead>
                    <tbody id="bom-items-table-body" class="divide-y divide-inherit">
                        @foreach (old('items', $isEditing ? $bom->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity, 'scrap_percentage' => $item->scrap_percentage])->all() : [[]]) as $index => $bomItem)
                        <tr class="bom-item-row">
                            <td class="py-2 px-2">
                                <select name="items[{{ $index }}][product_id]" required class="theme-input rounded px-2 py-1 text-xs w-full">
                                    <option value="">Select Material...</option>
                                    @foreach ($rawMaterials as $mat)
                                        <option value="{{ $mat->id }}" {{ ($bomItem['product_id'] ?? '') == $mat->id ? 'selected' : '' }}>{{ $mat->name }} ({{ $mat->sku }} - {{ $mat->unitOfMeasure->symbol }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 px-2 text-right">
                                <input type="number" step="0.0001" name="items[{{ $index }}][quantity]" value="{{ $bomItem['quantity'] ?? '1.0000' }}" required class="theme-input rounded px-2 py-1 text-xs w-full text-right font-mono">
                            </td>
                            <td class="py-2 px-2 text-right">
                                <input type="number" step="0.01" name="items[{{ $index }}][scrap_percentage]" value="{{ $bomItem['scrap_percentage'] ?? '0.00' }}" class="theme-input rounded px-2 py-1 text-xs w-full text-right font-mono">
                            </td>
                            <td class="py-2 px-2 text-center">
                                <button type="button" class="remove-bom-item-btn text-rose-400 hover:text-rose-300 font-bold px-1.5 py-0.5 rounded">&times;</button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('manufacturing.boms.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Save BOM Formulation</button>
            </div>
        </x-card>
    </form>

    {{-- Template for dynamic rows --}}
    <template id="bom-item-row-template">
        <tr class="bom-item-row">
            <td class="py-2 px-2">
                <select name="items[INDEX][product_id]" required class="theme-input rounded px-2 py-1 text-xs w-full">
                    <option value="">Select Material...</option>
                    @foreach ($rawMaterials as $mat)
                        <option value="{{ $mat->id }}">{{ $mat->name }} ({{ $mat->sku }} - {{ $mat->unitOfMeasure->symbol }})</option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 text-right">
                <input type="number" step="0.0001" name="items[INDEX][quantity]" value="1.0000" required class="theme-input rounded px-2 py-1 text-xs w-full text-right font-mono">
            </td>
            <td class="py-2 px-2 text-right">
                <input type="number" step="0.01" name="items[INDEX][scrap_percentage]" value="0.00" class="theme-input rounded px-2 py-1 text-xs w-full text-right font-mono">
            </td>
            <td class="py-2 px-2 text-center">
                <button type="button" class="remove-bom-item-btn text-rose-400 hover:text-rose-300 font-bold px-1.5 py-0.5 rounded">&times;</button>
            </td>
        </tr>
    </template>
</x-layouts.app>