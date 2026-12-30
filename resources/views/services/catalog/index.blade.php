<x-layouts.app title="Service Master Catalog" :breadcrumbs="['Field Service' => route('services.tickets.index'), 'Service Master Catalog' => '']">
    <div x-data="serviceMasterModal()" class="space-y-5">
        {{-- Header & Actions --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    <span>Service Master Catalog &amp; Labor Rates</span>
                </h1>
                <p class="text-xs theme-muted mt-1">Standard machinery breakdown visit fees, diagnostic hourly rates, and SAC statutory codes.</p>
            </div>
            <div class="flex items-center gap-2.5">
                @can('services.catalog.manage')
                <button type="button" @click="openCreateModal()"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-500 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>New Service Item</span>
                </button>
                @endcan
            </div>
        </div>

        {{-- Flash notifications --}}
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
            </div>
        @endif

        {{-- Filters & Search --}}
        @php
            $catalogFilterKeys = ['billing_type', 'active'];
            $activeCatalogFilterCount = count(array_filter(
                request()->only($catalogFilterKeys),
                fn ($value) => filled($value)
            ));
        @endphp
        <div x-data="{ filtersOpen: {{ $activeCatalogFilterCount > 0 ? 'true' : 'false' }}, activeCount: {{ $activeCatalogFilterCount }} }" class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <form method="GET" action="{{ route('services.catalog.index') }}" class="relative flex-1 max-w-md">
                    <label for="service-catalog-search" class="sr-only">Search service catalog</label>
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-xs text-slate-400" aria-hidden="true">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                    </span>
                    <input id="service-catalog-search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search service code, title, SAC..."
                           class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-indigo-500 shadow-sm">
                    @foreach(request()->only($catalogFilterKeys) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                </form>

                <div class="flex items-center gap-2">
                    <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-all flex items-center gap-2 bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-slate-300 shadow-sm cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Filters</span>
                        <span x-show="activeCount > 0" x-text="activeCount" class="px-1.5 py-0.5 rounded-full bg-indigo-600 text-white font-mono text-[10px]"></span>
                    </button>
                    @if(request()->hasAny(['search', 'billing_type', 'active']))
                        <a href="{{ route('services.catalog.index') }}" class="px-2.5 py-2 text-xs font-semibold text-rose-500 hover:underline">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <div x-show="filtersOpen" x-collapse x-cloak class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 shadow-sm">
                <form method="GET" action="{{ route('services.catalog.index') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <div>
                        <label for="service-billing-type" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Billing Type</label>
                        <select id="service-billing-type" name="billing_type" class="w-full text-xs p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                            <option value="">All Billing Types</option>
                            <option value="hourly" {{ request('billing_type') === 'hourly' ? 'selected' : '' }}>Hourly Diagnostic Labor</option>
                            <option value="fixed_visit" {{ request('billing_type') === 'fixed_visit' ? 'selected' : '' }}>Fixed Contract / AMC Visit</option>
                            <option value="contract" {{ request('billing_type') === 'contract' ? 'selected' : '' }}>Annual Contract / AMC</option>
                        </select>
                    </div>
                    <div>
                        <label for="service-active-status" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">Status</label>
                        <select id="service-active-status" name="active" class="w-full text-xs p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                            <option value="">All Statuses</option>
                            <option value="1" {{ request('active') === '1' ? 'selected' : '' }}>Active Services Only</option>
                            <option value="0" {{ request('active') === '0' ? 'selected' : '' }}>Inactive / Archived</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-slate-200/60 dark:border-slate-800">
                        <a href="{{ route('services.catalog.index') }}" class="px-3.5 py-1.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400">Clear</a>
                        <button type="submit" class="px-4 py-1.5 text-xs font-bold rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white cursor-pointer shadow-sm">Apply Filters</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Table Catalog --}}
        <div class="theme-card border rounded-2xl overflow-hidden shadow-xs">
            <div class="erp-table-scroll">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-inherit uppercase font-mono text-[10.5px] text-slate-500">
                        <tr>
                            <th class="py-3 px-4">Service Code</th>
                            <th class="py-3 px-4">Service Description</th>
                            <th class="py-3 px-4">SAC Code</th>
                            <th class="py-3 px-4">Billing Model</th>
                            <th class="py-3 px-4 text-right">Standard Rate</th>
                            <th class="py-3 px-4 text-center">Tax (GST)</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($services as $item)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ $item->service_code }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $item->name }}</div>
                                    @if($item->description)
                                        <div class="text-[11px] theme-muted truncate max-w-sm">{{ $item->description }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $item->sac_code }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase
                                        {{ $item->billing_type === 'hourly' ? 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300' :
                                           ($item->billing_type === 'contract' ? 'bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300' :
                                           'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300') }}">
                                        {{ str_replace('_', ' ', $item->billing_type) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    ₹{{ number_format($item->standard_rate, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono text-slate-600 dark:text-slate-400">
                                    {{ number_format($item->tax_percent, 1) }}%
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">
                                        {{ $item->is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @can('services.catalog.manage')
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="openEditModal(@js($item->only(['id', 'name', 'billing_type', 'sac_code', 'standard_rate', 'tax_percent', 'description'])))"
                                                class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 transition-colors cursor-pointer text-xs">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('services.catalog.toggle', $item->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 text-xs font-mono font-bold rounded-lg border transition-all cursor-pointer {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                                                {{ $item->is_active ? '✓ Active' : '✕ Inactive' }}
                                            </button>
                                        </form>
                                    </div>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-10 text-slate-400">
                                    No service master items found. Click "New Service Item" above to add breakdown visit rates.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($services->hasPages())
                <div class="p-4 border-t border-inherit">
                    {{ $services->links() }}
                </div>
            @endif
        </div>

        @can('services.catalog.manage')
        {{-- Modal Dialog: Create / Edit --}}
        <div x-show="modalOpen"
             x-cloak
             id="modal-service-catalog"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="modalOpen = false"
             @keydown.escape.window="modalOpen = false">
            <div @click.stop class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-inherit pb-3">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="isEditing ? 'Edit Service Master Item' : 'New Service Master Item'"></h3>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 text-sm cursor-pointer">✕</button>
                </div>
                @endcan

                <form :action="formAction" method="POST" class="space-y-3">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Service Name / Description</label>
                        <input type="text" name="name" x-model="formData.name" required placeholder="e.g. On-Site CNC Breakdown Diagnostic & Repair"
                               class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Billing Type</label>
                            <select name="billing_type" x-model="formData.billing_type" required class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                                <option value="fixed_visit">Fixed Visit</option>
                                <option value="hourly">Hourly Rate</option>
                                <option value="contract">Annual Maintenance (AMC)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">SAC Code</label>
                            <input type="text" name="sac_code" x-model="formData.sac_code" placeholder="9987"
                                   class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Standard Rate (₹)</label>
                            <input type="number" step="0.01" name="standard_rate" x-model="formData.standard_rate" required placeholder="1500.00"
                                   class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tax Percent (%)</label>
                            <input type="number" step="0.01" name="tax_percent" x-model="formData.tax_percent" required placeholder="18.00"
                                   class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Scope Details / Notes</label>
                        <textarea name="description" x-model="formData.description" rows="2" placeholder="Diagnostic visit terms, mileage exclusions, minimum hours..."
                                  class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-inherit">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold rounded-xl bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer" x-text="isEditing ? 'Save Changes' : 'Create Item'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function serviceMasterModal() {
        return {
            modalOpen: false,
            isEditing: false,
            formAction: '{{ route('services.catalog.store') }}',
            formData: {
                name: '',
                billing_type: 'fixed_visit',
                sac_code: '9987',
                standard_rate: '1500.00',
                tax_percent: '18.00',
                description: '',
            },
            openCreateModal() {
                this.isEditing = false;
                this.formAction = '{{ route('services.catalog.store') }}';
                this.formData = {
                    name: '',
                    billing_type: 'fixed_visit',
                    sac_code: '9987',
                    standard_rate: '1500.00',
                    tax_percent: '18.00',
                    description: '',
                };
                this.modalOpen = true;
            },
            openEditModal(item) {
                this.isEditing = true;
                this.formAction = '{{ url('/services/catalog') }}/' + item.id;
                this.formData = {
                    name: item.name,
                    billing_type: item.billing_type,
                    sac_code: item.sac_code,
                    standard_rate: item.standard_rate,
                    tax_percent: item.tax_percent,
                    description: item.description || '',
                };
                this.modalOpen = true;
            }
        };
    }
    </script>
</x-layouts.app>
