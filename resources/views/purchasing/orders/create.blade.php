<x-layouts.app title="Create Purchase Order" :breadcrumbs="['Purchasing' => '#', 'Orders' => route('purchasing.orders.index'), 'New PO' => '']">
    <form method="POST" action="{{ route('purchasing.orders.store') }}" class="space-y-4 max-w-6xl mx-auto">
        @csrf

        {{-- Supplier & Dates Card --}}
        <x-card title="Vendor & Contract Terms" subtitle="Specify vendor, issue date, and expected warehouse intake schedule">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">PO Number *</label>
                    <input type="text" name="po_number" value="{{ old('po_number', 'PO-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Registered Supplier *</label>
                    <select name="supplier_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full searchable-select" data-searchable="true">
                        <option value="">Select Vendor...</option>
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                {{ $sup->name }} ({{ $sup->partner_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Order Date *</label>
                    <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Expected Delivery Date</label>
                    <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', date('Y-m-d', strtotime('+5 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Terms / Notes</label>
                    <input type="text" name="notes" value="{{ old('notes', $defaultNotes ?? '') }}" placeholder="e.g. Standard 30-day payment terms, FOB destination" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>
        </x-card>

        {{-- Dynamic Items Repeater Card with Tax Slab Selector --}}
        <x-card title="Order Line Items" subtitle="Materials, ordered volumes, statutory GST tax slabs, agreed unit costs, and line totals">
            <x-slot:headerAction>
                <button type="button" id="add-po-item-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 shadow-xs cursor-pointer transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Material Line</span>
                </button>
            </x-slot:headerAction>

            <div class="w-full erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800 my-4">
                <table class="w-full min-w-[980px] text-left border-collapse">
                    <thead class="bg-slate-100/90 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[340px] min-w-[300px]">Product / Raw Material *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[200px] min-w-[180px]">GST Tax Slab</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[120px] min-w-[100px] text-center">Quantity *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[140px] min-w-[120px] text-right">Unit Cost ({{ $currencySymbol }}) *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[140px] min-w-[120px] text-right">Line Total</th>
                            <th class="py-3 px-3 text-center text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[60px] min-w-[50px]">Action</th>
                        </tr>
                    </thead>
                    <tbody id="po-items-table-body" class="divide-y divide-slate-200 dark:divide-slate-800">
                        @php
                            $initialRows = old('items', !empty($prefillItems) ? $prefillItems : [['product_id' => '', 'ordered_quantity' => 1, 'unit_price' => 0, 'tax_rate_id' => null]]);
                        @endphp

                        @foreach ($initialRows as $index => $row)
                            <tr class="po-item-row hover:bg-slate-500/5 transition-colors">
                                <td class="py-2 px-3 overflow-hidden">
                                    <select name="items[{{ $index }}][product_id]" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[280px] max-w-full truncate searchable-select po-product-select" data-searchable="true">
                                        <option value="">Select Material...</option>
                                        @foreach ($products as $prod)
                                            <option value="{{ $prod->id }}"
                                                    data-cost="{{ (float)($prod->standard_cost ?? 0) }}"
                                                    data-default-tax="{{ $prod->tax_rate_id ?? '' }}"
                                                    data-default-tax-id="{{ $prod->tax_rate_id ?? '' }}"
                                                    {{ $row['product_id'] == $prod->id ? 'selected' : '' }}>
                                                {{ $prod->name }} ({{ $prod->sku }} - {{ $prod->unitOfMeasure->symbol }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-2 px-2 overflow-hidden">
                                    <select name="items[{{ $index }}][tax_rate_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[160px] max-w-full truncate po-tax-select font-mono">
                                        @foreach ($taxRates ?? [] as $slab)
                                            <option value="{{ $slab->id }}"
                                                    data-rate="{{ (float)$slab->rate }}"
                                                    {{ (isset($row['tax_rate_id']) && $row['tax_rate_id'] == $slab->id) || (!isset($row['tax_rate_id']) && $slab->is_default) ? 'selected' : '' }}>
                                                {{ $slab->name }} ({{ number_format($slab->rate, 0) }}%)
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-2 px-2 text-center">
                                    <input type="number" step="0.0001" min="0.0001" name="items[{{ $index }}][ordered_quantity]" value="{{ number_format((float)($row['ordered_quantity'] ?? 1), 4, '.', '') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full min-w-[90px] text-center font-mono font-bold text-amber-400 po-qty-input">
                                </td>
                                <td class="py-2 px-2 text-right">
                                    <input type="number" step="0.0001" min="0" name="items[{{ $index }}][unit_price]" value="{{ number_format((float)($row['unit_price'] ?? 0), 4, '.', '') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full min-w-[110px] text-right font-mono po-price-input">
                                </td>
                                <td class="py-2 px-3 text-right">
                                    <div class="po-line-total font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">0.00</div>
                                    <div class="po-line-tax-hint text-[10px] theme-muted font-mono">+0.00 tax</div>
                                </td>
                                <td class="py-2 px-1 text-center">
                                    <button type="button" class="remove-po-item-btn text-rose-400 hover:text-rose-300 font-bold p-1 rounded transition-colors cursor-pointer" title="Remove Line">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Live Dynamic Calculation Summary --}}
            <div class="p-3 bg-black/5 dark:bg-white/5 rounded-lg border border-inherit mt-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="theme-muted text-[11px] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                    <span>Statutory GST tax snapshots stored on order confirmation ensure immutable vendor ledger reconciliation.</span>
                </div>
                <div class="flex items-center gap-4 font-mono text-xs">
                    <div>Materials Net: <strong id="po-net-subtotal" class="text-slate-900 dark:text-slate-100 font-bold">{{ $currencySymbol }}0.00</strong></div>
                    <span class="text-slate-400">•</span>
                    <div>Input GST Tax: <strong id="po-tax-total" class="text-indigo-400 font-bold">{{ $currencySymbol }}0.00</strong></div>
                    <span class="text-slate-400">•</span>
                    <div>Estimated PO Total: <strong id="po-grand-total" class="text-amber-400 font-bold text-sm">{{ $currencySymbol }}0.00</strong></div>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('purchasing.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                @can('purchasing.order.manage')
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Generate Draft PO</button>
                @endcan
            </div>
        </x-card>
    </form>

    {{-- Template for dynamic rows --}}
    <template id="po-item-row-template">
        <tr class="po-item-row hover:bg-slate-500/5 transition-colors">
            <td class="py-2 px-3 overflow-hidden">
                <select name="items[INDEX][product_id]" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[280px] max-w-full truncate searchable-select po-product-select" data-searchable="true">
                    <option value="">Select Material...</option>
                    @foreach ($products as $prod)
                        <option value="{{ $prod->id }}"
                                data-cost="{{ (float)($prod->standard_cost ?? 0) }}"
                                data-default-tax="{{ $prod->tax_rate_id ?? '' }}"
                                data-default-tax-id="{{ $prod->tax_rate_id ?? '' }}">
                            {{ $prod->name }} ({{ $prod->sku }} - {{ $prod->unitOfMeasure->symbol }})
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 overflow-hidden">
                <select name="items[INDEX][tax_rate_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[160px] max-w-full truncate po-tax-select font-mono">
                    @foreach ($taxRates ?? [] as $slab)
                        <option value="{{ $slab->id }}"
                                data-rate="{{ (float)$slab->rate }}"
                                {{ $slab->is_default ? 'selected' : '' }}>
                            {{ $slab->name }} ({{ number_format($slab->rate, 0) }}%)
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 text-center">
                <input type="number" step="0.0001" min="0.0001" name="items[INDEX][ordered_quantity]" value="1.0000" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full min-w-[90px] text-center font-mono font-bold text-amber-400 po-qty-input">
            </td>
            <td class="py-2 px-2 text-right">
                <input type="number" step="0.0001" min="0" name="items[INDEX][unit_price]" value="0.0000" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full min-w-[110px] text-right font-mono po-price-input">
            </td>
            <td class="py-2 px-3 text-right">
                <div class="po-line-total font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">0.00</div>
                <div class="po-line-tax-hint text-[10px] theme-muted font-mono">+0.00 tax</div>
            </td>
            <td class="py-2 px-1 text-center">
                <button type="button" class="remove-po-item-btn text-rose-400 hover:text-rose-300 font-bold p-1 rounded transition-colors cursor-pointer" title="Remove Line">&times;</button>
            </td>
        </tr>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const currency = "{{ $currencySymbol }}";
            const tableBody = document.getElementById('po-items-table-body');
            const itemTemplate = document.getElementById('po-item-row-template');
            const addItemBtn = document.getElementById('add-po-item-btn');

            function calculateRow(row) {
                const qtyInput = row.querySelector('.po-qty-input');
                const priceInput = row.querySelector('.po-price-input');
                const taxSelect = row.querySelector('.po-tax-select');
                const totalDisplay = row.querySelector('.po-line-total');
                const taxHint = row.querySelector('.po-line-tax-hint');

                const qty = parseFloat(qtyInput?.value) || 0;
                const price = parseFloat(priceInput?.value) || 0;
                const subtotal = qty * price;

                const selectedTaxOpt = taxSelect?.options[taxSelect.selectedIndex];
                const taxRate = parseFloat(selectedTaxOpt?.dataset.rate || 0);
                const taxAmount = subtotal * (taxRate / 100);
                const lineTotal = subtotal + taxAmount;

                if (totalDisplay) {
                    totalDisplay.textContent = lineTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                if (taxHint) {
                    taxHint.textContent = `+${currency}${taxAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${taxRate}%)`;
                }

                return { subtotal, taxAmount, lineTotal };
            }

            function recalculateTotals() {
                let netSubtotal = 0;
                let taxTotal = 0;
                let grandTotal = 0;

                document.querySelectorAll('.po-item-row').forEach(row => {
                    const res = calculateRow(row);
                    netSubtotal += res.subtotal;
                    taxTotal += res.taxAmount;
                    grandTotal += res.lineTotal;
                });

                document.getElementById('po-net-subtotal').textContent = currency + netSubtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('po-tax-total').textContent = currency + taxTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('po-grand-total').textContent = currency + grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            if (tableBody) {
                tableBody.addEventListener('input', (e) => {
                    if (e.target.matches('.po-qty-input, .po-price-input')) {
                        recalculateTotals();
                    }
                });

                tableBody.addEventListener('change', (e) => {
                    if (e.target.matches('.po-tax-select')) {
                        recalculateTotals();
                    }

                    if (e.target.matches('select[name*="[product_id]"]')) {
                        const select = e.target;
                        const selectedOpt = select.options[select.selectedIndex];
                        if (selectedOpt && selectedOpt.value !== '') {
                            const row = select.closest('tr');
                            if (row) {
                                const priceInput = row.querySelector('.po-price-input');
                                if (priceInput && (parseFloat(priceInput.value || 0) === 0 || selectedOpt.dataset.cost)) {
                                    priceInput.value = parseFloat(selectedOpt.dataset.cost || 0).toFixed(4);
                                }
                                const defaultTax = selectedOpt.getAttribute('data-default-tax');
                                const taxSelect = row.querySelector('.po-tax-select');
                                if (taxSelect && defaultTax) {
                                    taxSelect.value = defaultTax;
                                }
                                recalculateTotals();
                            }
                        }
                    }
                });

                tableBody.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-po-item-btn')) {
                        const rows = tableBody.querySelectorAll('.po-item-row');
                        if (rows.length > 1) {
                            e.target.closest('.po-item-row').remove();
                            recalculateTotals();
                        } else {
                            alert('A Purchase Order must contain at least one line item.');
                        }
                    }
                });
            }

            if (addItemBtn && tableBody && itemTemplate) {
                addItemBtn.addEventListener('click', () => {
                    const index = tableBody.querySelectorAll('.po-item-row').length;
                    const clone = itemTemplate.content.cloneNode(true);
                    const html = clone.firstElementChild.outerHTML.replaceAll('INDEX', index);
                    tableBody.insertAdjacentHTML('beforeend', html);
                    recalculateTotals();
                });
            }

            recalculateTotals();
        });
    </script>
</x-layouts.app>