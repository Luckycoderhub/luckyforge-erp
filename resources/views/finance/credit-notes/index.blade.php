<x-layouts.app title="Credit &amp; Debit Notes" :breadcrumbs="['Finance' => '#', 'Credit &amp; Debit Notes' => '']">

    <div class="w-full min-w-0 space-y-6">
        {{-- Hero Header & Quick Stats Bento --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        GST Statutory Module
                    </span>
                    <span class="text-xs theme-muted">Section 34 CGST Act, 2017</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mt-1">Credit &amp; Debit Notes Register</h1>
                <p class="text-xs theme-muted">Manage statutory sales returns, post-sale price adjustments, GST tax debits, and credit ledger balances.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5" data-print-hide>
                <button type="button" data-print-table
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Print / PDF</span>
                </button>
                <button type="button" data-export-table="credit-notes-table" data-export-filename="credit_debit_notes_register.csv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Export CSV</span>
                </button>
                @can('finance.credit_note.create')
                    <a href="{{ route('finance.credit-notes.create', ['note_type' => 'credit']) }}" class="group inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold shadow-lg shadow-emerald-600/20 transition-all hover:scale-[1.02] active:scale-[0.98]">
                        <x-animated-icon name="plus" size="14" interaction="click-replay" class="text-white" />
                        <span>+ Issue Credit Note</span>
                    </a>
                    <a href="{{ route('finance.credit-notes.create', ['note_type' => 'debit']) }}" class="group inline-flex items-center gap-2 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-semibold shadow-lg shadow-indigo-600/20 transition-all hover:scale-[1.02] active:scale-[0.98]">
                        <x-animated-icon name="plus" size="14" interaction="click-replay" class="text-white" />
                        <span>+ Issue Debit Note</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Bento Stats Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Credit Notes Approved Total --}}
            <div class="theme-card p-4 rounded-xl border border-slate-200 dark:border-slate-800 relative overflow-hidden group hover:border-emerald-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 uppercase tracking-wider">Credit Notes (Net)</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 flex items-center justify-center text-emerald-500 dark:text-emerald-400">
                        <x-animated-icon name="receipt" size="16" interaction="hover-bounce" />
                    </div>
                </div>

                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-black font-mono text-slate-900 dark:text-white">₹{{ number_format($stats['total_credits_sum'] ?? 0, 2) }}</span>
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-1">({{ $stats['total_credits_count'] ?? 0 }} notes)</span>
                </div>
                <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">Total value adjusted against outbound sales invoices.</div>
            </div>

            {{-- Debit Notes Approved Total --}}
            <div class="theme-card p-4 rounded-xl border border-slate-200 dark:border-slate-800 relative overflow-hidden group hover:border-indigo-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 uppercase tracking-wider">Debit Notes (Addl)</span>
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 flex items-center justify-center text-indigo-500 dark:text-indigo-400">
                        <x-animated-icon name="trendup" size="16" interaction="hover-bounce" />
                    </div>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-black font-mono text-slate-900 dark:text-white">₹{{ number_format($stats['total_debits_sum'] ?? 0, 2) }}</span>
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-1">({{ $stats['total_debits_count'] ?? 0 }} notes)</span>
                </div>
                <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">Supplemental charges or price upward corrections.</div>
            </div>

            {{-- GST Tax Credited --}}
            <div class="theme-card p-4 rounded-xl border border-slate-200 dark:border-slate-800 relative overflow-hidden group hover:border-cyan-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 uppercase tracking-wider">Tax Adjustment</span>
                    <div class="w-8 h-8 rounded-lg bg-cyan-500/10 flex items-center justify-center text-cyan-500 dark:text-cyan-400">
                        <x-animated-icon name="percent" size="16" interaction="hover-bounce" />
                    </div>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-black font-mono text-slate-900 dark:text-white">₹{{ number_format($stats['total_tax_credited'] ?? 0, 2) }}</span>
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-1">GST Input/Output</span>
                </div>
                <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">Net CGST, SGST &amp; IGST tax liability reversed in GSTR-1.</div>
            </div>

            {{-- Pending Approval Queue --}}
            <div class="theme-card p-4 rounded-xl border border-slate-200 dark:border-slate-800 relative overflow-hidden group hover:border-amber-500/30 transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 uppercase tracking-wider">Pending Approval</span>
                    <div class="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center text-amber-500 dark:text-amber-400">
                        <x-animated-icon name="clock" size="16" interaction="hover-bounce" />
                    </div>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-black font-mono text-slate-900 dark:text-white">{{ $stats['pending_approval_count'] ?? 0 }}</span>
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-1">Draft Documents</span>
                </div>
                <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">Awaiting finance managerial signoff &amp; stock return confirmation.                </div>
            </div>

        </div>

        @php
            $creditNoteChartOptions = [
                'chart' => ['type' => 'donut', 'height' => 280],
                'series' => [(float) ($stats['total_credits_sum'] ?? 0), (float) ($stats['total_debits_sum'] ?? 0)],
                'labels' => ['Approved credit notes', 'Approved debit notes'],
                'colors' => ['#10b981', '#6366f1'],
                'dataLabels' => ['enabled' => false],
                'legend' => ['position' => 'bottom'],
                'plotOptions' => ['pie' => ['donut' => ['size' => '68%']]],
            ];
        @endphp
        <x-card title="Approved note value mix" subtitle="Current approved credit and debit note totals" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$creditNoteChartOptions" label="Approved credit note and debit note values" />
        </x-card>

        {{-- Search & Collapsible Filters --}}
        @php
            $creditNoteFilterKeys = ['type', 'status', 'from_date', 'to_date'];
            $activeCreditNoteFilterCount = count(array_filter(request()->only($creditNoteFilterKeys), fn ($value) => filled($value)));
        @endphp
        <div x-data="{ filtersOpen: {{ $activeCreditNoteFilterCount > 0 ? 'true' : 'false' }} }" class="space-y-3" data-print-hide>
            <div class="flex items-center justify-between gap-3">
                <form method="GET" action="{{ route('finance.credit-notes.index') }}" class="relative w-full max-w-md">
                    <label for="credit-note-search" class="sr-only">Search credit and debit notes</label>
                    <input id="credit-note-search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search CN/DN #, Invoice #, Customer..."
                           class="theme-input w-full rounded-xl py-2 pl-3 pr-3 text-xs shadow-sm">
                    @foreach(request()->only($creditNoteFilterKeys) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                </form>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        <span>Filters</span>
                        @if($activeCreditNoteFilterCount > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 font-mono text-[10px] text-white">{{ $activeCreditNoteFilterCount }}</span>
                        @endif
                    </button>
                    @if(request()->hasAny(['search', ...$creditNoteFilterKeys]))
                        <a href="{{ route('finance.credit-notes.index') }}" class="px-2.5 py-2 text-xs font-semibold text-rose-500 hover:underline">Reset</a>
                    @endif
                </div>
            </div>

            <div x-show="filtersOpen" x-collapse x-cloak class="theme-card rounded-2xl border border-slate-200 p-4 shadow-sm dark:border-slate-800">
                <form method="GET" action="{{ route('finance.credit-notes.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <div>
                        <label for="credit-note-type" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Note Type</label>
                        <select id="credit-note-type" name="type" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Types (Credit &amp; Debit)</option>
                            <option value="credit" @selected(request('type') === 'credit')>Credit Note</option>
                            <option value="debit" @selected(request('type') === 'debit')>Debit Note</option>
                        </select>
                    </div>
                    <div>
                        <label for="credit-note-status" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">Status</label>
                        <select id="credit-note-status" name="status" class="theme-input w-full rounded-xl p-2 text-xs">
                            <option value="">All Statuses</option>
                            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label for="credit-note-from-date" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">From Date</label>
                        <input id="credit-note-from-date" type="date" name="from_date" value="{{ request('from_date') }}" class="theme-input w-full rounded-xl p-2 text-xs">
                    </div>
                    <div>
                        <label for="credit-note-to-date" class="mb-1 block text-[10.5px] font-bold uppercase tracking-wider theme-muted">To Date</label>
                        <input id="credit-note-to-date" type="date" name="to_date" value="{{ request('to_date') }}" class="theme-input w-full rounded-xl p-2 text-xs">
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200/60 pt-3 dark:border-slate-800 sm:col-span-2 lg:col-span-4">
                        <a href="{{ route('finance.credit-notes.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-400">Clear</a>
                        <button type="submit" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-indigo-500">Apply Filters</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Credit Notes Data Table --}}
        <div class="w-full min-w-0 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="erp-table-scroll">
            <table id="credit-notes-table" class="erp-table-min-wide text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-100/90 dark:bg-slate-800/80">
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Note Number</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Type</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Original Invoice</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Customer</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Statutory Reason</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3">Issue Date</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-right">Taxable</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-right">Tax (GST)</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-right">Total Amount</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-center">Status</th>
                        <th class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-center">E-Invoice</th>
                        <th data-export-exclude class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 py-3.5 px-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($creditNotes as $note)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors group">
                            <td class="py-3 px-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                <a href="{{ route('finance.credit-notes.show', $note->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                    {{ $note->credit_note_number }}
                                </a>
                            </td>
                            <td class="py-3 px-3">
                                @if($note->isCredit())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                        Credit Note
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                        Debit Note
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 font-mono font-semibold text-slate-800 dark:text-slate-200">
                                @if($note->invoice)
                                    <a href="{{ route('sales.invoices.show', $note->invoice->id) }}" class="text-slate-800 dark:text-slate-200 hover:underline">
                                        {{ $note->invoice->invoice_number }}
                                    </a>
                                @else
                                    <span class="text-slate-400">N/A</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-900 dark:text-slate-100">
                                {{ $note->customer?->name ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-3 text-slate-700 dark:text-slate-300 max-w-xs truncate" title="{{ $note->reason }}">
                                {{ $note->reason }}
                            </td>
                            <td class="py-3 px-3 text-slate-600 dark:text-slate-400 font-mono">
                                {{ $note->issue_date?->format('d M Y') ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">
                                ₹{{ number_format((float) $note->subtotal_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">
                                ₹{{ number_format((float) $note->tax_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">
                                ₹{{ number_format((float) $note->total_amount, 2) }}
                            </td>
                                <td class="py-3 px-4 text-center">
                                    @if($note->isApproved())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            Approved
                                        </span>
                                    @elseif($note->isCancelled())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                            Cancelled
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                            Draft
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($note->isEinvoiceGenerated())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20" title="IRN: {{ $note->irn }}">
                                            IRN Active
                                        </span>
                                    @elseif($note->einvoice_status === 'cancelled')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20">
                                            Rescinded
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-zinc-800 text-zinc-400">
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td data-export-exclude class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('finance.credit-notes.show', $note->id) }}" class="p-1 text-zinc-400 hover:text-white rounded hover:bg-white/5 transition-colors" title="View Note">
                                            <x-animated-icon name="eye" size="14" interaction="hover-bounce" />
                                        </a>
                                        <a href="{{ route('documents.credit-note.pdf', $note->id) }}" target="_blank" class="p-1 text-zinc-400 hover:text-indigo-400 rounded hover:bg-white/5 transition-colors" title="Download Statutory PDF">
                                            <x-animated-icon name="download" size="14" interaction="hover-bounce" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-white/5 flex items-center justify-center text-zinc-500 mb-3">
                                            <x-animated-icon name="receipt" size="24" interaction="hover-bounce" />
                                        </div>
                                        <p class="text-sm font-medium text-white">No Credit or Debit Notes registered</p>
                                        <p class="text-xs theme-muted mt-1">Issue a note to process sales returns, invoice corrections, or discount allowances.</p>
                                        @can('finance.credit_note.create')
                                            <div class="mt-4 flex items-center gap-2">
                                                <a href="{{ route('finance.credit-notes.create', ['note_type' => 'credit']) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold shadow-xs">
                                                    + Issue Credit Note
                                                </a>
                                            </div>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            </div>

            @if($creditNotes->hasPages())
                <div class="p-4 border-t border-white/5">
                    {{ $creditNotes->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
