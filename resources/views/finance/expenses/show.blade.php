<x-layouts.app :title="'Expense Claim ' . $claim->claim_number">
    <div class="space-y-6" x-data="{ 
        approveModalOpen: false, 
        rejectModalOpen: false, 
        disburseModalOpen: false,
        previewModalOpen: false,
        previewSrc: '',
        previewTitle: '',
        previewType: 'image',
        previewDownloadUrl: '',
        openReceipt(url, title) {
            this.previewSrc = url;
            this.previewDownloadUrl = url;
            this.previewTitle = title;
            const ext = url.split('.').pop().toLowerCase().split('?')[0];
            this.previewType = (ext === 'pdf') ? 'pdf' : 'image';
            this.previewModalOpen = true;
        }
    }" @keydown.window.escape="previewModalOpen = false">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('finance.expenses.index') }}" class="hover:text-emerald-500 transition-colors">Expense Desk</a>
                    <span>/</span>
                    <span>Claims Audit</span>
                    <span>/</span>
                    <span class="text-emerald-500">{{ $claim->claim_number }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $claim->claim_number }}
                    </h1>
                    @php
                        $statusBadge = [
                            'draft' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                            'submitted' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20',
                            'approved' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20',
                            'rejected' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20',
                            'reimbursed' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
                        ];
                    @endphp
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg {{ $statusBadge[$claim->status] ?? 'bg-slate-100' }}">
                        {{ strtoupper($claim->status) }}
                    </span>
                    @if($claim->serviceTicket)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            </svg>
                            Linked: {{ $claim->serviceTicket->ticket_number }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Audit Actions Cockpit -->
            <div class="flex flex-wrap items-center gap-2">
                @if($claim->status === 'submitted')
                    @can('expenses.approve')
                        <button @click="approveModalOpen = true" 
                                class="px-4 py-2 rounded-xl text-sm font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md shadow-blue-600/20 transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Approve Claim
                        </button>

                        <button @click="rejectModalOpen = true" 
                                class="px-4 py-2 rounded-xl text-sm font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-md shadow-rose-600/20 transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Reject Claim
                        </button>
                    @endcan
                @elseif($claim->status === 'approved')
                    @can('expenses.reimburse')
                        <button @click="disburseModalOpen = true" 
                                class="px-4 py-2 rounded-xl text-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Disburse Payment (₹{{ number_format($claim->total_approved_amount, 2) }})
                        </button>
                    @endcan
                @endif

                @if($claim->canBeEdited() || auth()->user()?->isAdmin())
                    @can('expenses.create')
                        <a href="{{ route('finance.expenses.edit', $claim) }}" 
                           class="px-3.5 py-2 rounded-xl text-sm font-semibold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:hover:bg-indigo-900 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-colors flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit Claim
                        </a>
                    @endcan
                @endif

                @if($claim->canBeDeleted() || auth()->user()?->isAdmin())
                    @can('expenses.create')
                        <form action="{{ route('finance.expenses.destroy', $claim) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense claim? This action cannot be undone.');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-2 rounded-xl text-sm font-semibold border border-rose-200 dark:border-rose-900/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                Delete
                            </button>
                        </form>
                    @endcan
                @endif

                <a href="{{ route('finance.expenses.index') }}" 
                   class="px-3.5 py-2 rounded-xl text-sm font-medium border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 transition-colors">
                    Back to Ledger
                </a>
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

        <!-- Bento Grid: Claim Overview & Employee Context -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Claimant Profile Card -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        {{ $claim->is_company_direct ? 'Payee & Outlay Channel' : 'Claimant Profile' }}
                    </h3>
                    @if($claim->is_company_direct)
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300 border border-purple-200">
                            Company Direct
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if($claim->is_company_direct)
                        <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center font-bold text-base border border-purple-500/20">
                            🏢
                        </div>
                        <div>
                            <div class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $claim->payee_vendor_name ?: 'Company Direct Vendor' }}
                            </div>
                            <div class="text-xs text-slate-500">
                                Method: {{ ucwords(str_replace('_', ' ', $claim->payment_method ?? 'Direct Bank Transfer')) }}
                            </div>
                        </div>
                    @else
                        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-base border border-emerald-500/20">
                            {{ substr($claim->employee?->first_name ?? 'E', 0, 1) }}{{ substr($claim->employee?->last_name ?? '', 0, 1) }}
                        </div>
                        <div>
                            <div class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $claim->employee?->first_name }} {{ $claim->employee?->last_name }}
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $claim->employee?->department?->name ?? 'Staff' }} &bull; {{ $claim->employee?->employee_code ?? 'EMP-'.$claim->employee_id }}
                            </div>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-xs space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Expense Date:</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $claim->claim_date->format('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Lodged By:</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $claim->creator?->name ?? 'System' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Timestamp:</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $claim->created_at->format('d M Y, H:i') }}</span>
                    </div>
                </div>
            </div>

            <!-- Purpose & Job Link Card -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Business Purpose & Job Context
                </h3>

                <div>
                    <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $claim->title }}</div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 italic">
                        "{{ $claim->purpose ?? 'No specific memo provided' }}"
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                    @if($claim->serviceTicket)
                        <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-slate-800 dark:text-slate-200 space-y-1">
                            <div class="font-bold text-amber-600 dark:text-amber-400 flex items-center justify-between">
                                <span>Attached Breakdown Work Order</span>
                                <a href="{{ route('services.tickets.show', $claim->serviceTicket) }}" class="underline">View &rarr;</a>
                            </div>
                            <div>Job #: <strong>{{ $claim->serviceTicket->ticket_number }}</strong></div>
                            <div>Machine: {{ $claim->serviceTicket->machine_name }}</div>
                            <div>Client: {{ $claim->serviceTicket->customer?->name }}</div>
                        </div>
                    @else
                        <div class="text-slate-400 italic">No breakdown service job linked (General operational claim).</div>
                    @endif
                </div>
            </div>

            <!-- Audit Status & Disbursement Card -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Audit & Payment Disposition
                </h3>

                <div class="space-y-2 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Claimed Total:</span>
                        <span class="text-sm font-mono font-bold text-slate-900 dark:text-white">
                            ₹{{ number_format($claim->total_claimed_amount, 2) }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Approved Total:</span>
                        <span class="text-sm font-mono font-bold text-emerald-600 dark:text-emerald-400">
                            ₹{{ number_format($claim->total_approved_amount, 2) }}
                        </span>
                    </div>

                    @if($claim->status === 'approved' || $claim->status === 'reimbursed')
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-1">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Audited By:</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $claim->approver?->name ?? 'System Admin' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Approved At:</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $claim->approved_at?->format('d M Y, H:i') }}</span>
                            </div>
                        </div>
                    @endif

                    @if($claim->status === 'reimbursed')
                        <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 space-y-1 mt-2">
                            <div class="font-bold flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Disbursed & Reimbursed
                            </div>
                            <div>Ref: <span class="font-mono">{{ $claim->payment_reference ?? 'N/A' }}</span></div>
                            <div>Date: {{ $claim->reimbursed_at?->format('d M Y') }}</div>
                        </div>
                    @elseif($claim->status === 'rejected')
                        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 space-y-1 mt-2">
                            <div class="font-bold">Claim Rejected</div>
                            <div class="italic">"{{ $claim->rejection_reason }}"</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Itemized Receipts & Voucher Lines Table -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Itemized Expenses & Verified Receipts
            </h2>

            <div class="erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Description / Merchant</th>
                            <th class="py-3 px-4">Invoice / Rec #</th>
                            <th class="py-3 px-4 text-right">Claimed (₹)</th>
                            <th class="py-3 px-4 text-center">Receipt File</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($claim->items as $item)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4 text-xs font-medium text-slate-600 dark:text-slate-400">
                                    {{ $item->expense_date->format('d M Y') }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                        {{ $item->category?->name ?? 'General' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $item->description }}</div>
                                    @if($item->merchant_name)
                                        <div class="text-xs text-slate-400">Merchant: {{ $item->merchant_name }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs font-mono text-slate-500">
                                    {{ $item->receipt_number ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white">
                                    ₹{{ number_format($item->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->receipt_path)
                                        @php
                                            $receiptUrl = asset('storage/' . $item->receipt_path);
                                            $isPdf = str_ends_with(strtolower($item->receipt_path), '.pdf');
                                        @endphp
                                        <div class="inline-flex items-center gap-1 justify-center">
                                            <button type="button" 
                                                    @click="openReceipt('{{ $receiptUrl }}', 'Receipt: {{ addslashes($item->description) }} — ₹{{ number_format($item->amount, 2) }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold {{ $isPdf ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20' }} transition-colors cursor-pointer">
                                                @if($isPdf)
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                                    </svg>
                                                    Audit PDF
                                                @else
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    Inspect Receipt
                                                @endif
                                            </button>
                                            <a href="{{ $receiptUrl }}" target="_blank" download
                                               title="Download original receipt file"
                                               class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">No receipt attached</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Financial Grand Summary -->
            <div class="flex justify-end pt-2">
                <div class="w-full sm:w-80 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>Total Claimed Amount:</span>
                        <span class="font-mono font-semibold">₹{{ number_format($claim->total_claimed_amount, 2) }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex justify-between text-sm font-bold text-slate-900 dark:text-white">
                        <span>Approved Audit Amount:</span>
                        <span class="font-mono text-emerald-500">₹{{ number_format($claim->total_approved_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= AUDIT MODALS ======================= -->

        <!-- 1. Approve Claim Modal -->
        <div x-show="approveModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="approveModalOpen = false"
             @keydown.escape.window="approveModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Approve Expense Claim
                    </h3>
                    <button @click="approveModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('finance.expenses.approve', $claim) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="approved_amount" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Approved Reimbursement Amount (₹)
                        </label>
                        <input type="number" step="0.01" min="0.01" name="approved_amount" id="approved_amount"
                               value="{{ $claim->total_claimed_amount }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono font-bold focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Defaults to total claimed amount (₹{{ number_format($claim->total_claimed_amount, 2) }}). You may adjust if disallowing specific lines.</p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="approveModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md shadow-blue-600/20 cursor-pointer">
                            Confirm Approval
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. Reject Claim Modal -->
        <div x-show="rejectModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="rejectModalOpen = false"
             @keydown.escape.window="rejectModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Reject Expense Claim
                    </h3>
                    <button @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('finance.expenses.reject', $claim) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="rejection_reason" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Rejection Justification <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" required
                                  placeholder="Specify audit findings (e.g. Missing valid GST receipt for hotel stay, policy limit exceeded...)"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="rejectModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-md shadow-rose-600/20 cursor-pointer">
                            Reject Claim
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. Disburse Payment Modal -->
        <div x-show="disburseModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="disburseModalOpen = false"
             @keydown.escape.window="disburseModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Disburse Reimbursement Payment
                    </h3>
                    <button @click="disburseModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('finance.expenses.disburse', $claim) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="payment_reference" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Bank / NEFT / IMPS Reference # <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="payment_reference" id="payment_reference" required
                               placeholder="e.g. UTR-HDFC-98241087"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="reimbursement_notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Disbursement Notes (Optional)
                        </label>
                        <input type="text" name="reimbursement_notes" id="reimbursement_notes"
                               placeholder="e.g. Credited directly to employee HDFC salary account"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="disburseModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 cursor-pointer">
                            Disburse ₹{{ number_format($claim->total_approved_amount, 2) }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 4. Interactive Receipt Lightbox Viewer Modal -->
        <div x-show="previewModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/80 backdrop-blur-md flex items-center justify-center"
             @click.self="previewModalOpen = false"
             @keydown.escape.window="previewModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" style="display: none;">
            <div @click.stop class="w-full max-w-4xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
                <!-- Lightbox Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40">
                    <div class="flex items-center gap-2 max-w-lg truncate">
                        <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-500">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white truncate" x-text="previewTitle">
                            Expense Receipt Audit
                        </h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <a :href="previewDownloadUrl" target="_blank" download
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Download
                        </a>
                        <a :href="previewSrc" target="_blank"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            Popout
                        </a>
                        <button type="button" @click="previewModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 text-lg leading-none font-bold">
                            &times;
                        </button>
                    </div>
                </div>

                <!-- Lightbox Viewer Canvas -->
                <div class="p-4 bg-slate-950/20 flex-1 overflow-auto flex items-center justify-center min-h-[400px]">
                    <!-- Image Viewer -->
                    <template x-if="previewType === 'image'">
                        <div class="text-center">
                            <img :src="previewSrc" alt="Expense Receipt" 
                                 class="max-h-[72vh] max-w-full rounded-xl object-contain shadow-xl mx-auto border border-slate-200/20">
                        </div>
                    </template>

                    <!-- PDF Viewer -->
                    <template x-if="previewType === 'pdf'">
                        <div class="w-full h-full flex flex-col">
                            <iframe :src="previewSrc" class="w-full h-[72vh] rounded-xl border border-slate-200 dark:border-slate-800 bg-white" frameborder="0"></iframe>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
