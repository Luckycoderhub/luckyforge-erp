<x-layouts.app title="Production Plans (MRP)" :breadcrumbs="['Manufacturing' => '#', 'Production Plans' => '']">
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Production Plans (MRP Master Schedule)</h2>
                <p class="text-[11px] theme-muted">Master production planning, finished goods lot sizing, and demand forecasts</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="manufacturing-plans-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
                @can('manufacturing.manage_plans')
                    <a href="{{ route('manufacturing.plans.create') }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                        <span>+ Create Production Plan</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="manufacturing-plans-filter-panel" class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('manufacturing.plans.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Plan</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Plan # or Product name..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Plan Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('manufacturing.plans.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Plan Number</th>
                            <th class="py-2.5 px-3">Target Finished Product</th>
                            <th class="py-2.5 px-3">BOM Revision</th>
                            <th class="py-2.5 px-3 text-right">Target Volume</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($plans as $plan)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                    <a href="{{ route('manufacturing.plans.show', $plan->id) }}" class="hover:underline">
                                        {{ $plan->plan_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-medium text-slate-900 dark:text-slate-100 block">{{ $plan->product->name }}</span>
                                    <span class="theme-muted text-[11px] font-mono">{{ $plan->product->sku }}</span>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] theme-muted">
                                    {{ $plan->bom->bom_number }} (Rev {{ $plan->bom->revision }})
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ number_format((float)$plan->target_quantity, 2) }} {{ $plan->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <x-badge type="{{ $plan->status->value === 'completed' ? 'success' : ($plan->status->value === 'confirmed' ? 'brand' : 'neutral') }}">
                                        {{ $plan->status->label() }}
                                    </x-badge>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <a href="{{ route('manufacturing.plans.show', $plan->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px]">
                                        MRP Cockpit &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center theme-muted">
                                    No Production Plans recorded. Click "+ Create Production Plan" to initiate MRP.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($plans->hasPages())
                <div class="mt-3">
                    {{ $plans->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>