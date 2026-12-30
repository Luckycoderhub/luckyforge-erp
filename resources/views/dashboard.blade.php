<x-layouts.app title="Operations & Executive Telemetry">
    <div class="space-y-6">
        {{-- High-Level Overview Header --}}
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 text-white shadow-xs">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div class="min-w-0">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded border border-indigo-400 bg-indigo-600 px-2 py-0.5 text-xs font-medium text-white">Modular Monolith Core</span>
                        <span class="inline-flex items-center rounded border border-emerald-400 bg-emerald-600 px-2 py-0.5 text-xs font-medium text-white">All 4 Domains Active</span>
                        <span class="inline-flex items-center rounded border border-sky-400 bg-sky-600 px-2 py-0.5 text-xs font-medium text-white">Ledger Connected</span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-white">Manufacturing & Trading Operations Hub</h2>
                    <p class="mt-1 max-w-2xl break-words text-xs text-slate-300">
                        Real-time operational metrics across Project Management, Engineering BOMs, Shop Floor Execution, Procurement, and Sales Order Fulfillment.
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="text-xs font-mono bg-slate-800 border border-slate-700 text-slate-300 px-3 py-1.5 rounded">
                        Database Engine: {{ strtoupper(config('database.default')) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- 4 Core Modules Live KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            {{-- Module 1: Projects --}}
            <x-card title="Project Management" subtitle="Client deliverables & tasks" class="erp-bento-card rounded-2xl">
                <x-slot:headerAction>
                    <x-animated-icon name="activity" size="18" interaction="hover" class="text-indigo-500" />
                </x-slot:headerAction>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Active Projects</span>
                        <span class="text-lg font-bold text-slate-900 font-mono">{{ $telemetry['projects']['active_count'] }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-xs text-slate-500">Avg Completion</span>
                        <span class="text-xs font-semibold text-indigo-600 font-mono">{{ $telemetry['projects']['avg_progress'] }}%</span>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-[11px] text-slate-400 font-mono">
                        <span>Allocated Budget</span>
                        <span>{{ $currencySymbol }}{{ number_format($telemetry['projects']['total_budget'], 2) }}</span>
                    </div>
                </div>
            </x-card>

            {{-- Module 2: Manufacturing --}}
            <x-card title="Manufacturing" subtitle="BOMs, Shop Floor & QC" class="erp-bento-card rounded-2xl">
                <x-slot:headerAction>
                    <x-animated-icon name="package" size="18" interaction="hover" class="text-indigo-500" />
                </x-slot:headerAction>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Approved BOMs</span>
                        <span class="text-lg font-bold text-slate-900 font-mono">{{ $telemetry['manufacturing']['active_boms'] }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-xs text-slate-500">Active Work Orders</span>
                        <x-badge type="{{ $telemetry['manufacturing']['active_mos'] > 0 ? 'warning' : 'neutral' }}">
                            {{ $telemetry['manufacturing']['active_mos'] }} in progress
                        </x-badge>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-[11px] text-slate-400 font-mono">
                        <span>Completed Orders</span>
                        <span>{{ $telemetry['manufacturing']['completed_mos'] }} batches</span>
                    </div>
                </div>
            </x-card>

            {{-- Module 3: Purchasing --}}
            <x-card title="Purchasing" subtitle="Requisitions & Vendor Receipts" class="erp-bento-card rounded-2xl">
                <x-slot:headerAction>
                    <x-animated-icon name="truck" size="18" interaction="hover" class="text-indigo-500" />
                </x-slot:headerAction>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Open Purchase Orders</span>
                        <span class="text-lg font-bold text-slate-900 font-mono">{{ $telemetry['purchasing']['open_pos'] }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-xs text-slate-500">MRP Shortage Requisitions</span>
                        <x-badge type="{{ $telemetry['purchasing']['pending_requests'] > 0 ? 'danger' : 'neutral' }}">
                            {{ $telemetry['purchasing']['pending_requests'] }} pending
                        </x-badge>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-[11px] text-slate-400 font-mono">
                        <span>Goods Receipts Logged</span>
                        <span>{{ $telemetry['purchasing']['grn_count'] }} GRNs</span>
                    </div>
                </div>
            </x-card>

            {{-- Module 4: Sales --}}
            <x-card title="Sales & Fulfillment" subtitle="Orders, Dispatches & Receivables" class="erp-bento-card rounded-2xl">
                <x-slot:headerAction>
                    <x-animated-icon name="trending-up" size="18" interaction="hover" class="text-indigo-500" />
                </x-slot:headerAction>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Orders to Fulfill</span>
                        <span class="text-lg font-bold text-slate-900 font-mono">{{ $telemetry['sales']['unfulfilled_orders'] }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-xs text-slate-500">Gross Sales Value</span>
                        <span class="text-xs font-semibold text-emerald-600 font-mono">{{ $currencySymbol }}{{ number_format($telemetry['sales']['total_sales'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-[11px] text-slate-400 font-mono">
                        <span>Open Receivables</span>
                        <span class="text-amber-600 font-semibold">{{ $currencySymbol }}{{ number_format($telemetry['sales']['receivables'], 2) }}</span>
                    </div>
                </div>
            </x-card>
        </div>
        @php
            $operationsChartOptions = [
                'chart' => ['type' => 'bar', 'height' => 270],
                'series' => [[
                    'name' => 'Open items',
                    'data' => [
                        (int) $telemetry['projects']['active_count'],
                        (int) $telemetry['manufacturing']['active_mos'],
                        (int) $telemetry['purchasing']['open_pos'],
                        (int) $telemetry['purchasing']['pending_requests'],
                        (int) $telemetry['sales']['unfulfilled_orders'],
                    ],
                ]],
                'xaxis' => ['categories' => ['Projects', 'Work orders', 'Purchase orders', 'Shortages', 'Sales orders']],
                'plotOptions' => ['bar' => ['borderRadius' => 5, 'columnWidth' => '48%']],
                'colors' => ['#818cf8'],
                'dataLabels' => ['enabled' => false],
                'yaxis' => ['min' => 0, 'forceNiceScale' => true],
                'grid' => ['strokeDashArray' => 4],
            ];
        @endphp
        <x-card title="Operational workload" subtitle="Current open counts from the live project, production, purchasing, and sales registers" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$operationsChartOptions" label="Current ERP operational workload by module" />
        </x-card>
@if (!empty($lowStockAlerts))
    <div class="mb-4 theme-card p-3 rounded border border-rose-500/40 bg-rose-500/5">
        <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
                <x-animated-icon name="alert-circle" size="16" interaction="loop" class="text-rose-500" />
                <span class="text-xs font-bold text-rose-400 uppercase tracking-wider">Inventory Reorder Warning ({{ count($lowStockAlerts) }} Items Below Safety Stock)</span>
            </div>
            <a href="{{ route('inventory.reorder-rules.index') }}" class="text-xs text-indigo-400 hover:underline font-medium">Manage Min-Max Rules &rarr;</a>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($lowStockAlerts as $alert)
                <span class="px-2 py-1 rounded bg-black/20 border border-inherit font-mono text-[11px]">
                    <strong class="text-rose-400">{{ $alert['product']->sku }}</strong> in {{ $alert['warehouse']->code }}: 
                    Avail: <span class="text-slate-200">{{ number_format($alert['available'], 1) }}</span> / Min: <span class="text-amber-400">{{ number_format($alert['reorder_point'], 1) }}</span>
                </span>
            @endforeach
        </div>
    </div>
@endif
        {{-- Live Audit Ledger Table --}}
        <x-card title="Recent Stock Movement Ledger" subtitle="Latest immutable transactions posted across all warehouses">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4">Timestamp</th>
                            <th class="py-3 px-4">Warehouse</th>
                            <th class="py-3 px-4">Item SKU / Name</th>
                            <th class="py-3 px-4">Type</th>
                            <th class="py-3 px-4">Flow</th>
                            <th class="py-3 px-4 text-right">Quantity</th>
                            <th class="py-3 px-4">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentMovements as $movement)
                            <tr class="hover:bg-slate-50/75 transition-colors">
                                <td class="py-3 px-4 text-slate-500 font-mono text-[11px] whitespace-nowrap">
                                    {{ $movement->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800">
                                    {{ $movement->warehouse->code }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-900">{{ $movement->product->sku }}</span>
                                    <span class="text-slate-500 block text-[11px] truncate max-w-xs">{{ $movement->product->name }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge type="neutral">{{ $movement->type->label() }}</x-badge>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($movement->direction === 'in')
                                        <span class="inline-flex items-center text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded font-mono font-bold text-[10px] border border-emerald-200">
                                            + IN
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-rose-700 bg-rose-50 px-2 py-0.5 rounded font-mono font-bold text-[10px] border border-rose-200">
                                            - OUT
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-semibold text-slate-900 whitespace-nowrap">
                                    {{ number_format((float) $movement->quantity, 2) }} {{ $movement->product->unitOfMeasure->symbol }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 max-w-xs truncate text-[11px]">
                                    {{ $movement->notes ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    No stock movements posted to the ledger yet. Run transactions or seeders to view live records.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>