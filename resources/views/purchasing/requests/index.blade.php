<x-layouts.app title="Material Requisitions" :breadcrumbs="['Purchasing' => '#', 'Shortage Inbox' => '']">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">MRP Material Requirements Inbox</h2>
                <p class="text-[11px] theme-muted">Auto-generated component shortages from factory production plans</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table class="theme-card border px-3 py-1.5 rounded text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5">Print / PDF</button>
                <button type="button" data-export-table="material-requests-table" data-export-filename="material_shortage_requests.csv" class="theme-card border px-3 py-1.5 rounded text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5">Export CSV</button>
                <x-filter-button target="requests-filter-panel" :active="request()->hasAny(['search', 'status'])" :count="count(array_filter([request('search'), request('status')]))" />
            </div>
        </div>

        {{-- Search & Filter Bar --}}
        <div id="requests-filter-panel" data-print-hide class="{{ request()->hasAny(['search', 'status']) ? '' : 'hidden' }} theme-card p-3 rounded-md border">
            <form method="GET" action="{{ route('purchasing.requests.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Shortages</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by request #, plan #, product SKU or name..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Pending PO (Submitted)</option>
                        <option value="po_created" {{ request('status') === 'po_created' ? 'selected' : '' }}>PO Created</option>
                        <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Fulfilled (Received)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('purchasing.requests.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <x-card>
            <div class="erp-table-scroll">
                <table id="material-requests-table" class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Request #</th>
                            <th class="py-2.5 px-3">Originated From Plan</th>
                            <th class="py-2.5 px-3">Required By</th>
                            <th class="py-2.5 px-3 text-center">Items Needed</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th data-export-exclude class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($requests as $req)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('purchasing.requests.show', $req->id) }}" class="hover:underline">
                                        {{ $req->request_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3">
                                    @if ($req->productionPlan)
                                        <span class="font-medium font-mono text-indigo-400">{{ $req->productionPlan->plan_number }}</span>
                                        <span class="theme-muted block text-[11px]">{{ $req->productionPlan->product->name }}</span>
                                    @else
                                        <span class="theme-muted">Manual Requisition</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 font-mono text-slate-400">
                                    {{ $req->required_by_date ? $req->required_by_date->format('Y-m-d') : 'Immediate' }}
                                </td>
                                <td class="py-2 px-3 text-center font-mono">
                                    <span class="theme-card px-2 py-0.5 rounded text-[10px] border">
                                        {{ $req->items->count() }} line items
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @if ($req->status->value === 'submitted')
                                        <x-badge type="warning">Pending PO</x-badge>
                                    @elseif ($req->status->value === 'received')
                                        <x-badge type="success">Fulfilled</x-badge>
                                    @else
                                        <x-badge type="neutral">{{ $req->status->label() }}</x-badge>
                                    @endif
                                </td>
                                <td data-export-exclude class="py-2 px-3 text-right">
                                    <a href="{{ route('purchasing.requests.show', $req->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        Inspect Shortages &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center theme-muted">
                                    No material shortage requests pending. Production plans are fully supplied.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
                <div class="mt-3">
                    {{ $requests->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>