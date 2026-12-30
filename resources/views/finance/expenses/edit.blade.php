<x-layouts.app :title="'Edit Expense Claim #' . $claim->claim_number">
    <div class="space-y-6" x-data="expenseForm()">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('finance.expenses.index') }}" class="hover:text-emerald-500 transition-colors">Expense Desk</a>
                    <span>/</span>
                    <a href="{{ route('finance.expenses.show', $claim->id) }}" class="hover:text-emerald-500 transition-colors">#{{ $claim->claim_number }}</a>
                    <span>/</span>
                    <span class="text-emerald-500">Edit Claim</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-3">
                    <span class="p-2 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    Edit Expense Claim #{{ $claim->claim_number }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Modify expense claim headers, line items, vouchers, or attached invoices before audit sign-off.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('finance.expenses.show', $claim->id) }}" 
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    View Claim
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-sm">
                <div class="font-bold mb-1">Please correct the following errors:</div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('finance.expenses.update', $claim->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Header Claim Info Bento -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Claimant & Operational Payee Details
                    </h2>

                    <!-- Expense Nature Switcher -->
                    <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800 rounded-xl text-xs font-semibold">
                        <button type="button" @click="isCompanyDirect = false"
                                :class="!isCompanyDirect ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                            👤 Employee Reimbursement
                        </button>
                        <button type="button" @click="isCompanyDirect = true"
                                :class="isCompanyDirect ? 'bg-purple-600 text-white font-bold shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                            🏢 Company Direct Expense
                        </button>
                    </div>
                </div>

                <input type="hidden" name="is_company_direct" :value="isCompanyDirect ? '1' : '0'">

                <!-- Employee Mode -->
                <div x-show="!isCompanyDirect" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="employee_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Claimant Employee <span class="text-rose-500">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" :required="!isCompanyDirect"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="">-- Select Claimant Employee --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ (old('employee_id', $claim->employee_id) == $emp->id) ? 'selected' : '' }}>
                                    {{ $emp->first_name }} {{ $emp->last_name }} ({{ $emp->department?->name ?? 'Staff' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="service_ticket_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Related Job Card (Optional)
                        </label>
                        <select name="service_ticket_id" id="service_ticket_id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="">-- General / Non-Job Outlay --</option>
                            @foreach($serviceTickets as $t)
                                <option value="{{ $t->id }}" {{ (old('service_ticket_id', $claim->service_ticket_id) == $t->id) ? 'selected' : '' }}>
                                    {{ $t->ticket_number }} - {{ $t->machine_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="claim_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Claim Date <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="claim_date" id="claim_date" required
                               value="{{ old('claim_date', $claim->claim_date ? $claim->claim_date->format('Y-m-d') : date('Y-m-d')) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="disbursement_mode" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Disbursement Route
                        </label>
                        <select name="disbursement_mode" id="disbursement_mode"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="direct_bank" {{ old('disbursement_mode', $claim->disbursement_mode) === 'direct_bank' ? 'selected' : '' }}>🏦 Direct Bank Transfer</option>
                            <option value="payroll" {{ old('disbursement_mode', $claim->disbursement_mode) === 'payroll' ? 'selected' : '' }}>💰 Monthly Payroll Payslip</option>
                            <option value="petty_cash" {{ old('disbursement_mode', $claim->disbursement_mode) === 'petty_cash' ? 'selected' : '' }}>💵 Petty Cash Imprest</option>
                        </select>
                    </div>
                </div>

                <!-- Company Direct Mode -->
                <div x-show="isCompanyDirect" x-cloak class="p-4 rounded-xl bg-purple-500/5 border border-purple-500/20 space-y-4">
                    <div class="flex items-center gap-2 text-xs font-bold text-purple-600 dark:text-purple-400">
                        <span>⚡ Company Direct Operational Outlay</span>
                        <span class="text-[11px] font-normal text-slate-500">— Paid directly from company accounts.</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Payee / Vendor / Utility Provider <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="payee_vendor_name" value="{{ old('payee_vendor_name', $claim->payee_vendor_name) }}"
                                   :required="isCompanyDirect" placeholder="e.g. Adani Electricity / Shopfloor Landlord / Bosch Tools"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Direct Payment Method
                            </label>
                            <select name="payment_method"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none">
                                <option value="bank_transfer" {{ old('payment_method', $claim->payment_method) === 'bank_transfer' ? 'selected' : '' }}>Corporate Bank Transfer / RTGS</option>
                                <option value="corporate_card" {{ old('payment_method', $claim->payment_method) === 'corporate_card' ? 'selected' : '' }}>Company Corporate Credit/Debit Card</option>
                                <option value="petty_cash" {{ old('payment_method', $claim->payment_method) === 'petty_cash' ? 'selected' : '' }}>Petty Cash Imprest Voucher</option>
                                <option value="cheque" {{ old('payment_method', $claim->payment_method) === 'cheque' ? 'selected' : '' }}>Account Payee Cheque</option>
                                <option value="upi" {{ old('payment_method', $claim->payment_method) === 'upi' ? 'selected' : '' }}>Corporate UPI / Digital Payment</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Payment / Expense Date <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="claim_date" required
                                   value="{{ old('claim_date', $claim->claim_date ? $claim->claim_date->format('Y-m-d') : date('Y-m-d')) }}"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="title" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Claim Title / Header <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="title" id="title" required
                               placeholder="e.g. Travel & Tooling Expenses - Pune Client Machine Breakdown"
                               value="{{ old('title', $claim->title) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Business Justification / Purpose
                        </label>
                        <input type="text" name="description" id="description"
                               placeholder="e.g. On-site emergency CNC repair travel, toll tax, local accommodation"
                               value="{{ old('description', $claim->description) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Itemized Outlays / Expense Receipts Dynamic Table -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Itemized Expense Receipts & Vouchers
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Update line items, amount, merchant details, or upload updated receipt vouchers.
                        </p>
                    </div>

                    <button type="button" @click="addLine()" 
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition-all flex items-center gap-1.5 self-start sm:self-auto cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Expense Row
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="(line, index) in lines" :key="index">
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 space-y-3 relative">
                            <input type="hidden" :name="`items[${index}][id]`" x-model="line.id">

                            <div class="flex items-center justify-between pb-2 border-b border-slate-200 dark:border-slate-700">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1">
                                    Line #<span x-text="index + 1"></span>
                                </span>
                                <button type="button" @click="removeLine(index)" x-show="lines.length > 1"
                                        class="text-xs font-semibold text-rose-500 hover:text-rose-700 flex items-center gap-1 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Category *</label>
                                    <select :name="`items[${index}][expense_category_id]`" required x-model="line.expense_category_id"
                                            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                        <option value="">-- Choose Category --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Expense Date *</label>
                                    <input type="date" :name="`items[${index}][expense_date]`" required x-model="line.expense_date"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Description / Bill Memo *</label>
                                    <input type="text" :name="`items[${index}][description]`" required x-model="line.description"
                                           placeholder="e.g. Taxi fare to client factory / Hotel overnight stay"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Claimed Amount (₹) *</label>
                                    <input type="number" step="0.01" min="0.01" :name="`items[${index}][amount]`" required x-model.number="line.amount"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-mono font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Vendor / Merchant</label>
                                    <input type="text" :name="`items[${index}][merchant_name]`" x-model="line.merchant_name"
                                           placeholder="e.g. Uber / Indian Oil / Hotel Ginger"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Tax Amount (₹)</label>
                                    <input type="number" step="0.01" min="0" :name="`items[${index}][tax_amount]`" x-model.number="line.tax_amount"
                                           placeholder="0.00"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Replace Receipt (PDF/Img)</label>
                                    <input type="file" :name="`items[${index}][receipt]`" accept="image/*,.pdf"
                                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:outline-none file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-semibold file:bg-emerald-500/10 file:text-emerald-600">
                                    <template x-if="line.receipt_path">
                                        <div class="mt-1 flex items-center gap-1.5 text-[10px] text-emerald-600 dark:text-emerald-400">
                                            <span>✓ Existing voucher attached</span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Total Amount Summary Card -->
                <div class="flex justify-end pt-3">
                    <div class="w-full sm:w-80 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 space-y-2">
                        <div class="flex justify-between text-xs text-slate-600 dark:text-slate-400">
                            <span>Itemized Rows Count:</span>
                            <span class="font-bold" x-text="lines.length"></span>
                        </div>
                        <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex justify-between text-sm font-bold text-slate-900 dark:text-white">
                            <span>Total Claim Amount:</span>
                            <span class="font-mono text-emerald-500 text-base" x-text="'₹' + totalAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('finance.expenses.show', $claim->id) }}" 
                   class="px-5 py-2.5 rounded-xl text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    Cancel
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 rounded-xl font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-600/25 transition-all text-sm flex items-center gap-2 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <script>
        function expenseForm() {
            const rawItems = @json($claim->items);
            const initialLines = (rawItems && rawItems.length > 0) ? rawItems.map(item => ({
                id: item.id || '',
                expense_category_id: item.expense_category_id || '',
                expense_date: item.expense_date ? item.expense_date.substring(0, 10) : '{{ date('Y-m-d') }}',
                description: item.description || '',
                amount: parseFloat(item.amount) || 0.00,
                tax_amount: parseFloat(item.tax_amount) || 0.00,
                merchant_name: item.merchant_name || '',
                receipt_path: item.receipt_path || ''
            })) : [
                {
                    id: '',
                    expense_category_id: '',
                    expense_date: '{{ date('Y-m-d') }}',
                    description: '',
                    amount: 0.00,
                    tax_amount: 0.00,
                    merchant_name: '',
                    receipt_path: ''
                }
            ];

            return {
                isCompanyDirect: {{ $claim->is_company_direct ? 'true' : 'false' }},
                lines: initialLines,
                addLine() {
                    this.lines.push({
                        id: '',
                        expense_category_id: '',
                        expense_date: '{{ date('Y-m-d') }}',
                        description: '',
                        amount: 0.00,
                        tax_amount: 0.00,
                        merchant_name: '',
                        receipt_path: ''
                    });
                },
                removeLine(index) {
                    if (this.lines.length > 1) {
                        this.lines.splice(index, 1);
                    }
                },
                get totalAmount() {
                    return this.lines.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
                }
            };
        }
    </script>
</x-layouts.app>
