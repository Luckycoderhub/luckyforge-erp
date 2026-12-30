<x-layouts.app title="Customer Installed Equipment & AMC Master" :breadcrumbs="['Field Service' => route('services.tickets.index'), 'Customer Equipment' => '']">
    <div x-data="equipmentManager()" class="space-y-6">
        {{-- Header & Actions --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    <span>Customer Installed Equipment &amp; AMC Registry</span>
                </h1>
                <p class="text-xs theme-muted mt-1">Industrial machinery asset registry, customer plant mapping, and automated warranty/AMC coverage tracking.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Print / PDF
                </button>
                <button type="button" data-export-table="equipment-table" data-export-filename="customer_equipment.csv"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Export CSV
                </button>
                <a href="{{ route('services.tickets.create') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all flex items-center gap-1.5 text-slate-700 dark:text-slate-200">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span>Log Breakdown Ticket</span>
                </a>
                <button type="button" @click="openCreateModal()"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-500 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Register Equipment</span>
                </button>
            </div>
        </div>

        {{-- Flash notifications --}}
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
            </div>
        @endif

        {{-- Bento Stats Grid --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="theme-card p-4 rounded-xl border shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 flex items-center justify-center font-bold text-sm">
                    ⚙️
                </div>
                <div>
                    <div class="text-[11px] theme-muted font-medium uppercase tracking-wider">Total Assets</div>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-slate-100 font-mono">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 flex items-center justify-center font-bold text-sm">
                    🛡️
                </div>
                <div>
                    <div class="text-[11px] theme-muted font-medium uppercase tracking-wider">Under Warranty</div>
                    <div class="text-xl font-extrabold text-emerald-600 font-mono">{{ $stats['under_warranty'] }}</div>
                </div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 flex items-center justify-center font-bold text-sm">
                    📋
                </div>
                <div>
                    <div class="text-[11px] theme-muted font-medium uppercase tracking-wider">Active AMC</div>
                    <div class="text-xl font-extrabold text-purple-600 font-mono">{{ $stats['active_amc'] }}</div>
                </div>
            </div>
            <div class="theme-card p-4 rounded-xl border shadow-xs flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 flex items-center justify-center font-bold text-sm">
                    ⚠️
                </div>
                <div>
                    <div class="text-[11px] theme-muted font-medium uppercase tracking-wider">Expired / None</div>
                    <div class="text-xl font-extrabold text-amber-600 font-mono">{{ $stats['expired'] }}</div>
                </div>
            </div>
        </div>

        @php
            $equipmentCoverageChartOptions = [
                'chart' => ['type' => 'donut', 'height' => 270],
                'series' => [(int) $stats['under_warranty'], (int) $stats['active_amc'], (int) $stats['expired']],
                'labels' => ['Under warranty', 'Active AMC', 'Expired / none'],
                'colors' => ['#10b981', '#8b5cf6', '#f59e0b'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'plotOptions' => ['pie' => ['donut' => ['size' => '68%']]],
            ];
        @endphp
        <x-card title="Equipment coverage status" subtitle="Current warranty and AMC coverage across registered customer equipment" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$equipmentCoverageChartOptions" label="Customer equipment counts by warranty and AMC status" />
        </x-card>

        {{-- Filters & Search --}}
        @php
            $equipmentFilterCount = count(array_filter(request()->only(['q', 'customer_id', 'amc_status']), fn ($value) => filled($value)));
        @endphp
        <div class="theme-card p-4 rounded-xl border shadow-xs" data-print-hide>
            <form method="GET" action="{{ route('services.equipment.index') }}" class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">🔍</span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search model, serial number, equipment code, customer..."
                           class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <select name="customer_id" onchange="this.form.submit()" class="text-xs py-1.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200">
                    <option value="">All Customers</option>
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                    @endforeach
                </select>

                <select name="amc_status" onchange="this.form.submit()" class="text-xs py-1.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200">
                    <option value="">All Coverage Statuses</option>
                    <option value="under_warranty" {{ request('amc_status') === 'under_warranty' ? 'selected' : '' }}>Under Warranty</option>
                    <option value="active_amc" {{ request('amc_status') === 'active_amc' ? 'selected' : '' }}>Active AMC</option>
                    <option value="expired" {{ request('amc_status') === 'expired' ? 'selected' : '' }}>Coverage Expired</option>
                    <option value="none" {{ request('amc_status') === 'none' ? 'selected' : '' }}>None (Chargeable)</option>
                </select>

                @if(request()->hasAny(['q', 'customer_id', 'amc_status']))
                    <a href="{{ route('services.equipment.index') }}" class="text-xs text-rose-500 hover:underline">
                        Reset ({{ $equipmentFilterCount }} active)
                    </a>
                @endif
            </form>
        </div>

        {{-- Equipment Asset Table --}}
        <div class="theme-card border rounded-2xl overflow-hidden shadow-xs">
            <div class="erp-table-scroll">
                <table id="equipment-table" class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-inherit uppercase font-mono text-[10.5px] text-slate-500">
                        <tr>
                            <th class="py-3 px-4">Equipment Code</th>
                            <th class="py-3 px-4">Model &amp; Specifications</th>
                            <th class="py-3 px-4">Customer</th>
                            <th class="py-3 px-4">Serial Number</th>
                            <th class="py-3 px-4">Plant Location</th>
                            <th class="py-3 px-4">Coverage &amp; AMC Status</th>
                            <th data-export-exclude class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse($equipments as $equipment)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">
                                    {{ $equipment->equipment_code }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $equipment->model_name }}</div>
                                    @if($equipment->technical_specs)
                                        <div class="text-[10.5px] text-slate-500 truncate max-w-xs">{{ $equipment->technical_specs }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800 dark:text-slate-200">
                                    {{ $equipment->customer?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-700 dark:text-slate-300">
                                    {{ $equipment->serial_number }}
                                </td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                    {{ $equipment->plant_location ?: '—' }}
                                </td>
                                <td class="py-3 px-4">
                                    @if($equipment->amc_status === 'under_warranty')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Warranty (Exp: {{ $equipment->warranty_expiry_date ? $equipment->warranty_expiry_date->format('d M Y') : 'Life' }})</span>
                                        </span>
                                    @elseif($equipment->amc_status === 'active_amc')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                            <span>AMC (Exp: {{ $equipment->amc_expiry_date ? $equipment->amc_expiry_date->format('d M Y') : 'Active' }})</span>
                                        </span>
                                    @elseif($equipment->amc_status === 'expired')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                            <span>Expired</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                            <span>None (Chargeable)</span>
                                        </span>
                                    @endif
                                </td>
                                <td data-export-exclude class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('services.tickets.create', ['customer_id' => $equipment->customer_id, 'customer_equipment_id' => $equipment->id]) }}"
                                           title="Log Machine Breakdown Job"
                                           class="px-2 py-1 rounded-lg text-[11px] font-medium bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition">
                                            + Job Card
                                        </a>
                                        <button type="button" @click="openEditModal({{ json_encode($equipment) }})"
                                                class="px-2 py-1 rounded-lg text-[11px] font-medium border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 transition">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('services.equipment.destroy', $equipment->id) }}" onsubmit="return confirm('Delete this customer equipment record?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-lg text-[11px] font-medium text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="text-3xl mb-2">⚙️</div>
                                    <p class="font-medium text-sm text-slate-600 dark:text-slate-400">No customer machinery equipment registered yet.</p>
                                    <p class="text-xs text-slate-400 mt-1">Register customer machines to enable one-click breakdown tickets with automated AMC tracking.</p>
                                    <button type="button" @click="openCreateModal()" class="mt-4 px-4 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-500 shadow-sm transition">
                                        + Register First Machine
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($equipments->hasPages())
                <div class="p-3.5 border-t border-inherit">
                    {{ $equipments->links() }}
                </div>
            @endif
        </div>

        {{-- Equipment Modal (Create / Edit) --}}
        <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
                <div x-show="isModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="closeModal()"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="isModalOpen" x-transition.scale.95
                     class="inline-block align-bottom theme-card rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl w-full border border-slate-200 dark:border-slate-800">
                    <form :action="formAction" method="POST">
                        @csrf
                        <template x-if="isEditing">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="p-5 border-b border-inherit flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                                <span x-text="isEditing ? 'Edit Customer Equipment [' + form.equipment_code + ']' : 'Register Customer Installed Equipment'"></span>
                            </h3>
                            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 font-bold">&times;</button>
                        </div>

                        <div class="p-5 space-y-4 max-h-[70vh] overflow-y-auto">
                            {{-- Customer Selection --}}
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Customer / Plant Partner <span class="text-rose-500">*</span></label>
                                <select name="customer_id" x-model="form.customer_id" required class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                                    <option value="">Select Partner Customer</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Equipment Code --}}
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Equipment Code</label>
                                    <input type="text" name="equipment_code" x-model="form.equipment_code" placeholder="Auto-generated (e.g. EQP-2026-0001)"
                                           class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500 font-mono">
                                </div>
                                {{-- Serial Number --}}
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Serial Number <span class="text-rose-500">*</span></label>
                                    <input type="text" name="serial_number" x-model="form.serial_number" required placeholder="e.g. SN-89472394"
                                           class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500 font-mono font-bold">
                                </div>
                            </div>

                            {{-- Model Name --}}
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Machine Model &amp; Make <span class="text-rose-500">*</span></label>
                                <input type="text" name="model_name" x-model="form.model_name" required placeholder="e.g. CNC Fiber Laser 3kW FiberMaster Deluxe"
                                       class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                            </div>

                            {{-- Plant Location --}}
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Plant Location / Shopfloor Address</label>
                                <input type="text" name="plant_location" x-model="form.plant_location" placeholder="e.g. Bay 4, Heavy Fabrication Yard, Pune Plant"
                                       class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                            </div>

                            {{-- Dates & AMC Status --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Installation Date</label>
                                    <input type="date" name="installation_date" x-model="form.installation_date"
                                           class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">AMC / Coverage Status <span class="text-rose-500">*</span></label>
                                    <select name="amc_status" x-model="form.amc_status" required class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                                        <option value="under_warranty">Under Warranty</option>
                                        <option value="active_amc">Active AMC Contract</option>
                                        <option value="expired">Expired</option>
                                        <option value="none">None (Standard Rates)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Warranty Expiry Date</label>
                                    <input type="date" name="warranty_expiry_date" x-model="form.warranty_expiry_date"
                                           class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">AMC Expiry Date</label>
                                    <input type="date" name="amc_expiry_date" x-model="form.amc_expiry_date"
                                           class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500">
                                </div>
                            </div>

                            {{-- Technical Specs --}}
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Technical Specifications / Notes</label>
                                <textarea name="technical_specs" x-model="form.technical_specs" rows="2" placeholder="e.g. 380V 3-phase, IP65 enclosure, hydraulic pressure rating 250 bar"
                                          class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500"></textarea>
                            </div>

                            <div>
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-blue-600 focus:ring-blue-500">
                                    <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">Asset is Active &amp; Commissioned in Field</span>
                                </label>
                            </div>
                        </div>

                        <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-inherit flex items-center justify-end gap-2.5">
                            <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-500 shadow-sm transition">
                                <span x-text="isEditing ? 'Save Changes' : 'Register Equipment'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function equipmentManager() {
            return {
                isModalOpen: false,
                isEditing: false,
                formAction: '{{ route('services.equipment.store') }}',
                form: {
                    id: null,
                    customer_id: '',
                    equipment_code: '',
                    model_name: '',
                    serial_number: '',
                    plant_location: '',
                    installation_date: '',
                    warranty_expiry_date: '',
                    amc_status: 'under_warranty',
                    amc_expiry_date: '',
                    technical_specs: '',
                    is_active: true,
                },
                openCreateModal() {
                    this.isEditing = false;
                    this.formAction = '{{ route('services.equipment.store') }}';
                    this.form = {
                        id: null,
                        customer_id: '',
                        equipment_code: '',
                        model_name: '',
                        serial_number: '',
                        plant_location: '',
                        installation_date: '',
                        warranty_expiry_date: '',
                        amc_status: 'under_warranty',
                        amc_expiry_date: '',
                        technical_specs: '',
                        is_active: true,
                    };
                    this.isModalOpen = true;
                },
                openEditModal(item) {
                    this.isEditing = true;
                    this.formAction = '/services/equipment/' + item.id;
                    this.form = {
                        id: item.id,
                        customer_id: item.customer_id,
                        equipment_code: item.equipment_code,
                        model_name: item.model_name,
                        serial_number: item.serial_number,
                        plant_location: item.plant_location || '',
                        installation_date: item.installation_date ? item.installation_date.substring(0, 10) : '',
                        warranty_expiry_date: item.warranty_expiry_date ? item.warranty_expiry_date.substring(0, 10) : '',
                        amc_status: item.amc_status,
                        amc_expiry_date: item.amc_expiry_date ? item.amc_expiry_date.substring(0, 10) : '',
                        technical_specs: item.technical_specs || '',
                        is_active: Boolean(item.is_active),
                    };
                    this.isModalOpen = true;
                },
                closeModal() {
                    this.isModalOpen = false;
                }
            };
        }
    </script>
</x-layouts.app>
