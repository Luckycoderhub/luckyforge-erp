<x-layouts.app title="Partners Directory" :breadcrumbs="['Master Data' => '#', 'Partners' => '']">
    <div class="space-y-4">
        {{-- Secondary Nav Tabs --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs overflow-x-auto scrollbar-none">
            <a href="{{ route('master-data.products.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Products Catalogue</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.uoms.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Units of Measure</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.partners.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 pb-1">Partners (Customers & Suppliers)</a>
        </div>

        {{-- Filter & Actions Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Business Partners Directory</h2>
                <p class="text-[11px] theme-muted">Customer accounts, procurement suppliers, and external contractors</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="partners-filter-panel" :active="request()->hasAny(['search', 'type'])" :count="count(array_filter([request('search'), request('type')]))" />
                @can('master_data.partners.manage')
                    <a href="{{ route('master-data.partners.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded-md text-xs shadow-xs transition-colors">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Register Partner</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="partners-filter-panel" class="{{ request()->hasAny(['search', 'type']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('master-data.partners.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Partners</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search partner #, company name, tax ID..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full shadow-2xs">
                </div>
                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Partner Role</label>
                    <select name="type" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full shadow-2xs">
                        <option value="">All Types</option>
                        @foreach ($partnerTypes as $pType)
                            <option value="{{ $pType->value }}" {{ request('type') === $pType->value ? 'selected' : '' }}>
                                {{ $pType->label() }}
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
                        <a href="{{ route('master-data.partners.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Partners Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Partner #</th>
                            <th class="py-2.5 px-3">Business Entity Name</th>
                            <th class="py-2.5 px-3">Type</th>
                            <th class="py-2.5 px-3">Contact</th>
                            <th class="py-2.5 px-3 font-mono">Tax / VAT ID</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($partners as $partner)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                    <a href="{{ route('master-data.partners.show', $partner->id) }}" class="hover:underline">
                                        {{ $partner->partner_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3">
                                    <a href="{{ route('master-data.partners.show', $partner->id) }}" class="font-medium text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400 block">
                                        {{ $partner->name }}
                                    </a>
                                    <span class="theme-muted text-[11px] truncate max-w-xs block">{{ $partner->address ?? 'No physical address' }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if ($partner->type->value === 'supplier')
                                        <x-badge type="brand">Supplier</x-badge>
                                    @elseif ($partner->type->value === 'customer')
                                        <x-badge type="success">Customer</x-badge>
                                    @else
                                        <x-badge type="warning">Both</x-badge>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-[11px]">
                                    <span class="block text-slate-700 dark:text-slate-300 font-medium">{{ $partner->email ?? 'No email' }}</span>
                                    <span class="theme-muted font-mono">{{ $partner->phone ?? 'â€”' }}</span>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] theme-muted">
                                    {{ $partner->tax_id ?? 'â€”' }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <x-badge type="{{ $partner->is_active ? 'success' : 'danger' }}">
                                        {{ $partner->is_active ? 'Active' : 'Disabled' }}
                                    </x-badge>
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <a href="{{ route('master-data.partners.show', $partner->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px] mr-2">
                                        View &rarr;
                                    </a>
                                    @can('master_data.partners.manage')
                                        <a href="{{ route('master-data.partners.edit', $partner->id) }}" class="group theme-muted hover:text-slate-800 dark:hover:text-slate-200 text-[11px] inline-flex items-center gap-1">
                                            <x-animated-icon name="edit" size="12" interaction="hover" class="text-slate-400" />
                                            <span>Edit</span>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted">
                                    No partners registered.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($partners->hasPages())
                <div class="mt-3">
                    {{ $partners->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>