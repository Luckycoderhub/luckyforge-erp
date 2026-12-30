@php
    $noteType = $noteType ?? request('note_type', 'credit');
    $statutoryReasons = $statutoryReasons ?? ($reasons ?? \App\Models\CreditNote::REASONS);
    $presetItems = [];
    if (!empty($selectedInvoice) && $selectedInvoice->salesOrder) {
        $presetItems = $selectedInvoice->salesOrder->items;
    }
@endphp

<x-layouts.app :title="'Issue ' . ucfirst($noteType) . ' Note | Finance & Statutory Accounting'" :breadcrumbs="['Finance' => '#', 'Credit &amp; Debit Notes' => route('finance.credit-notes.index'), 'Issue ' . ucfirst($noteType) . ' Note' => '']">

    <div class="max-w-6xl mx-auto space-y-6">
        {{-- Breadcrumb & Back --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2 text-xs theme-muted">
                <a href="{{ route('finance.credit-notes.index') }}" class="hover:text-white transition-colors">Credit &amp; Debit Notes</a>
                <span>/</span>
                <span class="text-white font-medium">Issue {{ ucfirst($noteType) }} Note</span>
            </div>
            <a href="{{ route('finance.credit-notes.index') }}" class="text-xs text-zinc-400 hover:text-white flex items-center gap-1 transition-colors">
                <span>&larr; Back to Register</span>
            </a>
        </div>

        {{-- Form Header --}}
        <div class="theme-card p-6 rounded-xl border border-white/5 relative overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $noteType === 'credit' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' }}">
                            {{ $noteType === 'credit' ? 'Statutory Credit Note (Section 34)' : 'Statutory Debit Note (Section 34)' }}
                        </span>
                        <span class="text-xs theme-muted">GST E-Invoice Compatible</span>
                    </div>
                    <h1 class="text-xl font-bold text-white mt-1">
                        {{ $noteType === 'credit' ? 'Issue Customer Credit Note (Refund / Sales Return / Price Adjustment)' : 'Issue Customer Debit Note (Upward Correction / Surcharge)' }}
                    </h1>
                    <p class="text-xs theme-muted mt-0.5">
                        {{ $noteType === 'credit' ? 'Reduces the taxable value and statutory tax payable on an original outward supply invoice.' : 'Increases the taxable value or records supplemental charges on an original outward supply invoice.' }}
                    </p>
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs space-y-1">
                <div class="font-bold flex items-center gap-1.5">
                    <x-animated-icon name="alert" size="14" />
                    <span>Please resolve the following errors:</span>
                </div>
                <ul class="list-disc list-inside pl-1 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Main Form --}}
        <form action="{{ route('finance.credit-notes.store') }}" method="POST" id="creditNoteForm" class="space-y-6">
            @csrf

            {{-- 1. Document & Reference Details --}}
            <div class="theme-card p-6 rounded-xl border border-white/5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        <span>1. Reference &amp; Statutory Metadata</span>
                    </h3>
                    <span id="interstate_badge" class="hidden px-2.5 py-0.5 rounded text-[11px] font-semibold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 font-mono">
                        IGST (Inter-State Supply)
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <label class="block font-medium theme-muted mb-1">Note Type <span class="text-rose-400">*</span></label>
                        <select name="note_type" id="note_type" class="w-full bg-black/20 border border-white/10 rounded-lg px-3 py-2 text-white font-medium focus:outline-hidden focus:border-indigo-500" required>
                            <option value="credit" {{ old('note_type', $noteType) === 'credit' ? 'selected' : '' }}>Credit Note (Reduce invoice value / Return)</option>
                            <option value="debit" {{ old('note_type', $noteType) === 'debit' ? 'selected' : '' }}>Debit Note (Increase invoice value / Surcharge)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium theme-muted mb-1">Original Invoice <span class="text-rose-400">*</span></label>
                        <select name="invoice_id" id="invoice_id" class="w-full bg-black/20 border border-white/10 rounded-lg px-3 py-2 text-white font-mono focus:outline-hidden focus:border-indigo-500" required onchange="handleInvoiceChange(this)">
                            <option value="">-- Select Sales Invoice --</option>
                            @foreach($invoices as $inv)
                                <option value="{{ $inv->id }}" 
                                    data-customer-id="{{ $inv->customer_id }}"
                                    data-customer-name="{{ $inv->customer?->name }}"
                                    data-customer-gstin="{{ $inv->customer?->tax_identifier ?? $inv->customer?->tax_number ?? $inv->customer?->tax_id ?? '' }}"
                                    data-total="{{ (float)$inv->total_amount }}"
                                    data-tax="{{ (float)$inv->tax_amount }}"
                                    data-tax-rate="{{ (float)$inv->tax_rate }}"
                                    data-interstate="{{ $inv->is_interstate ? '1' : '0' }}"
                                    {{ old('invoice_id', $selectedInvoice?->id) == $inv->id ? 'selected' : '' }}>
                                    {{ $inv->invoice_number }} ({{ $inv->customer?->name }} - ₹{{ number_format((float)$inv->total_amount, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium theme-muted mb-1">Customer / Buyer</label>
                        <input type="text" id="customer_display" readonly value="{{ $selectedInvoice?->customer?->name ?? 'Select invoice first' }}" class="w-full bg-black/40 border border-white/5 rounded-lg px-3 py-2 text-zinc-300 font-medium cursor-not-allowed" />
                        <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $selectedInvoice?->customer_id) }}" />
                    </div>

                    <div>
                        <label class="block font-medium theme-muted mb-1">Customer GSTIN</label>
                        <input type="text" id="customer_gstin_display" readonly value="{{ $selectedInvoice?->customer?->tax_identifier ?? $selectedInvoice?->customer?->tax_number ?? $selectedInvoice?->customer?->tax_id ?? 'N/A' }}" class="w-full bg-black/40 border border-white/5 rounded-lg px-3 py-2 text-zinc-300 font-mono text-xs cursor-not-allowed" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs pt-1">
                    <div>
                        <label class="block font-medium theme-muted mb-1">Issue Date <span class="text-rose-400">*</span></label>
                        <input type="date" name="issue_date" value="{{ old('issue_date', date('Y-m-d')) }}" class="w-full bg-black/20 border border-white/10 rounded-lg px-3 py-2 text-white focus:outline-hidden focus:border-indigo-500 font-mono" required />
                    </div>

                    <div>
                        <label class="block font-medium theme-muted mb-1">Statutory Reason Code <span class="text-rose-400">*</span></label>
                        <select name="reason_code" id="reason_code" class="w-full bg-black/20 border border-white/10 rounded-lg px-3 py-2 text-white focus:outline-hidden focus:border-indigo-500" required>
                            @foreach($statutoryReasons as $code => $label)
                                <option value="{{ $code }}" {{ old('reason_code') === $code ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium theme-muted mb-1">Reason / Description Details <span class="text-rose-400">*</span></label>
                        <input type="text" name="reason" id="reason_input" value="{{ old('reason', 'Sales Return / Item defect') }}" placeholder="Detailed explanation for GST statutory audit trail..." class="w-full bg-black/20 border border-white/10 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-hidden focus:border-indigo-500" required />
                    </div>
                </div>
            </div>

            {{-- 2. Line Items Adjustment Table --}}
            <div class="theme-card p-6 rounded-xl border border-white/5 space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>2. Line Items Adjustment &amp; Stock Return</span>
                        </h3>
                        <span id="invoice_loading_indicator" class="hidden text-xs text-indigo-400 font-medium flex items-center gap-1">
                            <svg class="animate-spin h-3.5 w-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Loading invoice lines...</span>
                        </span>
                    </div>
                    <button type="button" onclick="addRow()" class="px-3 py-1.5 bg-white/5 hover:bg-white/10 text-white rounded-lg text-xs font-medium border border-white/10 flex items-center gap-1.5 transition-colors cursor-pointer">
                        <x-animated-icon name="plus" size="13" />
                        <span>Add Manual Row</span>
                    </button>
                </div>

                {{-- Responsive Horizontal Scroll Wrapper with Protective Column Widths --}}
                <div class="w-full erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full min-w-[1140px] text-left border-collapse divide-y divide-slate-200 dark:divide-slate-800" id="itemsTable">
                        <thead>
                            <tr class="bg-slate-100/90 dark:bg-slate-800/80 text-slate-700 dark:text-slate-200 font-bold uppercase tracking-wider text-xs">
                                <th class="py-3 px-3 min-w-[280px] w-[280px]">Product / Service Item</th>
                                <th class="py-3 px-2 min-w-[110px] w-[110px] text-right">Invoiced Qty</th>
                                <th class="py-3 px-2 min-w-[120px] w-[120px] text-right">Return / Credit Qty</th>
                                <th class="py-3 px-2 min-w-[130px] w-[130px] text-right">Unit Price (₹)</th>
                                <th class="py-3 px-2 min-w-[105px] w-[105px] text-right">Tax (%)</th>
                                <th class="py-3 px-2 min-w-[115px] w-[115px] text-right">Tax Amount</th>
                                <th class="py-3 px-2 min-w-[125px] w-[125px] text-right">Line Total</th>
                                <th class="py-3 px-3 min-w-[310px] w-[310px]">Return to Stock &amp; Bin</th>
                                <th class="py-3 px-2 min-w-[45px] w-[45px] text-center"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800" id="itemsTableBody">
                            @if(count($presetItems) > 0)
                                @foreach($presetItems as $idx => $soItem)
                                    <tr class="item-row hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors" data-row-idx="{{ $idx }}">
                                        <input type="hidden" name="items[{{ $idx }}][sales_order_item_id]" value="{{ $soItem->id }}" />
                                        <input type="hidden" name="items[{{ $idx }}][invoice_item_id]" value="{{ $soItem->id }}" />
                                        <td class="py-2.5 px-3 min-w-[280px] w-[280px]">
                                            <select name="items[{{ $idx }}][product_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-xs text-slate-900 dark:text-white focus:outline-hidden focus:border-indigo-500">
                                                <option value="{{ $soItem->product_id }}" selected>
                                                    {{ $soItem->product?->sku ?? 'ITEM' }} - {{ $soItem->product?->name ?? 'Product' }}
                                                </option>
                                                @foreach($products as $p)
                                                    @if($p->id !== $soItem->product_id)
                                                        <option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[110px] w-[110px] text-right font-mono text-slate-600 dark:text-zinc-400">
                                            <span>{{ number_format((float)($soItem->quantity ?? $soItem->ordered_quantity ?? 1), 2) }}</span>
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[120px] w-[120px] text-right">
                                            <input type="number" step="0.001" min="0.001" max="{{ (float)($soItem->quantity ?? $soItem->ordered_quantity ?? 1) }}" name="items[{{ $idx }}][quantity]" value="{{ (float)($soItem->quantity ?? $soItem->ordered_quantity ?? 1) }}" class="w-full min-w-[85px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white qty-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[130px] w-[130px] text-right">
                                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_price]" value="{{ number_format((float)$soItem->unit_price, 2, '.', '') }}" class="w-full min-w-[95px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white price-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[105px] w-[105px] text-right">
                                            <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][tax_rate]" value="{{ number_format((float)($soItem->tax_percent ?? 18), 2, '.', '') }}" class="w-full min-w-[75px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-indigo-600 dark:text-cyan-400 tax-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" />
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[115px] w-[115px] text-right font-mono text-indigo-600 dark:text-cyan-400 row-tax">
                                            ₹0.00
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[125px] w-[125px] text-right font-mono font-bold text-slate-900 dark:text-white row-total">
                                            ₹0.00
                                        </td>
                                        <td class="py-2.5 px-3 min-w-[310px] w-[310px]">
                                            <div class="space-y-1.5">
                                                <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-slate-700 dark:text-zinc-300 select-none">
                                                    <input type="checkbox" name="items[{{ $idx }}][return_to_inventory]" value="1" checked class="rounded bg-white dark:bg-slate-900 border-slate-300 dark:border-white/10 text-emerald-600 focus:ring-0 return-check cursor-pointer" onchange="toggleWarehouseSelect(this, {{ $idx }})" />
                                                    <span class="font-medium text-emerald-600 dark:text-emerald-400">Return to Inventory</span>
                                                </label>
                                                <div class="warehouse-box flex flex-col gap-1.5">
                                                    <select name="items[{{ $idx }}][warehouse_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-200 warehouse-select" onchange="handleWarehouseChange(this, {{ $idx }})">
                                                        <option value="">-- Select Target Warehouse --</option>
                                                        @foreach($warehouses as $wh)
                                                            <option value="{{ $wh->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $wh->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="items[{{ $idx }}][warehouse_location_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-300 location-select">
                                                        <option value="">-- Select Bin Location --</option>
                                                        @if($warehouses->first() && $warehouses->first()->locations)
                                                            @foreach($warehouses->first()->locations as $loc)
                                                                <option value="{{ $loc->id }}">{{ $loc->code }} {{ $loc->aisle ? "({$loc->aisle}-{$loc->rack}-{$loc->shelf}-{$loc->bin})" : '' }}</option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-2 min-w-[45px] w-[45px] text-center">
                                            <button type="button" onclick="removeRow(this)" title="Remove item" class="text-zinc-400 hover:text-rose-500 p-1 transition-colors cursor-pointer">
                                                <x-animated-icon name="trash" size="14" />
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="item-row hover:bg-white/[0.01] transition-colors" data-row-idx="0">
                                    <input type="hidden" name="items[0][sales_order_item_id]" value="" />
                                    <input type="hidden" name="items[0][invoice_item_id]" value="" />
                                    <td class="py-2.5 px-3 min-w-[280px] w-[280px]">
                                        <select name="items[0][product_id]" class="w-full bg-black/30 border border-white/10 rounded px-2.5 py-1.5 text-xs text-white focus:outline-hidden focus:border-indigo-500">
                                            <option value="">-- Select Product --</option>
                                            @foreach($products as $p)
                                                <option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }} (₹{{ number_format((float)$p->sale_price, 2) }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[110px] w-[110px] text-right font-mono text-zinc-400">
                                        <span>—</span>
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[120px] w-[120px] text-right">
                                        <input type="number" step="0.001" min="0.001" name="items[0][quantity]" value="1" class="w-full min-w-[85px] bg-black/30 border border-white/10 rounded px-2.5 py-1.5 text-right text-xs text-white qty-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[130px] w-[130px] text-right">
                                        <input type="number" step="0.01" min="0" name="items[0][unit_price]" value="0.00" class="w-full min-w-[95px] bg-black/30 border border-white/10 rounded px-2.5 py-1.5 text-right text-xs text-white price-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[105px] w-[105px] text-right">
                                        <input type="number" step="0.01" min="0" max="100" name="items[0][tax_rate]" value="18" class="w-full min-w-[75px] bg-black/30 border border-white/10 rounded px-2.5 py-1.5 text-right text-xs text-cyan-400 tax-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" />
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[115px] w-[115px] text-right font-mono text-cyan-400 row-tax">
                                        ₹0.00
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[125px] w-[125px] text-right font-mono font-bold text-white row-total">
                                        ₹0.00
                                    </td>
                                    <td class="py-2.5 px-3 min-w-[310px] w-[310px]">
                                        <div class="space-y-1.5">
                                            <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-zinc-300 select-none">
                                                <input type="checkbox" name="items[0][return_to_inventory]" value="1" checked class="rounded bg-black/30 border-white/10 text-emerald-500 focus:ring-0 return-check cursor-pointer" onchange="toggleWarehouseSelect(this, 0)" />
                                                <span class="font-medium text-emerald-400">Return to Inventory</span>
                                            </label>
                                            <div class="warehouse-box flex flex-col gap-1.5">
                                                <select name="items[0][warehouse_id]" class="w-full bg-black/40 border border-white/10 rounded px-2 py-1 text-[11px] text-zinc-200 warehouse-select" onchange="handleWarehouseChange(this, 0)">
                                                    <option value="">-- Select Target Warehouse --</option>
                                                    @foreach($warehouses as $wh)
                                                        <option value="{{ $wh->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $wh->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="items[0][warehouse_location_id]" class="w-full bg-black/40 border border-white/10 rounded px-2 py-1 text-[11px] text-zinc-300 location-select">
                                                    <option value="">-- Select Bin Location --</option>
                                                    @if($warehouses->first() && $warehouses->first()->locations)
                                                        @foreach($warehouses->first()->locations as $loc)
                                                            <option value="{{ $loc->id }}">{{ $loc->code }} {{ $loc->aisle ? "({$loc->aisle}-{$loc->rack}-{$loc->shelf}-{$loc->bin})" : '' }}</option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-2 min-w-[45px] w-[45px] text-center">
                                        <button type="button" onclick="removeRow(this)" title="Remove item" class="text-zinc-500 hover:text-rose-400 p-1 transition-colors cursor-pointer">
                                            <x-animated-icon name="trash" size="14" />
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- Summary Calculation Block --}}
                <div class="pt-4 border-t border-white/5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="max-w-md w-full">
                        <label class="block text-[11px] font-medium theme-muted mb-1">Internal Notes &amp; Statutory Remarks</label>
                        <textarea name="notes" rows="2" placeholder="Optional audit memo, courier tracking for returned goods, customer ticket #..." class="w-full bg-black/20 border border-white/10 rounded-lg p-2.5 text-xs text-white placeholder-zinc-500 focus:outline-hidden focus:border-indigo-500">{{ old('notes') }}</textarea>
                    </div>

                    <div class="w-full sm:w-80 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-600 dark:text-slate-400">
                            <span>Taxable Subtotal:</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white" id="summarySubtotal">₹0.00</span>
                        </div>
                        <div class="flex justify-between text-indigo-600 dark:text-indigo-400 font-semibold">
                            <span>GST Tax Adjustment:</span>
                            <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400" id="summaryTax">₹0.00</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold pt-2 border-t border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                            <span>Total {{ ucfirst($noteType) }} Note Amount:</span>
                            <span class="text-lg font-black font-mono text-emerald-600 dark:text-emerald-400" id="summaryGrandTotal">₹0.00</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('finance.credit-notes.index') }}" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-zinc-300 rounded-lg text-xs font-semibold border border-white/10 transition-colors">
                    Cancel
                </a>
                @can('finance.credit_note.create')
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold shadow-lg shadow-emerald-600/20 transition-all hover:scale-[1.02] active:scale-[0.98] flex items-center gap-2 cursor-pointer">
                        <x-animated-icon name="check" size="14" class="text-white" />
                        <span>Save &amp; Generate {{ ucfirst($noteType) }} Note</span>
                    </button>
                @endcan
            </div>
        </form>
    </div>

    {{-- Product Template for Dynamic Row Addition --}}
    <template id="rowTemplate">
        <tr class="item-row hover:bg-white/[0.01] transition-colors" data-row-idx="INDEX">
            <input type="hidden" name="items[INDEX][sales_order_item_id]" value="" />
            <input type="hidden" name="items[INDEX][invoice_item_id]" value="" />
            <td class="py-2.5 px-3 min-w-[280px] w-[280px]">
                <select name="items[INDEX][product_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-xs text-slate-900 dark:text-white focus:outline-hidden focus:border-indigo-500" onchange="handleProductSelect(this, INDEX)">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" data-price="{{ (float)$p->sale_price }}" data-tax="{{ (float)($p->taxRate?->rate ?? 18) }}">{{ $p->sku }} - {{ $p->name }} (₹{{ number_format((float)$p->sale_price, 2) }})</option>
                    @endforeach
                </select>
            </td>
            <td class="py-2.5 px-2 min-w-[110px] w-[110px] text-right font-mono text-slate-600 dark:text-zinc-400">
                <span>—</span>
            </td>
            <td class="py-2.5 px-2 min-w-[120px] w-[120px] text-right">
                <input type="number" step="0.001" min="0.001" name="items[INDEX][quantity]" value="1" class="w-full min-w-[85px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white qty-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
            </td>
            <td class="py-2.5 px-2 min-w-[130px] w-[130px] text-right">
                <input type="number" step="0.01" min="0" name="items[INDEX][unit_price]" value="0.00" class="w-full min-w-[95px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white price-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
            </td>
            <td class="py-2.5 px-2 min-w-[105px] w-[105px] text-right">
                <input type="number" step="0.01" min="0" max="100" name="items[INDEX][tax_rate]" value="18" class="w-full min-w-[75px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-indigo-600 dark:text-cyan-400 tax-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" />
            </td>
            <td class="py-2.5 px-2 min-w-[115px] w-[115px] text-right font-mono text-indigo-600 dark:text-cyan-400 row-tax">
                ₹0.00
            </td>
            <td class="py-2.5 px-2 min-w-[125px] w-[125px] text-right font-mono font-bold text-slate-900 dark:text-white row-total">
                ₹0.00
            </td>
            <td class="py-2.5 px-3 min-w-[310px] w-[310px]">
                <div class="space-y-1.5">
                    <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-slate-700 dark:text-zinc-300 select-none">
                        <input type="checkbox" name="items[INDEX][return_to_inventory]" value="1" checked class="rounded bg-white dark:bg-slate-900 border-slate-300 dark:border-white/10 text-emerald-600 focus:ring-0 return-check cursor-pointer" onchange="toggleWarehouseSelect(this, INDEX)" />
                        <span class="font-medium text-emerald-600 dark:text-emerald-400">Return to Inventory</span>
                    </label>
                    <div class="warehouse-box flex flex-col gap-1.5">
                        <select name="items[INDEX][warehouse_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-200 warehouse-select" onchange="handleWarehouseChange(this, INDEX)">
                            <option value="">-- Select Target Warehouse --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $wh->name }}</option>
                            @endforeach
                        </select>
                        <select name="items[INDEX][warehouse_location_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-300 location-select">
                            <option value="">-- Select Bin Location --</option>
                            @if($warehouses->first() && $warehouses->first()->locations)
                                @foreach($warehouses->first()->locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->code }} {{ $loc->aisle ? "({$loc->aisle}-{$loc->rack}-{$loc->shelf}-{$loc->bin})" : '' }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
            </td>
            <td class="py-2.5 px-2 min-w-[45px] w-[45px] text-center">
                <button type="button" onclick="removeRow(this)" title="Remove item" class="text-zinc-400 hover:text-rose-500 p-1 transition-colors cursor-pointer">
                    <x-animated-icon name="trash" size="14" />
                </button>
            </td>
        </tr>
    </template>

    <script>
        const warehousesData = @json($warehouses);
        const productsData = @json($products);
        let rowIndex = {{ max(1, count($presetItems)) }};

        // Populate location dropdown for a given warehouse select
        function updateLocationDropdown(warehouseSelect, locationSelect, preselectedLocationId = null) {
            if (!warehouseSelect || !locationSelect) return;
            const whId = parseInt(warehouseSelect.value, 10);
            locationSelect.innerHTML = '<option value="">-- Select Bin Location --</option>';

            if (!whId) return;

            const selectedWh = warehousesData.find(w => w.id === whId);
            if (selectedWh && selectedWh.locations && selectedWh.locations.length > 0) {
                selectedWh.locations.forEach(loc => {
                    const opt = document.createElement('option');
                    opt.value = loc.id;
                    const coords = loc.aisle ? ` (${loc.aisle}-${loc.rack}-${loc.shelf}-${loc.bin})` : '';
                    opt.textContent = `${loc.code}${coords}`;
                    if (preselectedLocationId && loc.id === parseInt(preselectedLocationId, 10)) {
                        opt.selected = true;
                    }
                    locationSelect.appendChild(opt);
                });
            } else {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'Default Storage Area (No Bins)';
                locationSelect.appendChild(opt);
            }
        }

        function handleWarehouseChange(whSelect, idx) {
            const row = whSelect.closest('tr');
            const locSelect = row ? row.querySelector('.location-select') : null;
            if (locSelect) {
                updateLocationDropdown(whSelect, locSelect);
            }
        }

        function toggleWarehouseSelect(checkbox, idx) {
            const row = checkbox.closest('tr');
            const box = row ? row.querySelector('.warehouse-box') : null;
            if (box) {
                if (checkbox.checked) {
                    box.classList.remove('hidden');
                } else {
                    box.classList.add('hidden');
                }
            }
        }

        function handleProductSelect(select, idx) {
            const row = select.closest('tr');
            if (!row) return;
            const opt = select.options[select.selectedIndex];
            if (opt && opt.value) {
                const price = opt.getAttribute('data-price');
                const tax = opt.getAttribute('data-tax');
                if (price) row.querySelector('.price-input').value = parseFloat(price).toFixed(2);
                if (tax) row.querySelector('.tax-input').value = parseFloat(tax).toFixed(2);
                calculateTotals();
            }
        }

        // Fetch invoice details and auto-populate line items table
        async function handleInvoiceChange(select) {
            const invoiceId = select.value;
            const opt = select.options[select.selectedIndex];

            if (!invoiceId) {
                document.getElementById('customer_display').value = 'Select invoice first';
                document.getElementById('customer_id').value = '';
                document.getElementById('customer_gstin_display').value = 'N/A';
                document.getElementById('interstate_badge').classList.add('hidden');
                return;
            }

            // Quick client-side header feedback
            const custName = opt.getAttribute('data-customer-name') || '';
            const custId = opt.getAttribute('data-customer-id') || '';
            const custGstin = opt.getAttribute('data-customer-gstin') || 'N/A';
            const isInterstate = opt.getAttribute('data-interstate') === '1';

            document.getElementById('customer_display').value = custName;
            document.getElementById('customer_id').value = custId;
            document.getElementById('customer_gstin_display').value = custGstin;
            
            const badge = document.getElementById('interstate_badge');
            if (isInterstate) badge.classList.remove('hidden');
            else badge.classList.add('hidden');

            // Show AJAX loader
            const loader = document.getElementById('invoice_loading_indicator');
            if (loader) loader.classList.remove('hidden');

            try {
                let res = await fetch(`/finance/credit-notes/invoices/${invoiceId}/details`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!res.ok) {
                    // Fallback URL if route is prefixed under finance/invoices
                    res = await fetch(`/finance/invoices/${invoiceId}/details`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                }

                if (res.ok) {
                    const data = await res.json();
                    if (data.customer_name) document.getElementById('customer_display').value = data.customer_name;
                    if (data.customer_gstin) document.getElementById('customer_gstin_display').value = data.customer_gstin;
                    if (data.is_interstate) badge.classList.remove('hidden');
                    else badge.classList.add('hidden');

                    if (data.items && data.items.length > 0) {
                        populateInvoiceItems(data.items);
                    }
                }
            } catch (err) {
                console.error('Failed to load invoice line details:', err);
            } finally {
                if (loader) loader.classList.add('hidden');
            }
        }

        // Render line items received from invoice details endpoint
        function populateInvoiceItems(items) {
            const tbody = document.getElementById('itemsTableBody');
            tbody.innerHTML = '';
            rowIndex = 0;

            items.forEach((item, idx) => {
                const maxQty = parseFloat(item.max_qty) || 0;
                const defQty = parseFloat(item.quantity) || (maxQty > 0 ? 1 : 0);
                const unitPrice = parseFloat(item.unit_price) || 0;
                const taxPercent = parseFloat(item.tax_percent) || 18;
                const returnToStock = item.return_to_inventory !== false;

                const tr = document.createElement('tr');
                tr.className = 'item-row hover:bg-white/[0.01] transition-colors';
                tr.dataset.rowIdx = idx;

                let whOptions = '<option value="">-- Select Target Warehouse --</option>';
                let firstWhId = null;
                let firstWhLocations = [];
                if (warehousesData && warehousesData.length > 0) {
                    firstWhId = warehousesData[0].id;
                    firstWhLocations = warehousesData[0].locations || [];
                    warehousesData.forEach((w, wIdx) => {
                        whOptions += `<option value="${w.id}" ${wIdx === 0 ? 'selected' : ''}>${w.name}</option>`;
                    });
                }

                let locOptions = '<option value="">-- Select Bin Location --</option>';
                if (firstWhLocations.length > 0) {
                    firstWhLocations.forEach(loc => {
                        const coords = loc.aisle ? ` (${loc.aisle}-${loc.rack}-${loc.shelf}-${loc.bin})` : '';
                        locOptions += `<option value="${loc.id}">${loc.code}${coords}</option>`;
                    });
                }

                tr.innerHTML = `
                    <input type="hidden" name="items[${idx}][sales_order_item_id]" value="${item.invoice_item_id || ''}" />
                    <input type="hidden" name="items[${idx}][invoice_item_id]" value="${item.invoice_item_id || ''}" />
                    <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id || ''}" />

                    <td class="py-2.5 px-3 min-w-[280px] w-[280px]">
                        <div class="font-bold text-slate-900 dark:text-white text-xs">${item.product_name}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono flex items-center gap-2">
                            <span>SKU: ${item.product_sku || 'N/A'}</span>
                            ${item.hsn_code ? `<span class="text-slate-400 dark:text-zinc-500">| HSN: ${item.hsn_code}</span>` : ''}
                        </div>
                    </td>

                    <td class="py-2.5 px-2 min-w-[110px] w-[110px] text-right font-mono text-slate-600 dark:text-zinc-400">
                        <span>${parseFloat(item.invoiced_qty).toFixed(2)}</span>
                    </td>

                    <td class="py-2.5 px-2 min-w-[120px] w-[120px] text-right">
                        <input type="number" step="0.001" min="0.001" max="${maxQty > 0 ? maxQty : ''}" name="items[${idx}][quantity]" value="${defQty}" class="w-full min-w-[85px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white qty-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                        ${maxQty > 0 ? `<div class="text-[10px] text-slate-500 dark:text-zinc-500 text-right mt-0.5">Max: ${maxQty.toFixed(2)}</div>` : ''}
                    </td>

                    <td class="py-2.5 px-2 min-w-[130px] w-[130px] text-right">
                        <input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" value="${unitPrice.toFixed(2)}" class="w-full min-w-[95px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-slate-900 dark:text-white price-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" required />
                    </td>

                    <td class="py-2.5 px-2 min-w-[105px] w-[105px] text-right">
                        <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" value="${taxPercent.toFixed(2)}" class="w-full min-w-[75px] bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2.5 py-1.5 text-right text-xs text-indigo-600 dark:text-cyan-400 tax-input focus:outline-hidden focus:border-indigo-500 font-mono" oninput="calculateTotals()" />
                    </td>

                    <td class="py-2.5 px-2 min-w-[115px] w-[115px] text-right font-mono text-indigo-600 dark:text-cyan-400 row-tax">
                        ₹0.00
                    </td>

                    <td class="py-2.5 px-2 min-w-[125px] w-[125px] text-right font-mono font-bold text-slate-900 dark:text-white row-total">
                        ₹0.00
                    </td>

                    <td class="py-2.5 px-3 min-w-[310px] w-[310px]">
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-slate-700 dark:text-zinc-300 select-none">
                                <input type="checkbox" name="items[${idx}][return_to_inventory]" value="1" ${returnToStock ? 'checked' : ''} class="rounded bg-white dark:bg-slate-900 border-slate-300 dark:border-white/10 text-emerald-600 focus:ring-0 return-check cursor-pointer" onchange="toggleWarehouseSelect(this, ${idx})" />
                                <span class="font-medium text-emerald-600 dark:text-emerald-400">Return to Inventory</span>
                            </label>
                            <div class="warehouse-box flex flex-col gap-1.5 ${returnToStock ? '' : 'hidden'}">
                                <select name="items[${idx}][warehouse_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-200 warehouse-select" onchange="handleWarehouseChange(this, ${idx})">
                                    ${whOptions}
                                </select>
                                <select name="items[${idx}][warehouse_location_id]" class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] text-slate-800 dark:text-zinc-300 location-select">
                                    ${locOptions}
                                </select>
                            </div>
                        </div>
                    </td>

                    <td class="py-2.5 px-2 min-w-[45px] w-[45px] text-center">
                        <button type="button" onclick="removeRow(this)" title="Remove item" class="text-zinc-400 hover:text-rose-500 p-1 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>
                    </td>
                `;

                tbody.appendChild(tr);
            });

            rowIndex = items.length;
            calculateTotals();
        }

        function addRow() {
            const template = document.getElementById('rowTemplate').innerHTML;
            const filled = template.replaceAll('INDEX', rowIndex);
            document.getElementById('itemsTableBody').insertAdjacentHTML('beforeend', filled);
            rowIndex++;
            calculateTotals();
        }

        function removeRow(btn) {
            const rows = document.querySelectorAll('.item-row');
            if (rows.length > 1) {
                btn.closest('tr').remove();
                calculateTotals();
            } else {
                alert('A credit/debit note must contain at least one line item.');
            }
        }

        function calculateTotals() {
            let totalSub = 0;
            let totalTax = 0;

            document.querySelectorAll('.item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
                const price = parseFloat(row.querySelector('.price-input')?.value || 0);
                const taxRate = parseFloat(row.querySelector('.tax-input')?.value || 0);

                const lineSub = qty * price;
                const lineTax = (lineSub * taxRate) / 100;
                const lineTot = lineSub + lineTax;

                const taxCell = row.querySelector('.row-tax');
                const totCell = row.querySelector('.row-total');
                if (taxCell) taxCell.innerText = '₹' + lineTax.toFixed(2);
                if (totCell) totCell.innerText = '₹' + lineTot.toFixed(2);

                totalSub += lineSub;
                totalTax += lineTax;
            });

            const grand = totalSub + totalTax;
            const subEl = document.getElementById('summarySubtotal');
            const taxEl = document.getElementById('summaryTax');
            const grandEl = document.getElementById('summaryGrandTotal');

            if (subEl) subEl.innerText = '₹' + totalSub.toFixed(2);
            if (taxEl) taxEl.innerText = '₹' + totalTax.toFixed(2);
            if (grandEl) grandEl.innerText = '₹' + grand.toFixed(2);
        }

        // Initialize calculations and bind warehouse location dropdowns on initial DOM load
        document.addEventListener('DOMContentLoaded', () => {
            calculateTotals();

            // Setup initial warehouse location selects
            document.querySelectorAll('.item-row').forEach((row, idx) => {
                const whSelect = row.querySelector('.warehouse-select');
                const locSelect = row.querySelector('.location-select');
                if (whSelect && locSelect && locSelect.options.length <= 1) {
                    updateLocationDropdown(whSelect, locSelect);
                }
            });

            // Check if invoice already selected on load (e.g. via GET query ?invoice_id=...)
            const invoiceSelect = document.getElementById('invoice_id');
            if (invoiceSelect && invoiceSelect.value && document.querySelectorAll('.item-row').length === 0) {
                handleInvoiceChange(invoiceSelect);
            }
        });
    </script>
</x-layouts.app>
