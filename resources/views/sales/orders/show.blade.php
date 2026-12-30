<x-layouts.app title="SO: {{ $order->so_number }}" :breadcrumbs="['Sales' => '#', 'Orders' => route('sales.orders.index'), $order->so_number => '']">
    <div class="space-y-4 max-w-7xl mx-auto">
        {{-- Header Status Card --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $order->so_number }}</span>
                        <x-badge type="{{ $order->status->value === 'delivered' ? 'success' : ($order->status->value === 'confirmed' ? 'brand' : ($order->status->value === 'partially_delivered' ? 'warning' : 'neutral')) }}">
                            {{ $order->status->label() }}
                        </x-badge>
                    </div>
                    <p class="text-sm font-semibold">Client: {{ $order->customer->name }} ({{ $order->customer->partner_number }})</p>
                    <p class="theme-muted text-[11px] font-mono">Order Date: {{ $order->order_date->format('Y-m-d') }} | Value: {{ $currencySymbol }}{{ number_format((float)$order->total_amount, 2) }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- 1. Update the Allocate Form to trigger an event on change --}}
@if ($order->status->value === 'draft')
    <form method="POST" action="{{ route('sales.orders.confirm', $order->id) }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <select id="warehouse-selector" name="warehouse_id" required class="theme-input rounded px-2 py-1.5 text-xs font-medium searchable-select" data-searchable="true" onchange="updateStockAvailability(this.value)">
            @foreach ($warehouses as $wh)
                <option value="{{ $wh->id }}">Allocate from {{ $wh->code }} ({{ $wh->name }})</option>
            @endforeach
        </select>
        @can('sales.order.confirm')
        <button type="submit" class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5 cursor-pointer">
            <x-animated-icon name="check-circle" size="14" interaction="hover-replay" class="text-white" />
            <span>Confirm & Allocate Stock</span>
        </button>
        @endcan
    </form>
@endif

                    @if ($order->status->canDeliver())
                        @can('deliveries.create')
                        <a href="{{ route('sales.orders.deliveries.create', $order->id) }}" class="group bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                            <x-animated-icon name="truck" size="14" interaction="hover-replay" class="text-white" />
                            <span>Dispatch Delivery Note &rarr;</span>
                        </a>
                        @endcan
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Order Lines & Stock Allocation Progress --}}
        <x-card title="Order Lines & Inventory Allocation" subtitle="Compares ordered quantities against reserved on-hand stock and physical deliveries">
            @if ($order->items->isEmpty())
                <div class="p-6 text-center border-2 border-dashed border-amber-500/40 rounded-xl bg-amber-500/5 my-4">
                    <div class="mb-2">
                        <x-animated-icon name="package" size="28" interaction="hover" class="text-amber-500 inline-block" />
                    </div>
                    <h4 class="font-bold text-sm text-slate-100 mt-2">No Products Added to this Order Yet</h4>
                    <p class="text-xs theme-muted mt-1 max-w-md mx-auto">
                        This order was converted from a CRM lead without specific line items. Add catalogue products and tax slabs to proceed with stock allocation, delivery notes, and tax invoices.
                    </p>
                    @can('sales.order.edit')
                    <div class="mt-4 flex items-center justify-center gap-3">
                        <button type="button" onclick="openOrderItemsModal()" 
                                class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-2 rounded-lg text-xs shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                            <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                            <span>Add Products to Order</span>
                        </button>
                    </div>
                    @endcan
                </div>
            @else
                @if ($order->status->value === 'draft')
                    @can('sales.order.edit')
                    <div class="flex justify-end mb-3">
                        <button type="button" onclick="openOrderItemsModal()" 
                                class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1.5 rounded-lg text-xs shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                            <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                            <span>Add / Edit Products</span>
                        </button>
                    </div>
                    @endcan
                @endif
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2.5 px-3 whitespace-nowrap">Product SKU</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Description</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Warranty Policy</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Ordered</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Available in WH</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Reserved (Stock)</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Delivered</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Outstanding</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Unit Price</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Tax Slab</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Tax</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @foreach ($order->items as $item)
                                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2.5 px-3 font-mono font-semibold text-indigo-400 whitespace-nowrap">{{ $item->product->sku }}</td>
                                    <td class="py-2.5 px-3 min-w-[160px]">{{ $item->product->name }}</td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        @if ($item->warrantyPlan)
                                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-semibold px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 whitespace-nowrap">
                                                <svg class="w-2.5 h-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                                {{ $item->warrantyPlan->name }} ({{ $item->warrantyPlan->duration_months }}m)
                                            </span>
                                        @else
                                            <span class="theme-muted text-[11px]">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">{{ number_format((float)$item->ordered_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                                    
                                    {{-- Dynamic Stock Badge --}}
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span id="avail-stock-{{ $item->product_id }}" class="font-mono text-[11px] font-bold px-2 py-0.5 rounded border inline-block text-slate-500 dark:text-slate-400 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/50 whitespace-nowrap">
                                            --
                                        </span>
                                    </td>

                                    <td class="py-2.5 px-3 text-right font-mono text-indigo-400 font-semibold whitespace-nowrap">{{ number_format((float)$item->reserved_quantity, 2) }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-400 font-bold whitespace-nowrap">{{ number_format((float)$item->delivered_quantity, 2) }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-amber-400 font-bold whitespace-nowrap">{{ number_format((float)$item->outstanding_quantity, 2) }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">{{ $currencySymbol }}{{ number_format((float)$item->unit_price, 2) }}</td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        @if ($item->taxRate)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                {{ $item->taxRate->code }} ({{ number_format((float)$item->tax_percent, 0) }}%)
                                            </span>
                                        @elseif ($item->tax_percent > 0)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-500/10 text-slate-400 border border-slate-500/20">
                                                GST {{ number_format((float)$item->tax_percent, 0) }}%
                                            </span>
                                        @else
                                            <span class="theme-muted text-[11px]">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-400 whitespace-nowrap">
                                        {{ $currencySymbol }}{{ number_format((float)$item->tax_amount, 2) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap text-slate-100">
                                        {{ $currencySymbol }}{{ number_format((float)($item->line_total > 0 ? $item->line_total : $item->total_price), 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        @if ($order->services->isNotEmpty())
            {{-- Direct Commercial Services & Add-Ons --}}
            <x-card title="Commercial Services & Direct Add-Ons" subtitle="Order-level charges and commercial service agreements applied to this order">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2.5 px-3">Service / Commercial Add-On</th>
                                <th class="py-2.5 px-3">Scope / Specification Notes</th>
                                <th class="py-2.5 px-3 text-right">Fee / Charge</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @foreach ($order->services as $srv)
                                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2 px-3 font-semibold text-slate-200 flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                                        {{ $srv->service_name }}
                                    </td>
                                    <td class="py-2 px-3 theme-muted">{{ $srv->notes ?? 'Standard commercial add-on' }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-semibold text-emerald-400">{{ $currencySymbol }}{{ number_format((float)$srv->charge_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Delivery Dispatches History --}}
            <x-card title="Dispatched Delivery Notes" subtitle="Stock movement deductions linked to this sales agreement">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2 px-2">Delivery #</th>
                                <th class="py-2 px-2">Warehouse</th>
                                <th class="py-2 px-2">Date</th>
                                <th class="py-2 px-2 text-right">Units</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @forelse ($order->deliveryNotes as $dn)
                                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2 px-2 font-mono text-indigo-400 font-semibold">
                                        <a href="{{ route('sales.deliveries.show', $dn->id) }}" class="hover:underline">
                                            {{ $dn->delivery_number }}
                                        </a>
                                    </td>
                                    <td class="py-2 px-2 font-mono text-[11px]">{{ $dn->warehouse->code }}</td>
                                    <td class="py-2 px-2 font-mono text-slate-400 text-[11px]">{{ $dn->delivery_date->format('Y-m-d') }}</td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-emerald-400">
                                        {{ number_format((float)$dn->items->sum('quantity'), 1) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center theme-muted text-[11px]">
                                        No delivery notes dispatched yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Commercial Invoicing & Receivables --}}
            <x-card title="Invoices & Settlements" subtitle="Commercial billing and payment records">
                @if ($order->invoices->isEmpty())
                    @can('invoices.create')
                    <form method="POST" action="{{ route('sales.orders.invoices.create', $order->id) }}" class="space-y-2 p-3 theme-card rounded border">
                        @csrf
                        <span class="text-xs font-semibold block">Generate Commercial Invoice</span>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="invoice_number" value="INV-{{ date('Ymd') }}-{{ rand(100, 999) }}" required class="theme-input rounded px-2 py-1 text-xs font-mono">
                            <input type="date" name="invoice_date" value="{{ date('Y-m-d') }}" required class="theme-input rounded px-2 py-1 text-xs">
                        </div>
                        <button type="submit" class="group w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 rounded text-xs shadow-xs mt-1 flex items-center justify-center gap-1.5 cursor-pointer">
                            <x-animated-icon name="check-circle" size="13" interaction="hover-replay" class="text-white" />
                            <span>Issue Invoice ({{ $currencySymbol }}{{ number_format((float)$order->total_amount, 2) }})</span>
                        </button>
                    </form>
                    @else
                    <div class="p-3 text-center theme-muted text-xs">
                        No invoice generated yet.
                    </div>
                    @endcan
                @else
                    <div class="space-y-2">
                        @foreach ($order->invoices as $inv)
                            <div class="flex items-center justify-between p-2.5 rounded theme-card border">
                                <div>
                                    <a href="{{ route('sales.invoices.show', $inv->id) }}" class="font-mono font-bold text-indigo-400 hover:underline">
                                        {{ $inv->invoice_number }}
                                    </a>
                                    <span class="theme-muted block text-[11px]">Due: {{ $currencySymbol }}{{ number_format((float)$inv->balance_due, 2) }}</span>
                                </div>
                                <div class="text-right">
                                    <x-badge type="{{ $inv->status->value === 'paid' ? 'success' : 'warning' }}">
                                        {{ $inv->status->label() }}
                                    </x-badge>
                                    <a href="{{ route('sales.invoices.show', $inv->id) }}" class="text-[11px] text-indigo-400 block hover:underline mt-1">
                                        View Invoice &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Activity & Audit Trail --}}
        <x-activity-timeline :logs="$order->auditLogs" />
    </div>

    {{-- Modal Add Products to Order --}}
    <div id="modal-add-order-items" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 lg:p-6 hidden transition-all duration-200 overflow-y-auto" role="dialog" aria-modal="true" onclick="if(event.target === this) closeOrderItemsModal()">
        <div class="relative w-full max-w-4xl theme-modal bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl my-auto flex flex-col max-h-[92vh] sm:max-h-[88vh] overflow-hidden" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 shrink-0">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg shrink-0">
                        📦
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">Add Products to Sales Order</h3>
                        <p class="text-xs theme-muted truncate">{{ $order->so_number }} &bull; {{ $order->customer->name }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeOrderItemsModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg text-lg leading-none cursor-pointer hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('sales.orders.items.store', $order->id) }}" id="form-add-order-items" class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1">
                @csrf

                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Product Line Items
                    </h4>
                    <button type="button" onclick="addOrderProductRow()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-2.5 py-1 rounded text-xs flex items-center gap-1.5 transition-colors cursor-pointer shadow-xs">
                        <span>+</span> Add Product Row
                    </button>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 theme-muted font-bold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="py-2.5 px-3 min-w-[220px]">Product</th>
                                <th class="py-2.5 px-3 min-w-[120px]">Warranty</th>
                                <th class="py-2.5 px-3 text-right min-w-[80px]">Qty</th>
                                <th class="py-2.5 px-3 text-right min-w-[95px]">Unit Price ({{ $currencySymbol }})</th>
                                <th class="py-2.5 px-3 text-center min-w-[120px]">Tax Slab</th>
                                <th class="py-2.5 px-3 text-right min-w-[100px]">Line Total</th>
                                <th class="py-2.5 px-2 text-center w-8"></th>
                            </tr>
                        </thead>
                        <tbody id="order-line-items-body" class="divide-y divide-slate-200 dark:divide-slate-800">
                            {{-- Rows populated via JS --}}
                        </tbody>
                    </table>
                </div>

                {{-- Live Totals Summary Bar --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 sm:p-3.5 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                    <div class="text-xs theme-muted">
                        Order Status: <span class="font-bold text-slate-800 dark:text-slate-200">{{ $order->status->label() }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:flex sm:items-center sm:gap-5 text-xs font-mono">
                        <div class="min-w-0">
                            <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Subtotal:</span>
                            <span id="order-subtotal" class="font-bold text-slate-800 dark:text-slate-200 truncate block">{{ $currencySymbol }}0.00</span>
                        </div>
                        <div class="min-w-0">
                            <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Tax:</span>
                            <span id="order-tax-total" class="font-bold text-slate-800 dark:text-slate-200 truncate block">{{ $currencySymbol }}0.00</span>
                        </div>
                        <div class="min-w-0 pl-2 sm:pl-3 border-l border-slate-300 dark:border-slate-700">
                            <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Total:</span>
                            <span id="order-grand-total" class="font-bold text-xs sm:text-sm text-emerald-600 dark:text-emerald-400 truncate block">{{ $currencySymbol }}0.00</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-200 dark:border-slate-800 shrink-0">
                    <button type="button" onclick="closeOrderItemsModal()" class="px-3.5 py-2 rounded-lg text-xs font-semibold theme-card border hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 shadow-xs cursor-pointer">
                        <span>💾</span> Save Products to Order
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const stockMatrix = @json($stockMap);

        function updateStockAvailability(warehouseId) {
            @foreach ($order->items as $item)
                const prodId = {{ $item->product_id }};
                const orderedQty = {{ (float)$item->ordered_quantity }};
                const availableQty = (stockMatrix[prodId] && stockMatrix[prodId][warehouseId] !== undefined)
                    ? parseFloat(stockMatrix[prodId][warehouseId])
                    : 0.0;

                const badge = document.getElementById(`avail-stock-${prodId}`);
                if (badge) {
                    if (availableQty >= orderedQty) {
                        badge.className = "font-mono text-[11px] font-bold px-2 py-0.5 rounded border text-emerald-400 bg-emerald-500/10 border-emerald-500/30";
                        badge.innerHTML = `✓ ${availableQty.toFixed(2)} in stock`;
                    } else if (availableQty > 0) {
                        badge.className = "font-mono text-[11px] font-bold px-2 py-0.5 rounded border text-amber-400 bg-amber-500/10 border-amber-500/30";
                        badge.innerHTML = `⚠ Partial: ${availableQty.toFixed(2)}`;
                    } else {
                        badge.className = "font-mono text-[11px] font-bold px-2 py-0.5 rounded border text-rose-400 bg-rose-500/10 border-rose-500/30";
                        badge.innerHTML = `✗ 0.00 (Shortage)`;
                    }
                }
            @endforeach
        }

        const availableOrderProducts = @json($products ?? []);
        const availableOrderWarranties = @json($warrantyPlans ?? []);
        const availableOrderTaxes = @json($taxRates ?? []);
        const currencySignSO = "{{ $currencySymbol }}";
        let orderRowIdx = 0;

        function addOrderProductRow() {
            const tbody = document.getElementById('order-line-items-body');
            if (!tbody) return;

            const row = document.createElement('tr');
            row.id = `order-row-${orderRowIdx}`;
            row.className = 'hover:bg-black/5 dark:hover:bg-white/5 transition-colors';

            let prodOptions = '<option value="">-- Choose Product --</option>';
            availableOrderProducts.forEach(p => {
                const price = parseFloat(p.selling_price || 0).toFixed(2);
                const uom = (p.unit_of_measure && p.unit_of_measure.symbol) ? p.unit_of_measure.symbol : '';
                prodOptions += `<option value="${p.id}" data-price="${price}" data-tax="${p.tax_rate_id || ''}" data-warranty="${p.default_warranty_plan_id || ''}">${p.name} (${p.sku}) - ${currencySignSO}${price} / ${uom}</option>`;
            });

            let warrantyOptions = '<option value="">None</option>';
            availableOrderWarranties.forEach(w => {
                warrantyOptions += `<option value="${w.id}">${w.name} (${w.duration_months}m)</option>`;
            });

            let taxOptions = '';
            availableOrderTaxes.forEach(t => {
                taxOptions += `<option value="${t.id}" data-rate="${parseFloat(t.rate)}">${t.name} (${parseFloat(t.rate)}%)</option>`;
            });

            row.innerHTML = `
                <td class="py-2 px-3">
                    <select name="items[${orderRowIdx}][product_id]" required onchange="onOrderProductSelected(this, ${orderRowIdx})" class="theme-input w-full rounded px-2 py-1.5 text-xs font-medium">
                        ${prodOptions}
                    </select>
                </td>
                <td class="py-2 px-3">
                    <select name="items[${orderRowIdx}][warranty_plan_id]" id="order-warranty-${orderRowIdx}" class="theme-input w-full rounded px-2 py-1.5 text-xs">
                        ${warrantyOptions}
                    </select>
                </td>
                <td class="py-2 px-3 text-right">
                    <input type="number" name="items[${orderRowIdx}][ordered_quantity]" id="order-qty-${orderRowIdx}" value="1" min="0.0001" step="any" required oninput="recalcOrderTotals()" class="theme-input min-w-[80px] w-full rounded px-2 py-1.5 text-xs font-mono text-right">
                </td>
                <td class="py-2 px-3 text-right">
                    <input type="number" name="items[${orderRowIdx}][unit_price]" id="order-price-${orderRowIdx}" value="0.00" min="0" step="0.01" required oninput="recalcOrderTotals()" class="theme-input min-w-[95px] w-full rounded px-2 py-1.5 text-xs font-mono text-right">
                </td>
                <td class="py-2 px-3 text-center">
                    <select name="items[${orderRowIdx}][tax_rate_id]" id="order-tax-${orderRowIdx}" onchange="recalcOrderTotals()" class="theme-input min-w-[120px] w-full rounded px-2 py-1.5 text-xs">
                        ${taxOptions}
                    </select>
                </td>
                <td class="py-2 px-3 text-right font-mono font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap" id="order-linetotal-${orderRowIdx}">
                    ${currencySignSO}0.00
                </td>
                <td class="py-2 px-2 text-center">
                    <button type="button" onclick="removeOrderRow(${orderRowIdx})" class="text-rose-500 hover:text-rose-700 text-sm font-bold p-1 cursor-pointer" title="Remove Row">&times;</button>
                </td>
            `;

            tbody.appendChild(row);
            orderRowIdx++;
            recalcOrderTotals();
        }

        function onOrderProductSelected(selectEl, idx) {
            const selectedOpt = selectEl.options[selectEl.selectedIndex];
            if (!selectedOpt || !selectedOpt.value) return;

            const price = selectedOpt.getAttribute('data-price');
            const taxId = selectedOpt.getAttribute('data-tax');
            const warrantyId = selectedOpt.getAttribute('data-warranty');

            if (price !== null && document.getElementById(`order-price-${idx}`)) {
                document.getElementById(`order-price-${idx}`).value = parseFloat(price).toFixed(2);
            }
            if (taxId && document.getElementById(`order-tax-${idx}`)) {
                document.getElementById(`order-tax-${idx}`).value = taxId;
            }
            if (warrantyId && document.getElementById(`order-warranty-${idx}`)) {
                document.getElementById(`order-warranty-${idx}`).value = warrantyId;
            }

            recalcOrderTotals();
        }

        function removeOrderRow(idx) {
            const row = document.getElementById(`order-row-${idx}`);
            if (row) {
                row.remove();
                recalcOrderTotals();
            }
        }

        function recalcOrderTotals() {
            let subtotal = 0;
            let totalTax = 0;

            for (let i = 0; i < orderRowIdx; i++) {
                const qtyEl = document.getElementById(`order-qty-${i}`);
                const priceEl = document.getElementById(`order-price-${i}`);
                const taxEl = document.getElementById(`order-tax-${i}`);
                const lineTotalEl = document.getElementById(`order-linetotal-${i}`);

                if (qtyEl && priceEl && lineTotalEl) {
                    const qty = parseFloat(qtyEl.value) || 0;
                    const price = parseFloat(priceEl.value) || 0;
                    const lineSub = qty * price;

                    let taxRatePct = 18;
                    if (taxEl && taxEl.selectedIndex >= 0) {
                        const opt = taxEl.options[taxEl.selectedIndex];
                        if (opt && opt.getAttribute('data-rate')) {
                            taxRatePct = parseFloat(opt.getAttribute('data-rate'));
                        }
                    }

                    const lineTax = lineSub * (taxRatePct / 100);
                    const lineTot = lineSub + lineTax;

                    lineTotalEl.innerText = `${currencySignSO}${lineTot.toFixed(2)}`;
                    subtotal += lineSub;
                    totalTax += lineTax;
                }
            }

            const grandTotal = subtotal + totalTax;
            if (document.getElementById('order-subtotal')) {
                document.getElementById('order-subtotal').innerText = `${currencySignSO}${subtotal.toFixed(2)}`;
            }
            if (document.getElementById('order-tax-total')) {
                document.getElementById('order-tax-total').innerText = `${currencySignSO}${totalTax.toFixed(2)}`;
            }
            if (document.getElementById('order-grand-total')) {
                document.getElementById('order-grand-total').innerText = `${currencySignSO}${grandTotal.toFixed(2)}`;
            }
        }

        function openOrderItemsModal() {
            const m = document.getElementById('modal-add-order-items');
            if (!m) return;
            m.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            const tbody = document.getElementById('order-line-items-body');
            if (tbody && tbody.children.length === 0 && availableOrderProducts.length > 0) {
                addOrderProductRow();
            }
        }

        function closeOrderItemsModal() {
            const m = document.getElementById('modal-add-order-items');
            if (!m) return;
            m.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        document.addEventListener('DOMContentLoaded', () => {
            const m = document.getElementById('modal-add-order-items');
            if (m) {
                m.showModal = openOrderItemsModal;
                m.close = closeOrderItemsModal;
            }

            const whSelector = document.getElementById('warehouse-selector');
            if (whSelector) {
                updateStockAvailability(whSelector.value);
            }
            if (document.getElementById('order-line-items-body') && availableOrderProducts.length > 0) {
                addOrderProductRow();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeOrderItemsModal();
            }
        });
    </script>
</x-layouts.app>