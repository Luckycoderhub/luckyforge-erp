<x-layouts.app title="PO: {{ $order->po_number }}" :breadcrumbs="['Purchasing' => '#', 'Orders' => route('purchasing.orders.index'), $order->po_number => '']">
    <div class="space-y-4 max-w-7xl mx-auto">
        {{-- Header Status Card --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $order->po_number }}</span>
                        <x-badge type="{{ $order->status->value === 'completed' ? 'success' : ($order->status->value === 'approved' ? 'brand' : ($order->status->value === 'partially_received' ? 'warning' : 'neutral')) }}">
                            {{ $order->status->label() }}
                        </x-badge>
                    </div>
                    <p class="text-sm font-semibold">Vendor: {{ $order->supplier->name }} ({{ $order->supplier->partner_number }})</p>
                    <p class="theme-muted text-[11px] font-mono">Issued: {{ $order->order_date->format('Y-m-d') }} | Value: {{ $currencySymbol }}{{ number_format((float)$order->total_amount, 2) }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('documents.purchase-order.pdf', $order->id) }}" target="_blank" class="theme-card px-2.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Print PO</span>
                    </a>
                    @if ($order->status->value === 'draft')
                        @can('purchasing.order.manage')
                            <form method="POST" action="{{ route('purchasing.orders.approve', $order->id) }}">
                                @csrf
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                                    Approve & Issue to Supplier
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if ($order->status->canReceiveGoods())
                        @can('purchasing.receipt.process')
                            <a href="{{ route('purchasing.receipts.create', $order->id) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                                Receive Goods (GRN) &rarr;
                            </a>
                        @endcan
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Line Items Fulfillment Progress Table --}}
        <x-card title="Order Lines & Intake Progress" subtitle="Audited comparison between ordered, received, and remaining outstanding quantities">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Component SKU</th>
                            <th class="py-2.5 px-3">Description</th>
                            <th class="py-2.5 px-3 text-right">Ordered</th>
                            <th class="py-2.5 px-3 text-right">Received</th>
                            <th class="py-2.5 px-3 text-right">Outstanding</th>
                            <th class="py-2.5 px-3 text-right">Unit Cost</th>
                            <th class="py-2.5 px-3 text-center whitespace-nowrap">Tax Slab</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Tax</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($order->items as $item)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">{{ $item->product->sku }}</td>
                                <td class="py-2 px-3">{{ $item->product->name }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format((float)$item->ordered_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                                <td class="py-2 px-3 text-right font-mono text-emerald-400 font-semibold">{{ number_format((float)$item->received_quantity, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono text-amber-400 font-bold">
                                    {{ number_format((float)$item->outstanding_quantity, 2) }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono">{{ $currencySymbol }}{{ number_format((float)$item->unit_price, 2) }}</td>
                                <td class="py-2 px-3 text-center whitespace-nowrap">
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
                                <td class="py-2 px-3 text-right font-mono text-slate-400 whitespace-nowrap">
                                    {{ $currencySymbol }}{{ number_format((float)$item->tax_amount, 2) }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-slate-100 whitespace-nowrap">
                                    {{ $currencySymbol }}{{ number_format((float)($item->line_total > 0 ? $item->line_total : $item->total_price), 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Associated Goods Receipts History --}}
        <x-card title="Historical Goods Receipt Notes (GRN)" subtitle="All intake records posted to the immutable inventory ledger against this order">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-3">GRN #</th>
                            <th class="py-2 px-3">Intake Warehouse</th>
                            <th class="py-2 px-3">Received Date</th>
                            <th class="py-2 px-3">Supplier Delivery Note</th>
                            <th class="py-2 px-3 text-right">Items Accepted</th>
                            <th class="py-2 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($order->goodsReceipts as $grn)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-emerald-400">
                                    <a href="{{ route('purchasing.receipts.show', $grn->id) }}" class="hover:underline">
                                        {{ $grn->grn_number }}
                                    </a>
                                </td>
                                <td class="py-2 px-3 font-mono">{{ $grn->warehouse->code }}</td>
                                <td class="py-2 px-3 font-mono text-slate-400">{{ $grn->received_date->format('Y-m-d') }}</td>
                                <td class="py-2 px-3 theme-muted">{{ $grn->supplier_delivery_note_ref ?? '—' }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-400">
                                    {{ number_format((float)$grn->items->sum('accepted_quantity'), 2) }}
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <a href="{{ route('purchasing.receipts.show', $grn->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        View Note &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center theme-muted">
                                    No goods receipts posted yet for this order.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Activity & Audit Trail --}}
        <x-activity-timeline :logs="$order->auditLogs" />
    </div>
</x-layouts.app>