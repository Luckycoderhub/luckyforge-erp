<x-layouts.app :title="$creditNote->credit_note_number . ' | Credit &amp; Debit Notes'" :breadcrumbs="['Finance' => '#', 'Credit &amp; Debit Notes' => route('finance.credit-notes.index'), $creditNote->credit_note_number => '']">

    <div class="space-y-6">
        {{-- Breadcrumbs & Top Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs theme-muted">
                <a href="{{ route('finance.credit-notes.index') }}" class="hover:text-white transition-colors">Credit &amp; Debit Notes</a>
                <span>/</span>
                <span class="text-white font-mono font-medium">{{ $creditNote->credit_note_number }}</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('finance.credit-notes.index') }}" class="text-xs text-zinc-400 hover:text-white flex items-center gap-1">
                    <span>&larr; Back to Register</span>
                </a>
            </div>
        </div>

        {{-- Hero Header & Actions --}}
        <div class="theme-card p-6 rounded-xl border border-white/5 relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold text-white font-mono tracking-tight">{{ $creditNote->credit_note_number }}</h1>
                        @if($creditNote->isCredit())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                Credit Note (Outward Sales Adjustment)
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                                Debit Note (Supplemental Surcharge)
                            </span>
                        @endif

                        @if($creditNote->isApproved())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                ● Approved &amp; Posted
                            </span>
                        @elseif($creditNote->isCancelled())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                ✕ Cancelled / Void
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                ⏳ Draft (Pending Approval)
                            </span>
                        @endif
                    </div>
                    <p class="text-xs theme-muted">
                        Statutory reference against Invoice <a href="{{ route('sales.invoices.show', $creditNote->invoice_id) }}" class="text-indigo-400 hover:underline font-mono">{{ $creditNote->invoice?->invoice_number }}</a> &bull; Issued on {{ $creditNote->issue_date?->format('d M Y') ?? 'N/A' }}
                    </p>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2">
                    {{-- PDF Print / Download Button --}}
                    <a href="{{ route('documents.credit-note.pdf', $creditNote->id) }}" target="_blank" class="px-3.5 py-2 bg-white/5 hover:bg-white/10 text-white rounded-lg text-xs font-medium border border-white/10 flex items-center gap-1.5 transition-colors">
                        <x-animated-icon name="download" size="14" class="text-white" />
                        <span>Statutory PDF</span>
                    </a>

                    @if($creditNote->isDraft())
                        {{-- Approve & Post Button --}}
                        @can('finance.credit_note.approve')
                            <form action="{{ route('finance.credit-notes.approve', $creditNote->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to approve this {{ $creditNote->note_type }} note? This will post ledger adjustments and restore returned inventory.')">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold shadow-lg shadow-emerald-600/20 flex items-center gap-1.5 transition-all hover:scale-[1.02] active:scale-[0.98]">
                                    <x-animated-icon name="check" size="14" class="text-white" />
                                    <span>Approve &amp; Post Ledger</span>
                                </button>
                            </form>
                        @endcan

                        {{-- Cancel Draft Button --}}
                        @can('finance.credit_note.approve')
                            <form action="{{ route('finance.credit-notes.cancel', $creditNote->id) }}" method="POST" onsubmit="return confirm('Void this note?')">
                                @csrf
                                <button type="submit" class="px-3 py-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 rounded-lg text-xs font-medium border border-rose-500/20 transition-colors">
                                    Void Note
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if($creditNote->isApproved())
                        {{-- GST E-Invoice Generate Button --}}
                        @if(!$creditNote->isEinvoiceGenerated())
                            @can('finance.credit_note.einvoice')
                                <form action="{{ route('finance.credit-notes.einvoice', $creditNote->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-semibold shadow-lg shadow-indigo-600/20 flex items-center gap-1.5 transition-all">
                                        <x-animated-icon name="receipt" size="14" class="text-white" />
                                        <span>Generate E-Invoice IRN</span>
                                    </button>
                                </form>
                            @endcan
                        @endif

                        {{-- Cancel Note Button --}}
                        @can('finance.credit_note.approve')
                            <form action="{{ route('finance.credit-notes.cancel', $creditNote->id) }}" method="POST" onsubmit="return confirm('WARNING: Cancelling an approved credit/debit note will revert ledger adjustments and void statutory filings. Continue?')">
                                @csrf
                                <button type="submit" class="px-3 py-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 rounded-lg text-xs font-medium border border-rose-500/20 transition-colors">
                                    Cancel Note
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>

        {{-- Bento Details Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Card 1: Statutory & Reference Info --}}
            <div class="theme-card p-5 rounded-xl border border-white/5 space-y-3">
                <h3 class="text-xs font-semibold text-white uppercase tracking-wider flex items-center gap-1.5">
                    <x-animated-icon name="doc" size="14" class="text-indigo-400" />
                    <span>Statutory Reference</span>
                </h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="theme-muted">Original Invoice:</span>
                        <a href="{{ route('sales.invoices.show', $creditNote->invoice_id) }}" class="font-mono text-indigo-400 hover:underline">
                            {{ $creditNote->invoice?->invoice_number }}
                        </a>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">Invoice Date:</span>
                        <span class="font-mono text-zinc-300">{{ $creditNote->invoice?->invoice_date?->format('d M Y') ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">Statutory Reason:</span>
                        <span class="font-medium text-white">{{ $creditNote->reason_code ?? 'Sales Return' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">Reason Detail:</span>
                        <span class="text-zinc-300 max-w-[180px] text-right truncate" title="{{ $creditNote->reason }}">{{ $creditNote->reason }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">Created By:</span>
                        <span class="text-zinc-300">{{ $creditNote->creator?->name ?? 'System' }}</span>
                    </div>
                    @if($creditNote->approver)
                        <div class="flex justify-between">
                            <span class="theme-muted">Approved By:</span>
                            <span class="text-emerald-400">{{ $creditNote->approver->name }} ({{ $creditNote->approved_at?->format('d M H:i') }})</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Card 2: Commercial Customer Information --}}
            <div class="theme-card p-5 rounded-xl border border-white/5 space-y-3">
                <h3 class="text-xs font-semibold text-white uppercase tracking-wider flex items-center gap-1.5">
                    <x-animated-icon name="users" size="14" class="text-emerald-400" />
                    <span>Customer &amp; GSTIN</span>
                </h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <div class="font-semibold text-white">{{ $creditNote->customer?->name ?? 'N/A' }}</div>
                        <div class="text-[11px] theme-muted">{{ $creditNote->customer?->email ?? '' }}</div>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-white/5">
                        <span class="theme-muted">GSTIN:</span>
                        <span class="font-mono font-medium text-zinc-200">{{ $creditNote->customer?->tax_number ?? 'URP (Unregistered)' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">Place of Supply:</span>
                        <span class="font-medium text-zinc-300">{{ $creditNote->customer?->state ?? 'Default State' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="theme-muted">City / Address:</span>
                        <span class="text-zinc-300 truncate max-w-[180px]">{{ $creditNote->customer?->city ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>

            {{-- Card 3: GST E-Invoice Compliance --}}
            <div class="theme-card p-5 rounded-xl border border-white/5 space-y-3">
                <h3 class="text-xs font-semibold text-white uppercase tracking-wider flex items-center gap-1.5">
                    <x-animated-icon name="shield" size="14" class="text-cyan-400" />
                    <span>E-Invoice (IRN) Compliance</span>
                </h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="theme-muted">Status:</span>
                        @if($creditNote->isEinvoiceGenerated())
                            <span class="font-semibold text-emerald-400">IRN Generated</span>
                        @elseif($creditNote->einvoice_status === 'cancelled')
                            <span class="font-semibold text-zinc-400">Rescinded</span>
                        @else
                            <span class="font-semibold text-amber-400">Pending</span>
                        @endif
                    </div>
                    @if($creditNote->irn)
                        <div>
                            <span class="theme-muted block text-[10px]">IRN (Invoice Reference Number):</span>
                            <span class="font-mono text-[10px] text-cyan-300 break-all select-all">{{ $creditNote->irn }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="theme-muted">Ack Number:</span>
                            <span class="font-mono text-zinc-300">{{ $creditNote->ack_no }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="theme-muted">Ack Date:</span>
                            <span class="font-mono text-zinc-300">{{ $creditNote->ack_date?->format('d M Y H:i') }}</span>
                        </div>
                    @else
                        <p class="text-[11px] theme-muted">E-Invoice IRN can be statutory-signed once this note is approved by finance.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Line Items Table --}}
        <div class="theme-card rounded-xl border border-white/5 overflow-hidden">
            <div class="p-4 border-b border-white/5 flex items-center justify-between">
                <h3 class="text-xs font-semibold text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Line Items &amp; Inventory Adjustments ({{ count($creditNote->items) }} items)</span>
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-white/5 bg-white/[0.02] text-zinc-400 font-medium">
                            <th class="py-3 px-4">#</th>
                            <th class="py-3 px-4">Item SKU &amp; Description</th>
                            <th class="py-3 px-4 text-center">Restock Status</th>
                            <th class="py-3 px-4 text-right">Quantity</th>
                            <th class="py-3 px-4 text-right">Unit Price</th>
                            <th class="py-3 px-4 text-right">Taxable Subtotal</th>
                            <th class="py-3 px-4 text-right">Tax Rate</th>
                            <th class="py-3 px-4 text-right">Tax Amount</th>
                            <th class="py-3 px-4 text-right">Total (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach($creditNote->items as $idx => $item)
                            <tr class="hover:bg-white/[0.01]">
                                <td class="py-3 px-4 text-zinc-500 font-mono">{{ $idx + 1 }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-white">{{ $item->product?->name ?? 'Custom Item' }}</div>
                                    <div class="text-[11px] font-mono theme-muted">SKU: {{ $item->product?->sku ?? 'N/A' }}</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->return_to_inventory)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            <span>Restocked &rarr; {{ $item->warehouse?->name ?? 'Default WH' }}</span>
                                        </span>
                                    @else
                                        <span class="text-zinc-500 text-[11px]">No Stock Return</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-white">
                                    {{ number_format((float)$item->quantity, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-zinc-300">
                                    ₹{{ number_format((float)$item->unit_price, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-zinc-200">
                                    ₹{{ number_format((float)$item->subtotal_amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-cyan-400">
                                    {{ number_format((float)$item->tax_rate, 2) }}%
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-cyan-400">
                                    ₹{{ number_format((float)$item->tax_amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-white">
                                    ₹{{ number_format((float)$item->total_amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Grand Totals Card --}}
            <div class="p-4 bg-white/[0.01] border-t border-white/5 flex flex-col sm:flex-row justify-between items-start gap-4">
                <div class="text-xs theme-muted max-w-md">
                    @if($creditNote->notes)
                        <span class="font-semibold text-zinc-300 block mb-0.5">Notes:</span>
                        <p>{{ $creditNote->notes }}</p>
                    @endif
                </div>

                <div class="w-full sm:w-80 space-y-2 text-xs">
                    <div class="flex justify-between text-zinc-400">
                        <span>Taxable Subtotal:</span>
                        <span class="font-mono text-white">₹{{ number_format((float)$creditNote->subtotal_amount, 2) }}</span>
                    </div>
                    @if((float)$creditNote->cgst_amount > 0 || (float)$creditNote->sgst_amount > 0)
                        <div class="flex justify-between text-cyan-400">
                            <span>CGST:</span>
                            <span class="font-mono">₹{{ number_format((float)$creditNote->cgst_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-cyan-400">
                            <span>SGST:</span>
                            <span class="font-mono">₹{{ number_format((float)$creditNote->sgst_amount, 2) }}</span>
                        </div>
                    @elseif((float)$creditNote->igst_amount > 0)
                        <div class="flex justify-between text-cyan-400">
                            <span>IGST (Integrated Tax):</span>
                            <span class="font-mono">₹{{ number_format((float)$creditNote->igst_amount, 2) }}</span>
                        </div>
                    @else
                        <div class="flex justify-between text-cyan-400">
                            <span>Total GST Tax Adjustment:</span>
                            <span class="font-mono">₹{{ number_format((float)$creditNote->tax_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-base font-bold pt-2 border-t border-white/10 text-white">
                        <span>Net {{ ucfirst($creditNote->note_type) }} Total:</span>
                        <span class="font-mono text-emerald-400">₹{{ number_format((float)$creditNote->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
