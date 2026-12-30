<x-layouts.app :title="'Security Guard Desk — Logistics Gate Pass'" :breadcrumbs="['Logistics' => '#', 'Gate Pass Desk' => '']">
    <div class="space-y-5" x-data="{ activeTab: 'pending' }">
        {{-- Desk Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="w-3 h-3 rounded-full bg-cyan-500 animate-pulse"></span>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Security Guard Desk &amp; Vehicle Exit Clearance
                    </h1>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-cyan-500/10 text-cyan-500 border border-cyan-500/20">
                        Perimeter Control
                    </span>
                </div>
                <p class="text-xs theme-muted mt-1">
                    Search outbound vehicles by license plate, verify driver credentials and container seals, and certify outward physical gate exit.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('sales.deliveries.index') }}" class="group border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1.5">
                    <x-animated-icon name="truck" size="14" interaction="hover-replay" class="text-slate-500 dark:text-slate-400" />
                    <span>All Deliveries</span>
                </a>
                <a href="{{ route('logistics.gate-pass.index') }}" class="group bg-cyan-600 hover:bg-cyan-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5">
                    <x-animated-icon name="refresh" size="14" interaction="click-replay" class="text-white" />
                    <span>Refresh Desk</span>
                </a>
            </div>
        </div>

        {{-- Bento KPI Counter Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="group theme-card border p-3.5 rounded-xl flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-500 shrink-0">
                    <x-animated-icon name="truck" size="20" interaction="hover" class="text-amber-500" />
                </div>
                <div>
                    <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Awaiting Gate Clearance</div>
                    <div class="text-xl font-black text-amber-600 dark:text-amber-400 mt-0.5">
                        {{ $pending->total() }}
                    </div>
                </div>
            </div>

            <div class="group theme-card border p-3.5 rounded-xl flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-500 shrink-0">
                    <x-animated-icon name="shield" size="20" interaction="hover" class="text-emerald-500" />
                </div>
                <div>
                    <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Cleared Outward Deliveries</div>
                    <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">
                        {{ $cleared->total() }}
                    </div>
                </div>
            </div>

            <div class="group theme-card border p-3.5 rounded-xl flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-cyan-500 shrink-0">
                    <x-animated-icon name="activity" size="20" interaction="hover" class="text-cyan-500" />
                </div>
                <div>
                    <div class="text-[10px] theme-muted font-bold uppercase tracking-wider">Active Search Scope</div>
                    <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 mt-0.5 truncate max-w-[200px]">
                        @if ($search)
                            <span class="text-cyan-600 dark:text-cyan-400 font-mono">&ldquo;{{ $search }}&rdquo;</span>
                        @else
                            All Outward Vehicles
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Search Bar & Filter Form --}}
        <x-card>
            <form method="GET" action="{{ route('logistics.gate-pass.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Search by license plate (e.g. MH-12-AB-9988), delivery #, driver, e-way bill, customer..."
                           class="theme-input rounded-lg pl-9 pr-4 py-2 text-xs w-full font-mono placeholder:font-sans focus:ring-1 focus:ring-cyan-500">
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="submit" class="group bg-cyan-600 hover:bg-cyan-700 text-white font-semibold px-4 py-2 rounded-lg text-xs shadow-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5 w-full sm:w-auto">
                        <x-animated-icon name="activity" size="14" interaction="click-replay" class="text-white" />
                        <span>Search Vehicles</span>
                    </button>
                    @if ($search)
                        <a href="{{ route('logistics.gate-pass.index') }}" class="border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 px-3 py-2 rounded-lg text-xs font-semibold shadow-2xs transition-colors flex items-center justify-center">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        {{-- Tab Switcher --}}
        <div class="flex items-center gap-2 border-b border-inherit">
            <button type="button"
                    @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'border-amber-500 text-amber-500 font-bold bg-amber-500/10' : 'border-transparent theme-muted hover:text-slate-200'"
                    class="group px-4 py-2.5 text-xs border-b-2 rounded-t-lg transition-colors flex items-center gap-2 cursor-pointer">
                <x-animated-icon name="truck" size="14" interaction="hover" class="text-amber-500" />
                <span>Awaiting Factory Exit</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400">
                    {{ $pending->total() }}
                </span>
            </button>

            <button type="button"
                    @click="activeTab = 'cleared'"
                    :class="activeTab === 'cleared' ? 'border-emerald-500 text-emerald-500 font-bold bg-emerald-500/10' : 'border-transparent theme-muted hover:text-slate-200'"
                    class="group px-4 py-2.5 text-xs border-b-2 rounded-t-lg transition-colors flex items-center gap-2 cursor-pointer">
                <x-animated-icon name="shield" size="14" interaction="hover" class="text-emerald-500" />
                <span>Gate Clearance Log</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400">
                    {{ $cleared->total() }}
                </span>
            </button>
        </div>

        {{-- TAB 1: PENDING CLEARANCE QUEUE --}}
        <div x-show="activeTab === 'pending'" class="space-y-4">
            <div class="theme-card border rounded-xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-inherit text-[10px] uppercase font-bold tracking-wider theme-muted bg-slate-500/5">
                            <tr>
                                <th class="py-3 px-4">Vehicle Reg / Plate</th>
                                <th class="py-3 px-4">Delivery Note</th>
                                <th class="py-3 px-4">Customer / Destination</th>
                                <th class="py-3 px-4">Driver &amp; Contact</th>
                                <th class="py-3 px-4">E-Way Bill #</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @forelse ($pending as $delivery)
                                <tr class="hover:bg-slate-500/5 transition-colors">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if ($delivery->vehicle_number)
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-black/10 dark:bg-black/30 border border-slate-700/50 font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">
                                                <x-animated-icon name="truck" size="13" class="text-slate-400" />
                                                <span>{{ $delivery->vehicle_number }}</span>
                                            </div>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] bg-rose-500/10 text-rose-400 border border-rose-500/20 font-mono">
                                                No Plate Recorded
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-bold text-indigo-400 hover:underline">
                                            <a href="{{ route('sales.deliveries.show', $delivery->id) }}">
                                                {{ $delivery->delivery_number }}
                                            </a>
                                        </div>
                                        <div class="text-[10px] theme-muted">
                                            Dispatch: {{ \Carbon\Carbon::parse($delivery->delivery_date)->format('d M Y') }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $delivery->salesOrder?->customer?->name ?? 'Direct Dispatch' }}
                                        </div>
                                        <div class="text-[10.5px] theme-muted truncate max-w-[200px]">
                                            {{ $delivery->shipping_carrier ?? 'Standard Transport' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-800 dark:text-slate-200">
                                            {{ $delivery->driver_name ?: '—' }}
                                        </div>
                                        @if ($delivery->driver_phone)
                                            <div class="text-[10px] font-mono theme-muted">
                                                {{ $delivery->driver_phone }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if ($delivery->eway_bill_no)
                                            <span class="font-mono text-[11px] text-emerald-400 font-semibold">
                                                {{ $delivery->eway_bill_no }}
                                            </span>
                                        @else
                                            <span class="theme-muted italic text-[11px]">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @can('deliveries.gate_pass.verify')
                                                <button type="button"
                                                        onclick="openClearanceModal({{ json_encode([
                                                            'id' => $delivery->id,
                                                            'delivery_number' => $delivery->delivery_number,
                                                            'driver_name' => $delivery->driver_name,
                                                            'driver_phone' => $delivery->driver_phone,
                                                            'vehicle_number' => $delivery->vehicle_number,
                                                            'container_seal_number' => $delivery->container_seal_number,
                                                            'gate_security_notes' => $delivery->gate_security_notes,
                                                        ]) }})"
                                                        class="group bg-amber-600 hover:bg-amber-700 text-white font-semibold px-2.5 py-1.5 rounded text-xs shadow-xs transition-colors flex items-center gap-1 cursor-pointer">
                                                    <x-animated-icon name="shield" size="13" interaction="hover-replay" class="text-white" />
                                                    <span>Verify &amp; Clear</span>
                                                </button>
                                            @endcan
                                            <a href="{{ route('sales.deliveries.show', $delivery->id) }}" class="group border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 px-2.5 py-1.5 rounded text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1">
                                                <x-animated-icon name="activity" size="12" interaction="hover" class="text-slate-400" />
                                                <span>View</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center theme-muted">
                                        <div class="mb-2">
                                            <x-animated-icon name="truck" size="28" interaction="hover" class="text-slate-500 inline-block" />
                                        </div>
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">No Vehicles Awaiting Gate Clearance</div>
                                        <div class="text-[11px] mt-0.5">All outbound trucks have exited or no dispatches match the search criteria.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pending->hasPages())
                    <div class="p-3 border-t border-inherit">
                        {{ $pending->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- TAB 2: CLEARED VEHICLE LOG --}}
        <div x-show="activeTab === 'cleared'" x-cloak class="space-y-4">
            <div class="theme-card border rounded-xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-inherit text-[10px] uppercase font-bold tracking-wider theme-muted bg-slate-500/5">
                            <tr>
                                <th class="py-3 px-4">Gate Pass #</th>
                                <th class="py-3 px-4">Vehicle Plate</th>
                                <th class="py-3 px-4">Exited Timestamp</th>
                                <th class="py-3 px-4">Security Guard</th>
                                <th class="py-3 px-4">Driver &amp; Seal</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @forelse ($cleared as $delivery)
                                <tr class="hover:bg-slate-500/5 transition-colors">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-mono font-bold text-xs">
                                            <x-animated-icon name="check-circle" size="12" class="text-emerald-500" />
                                            <span>{{ $delivery->gate_pass_number }}</span>
                                        </span>
                                        <div class="text-[10px] theme-muted mt-0.5">
                                            Ref: {{ $delivery->delivery_number }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">
                                            {{ $delivery->vehicle_number ?? '—' }}
                                        </div>
                                        <div class="text-[10.5px] theme-muted truncate max-w-[160px]">
                                            {{ $delivery->salesOrder?->customer?->name ?? 'Customer' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $delivery->gate_exited_at?->format('d M Y, H:i') }}
                                        </div>
                                        <div class="text-[10px] theme-muted">
                                            {{ $delivery->gate_exited_at?->diffForHumans() }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span>{{ $delivery->gateGuard?->name ?? 'Authorized Guard' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="text-slate-800 dark:text-slate-200">
                                            {{ $delivery->driver_name ?? '—' }}
                                            @if ($delivery->driver_phone)
                                                <span class="text-[10px] font-mono theme-muted">({{ $delivery->driver_phone }})</span>
                                            @endif
                                        </div>
                                        @if ($delivery->container_seal_number)
                                            <div class="text-[10px] font-mono text-cyan-400">
                                                Seal: {{ $delivery->container_seal_number }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('documents.delivery.gate-pass.pdf', $delivery->id) }}"
                                               target="_blank"
                                               class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1.5 rounded text-xs shadow-xs transition-colors flex items-center gap-1.5">
                                                <x-animated-icon name="download" size="13" interaction="click-replay" class="text-white" />
                                                <span>Print Pass</span>
                                            </a>
                                            <a href="{{ route('sales.deliveries.show', $delivery->id) }}" class="group border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 px-2.5 py-1.5 rounded text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1">
                                                <x-animated-icon name="activity" size="12" interaction="hover" class="text-slate-400" />
                                                <span>View</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center theme-muted">
                                        <div class="mb-2">
                                            <x-animated-icon name="shield" size="28" interaction="hover" class="text-slate-500 inline-block" />
                                        </div>
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">No Gate Clearance Records Yet</div>
                                        <div class="text-[11px] mt-0.5">Cleared vehicle passes will appear in this audit log.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($cleared->hasPages())
                    <div class="p-3 border-t border-inherit">
                        {{ $cleared->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Desk Clearance Modal --}}
    <div id="desk-gate-pass-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-lg p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-cyan-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                        Authorize Vehicle Factory Exit &amp; Issue Pass
                    </h3>
                </div>
                <button type="button" onclick="closeClearanceModal()" class="theme-muted hover:text-slate-200 text-sm font-bold cursor-pointer">&times;</button>
            </div>

            <div class="text-xs theme-muted" id="modal-delivery-heading">
                Verifying outward carrier clearance for dispatch.
            </div>

            <form id="desk-gate-pass-form" method="POST" action="" class="space-y-3">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Driver Full Name *</label>
                        <input type="text" id="modal-driver-name" name="driver_name" required placeholder="e.g. Ramesh Kumar" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Driver Mobile Phone</label>
                        <input type="text" id="modal-driver-phone" name="driver_phone" placeholder="e.g. +91 98765 43210" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Vehicle Reg Plate</label>
                        <input type="text" id="modal-vehicle-number" name="vehicle_number" placeholder="e.g. MH-12-AB-9988" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Container / Cargo Seal #</label>
                        <input type="text" id="modal-seal-number" name="container_seal_number" placeholder="e.g. SEAL-89214" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Security &amp; Inspection Notes</label>
                    <textarea id="modal-notes" name="gate_security_notes" rows="2" placeholder="Vehicle condition, physical cargo manifest match, driver ID verified..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="closeClearanceModal()" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="group bg-cyan-600 hover:bg-cyan-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                        <x-animated-icon name="check-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Authorize Exit &amp; Issue Gate Pass</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openClearanceModal(data) {
            const form = document.getElementById('desk-gate-pass-form');
            form.action = `/sales/deliveries/${data.id}/gate-pass`;

            document.getElementById('modal-delivery-heading').innerText = `Verifying outward vehicle clearance for ${data.delivery_number}.`;
            document.getElementById('modal-driver-name').value = data.driver_name || '';
            document.getElementById('modal-driver-phone').value = data.driver_phone || '';
            document.getElementById('modal-vehicle-number').value = data.vehicle_number || '';
            document.getElementById('modal-seal-number').value = data.container_seal_number || '';
            document.getElementById('modal-notes').value = data.gate_security_notes || '';

            document.getElementById('desk-gate-pass-modal').classList.remove('hidden');
        }

        function closeClearanceModal() {
            document.getElementById('desk-gate-pass-modal').classList.add('hidden');
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeClearanceModal();
            }
        });
    </script>
</x-layouts.app>
