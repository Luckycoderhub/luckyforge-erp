<x-layouts.app title="Document Reprint & Duplicate Governance Queue" :breadcrumbs="['Sales' => route('sales.orders.index'), 'Reprint Governance' => '']">
    <div class="space-y-4">

        {{-- Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 mb-0.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Document Reprint &amp; Duplicate Governance Queue
                    </h1>
                </div>
                <p class="text-xs theme-muted">
                    Formal authorization workflow for re-issuing physical Delivery Notes and Commercial Invoices with duplicate watermarks and audit trail logging.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('sales.deliveries.index') }}" class="group theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5 transition-colors">
                    <x-animated-icon name="truck" size="14" interaction="hover-replay" class="text-emerald-500" />
                    <span>Delivery Notes Registry</span>
                </a>
            </div>
        </div>

        {{-- Navigation Filter Tabs --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 overflow-x-auto">
            <a href="{{ route('sales.reprint-requests.index', ['status' => 'pending']) }}" 
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-colors shrink-0 {{ $status === 'pending' ? 'bg-amber-500 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200' }}">
                <span>Pending Approvals</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'pending' ? 'bg-black/25 text-white' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400 font-bold' }}">
                    {{ $pendingCount }}
                </span>
            </a>

            <a href="{{ route('sales.reprint-requests.index', ['status' => 'approved']) }}" 
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-colors shrink-0 {{ $status === 'approved' ? 'bg-emerald-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200' }}">
                <span>Approved Reprints</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'approved' ? 'bg-black/25 text-white' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold' }}">
                    {{ $approvedCount }}
                </span>
            </a>

            <a href="{{ route('sales.reprint-requests.index', ['status' => 'rejected']) }}" 
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-colors shrink-0 {{ $status === 'rejected' ? 'bg-rose-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200' }}">
                <span>Rejected Requests</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'rejected' ? 'bg-black/25 text-white' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400 font-bold' }}">
                    {{ $rejectedCount }}
                </span>
            </a>

            <a href="{{ route('sales.reprint-requests.index', ['status' => 'all']) }}" 
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-colors shrink-0 {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200' }}">
                <span>All History</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'all' ? 'bg-black/25 text-white' : 'bg-slate-500/15 text-slate-400 font-bold' }}">
                    {{ $totalCount }}
                </span>
            </a>
        </div>

        {{-- High-Density Governance Queue Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Document Type</th>
                            <th class="py-2.5 px-3">Document #</th>
                            <th class="py-2.5 px-3">Requested By</th>
                            <th class="py-2.5 px-3">Justification / Reason</th>
                            <th class="py-2.5 px-3">Review &amp; Notes</th>
                            <th class="py-2.5 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse($reprints as $req)
                            @php
                                $isDelivery = $req->document_type === 'delivery_note';
                                $docUrl = $isDelivery 
                                    ? route('sales.deliveries.show', $req->document_id) 
                                    : route('sales.invoices.show', $req->document_id);
                                $pdfUrl = $isDelivery 
                                    ? route('documents.delivery.pdf', $req->document_id) 
                                    : route('documents.invoice.pdf', $req->document_id);
                            @endphp
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                {{-- Status --}}
                                <td class="py-2.5 px-3 whitespace-nowrap">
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

                                {{-- Document Type --}}
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($isDelivery)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                                            <span>📦</span> Delivery Note
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-500/10 text-indigo-500 border border-indigo-500/20">
                                            <span>🧾</span> Commercial Invoice
                                        </span>
                                    @endif
                                </td>

                                {{-- Document Number Link --}}
                                <td class="py-2.5 px-3 whitespace-nowrap font-mono font-bold">
                                    <a href="{{ $docUrl }}" class="text-indigo-600 dark:text-indigo-400 hover:underline inline-flex items-center gap-1">
                                        <span>{{ $req->document_number }}</span>
                                        <svg class="w-3 h-3 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                </td>

                                {{-- Requested By --}}
                                <td class="py-2.5 px-3">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">
                                        {{ $req->requestedBy->name ?? 'User #' . $req->requested_by_id }}
                                    </div>
                                    <div class="theme-muted font-mono text-[10px]">
                                        {{ $req->created_at->format('M d, Y H:i') }}
                                    </div>
                                </td>

                                {{-- Justification --}}
                                <td class="py-2.5 px-3 max-w-xs">
                                    <p class="text-slate-700 dark:text-slate-300 line-clamp-2 italic" title="{{ $req->reason }}">
                                        &ldquo;{{ $req->reason }}&rdquo;
                                    </p>
                                </td>

                                {{-- Review Details --}}
                                <td class="py-2.5 px-3 max-w-xs">
                                    @if($req->approvedBy)
                                        <div class="font-medium text-slate-800 dark:text-slate-200 flex items-center gap-1">
                                            <span>Reviewed by: {{ $req->approvedBy->name }}</span>
                                        </div>
                                        <div class="theme-muted font-mono text-[10px]">
                                            {{ $req->approved_at?->format('M d, Y H:i') }}
                                        </div>
                                        @if($req->approval_notes)
                                            <div class="text-[11px] theme-muted italic mt-0.5 line-clamp-1" title="{{ $req->approval_notes }}">
                                                Note: {{ $req->approval_notes }}
                                            </div>
                                        @endif
                                        @if($req->status === 'approved')
                                            <div class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 font-bold mt-0.5">
                                                Re-issued: {{ $req->reprint_count }} times
                                            </div>
                                        @endif
                                    @else
                                        <span class="theme-muted">&mdash;</span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @if($req->status === 'pending')
                                        @can('deliveries.reprint.approve')
                                            <div class="inline-flex items-center gap-1.5">
                                                {{-- Approve Duplicate Modal Trigger --}}
                                                <button type="button" 
                                                        onclick="openApproveModal({{ $req->id }}, '{{ addslashes($req->document_number) }}', '{{ $req->document_type }}')" 
                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-2.5 py-1 rounded text-xs shadow-xs transition-colors cursor-pointer flex items-center gap-1">
                                                    <span>&check;</span>
                                                    <span>Approve Duplicate</span>
                                                </button>

                                                {{-- Reject Modal Trigger --}}
                                                <button type="button" 
                                                        onclick="openRejectModal({{ $req->id }}, '{{ addslashes($req->document_number) }}')" 
                                                        class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-2.5 py-1 rounded text-xs shadow-xs transition-colors cursor-pointer flex items-center gap-1">
                                                    <span>&times;</span>
                                                    <span>Reject</span>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-[11px] theme-muted italic">Awaiting Manager</span>
                                        @endcan
                                    @elseif($req->status === 'approved')
                                        <a href="{{ $pdfUrl }}" target="_blank" class="text-amber-600 dark:text-amber-400 hover:underline font-bold text-xs inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                            <span>Print Duplicate &rarr;</span>
                                        </a>
                                    @else
                                        <span class="theme-muted text-xs">Request Closed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-xs theme-muted">
                                    No document reprint requests found matching the current filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($reprints->hasPages())
                <div class="pt-3 border-t border-inherit">
                    {{ $reprints->links() }}
                </div>
            @endif
        </x-card>
    </div>

    {{-- Approve Duplicate Modal --}}
    <div id="approve-reprint-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                        Approve Document Duplicate Authorization
                    </h3>
                </div>
                <button type="button" onclick="document.getElementById('approve-reprint-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <p class="text-xs theme-muted">
                You are approving the generation of an official duplicate copy for document <strong id="approve-doc-number" class="font-mono text-slate-900 dark:text-slate-100 font-bold"></strong>. The physical document will be stamped with an immutable duplicate watermark and audit record.
            </p>

            <form id="approve-reprint-form" method="POST" action="" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Supervisor Note / Authorization Reference (Optional)</label>
                    <textarea name="approval_notes" rows="2" placeholder="e.g. Verified loss at gate checkpoint. Approved for re-issuance." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="document.getElementById('approve-reprint-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                        <span>&check;</span>
                        <span>Confirm Approval</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reject Reprint Modal --}}
    <div id="reject-reprint-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Reject Reprint Request</h3>
                </div>
                <button type="button" onclick="document.getElementById('reject-reprint-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <p class="text-xs theme-muted">
                Rejecting reprint request for <strong id="reject-doc-number" class="font-mono text-slate-900 dark:text-slate-100 font-bold"></strong>. The operator will be notified and no duplicate watermark will be issued.
            </p>

            <form id="reject-reprint-form" method="POST" action="" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Rejection Justification *</label>
                    <textarea name="approval_notes" rows="3" required placeholder="State reason for rejecting reprint request..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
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
        function openApproveModal(requestId, docNumber, docType) {
            const form = document.getElementById('approve-reprint-form');
            form.action = `/sales/reprint-requests/${requestId}/approve`;
            document.getElementById('approve-doc-number').textContent = docNumber;
            document.getElementById('approve-reprint-modal').classList.remove('hidden');
        }

        function openRejectModal(requestId, docNumber) {
            const form = document.getElementById('reject-reprint-form');
            form.action = `/sales/reprint-requests/${requestId}/reject`;
            document.getElementById('reject-doc-number').textContent = docNumber;
            document.getElementById('reject-reprint-modal').classList.remove('hidden');
        }
    </script>
</x-layouts.app>
