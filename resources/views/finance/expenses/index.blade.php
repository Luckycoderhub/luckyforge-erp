<x-layouts.app :title="'Employee Expense Claims & Audit Desk'">
    <div class="space-y-6" x-data="{ 
        categoryModalOpen: false, 
        filtersOpen: {{ request()->hasAny(['status', 'employee_id']) ? 'true' : 'false' }},
        activeCategoryTab: 'list',
        editCatId: null,
        editCatName: '',
        editCatCode: '',
        editCatDescription: '',
        editCatMaxLimit: '',
        editCatRequiresReceipt: true,
        editCatIsActive: true,
        openEdit(cat) {
            this.editCatId = cat.id;
            this.editCatName = cat.name;
            this.editCatCode = cat.code;
            this.editCatDescription = cat.description || '';
            this.editCatMaxLimit = cat.max_limit || '';
            this.editCatRequiresReceipt = !!cat.requires_receipt;
            this.editCatIsActive = !!cat.is_active;
            this.activeCategoryTab = 'edit';
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('finance.index') }}" class="hover:text-emerald-500 transition-colors">Finance & Billing</a>
                    <span>/</span>
                    <span class="text-emerald-500">Expense Management</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-3">
                    <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                    Employee Expense Claims & Reimbursements
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Audit technician travel outlays, project petty cash vouchers, client visit reimbursements, and payment disbursements.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-semibold bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-all text-sm shadow-xs">
                    Print / PDF
                </button>
                <button type="button" data-export-table="expense-claims-table" data-export-filename="expense_claims.csv"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-semibold bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-all text-sm shadow-xs">
                    Export CSV
                </button>
                @can('expenses.reimburse')
                <a href="{{ route('finance.expenses.payout-batch', request()->query()) }}" 
                   title="Export Bank NEFT/RTGS Batch CSV for Approved Reimbursements"
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-semibold bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-all text-sm shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Bank Payout Batch
                </a>
                @endcan

                @can('expenses.categories.access')
                <button @click="categoryModalOpen = true; activeCategoryTab = 'list'" type="button"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl font-semibold bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-all text-sm shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    Manage Categories
                </button>
                @endcan

                @can('expenses.create')
                <a href="{{ route('finance.expenses.create') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-600/25 transition-all text-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Lodge New Claim
                </a>
                @endcan
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-sm font-semibold flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        <!-- KPI Metrics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Pending Audit -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Submitted (Pending Audit)</div>
                        <div class="text-2xl font-bold text-amber-500 mt-1">{{ $stats['pending_count'] }}</div>
                        <div class="text-xs font-mono text-slate-500 mt-0.5">₹{{ number_format($stats['pending_amount'], 2) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center border border-amber-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Approved Awaiting Reimbursement -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Approved (Unpaid)</div>
                        <div class="text-2xl font-bold text-blue-500 mt-1">{{ $stats['approved_count'] }}</div>
                        <div class="text-xs font-mono text-slate-500 mt-0.5">₹{{ number_format($stats['approved_amount'], 2) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center border border-blue-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Reimbursed Disbursed -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Reimbursed Disbursed</div>
                        <div class="text-2xl font-bold text-emerald-500 mt-1">{{ $stats['reimbursed_count'] }}</div>
                        <div class="text-xs font-mono text-slate-500 mt-0.5">₹{{ number_format($stats['reimbursed_amount'], 2) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center border border-emerald-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Category Master Count -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Active Policy Categories</div>
                        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ $categories->count() }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Travel, Fuel, Lodging & Meals</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center border border-indigo-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        @php
            $expenseStatusChartOptions = [
                'chart' => ['type' => 'line', 'height' => 280],
                'series' => [
                    ['name' => 'Claims', 'type' => 'column', 'data' => [(int) $stats['pending_count'], (int) $stats['approved_count'], (int) $stats['reimbursed_count']]],
                    ['name' => 'Approved value (₹)', 'type' => 'line', 'data' => [0, (float) $stats['approved_amount'], (float) $stats['reimbursed_amount']]],
                ],
                'xaxis' => ['categories' => ['Submitted', 'Approved unpaid', 'Reimbursed']],
                'colors' => ['#f59e0b', '#6366f1'],
                'stroke' => ['curve' => 'smooth', 'width' => [0, 3]],
                'plotOptions' => ['bar' => ['borderRadius' => 4, 'columnWidth' => '42%']],
                'dataLabels' => ['enabled' => false],
                'yaxis' => [
                    ['title' => ['text' => 'Claims'], 'min' => 0, 'forceNiceScale' => true],
                    ['title' => ['text' => 'Approved amount (₹)'], 'opposite' => true, 'min' => 0, 'forceNiceScale' => true],
                ],
                'grid' => ['strokeDashArray' => 4],
            ];
        @endphp
        <x-card title="Expense claims by status" subtitle="Current claim counts and approved amounts; this is a register snapshot, not a cashflow trend" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$expenseStatusChartOptions" label="Current expense claim counts and approved amounts by status" />
        </x-card>

        <!-- Filter & Search Bar -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm" data-print-hide>
            <form action="{{ route('finance.expenses.index') }}" method="GET" class="space-y-3">
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search claim # or purpose..."
                           class="min-w-0 flex-1 px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                        Search
                    </button>
                    <button type="button" @click="filtersOpen = !filtersOpen"
                            :aria-expanded="filtersOpen.toString()"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        Filters
                        @if(request()->hasAny(['status', 'employee_id']))
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1.5 py-0.5 text-[10px] font-mono text-white" aria-label="Active filters">
                                {{ count(array_filter([request('status'), request('employee_id')])) }}
                            </span>
                        @endif
                    </button>
                </div>

                <div x-show="filtersOpen" x-collapse x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                    <select name="status" 
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Submitted (Pending Audit)</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="reimbursed" {{ request('status') === 'reimbursed' ? 'selected' : '' }}>Reimbursed Disbursed</option>
                    </select>
                    <select name="employee_id" 
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->first_name }} {{ $emp->last_name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="submit" 
                                class="flex-1 py-2 rounded-xl bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                            Apply Filter
                        </button>
                        @if(request()->hasAny(['search', 'status', 'employee_id']))
                            <a href="{{ route('finance.expenses.index') }}" 
                               class="inline-flex items-center justify-center px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Claims Ledger Table -->
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="erp-table-scroll">
                <table id="expense-claims-table" class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4">Claim Reference</th>
                            <th class="py-3.5 px-4">Employee</th>
                            <th class="py-3.5 px-4">Claim Title / Purpose</th>
                            <th class="py-3.5 px-4">Related Service Ticket</th>
                            <th class="py-3.5 px-4 text-right">Claimed (₹)</th>
                            <th class="py-3.5 px-4 text-right">Approved (₹)</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th data-export-exclude class="py-3.5 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($claims as $claim)
                            @php
                                $statusBadge = [
                                    'draft' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                                    'submitted' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20',
                                    'approved' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20',
                                    'rejected' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20',
                                    'reimbursed' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('finance.expenses.show', $claim) }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:underline">
                                        {{ $claim->claim_number }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">{{ $claim->claim_date->format('d M Y') }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($claim->is_company_direct)
                                        <div class="font-semibold text-slate-900 dark:text-white flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded text-[9.5px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300 border border-purple-200">Company Direct</span>
                                            <span>{{ $claim->payee_vendor_name ?: 'Company Direct' }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ ucwords(str_replace('_', ' ', $claim->payment_method ?? 'Direct Outlay')) }}</div>
                                    @else
                                        <div class="font-semibold text-slate-900 dark:text-white">
                                            {{ $claim->employee?->first_name }} {{ $claim->employee?->last_name }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">{{ $claim->employee?->department?->name ?? 'Staff' }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-medium text-slate-900 dark:text-white truncate max-w-xs">{{ $claim->title }}</div>
                                    <div class="text-xs text-slate-400 truncate max-w-xs">{{ $claim->purpose }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($claim->serviceTicket)
                                        <a href="{{ route('services.tickets.show', $claim->serviceTicket) }}" 
                                           class="inline-flex items-center gap-1 text-xs font-mono font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                            </svg>
                                            {{ $claim->serviceTicket->ticket_number }}
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">General Expense</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 dark:text-white">
                                    ₹{{ number_format($claim->total_claimed_amount, 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                                    ₹{{ number_format($claim->total_approved_amount, 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-lg {{ $statusBadge[$claim->status] ?? 'bg-slate-100' }}">
                                        {{ strtoupper($claim->status) }}
                                    </span>
                                </td>
                                <td data-export-exclude class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('finance.expenses.show', $claim) }}" 
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition-colors" title="View details">
                                            View
                                        </a>
                                        @if($claim->canBeEdited() || auth()->user()?->isAdmin())
                                            @can('expenses.create')
                                                <a href="{{ route('finance.expenses.edit', $claim) }}" 
                                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:hover:bg-indigo-900 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-colors" title="Edit claim">
                                                    Edit
                                                </a>
                                            @endcan
                                        @endif
                                        @if($claim->canBeDeleted() || auth()->user()?->isAdmin())
                                            @can('expenses.create')
                                                <form action="{{ route('finance.expenses.destroy', $claim) }}" method="POST" onsubmit="return confirm('Delete this expense claim?');" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors cursor-pointer" title="Delete claim">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400 text-sm">
                                    No employee expense claims found.
                                    @can('expenses.create')
                                    <div class="mt-2">
                                        <a href="{{ route('finance.expenses.create') }}" class="text-emerald-500 font-bold hover:underline">
                                            + Submit first expense claim
                                        </a>
                                    </div>
                                    @endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($claims->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $claims->links() }}
                </div>
            @endif
        </div>

        <!-- ======================= EXPENSE CATEGORY ADMINISTRATION MODAL ======================= -->
        @can('expenses.categories.access')
        <div x-show="categoryModalOpen"
             x-cloak
             id="modal-expense-categories"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="categoryModalOpen = false"
             @keydown.escape.window="categoryModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-3xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <div class="p-2 rounded-xl bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Expense Category Administration</h3>
                            <p class="text-xs text-slate-500">Configure corporate expense policies, receipt rules, and budget limits.</p>
                        </div>
                    </div>
                    <button @click="categoryModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold">&times;</button>
                </div>

                <!-- Tabs Navigation -->
                <div class="flex border-b border-slate-200 dark:border-slate-800 text-xs font-semibold gap-2">
                    <button type="button" @click="activeCategoryTab = 'list'"
                            :class="activeCategoryTab === 'list' ? 'border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                            class="pb-2.5 px-3 transition-colors cursor-pointer">
                        Categories Registry ({{ $categories->count() }})
                    </button>
                    <button type="button" @click="activeCategoryTab = 'add'"
                            :class="activeCategoryTab === 'add' ? 'border-b-2 border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                            class="pb-2.5 px-3 transition-colors cursor-pointer">
                        + Add New Category
                    </button>
                    <button type="button" x-show="activeCategoryTab === 'edit'"
                            class="pb-2.5 px-3 border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400 cursor-pointer">
                        Edit Category
                    </button>
                </div>

                <!-- Tab 1: Categories List -->
                <div x-show="activeCategoryTab === 'list'" class="space-y-4">
                    <div class="erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="py-2.5 px-3">Code / Name</th>
                                    <th class="py-2.5 px-3">Description</th>
                                    <th class="py-2.5 px-3 text-right">Policy Limit</th>
                                    <th class="py-2.5 px-3 text-center">Receipt</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                    <th class="py-2.5 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($categories as $cat)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-slate-900 dark:text-white">{{ $cat->name }}</div>
                                            <div class="font-mono text-[10px] text-slate-400">{{ $cat->code }}</div>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400 max-w-xs truncate">
                                            {{ $cat->description ?: '—' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-700 dark:text-slate-300">
                                            {{ $cat->max_limit ? '₹' . number_format($cat->max_limit, 2) : 'No Cap' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if($cat->requires_receipt)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400">Mandatory</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500">Optional</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if($cat->is_active)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Active</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400">Disabled</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right space-x-1">
                                            <button type="button" @click="openEdit(@js($cat->only(['id', 'name', 'code', 'description', 'max_limit', 'requires_receipt', 'is_active'])))"
                                                    class="px-2 py-1 rounded text-[11px] font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20 transition-colors">
                                                Edit
                                            </button>
                                            <form action="{{ route('finance.expenses.categories.toggle', $cat->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" 
                                                        class="px-2 py-1 rounded text-[11px] font-semibold {{ $cat->is_active ? 'bg-amber-500/10 text-amber-600 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20' }} transition-colors">
                                                    {{ $cat->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('finance.expenses.categories.destroy', $cat->id) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Permanently delete category \'{{ $cat->name }}\'?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="px-2 py-1 rounded text-[11px] font-semibold bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 transition-colors">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-400">No categories found. Click "+ Add New Category" to establish one.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 2: Add Category Form -->
                <div x-show="activeCategoryTab === 'add'" class="space-y-4">
                    <form action="{{ route('finance.expenses.categories.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Category Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="name" required placeholder="e.g. Client Site Meals, Machinery Parts"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Identifier Code (Optional)
                                </label>
                                <input type="text" name="code" placeholder="e.g. EXP-MEALS (Auto-generated if empty)"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono uppercase focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Per-Claim Policy Limit (₹) (Optional)
                                </label>
                                <input type="number" step="0.01" min="0" name="max_limit" placeholder="e.g. 5000.00"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                            <div class="flex items-center gap-6 pt-6">
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="requires_receipt" value="1" checked
                                           class="rounded border-slate-300 dark:border-slate-700 text-emerald-500 focus:ring-emerald-400">
                                    <span>Requires Receipt Attachment</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="is_active" value="1" checked
                                           class="rounded border-slate-300 dark:border-slate-700 text-emerald-500 focus:ring-emerald-400">
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Policy Description / Audit Rules
                            </label>
                            <textarea name="description" rows="2" placeholder="Policy details, acceptable merchants, documentation expectations..."
                                      class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="activeCategoryTab = 'list'"
                                    class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                                Back to List
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20">
                                Create Category
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tab 3: Edit Category Form -->
                <div x-show="activeCategoryTab === 'edit'" class="space-y-4">
                    <form :action="'{{ url('/finance/expenses/categories') }}/' + editCatId" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Category Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="name" x-model="editCatName" required
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Identifier Code <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="code" x-model="editCatCode" required
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono uppercase focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Per-Claim Policy Limit (₹)
                                </label>
                                <input type="number" step="0.01" min="0" name="max_limit" x-model="editCatMaxLimit" placeholder="Leave blank for no limit"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div class="flex items-center gap-6 pt-6">
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="requires_receipt" value="1" x-model="editCatRequiresReceipt"
                                           class="rounded border-slate-300 dark:border-slate-700 text-indigo-500 focus:ring-indigo-400">
                                    <span>Requires Receipt Attachment</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="is_active" value="1" x-model="editCatIsActive"
                                           class="rounded border-slate-300 dark:border-slate-700 text-indigo-500 focus:ring-indigo-400">
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Policy Description / Audit Rules
                            </label>
                            <textarea name="description" rows="2" x-model="editCatDescription"
                                      class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="activeCategoryTab = 'list'"
                                    class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-md shadow-indigo-600/20">
                                Update Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan
    </div>
</x-layouts.app>
