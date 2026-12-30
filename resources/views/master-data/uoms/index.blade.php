<x-layouts.app title="Units of Measure" :breadcrumbs="['Master Data' => '#', 'Units of Measure' => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        {{-- Secondary Nav Tabs --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs overflow-x-auto scrollbar-none">
            <a href="{{ route('master-data.products.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Products Catalogue</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.uoms.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 pb-1">Units of Measure</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.partners.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Partners (Customers & Suppliers)</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- Quick Registration Form --}}
            <x-card title="Add Unit of Measure" subtitle="Define standard dimensional or count units">
                <form method="POST" action="{{ route('master-data.uoms.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Code (ISO) *</label>
                        <input type="text" name="code" placeholder="e.g. MTR" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full uppercase font-mono shadow-2xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Full Name *</label>
                        <input type="text" name="name" placeholder="e.g. Meter" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full shadow-2xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Symbol *</label>
                        <input type="text" name="symbol" placeholder="e.g. m" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono shadow-2xs">
                    </div>

                    @can('master_data.products.manage')
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded-md text-xs shadow-xs mt-2 transition-colors">
                            Register Unit
                        </button>
                    @endcan
                </form>
            </x-card>

            {{-- UOM Table --}}
            <div class="md:col-span-2">
                <x-card title="Registered Units of Measure" subtitle="Measurement standards utilized across Bill of Materials and Stock Ledgers">
                    <x-slot:headerAction>
                        <x-filter-button target="uoms-filter-panel" :active="request()->filled('search')" :count="request()->filled('search') ? 1 : 0" />
                    </x-slot:headerAction>

                    <div id="uoms-filter-panel" class="{{ request()->filled('search') ? '' : 'hidden' }} mb-3">
                        <form method="GET" action="{{ route('master-data.uoms.index') }}" class="p-2.5 rounded-md theme-card border flex items-center gap-2">
                            <div class="flex-1 min-w-[200px]">
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by unit code, name, or symbol..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            </div>
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs shrink-0">
                                Search
                            </button>
                            @if (request()->filled('search'))
                                <a href="{{ route('master-data.uoms.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted shrink-0">
                                    Clear
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Code</th>
                                    <th class="py-2.5 px-3">Name</th>
                                    <th class="py-2.5 px-3">Symbol</th>
                                    <th class="py-2.5 px-3 text-center">Bound Items</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($uoms as $uom)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400">{{ $uom->code }}</td>
                                        <td class="py-2.5 px-3 font-medium text-slate-900 dark:text-slate-100">{{ $uom->name }}</td>
                                        <td class="py-2.5 px-3 font-mono font-semibold text-emerald-600 dark:text-emerald-400">{{ $uom->symbol }}</td>
                                        <td class="py-2.5 px-3 text-center font-mono">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                {{ $uom->products_count }} products
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            @if ($uom->products_count === 0)
                                                @can('master_data.products.manage')
                                                    <form method="POST" action="{{ route('master-data.uoms.destroy', $uom->id) }}" onsubmit="return confirm('Delete this UOM?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold text-[11px]">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endcan
                                            @else
                                                <span class="text-slate-500 dark:text-slate-400 font-medium text-[11px]">In Use</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center theme-muted">
                                            No units of measure matching search query.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($uoms->hasPages())
                        <div class="mt-3">
                            {{ $uoms->links() }}
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>