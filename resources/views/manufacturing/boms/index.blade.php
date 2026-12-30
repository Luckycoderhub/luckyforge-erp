<x-layouts.app title="Bills of Materials (BOM)" :breadcrumbs="['Manufacturing' => '#', 'BOMs' => '']">
    <div class="space-y-4">
        {{-- Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Bills of Materials (BOM)</h2>
                <p class="text-[11px] theme-muted">Engineering product structures, component ratios, and scrap allowances</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="manufacturing-boms-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
                @can('manufacturing.bom.create')
                <a href="{{ route('manufacturing.boms.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>Create New BOM</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="manufacturing-boms-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('manufacturing.boms.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search BOM</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by BOM # or Product SKU/name..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Approval Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('manufacturing.boms.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density Table --}}
        @php
            $displayedBomItems = $boms->getCollection();
            $bomChartOptions = [
                'chart' => ['type' => 'donut', 'height' => 260],
                'series' => [
                    $displayedBomItems->filter(fn ($bom) => $bom->status->value === 'approved')->count(),
                    $displayedBomItems->filter(fn ($bom) => $bom->status->value === 'draft')->count(),
                ],
                'labels' => ['Approved', 'Draft'],
                'colors' => ['#10b981', '#f59e0b'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'plotOptions' => ['pie' => ['donut' => ['size' => '68%']]],
            ];
        @endphp
        <x-card title="BOM approval mix" subtitle="Status distribution for the current page of the BOM register" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$bomChartOptions" label="Approved and draft BOM counts on the displayed register page" />
        </x-card>
        <x-card>
            <div class="erp-table-scroll">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">BOM Number</th>
                            <th class="py-2.5 px-3">Finished Product / SKU</th>
                            <th class="py-2.5 px-3 text-center">Revision</th>
                            <th class="py-2.5 px-3 text-right">Standard Output</th>
                            <th class="py-2.5 px-3 text-center">Components</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($boms as $bom)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('manufacturing.boms.show', $bom->id) }}" class="hover:underline">
                                        {{ $bom->bom_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium">{{ $bom->product->name }}</span>
                                    <span class="theme-muted block text-[11px] font-mono">{{ $bom->product->sku }}</span>
                                </td>
                                <td class="py-2 px-3 text-center font-mono">
                                    Rev {{ $bom->revision }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono">
                                    {{ number_format((float) $bom->output_quantity, 2) }} {{ $bom->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <span class="theme-card px-2 py-0.5 rounded text-[10px] font-mono border">
                                        {{ $bom->items->count() }} items
                                    </span>
                                </td>
                                <td class="py-2 px-3">
                                    @if ($bom->status->value === 'approved')
                                        <x-badge type="success">Approved</x-badge>
                                    @else
                                        <x-badge type="neutral">Draft</x-badge>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <a href="{{ route('manufacturing.boms.show', $bom->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        View Recipe &rarr;
                                    </a>
                                    @if ($bom->status->canEdit())
                                        @can('manufacturing.bom.edit')
                                            <a href="{{ route('manufacturing.boms.edit', $bom->id) }}" class="ml-2 text-indigo-400 hover:underline font-medium text-[11px]">Edit</a>
                                        @endcan
                                        @can('manufacturing.bom.delete')
                                            <form method="POST" action="{{ route('manufacturing.boms.destroy', $bom->id) }}" class="inline" onsubmit="return confirm('Delete this draft BOM?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ml-2 text-rose-500 hover:underline font-medium text-[11px]">Delete</button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted">
                                    No Bills of Materials found. Click "+ Create New BOM" to define a recipe.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($boms->hasPages())
                <div class="mt-3">
                    {{ $boms->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>