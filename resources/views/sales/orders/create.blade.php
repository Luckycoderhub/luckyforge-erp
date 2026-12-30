<x-layouts.app title="Create Sales Order" :breadcrumbs="['Sales' => '#', 'Orders' => route('sales.orders.index'), 'New SO' => '']">
    <form method="POST" action="{{ route('sales.orders.store') }}" class="space-y-4 max-w-7xl mx-auto">
        @csrf

        {{-- Customer & Contract Dates --}}
        <x-card title="Commercial Order Header" subtitle="Specify customer account, order date, and promised fulfillment schedule">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">SO Number *</label>
                    <input type="text" name="so_number" value="{{ old('so_number', 'SO-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Customer Account *</label>
                    <select name="customer_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full searchable-select" data-searchable="true">
                        <option value="">Select Customer...</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }} ({{ $cust->partner_number }})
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
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Delivery Due Date</label>
                    <input type="date" name="delivery_due_date" value="{{ old('delivery_due_date', date('Y-m-d', strtotime('+10 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Commercial Notes</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Standard 30% advance deposit terms" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
            </div>
        </x-card>

        {{-- Dynamic Items Repeater with Fixed Layout & Tax Slab Selectors --}}
        <x-card title="Order Line Items" subtitle="Sellable physical goods, warranty policies, order volumes, GST tax slabs, and line amounts">
            <x-slot:headerAction>
                <button type="button" id="add-so-item-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1.5 rounded-lg text-xs flex items-center gap-1.5 shadow-xs cursor-pointer transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Product Line</span>
                </button>
            </x-slot:headerAction>

            <div class="w-full erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800 my-4">
                <table class="w-full min-w-[1120px] text-left border-collapse">
                    <thead class="bg-slate-100/90 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[300px] min-w-[280px]">Product Description *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[200px] min-w-[180px]">Warranty Policy</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[180px] min-w-[160px]">GST Tax Slab</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[110px] min-w-[95px] text-center">Order Qty *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[130px] min-w-[120px] text-right">Unit Price ({{ $currencySymbol }}) *</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[120px] min-w-[110px] text-right">Tax Amount</th>
                            <th class="py-3 px-3 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[130px] min-w-[120px] text-right">Line Total</th>
                            <th class="py-3 px-3 text-center text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 w-[60px] min-w-[50px]">Action</th>
                        </tr>
                    </thead>
                    <tbody id="so-items-table-body" class="divide-y divide-slate-200 dark:divide-slate-800">
                        <tr class="so-item-row item-row hover:bg-slate-500/5 transition-colors">
                            <td class="py-2 px-3 overflow-hidden">
                                <select name="items[0][product_id]" required onchange="handleProductChange(this)" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[260px] max-w-full truncate searchable-select so-product-select product-select" data-searchable="true">
                                    <option value="">Select Product...</option>
                                    @foreach ($sellableProducts as $prod)
                                        <option value="{{ $prod->id }}"
                                                data-price="{{ (float)$prod->selling_price }}"
                                                data-default-warranty="{{ $prod->warranty_plan_id ?? '' }}"
                                                data-default-tax="{{ $prod->tax_rate_id ?? '' }}"
                                                data-default-tax-id="{{ $prod->tax_rate_id ?? '' }}"
                                                {{ old('items.0.product_id') == $prod->id ? 'selected' : '' }}>
                                            {{ $prod->name }} ({{ $prod->sku }} - {{ $prod->unitOfMeasure->symbol }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 px-2 overflow-hidden">
                                <select name="items[0][warranty_plan_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[160px] max-w-full truncate so-warranty-select warranty-select">
                                    <option value="">No Warranty Coverage</option>
                                    @foreach ($warrantyPlans as $plan)
                                        <option value="{{ $plan->id }}" {{ old('items.0.warranty_plan_id') == $plan->id ? 'selected' : '' }}>
                                            {{ $plan->name }} ({{ $plan->code }} &bull; {{ $plan->duration_months }}m)
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 px-2 overflow-hidden">
                                <select name="items[0][tax_rate_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[140px] max-w-full truncate so-tax-select tax-select font-mono">
                                    @foreach ($taxRates ?? [] as $slab)
                                        <option value="{{ $slab->id }}"
                                                data-rate="{{ (float)$slab->rate }}"
                                                {{ (old('items.0.tax_rate_id') == $slab->id || ($slab->is_default && !old('items.0.tax_rate_id'))) ? 'selected' : '' }}>
                                            {{ $slab->name }} ({{ number_format($slab->rate, 0) }}%)
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 px-2 text-center">
                                <input type="number" step="0.0001" min="0.0001" name="items[0][ordered_quantity]" value="{{ old('items.0.ordered_quantity', '1.0000') }}" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[85px] text-center font-mono font-bold so-qty-input qty-input">
                            </td>
                            <td class="py-2 px-2 text-right">
                                <input type="number" step="0.0001" min="0" name="items[0][unit_price]" value="{{ old('items.0.unit_price', '0.0000') }}" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[105px] text-right font-mono font-bold text-emerald-400 so-price-input price-input">
                            </td>
                            <td class="py-2 px-3 text-right">
                                <div class="so-line-tax-hint text-xs theme-muted font-mono">+0.00 tax</div>
                            </td>
                            <td class="py-2 px-3 text-right">
                                <div class="so-line-total line-total font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">0.00</div>
                            </td>
                            <td class="py-2 px-1 text-center">
                                <button type="button" class="remove-so-item-btn text-rose-400 hover:text-rose-300 font-bold p-1 rounded transition-colors cursor-pointer" title="Remove Line">&times;</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Live Dynamic Calculation Summary --}}
            <div class="p-3 bg-black/5 dark:bg-white/5 rounded-lg border border-inherit mt-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="theme-muted text-[11px] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Line totals include immutable statutory Central, State, and Integrated GST calculations.</span>
                </div>
                <div class="flex items-center gap-4 font-mono text-xs">
                    <div>Items Subtotal: <strong id="so-net-subtotal" class="text-slate-900 dark:text-slate-100 font-bold">{{ $currencySymbol }}0.00</strong></div>
                    <span class="text-slate-400">•</span>
                    <div>Total Tax: <strong id="so-tax-total" class="text-indigo-400 font-bold">{{ $currencySymbol }}0.00</strong></div>
                    <span class="text-slate-400">•</span>
                    <div>Estimated Grand Total: <strong id="so-grand-total" class="text-emerald-400 font-bold text-sm">{{ $currencySymbol }}0.00</strong></div>
                </div>
            </div>
        </x-card>

        {{-- Direct Commercial Services & Add-Ons --}}
        <x-card title="Order Commercial Services & Direct Add-Ons" subtitle="Add non-inventory commercial services, commissioning, installation, or logistics fees directly to the order">
            <x-slot:headerAction>
                <button type="button" id="add-so-service-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1 rounded text-xs flex items-center gap-1 shadow-xs cursor-pointer">
                    <span>+ Add Service Charge</span>
                </button>
            </x-slot:headerAction>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-2 w-5/12">Commercial Service / Add-On *</th>
                            <th class="py-2 px-2 text-right w-3/12">Service Charge ({{ $currencySymbol }}) *</th>
                            <th class="py-2 px-2 w-4/12">Notes / Scope</th>
                            <th class="py-2 px-2 text-center w-10">Action</th>
                        </tr>
                    </thead>
                    <tbody id="so-services-table-body" class="divide-y divide-inherit">
                        {{-- Added dynamically via JavaScript --}}
                    </tbody>
                </table>
                <div id="no-services-prompt" class="text-center py-4 text-xs theme-muted border-t border-dashed border-inherit mt-1">
                    No commercial service charges added. Click <strong>+ Add Service Charge</strong> to include on-site commissioning, installation, or logistics add-ons.
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('sales.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Generate Sales Order</button>
            </div>
        </x-card>
    </form>

    {{-- Line Item Template for JavaScript repeater --}}
    <template id="so-item-row-template">
        <tr class="so-item-row item-row hover:bg-slate-500/5 transition-colors">
            <td class="py-2 px-3 overflow-hidden">
                <select name="items[INDEX][product_id]" required onchange="handleProductChange(this)" class="theme-input rounded px-2 py-1.5 text-xs w-full max-w-full truncate searchable-select so-product-select product-select" data-searchable="true">
                    <option value="">Select Product...</option>
                    @foreach ($sellableProducts as $prod)
                        <option value="{{ $prod->id }}"
                                data-price="{{ (float)$prod->selling_price }}"
                                data-default-warranty="{{ $prod->warranty_plan_id ?? '' }}"
                                data-default-tax="{{ $prod->tax_rate_id ?? '' }}"
                                data-default-tax-id="{{ $prod->tax_rate_id ?? '' }}">
                            {{ $prod->name }} ({{ $prod->sku }} - {{ $prod->unitOfMeasure->symbol }})
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 overflow-hidden">
                <select name="items[INDEX][warranty_plan_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[160px] max-w-full truncate so-warranty-select warranty-select">
                    <option value="">No Warranty Coverage</option>
                    @foreach ($warrantyPlans as $plan)
                        <option value="{{ $plan->id }}">
                            {{ $plan->name }} ({{ $plan->code }} &bull; {{ $plan->duration_months }}m)
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 overflow-hidden">
                <select name="items[INDEX][tax_rate_id]" class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[140px] max-w-full truncate so-tax-select tax-select font-mono">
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
                <input type="number" step="0.0001" min="0.0001" name="items[INDEX][ordered_quantity]" value="1.0000" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[85px] text-center font-mono font-bold so-qty-input qty-input">
            </td>
            <td class="py-2 px-2 text-right">
                <input type="number" step="0.0001" min="0" name="items[INDEX][unit_price]" value="0.0000" required class="theme-input rounded px-2 py-1.5 text-xs w-full min-w-[105px] text-right font-mono font-bold text-emerald-400 so-price-input price-input">
            </td>
            <td class="py-2 px-3 text-right">
                <div class="so-line-tax-hint text-xs theme-muted font-mono">+0.00 tax</div>
            </td>
            <td class="py-2 px-3 text-right">
                <div class="so-line-total line-total font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">0.00</div>
            </td>
            <td class="py-2 px-1 text-center">
                <button type="button" class="remove-so-item-btn text-rose-400 hover:text-rose-300 font-bold p-1 rounded transition-colors cursor-pointer" title="Remove Line">&times;</button>
            </td>
        </tr>
    </template>

    {{-- Service Item Template --}}
    <template id="so-service-row-template">
        <tr class="so-service-row">
            <td class="py-2 px-2">
                <input type="text" name="services[INDEX][service_name]" placeholder="e.g. On-Site Calibration & Commissioning" required class="theme-input rounded px-2 py-1 text-xs w-full">
            </td>
            <td class="py-2 px-2 text-right">
                <input type="number" step="0.0001" name="services[INDEX][charge_amount]" value="0.0000" required class="theme-input rounded px-2 py-1 text-xs w-full text-right font-mono so-service-charge">
            </td>
            <td class="py-2 px-2">
                <input type="text" name="services[INDEX][notes]" placeholder="e.g. 2-day on-site deployment" class="theme-input rounded px-2 py-1 text-xs w-full">
            </td>
            <td class="py-2 px-2 text-center">
                <button type="button" class="remove-so-service-btn text-rose-400 hover:text-rose-300 font-bold px-1.5 py-0.5 rounded cursor-pointer">&times;</button>
            </td>
        </tr>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const currency = "{{ $currencySymbol }}";
            const itemsTableBody = document.getElementById('so-items-table-body');
            const itemTemplate = document.getElementById('so-item-row-template');
            const addItemBtn = document.getElementById('add-so-item-btn');

            function calculateRow(row) {
                const qtyInput = row.querySelector('.so-qty-input') || row.querySelector('.qty-input');
                const priceInput = row.querySelector('.so-price-input') || row.querySelector('.price-input');
                const taxSelect = row.querySelector('.so-tax-select') || row.querySelector('.tax-select');
                const totalDisplay = row.querySelector('.so-line-total') || row.querySelector('.line-total');
                const taxHint = row.querySelector('.so-line-tax-hint');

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

                document.querySelectorAll('.so-item-row').forEach(row => {
                    const res = calculateRow(row);
                    netSubtotal += res.subtotal;
                    taxTotal += res.taxAmount;
                    grandTotal += res.lineTotal;
                });

                document.querySelectorAll('.so-service-charge').forEach(input => {
                    const val = parseFloat(input.value) || 0;
                    grandTotal += val;
                });

                document.getElementById('so-net-subtotal').textContent = currency + netSubtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('so-tax-total').textContent = currency + taxTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('so-grand-total').textContent = currency + grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function handleProductChange(selectElem) {
                const row = selectElem.closest('.item-row') || selectElem.closest('.so-item-row');
                if (!row) return;
                const selectedOpt = selectElem.options[selectElem.selectedIndex];
                if (!selectedOpt || !selectedOpt.value) return;

                // 1. Explicitly set input value
                const rawPrice = selectedOpt.getAttribute('data-price') || '0';
                const priceInput = row.querySelector('.price-input') || row.querySelector('.so-price-input');
                if (priceInput) {
                    priceInput.value = parseFloat(rawPrice).toFixed(2);
                }

                // 2. Auto-fill Warranty
                const warrantyId = selectedOpt.getAttribute('data-default-warranty');
                const warrantySelect = row.querySelector('.warranty-select') || row.querySelector('.so-warranty-select');
                if (warrantySelect && warrantyId) {
                    warrantySelect.value = warrantyId;
                }

                // 3. Auto-fill Tax Slab
                const taxId = selectedOpt.getAttribute('data-default-tax-id') || selectedOpt.getAttribute('data-default-tax');
                const taxSelect = row.querySelector('.tax-select') || row.querySelector('.so-tax-select');
                if (taxSelect && taxId) {
                    taxSelect.value = taxId;
                }

                calculateRow(row);
                recalculateTotals();
            }

            window.handleProductChange = handleProductChange;
            window.calculateRowTotals = function(elem) {
                const row = elem ? (elem.closest('.item-row') || elem.closest('.so-item-row')) : null;
                if (row) {
                    calculateRow(row);
                }
                recalculateTotals();
            };

            // Line items event listeners
            if (itemsTableBody) {
                itemsTableBody.addEventListener('input', (e) => {
                    if (e.target.matches('.so-qty-input, .qty-input, .so-price-input, .price-input')) {
                        recalculateTotals();
                    }
                });

                itemsTableBody.addEventListener('change', (e) => {
                    if (e.target.matches('.so-tax-select, .tax-select')) {
                        recalculateTotals();
                    }

                    if (e.target.matches('select[name*="[product_id]"]')) {
                        handleProductChange(e.target);
                    }
                });

                itemsTableBody.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-so-item-btn')) {
                        const rows = itemsTableBody.querySelectorAll('.so-item-row');
                        if (rows.length > 1) {
                            e.target.closest('.so-item-row').remove();
                            recalculateTotals();
                        } else {
                            alert('A Sales Order must contain at least one line item.');
                        }
                    }
                });
            }

            // Add new line item
            if (addItemBtn && itemsTableBody && itemTemplate) {
                addItemBtn.addEventListener('click', () => {
                    const index = itemsTableBody.querySelectorAll('.so-item-row').length;
                    const clone = itemTemplate.content.cloneNode(true);
                    const html = clone.firstElementChild.outerHTML.replaceAll('INDEX', index);
                    itemsTableBody.insertAdjacentHTML('beforeend', html);
                    recalculateTotals();
                });
            }

            // Services Repeater
            const addServiceBtn = document.getElementById('add-so-service-btn');
            const servicesTableBody = document.getElementById('so-services-table-body');
            const serviceTemplate = document.getElementById('so-service-row-template');
            const noServicesPrompt = document.getElementById('no-services-prompt');

            function updateServicesPrompt() {
                if (servicesTableBody && noServicesPrompt) {
                    noServicesPrompt.style.display = servicesTableBody.children.length === 0 ? 'block' : 'none';
                }
            }

            if (addServiceBtn && servicesTableBody && serviceTemplate) {
                addServiceBtn.addEventListener('click', () => {
                    const index = servicesTableBody.children.length;
                    const clone = serviceTemplate.content.cloneNode(true);
                    const html = clone.firstElementChild.outerHTML.replaceAll('INDEX', index);
                    servicesTableBody.insertAdjacentHTML('beforeend', html);
                    updateServicesPrompt();
                    recalculateTotals();
                });

                servicesTableBody.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-so-service-btn')) {
                        e.target.closest('.so-service-row').remove();
                        updateServicesPrompt();
                        recalculateTotals();
                    }
                });

                servicesTableBody.addEventListener('input', (e) => {
                    if (e.target.matches('.so-service-charge')) {
                        recalculateTotals();
                    }
                });
            }

            updateServicesPrompt();
            recalculateTotals();
        });
    </script>
</x-layouts.app>