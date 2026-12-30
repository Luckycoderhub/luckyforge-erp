<x-layouts.app title="Invoice: {{ $invoice->invoice_number }}" :breadcrumbs="['Sales' => '#', 'SO' => route('sales.orders.show', $invoice->sales_order_id), $invoice->invoice_number => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        {{-- Invoice Status Header --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $invoice->invoice_number }}</span>
                        <x-badge type="{{ $invoice->status->value === 'paid' ? 'success' : 'warning' }}">
                            {{ $invoice->status->label() }}
                        </x-badge>
                    </div>
                    <p class="text-sm font-semibold">Customer: {{ $invoice->customer->name }} ({{ $invoice->customer->partner_number }})</p>
                    <p class="theme-muted text-[11px] font-mono">Date: {{ $invoice->invoice_date->format('Y-m-d') }} | Linked to SO: {{ $invoice->salesOrder->so_number }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('documents.invoice.pdf', $invoice->id) }}" target="_blank" class="group theme-card px-2.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5">
                        <x-animated-icon name="download" size="14" interaction="click-replay" class="text-indigo-400" />
                        <span>Print / View PDF</span>
                    </a>
                    <a href="{{ route('documents.invoice.pdf', ['id' => $invoice->id, 'download' => 1]) }}" class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                        <x-animated-icon name="download" size="14" interaction="click-replay" class="text-white" />
                        <span>Download PDF</span>
                    </a>
                    @can('deliveries.reprint.request')
                    <button type="button" onclick="document.getElementById('reprint-modal').classList.remove('hidden')" class="group bg-amber-600 hover:bg-amber-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                        <x-animated-icon name="refresh" size="14" interaction="click-replay" class="text-white" />
                        <span>Request Reprint Authorization</span>
                    </button>
                    @endcan
                    @can('finance.credit_note.create')
                    <a href="{{ route('finance.credit-notes.create', ['invoice_id' => $invoice->id]) }}" class="group bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-2.5 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                        <x-animated-icon name="plus" size="14" interaction="click-replay" class="text-white" />
                        <span>Issue Credit Note</span>
                    </a>
                    @endcan
                </div>
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-3 text-right">
                    @if ((float)$invoice->subtotal_amount > 0)
                        <div class="theme-card px-3 py-1.5 rounded border">
                            <span class="text-[10px] theme-muted uppercase block">Subtotal</span>
                            <span class="font-bold font-mono text-sm">{{ $currencySymbol }}{{ number_format((float)$invoice->subtotal_amount, 2) }}</span>
                        </div>
                    @endif
                    @if ((float)$invoice->tax_amount > 0)
                        <div class="theme-card px-3 py-1.5 rounded border">
                            <span class="text-[10px] text-indigo-400 uppercase block">GST ({{ number_format((float)$invoice->tax_rate, 2) }}%)</span>
                            <span class="font-bold font-mono text-sm text-indigo-400">{{ $currencySymbol }}{{ number_format((float)$invoice->tax_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="theme-card px-3 py-1.5 rounded border">
                        <span class="text-[10px] theme-muted uppercase block">Total Invoiced</span>
                        <span class="font-bold font-mono text-sm">{{ $currencySymbol }}{{ number_format((float)$invoice->total_amount, 2) }}</span>
                    </div>
                    <div class="theme-card px-3 py-1.5 rounded border">
                        <span class="text-[10px] text-amber-400 uppercase block">Balance Due</span>
                        <span class="font-bold font-mono text-sm text-amber-400">{{ $currencySymbol }}{{ number_format((float)$invoice->balance_due, 2) }}</span>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- GST E-Invoice & E-Way Bill Compliance Status Card --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs {{ $invoice->einvoice_status === 'generated' || ($invoice->einvoice_status === 'failed' && $invoice->einvoice_error) ? 'pb-3 border-b border-inherit' : '' }}">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600/10 text-indigo-500 flex items-center justify-center shrink-0 border border-indigo-500/20">
                        <x-animated-icon name="shield" size="18" interaction="hover" class="text-indigo-500" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs font-bold tracking-tight text-slate-100 uppercase">GST E-Invoice & E-Way Bill Compliance</h3>
                            @if ($invoice->einvoice_status === 'generated')
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    IRN Active & Signed
                                </span>
                            @elseif ($invoice->einvoice_status === 'failed')
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30 flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                    Transmission Failed
                                </span>
                            @elseif ($invoice->einvoice_status === 'cancelled')
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-500/10 text-slate-400 border border-slate-500/30">
                                    Cancelled
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                                    Pending Govt Registration
                                </span>
                            @endif
                        </div>
                        <p class="theme-muted text-[11px] mt-0.5">IRP Schema INV-01 with digital QR signature and carrier consignment tracking.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($invoice->einvoice_status === 'generated' && !empty($invoice->irn))
                        @php
                            $isWithin24h = $invoice->ack_date ? $invoice->ack_date->diffInHours(now()) <= 24 : true;
                        @endphp
                        @if ($isWithin24h)
                            @can('invoices.einvoice.cancel')
                            <button type="button" onclick="document.getElementById('cancel-irn-modal').classList.remove('hidden')" class="group bg-rose-500/10 hover:bg-rose-600 border border-rose-500/30 text-rose-400 hover:text-white font-medium px-3 py-1.5 rounded text-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                                <x-animated-icon name="alert-circle" size="14" interaction="click-replay" class="text-rose-400" />
                                <span>Cancel IRN (24h)</span>
                            </button>
                            @endcan
                        @endif
                    @endif

                    @if ($invoice->einvoice_status !== 'cancelled')
                        @can('invoices.einvoice.generate')
                        <form method="POST" action="{{ route('sales.invoices.einvoice', $invoice->id) }}">
                            @csrf
                            <button type="submit" class="group bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                                <x-animated-icon name="refresh" size="14" interaction="click-replay" class="text-white" />
                                <span>{{ $invoice->einvoice_status === 'generated' ? 'Re-generate / Refresh E-Invoice' : 'Generate Govt E-Invoice & E-Way Bill' }}</span>
                            </button>
                        </form>
                        @endcan
                    @endif
                </div>
            </div>

            @if ($invoice->einvoice_status === 'cancelled')
                <div class="mt-3 p-2.5 rounded bg-slate-800 border border-slate-700 text-slate-300 text-xs flex items-start gap-2">
                    <x-animated-icon name="alert-circle" size="16" class="text-slate-400 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-slate-200 block">E-Invoice IRN Cancelled</span>
                        <span class="text-[11px] text-slate-400">This Government IRN was officially cancelled within the 24-hour statutory window. Under GST rules, a cancelled IRN cannot be reused or re-registered. Any financial adjustments must now be processed via Credit / Debit Notes.</span>
                    </div>
                </div>
            @endif

            @if ($invoice->einvoice_status === 'failed' && $invoice->einvoice_error)
                <div class="mt-3 p-2.5 rounded bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs flex items-start gap-2">
                    <x-animated-icon name="alert-circle" size="16" interaction="loop" class="text-rose-400 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold block">IRP Submission Error</span>
                        <span class="font-mono text-[11px]">{{ $invoice->einvoice_error }}</span>
                    </div>
                </div>
            @endif

            @if ($invoice->einvoice_status === 'generated')
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-3 pt-1 text-xs">
                    <div class="theme-card p-2.5 rounded border border-inherit">
                        <span class="text-[10px] theme-muted uppercase block font-semibold">IRN (Invoice Ref)</span>
                        <div class="flex items-center justify-between gap-1 mt-0.5">
                            <span class="font-mono text-[10.5px] text-indigo-400 truncate font-semibold" title="{{ $invoice->irn }}">{{ substr($invoice->irn, 0, 16) }}...{{ substr($invoice->irn, -8) }}</span>
                            <button type="button" onclick="navigator.clipboard.writeText('{{ $invoice->irn }}')" title="Copy Full IRN" class="text-slate-400 hover:text-indigo-400 p-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="theme-card p-2.5 rounded border border-inherit">
                        <span class="text-[10px] theme-muted uppercase block font-semibold">IRP Acknowledgement</span>
                        <span class="font-mono font-bold text-slate-200 mt-0.5 block">{{ $invoice->ack_no ?: 'ACK-PENDING' }}</span>
                        <span class="text-[10px] theme-muted font-mono">{{ $invoice->ack_date ? $invoice->ack_date->format('Y-m-d H:i') : '' }}</span>
                    </div>

                    <div class="theme-card p-2.5 rounded border border-inherit">
                        <span class="text-[10px] theme-muted uppercase block font-semibold">E-Way Bill Number</span>
                        @if ($invoice->eway_bill_no)
                            <span class="font-mono font-bold text-emerald-400 mt-0.5 block">{{ $invoice->eway_bill_no }}</span>
                            <span class="text-[10px] theme-muted font-mono">Valid: {{ $invoice->eway_bill_valid_until ? $invoice->eway_bill_valid_until->format('Y-m-d') : 'Active' }}</span>
                        @else
                            <span class="theme-muted italic text-[11px] mt-0.5 block">Not Dispatched</span>
                        @endif
                    </div>

                    <div class="theme-card p-2.5 rounded border border-inherit flex items-center justify-between">
                        <div>
                            <span class="text-[10px] theme-muted uppercase block font-semibold">Digital Signature</span>
                            <span class="text-[10.5px] font-bold text-emerald-400 flex items-center gap-1 mt-0.5">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Signed QR Certified
                            </span>
                        </div>
                        <span class="px-2 py-1 rounded bg-black/10 dark:bg-white/10 font-mono text-[9px] theme-muted uppercase">IRP v1.04</span>
                    </div>
                </div>
            @endif
        </x-card>

        {{-- Document Reprint Governance & Duplicate Audit Ledger --}}
        <x-card title="Invoice Reprint Request & Approval Engine" subtitle="Formal authorization required to re-issue physical commercial tax invoices">
            <div class="space-y-3.5">
                @php
                    $requests = $invoice->reprintRequests->sortByDesc('created_at');
                    $pendingRequest = $requests->firstWhere('status', 'pending');
                @endphp

                @if($pendingRequest)
                    <div class="p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/10 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                                    Pending Manager Approval
                                </span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    Requested by {{ $pendingRequest->requestedBy->name ?? 'User' }} on {{ $pendingRequest->created_at->format('M d, Y H:i') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-700 dark:text-slate-300 italic">
                                &ldquo;{{ $pendingRequest->reason }}&rdquo;
                            </p>
                        </div>

                        @can('deliveries.reprint.approve')
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('sales.reprint-requests.approve', $pendingRequest->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3 py-1.5 rounded text-xs shadow-xs transition-colors cursor-pointer">
                                        &check; Approve Reprint
                                    </button>
                                </form>
                                <button type="button" onclick="openRejectModal({{ $pendingRequest->id }})" class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-3 py-1.5 rounded text-xs shadow-xs transition-colors cursor-pointer">
                                    &times; Reject
                                </button>
                            </div>
                        @else
                            <div class="text-[11px] theme-muted flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>Awaiting authorization from Sales Manager / Admin.</span>
                            </div>
                        @endcan
                    </div>
                @endif

                @if($requests->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2 px-3">Audit Status</th>
                                    <th class="py-2 px-3">Requested By</th>
                                    <th class="py-2 px-3">Reason / Justification</th>
                                    <th class="py-2 px-3">Reviewed By</th>
                                    <th class="py-2 px-3 text-right">Reprint Count</th>
                                    <th class="py-2 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @foreach($requests as $req)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2 px-3">
                                            @if($req->status === 'approved')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">
                                                    &check; Approved
                                                </span>
                                            @elseif($req->status === 'rejected')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30">
                                                    &times; Rejected
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30">
                                                    &bull; Pending
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3">
                                            <div class="font-medium text-slate-800 dark:text-slate-200">{{ $req->requestedBy->name ?? 'User' }}</div>
                                            <div class="theme-muted font-mono text-[10px]">{{ $req->created_at->format('M d, Y H:i') }}</div>
                                        </td>
                                        <td class="py-2 px-3 max-w-[200px] truncate" title="{{ $req->reason }}">
                                            {{ $req->reason }}
                                        </td>
                                        <td class="py-2 px-3">
                                            @if($req->approvedBy)
                                                <div class="font-medium text-slate-800 dark:text-slate-200">{{ $req->approvedBy->name }}</div>
                                                <div class="theme-muted font-mono text-[10px]">{{ $req->approved_at?->format('M d, Y H:i') }}</div>
                                                @if($req->approval_notes)
                                                    <div class="text-[10px] italic theme-muted">{{ $req->approval_notes }}</div>
                                                @endif
                                            @else
                                                <span class="theme-muted">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold">
                                            {{ $req->reprint_count }}
                                        </td>
                                        <td class="py-2 px-3 text-right">
                                            @if($req->status === 'approved')
                                                <a href="{{ route('documents.invoice.pdf', $invoice->id) }}" target="_blank" class="text-amber-600 dark:text-amber-400 hover:underline font-bold text-xs inline-flex items-center gap-1">
                                                    <span>Print Duplicate &rarr;</span>
                                                </a>
                                            @else
                                                <span class="theme-muted">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4 text-xs theme-muted">
                        No previous reprint requests recorded. Physical tax invoices require authorized manager approval prior to re-issuance.
                    </div>
                @endif
            </div>
        </x-card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Payment Registration Form --}}
            <x-card title="Register Settlement Payment" subtitle="Record customer remittance against outstanding balance">
                @if ($invoice->isCancelled())
                    <div class="p-4 rounded bg-rose-500/10 border border-rose-500/30 text-rose-400 text-center">
                        <span class="block font-bold">Invoice Cancelled (Void)</span>
                        <span class="text-[11px]">This invoice was voided/cancelled. No further payments or settlements may be posted against a cancelled invoice.</span>
                    </div>
                @elseif ($invoice->balance_due > 0)
                    @can('invoices.pay')
                    <form method="POST" action="{{ route('sales.invoices.pay', $invoice->id) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Payment Number *</label>
                            <input type="text" name="payment_number" value="PAY-{{ date('Ymd') }}-{{ rand(100, 999) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-semibold theme-muted uppercase">Payment Amount ({{ $currencySymbol }}) *</label>
                                <button type="button" onclick="document.getElementById('payment-amount-input').value = '{{ $invoice->balance_due }}'" class="text-[10.5px] text-emerald-400 hover:underline font-semibold cursor-pointer">
                                    Settle Full Balance ({{ $currencySymbol }}{{ number_format((float)$invoice->balance_due, 2) }})
                                </button>
                            </div>
                            <input type="number" id="payment-amount-input" step="0.0001" name="amount" value="{{ $invoice->balance_due }}" min="0.01" max="{{ round($invoice->balance_due, 4) + 0.0001 }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-emerald-400">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Payment Date *</label>
                                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="theme-input rounded px-2 py-1.5 text-xs w-full">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Method *</label>
                                <select name="payment_method" required class="theme-input rounded px-2 py-1.5 text-xs w-full">
                                    <option value="Wire Transfer">Wire Transfer</option>
                                    <option value="ACH / Bank">ACH / Bank</option>
                                    <option value="Credit Card">Credit Card</option>
                                    <option value="Cheque"> Cheque</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Reference / Transaction ID</label>
                            <input type="text" name="reference_number" placeholder="e.g. WIRE-884129" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        </div>

                        <button type="submit" class="group w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 rounded text-xs shadow-xs mt-2 cursor-pointer flex items-center justify-center gap-1.5">
                            <x-animated-icon name="check-circle" size="14" interaction="hover-replay" class="text-white" />
                            <span>Post Customer Remittance</span>
                        </button>
                    </form>
                    @else
                    <div class="p-4 rounded bg-black/5 dark:bg-white/5 border border-inherit text-center theme-muted text-xs">
                        Viewing settlement status only. Payment posting permissions required to record customer remittances.
                    </div>
                    @endcan
                @else
                    <div class="p-4 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-center">
                        <span class="block font-bold">Paid in Full</span>
                        <span class="text-[11px]">This invoice has been settled. Balance due is {{ $currencySymbol }}0.00.</span>
                    </div>
                @endif
            </x-card>

            {{-- Remittance Log --}}
            <x-card title="Payment Remittance History" subtitle="Audited transaction entries posted to cash ledger">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-inherit text-left text-xs">
                        <thead>
                            <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                <th class="py-2 px-2">Payment #</th>
                                <th class="py-2 px-2">Date</th>
                                <th class="py-2 px-2">Method</th>
                                <th class="py-2 px-2 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-inherit">
                            @forelse ($invoice->payments as $pay)
                                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                    <td class="py-2 px-2 font-mono text-indigo-400 font-semibold">{{ $pay->payment_number }}</td>
                                    <td class="py-2 px-2 font-mono text-slate-400 text-[11px]">{{ $pay->payment_date->format('Y-m-d') }}</td>
                                    <td class="py-2 px-2">{{ $pay->payment_method }}</td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-emerald-400">
                                        +{{ $currencySymbol }}{{ number_format((float)$pay->amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center theme-muted text-[11px]">
                                        No payments recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>

    {{-- Cancel IRN Modal --}}
    @if ($invoice->einvoice_status === 'generated' && !empty($invoice->irn))
        <div id="cancel-irn-modal" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
            <div class="theme-card border max-w-md w-full rounded-xl shadow-2xl p-5 relative">
                <div class="flex items-center justify-between pb-3 border-b border-inherit mb-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-100">Cancel Govt E-Invoice (IRN)</h3>
                            <p class="text-[11px] theme-muted">Statutory 24-Hour Cancellation Window</p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('cancel-irn-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-200 text-lg leading-none font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="p-2.5 rounded bg-amber-500/10 border border-amber-500/20 text-amber-300 text-[11px] mb-4">
                    <strong>Warning:</strong> Cancellation is irreversible on the NIC GST Portal. You cannot regenerate an IRN with the same invoice number once cancelled.
                </div>

                <form method="POST" action="{{ route('sales.invoices.cancel-einvoice', $invoice->id) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Cancellation Reason *</label>
                        <select name="reason" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="1">1 - Duplicate Invoice</option>
                            <option value="2">2 - Data Entry Mistake</option>
                            <option value="3" selected>3 - Order Cancelled by Customer</option>
                            <option value="4">4 - Others</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Remarks (Max 100 characters) *</label>
                        <input type="text" name="remarks" maxlength="100" value="Order Cancelled by Customer" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-inherit">
                        <button type="button" onclick="document.getElementById('cancel-irn-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium cursor-pointer">
                            Abort
                        </button>
                        <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs cursor-pointer flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Confirm IRN Cancellation</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Request Invoice Reprint Modal --}}
    <div id="reprint-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Request Invoice Reprint Authorization</h3>
                </div>
                <button type="button" onclick="document.getElementById('reprint-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <p class="text-xs theme-muted">
                Enterprise policy requires formal authorization before re-issuing physical commercial tax invoices. Approved reprints will carry an immutable <strong>DUPLICATE</strong> watermark and audit record.
            </p>

            <form method="POST" action="{{ route('sales.invoices.reprint-request', $invoice->id) }}" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Reason for Reprint *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Original physical paper destroyed, audit re-submission, etc." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="document.getElementById('reprint-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reject Invoice Reprint Modal --}}
    <div id="reject-reprint-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Reject Invoice Reprint Request</h3>
                </div>
                <button type="button" onclick="document.getElementById('reject-reprint-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <form id="reject-reprint-form" method="POST" action="" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Rejection Justification *</label>
                    <textarea name="approval_notes" rows="3" required placeholder="State reason for rejecting invoice reprint request..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="document.getElementById('reject-reprint-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer">
                        Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectModal(requestId) {
            const form = document.getElementById('reject-reprint-form');
            form.action = `/sales/reprint-requests/${requestId}/reject`;
            document.getElementById('reject-reprint-modal').classList.remove('hidden');
        }
    </script>
</x-layouts.app>