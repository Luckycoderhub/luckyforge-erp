<x-layouts.app title="Delivery: {{ $delivery->delivery_number }}" :breadcrumbs="['Sales' => '#', 'SO' => route('sales.orders.show', $delivery->sales_order_id), $delivery->delivery_number => '']">
    <div class="space-y-4 max-w-4xl mx-auto">
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-emerald-400">{{ $delivery->delivery_number }}</span>
                        <x-badge type="success">Dispatched / Stock Decremented</x-badge>
                        @if ($delivery->eway_bill_no)
                            <x-badge type="info">EWB: {{ $delivery->eway_bill_no }}</x-badge>
                        @endif
                        @if ($delivery->hasExitedGate())
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase bg-sky-500/15 text-sky-600 dark:text-sky-400 border border-sky-500/30">
                                🛂 Gate Pass: {{ $delivery->gate_pass_number }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30">
                                ⏳ Pending Gate Clearance
                            </span>
                        @endif
                        @if ($delivery->reprintRequests->where('status', 'approved')->isNotEmpty())
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30">
                                Duplicate Re-Issue Approved
                            </span>
                        @endif
                    </div>
                    <p class="text-sm font-semibold">Client: {{ $delivery->salesOrder->customer->name }} | Warehouse: {{ $delivery->warehouse->code }}</p>
                    <p class="theme-muted text-[11px] font-mono">Date: {{ $delivery->delivery_date->format('Y-m-d') }} | Carrier: {{ $delivery->shipping_carrier ?? 'Direct' }} ({{ $delivery->tracking_number ?? 'No tracking' }})</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($delivery->hasExitedGate())
                        <a href="{{ route('documents.delivery.gate-pass.pdf', $delivery->id) }}" target="_blank" class="group bg-sky-600 hover:bg-sky-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs transition-colors">
                            <x-animated-icon name="download" size="14" interaction="click-replay" class="text-white" />
                            <span>Print Gate Pass</span>
                        </a>
                    @else
                        @can('deliveries.gate_pass.verify')
                            <button type="button" onclick="document.getElementById('gate-pass-modal').classList.remove('hidden')" class="group bg-sky-600 hover:bg-sky-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                                <x-animated-icon name="shield" size="14" interaction="hover-replay" class="text-white" />
                                <span>Verify Gate Exit</span>
                            </button>
                        @endcan
                    @endif
                    <a href="{{ route('documents.delivery.eway-bill.pdf', $delivery->id) }}" target="_blank" class="group bg-teal-600 hover:bg-teal-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs transition-colors">
                        <x-animated-icon name="download" size="14" interaction="click-replay" class="text-white" />
                        <span>Print E-Way Bill</span>
                    </a>
                    <a href="{{ route('sales.deliveries.pick-list', $delivery->id) }}" target="_blank" class="group bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs">
                        <x-animated-icon name="package" size="14" interaction="hover-replay" class="text-white" />
                        <span>Pick-List</span>
                    </a>
                    <a href="{{ route('documents.delivery.pdf', $delivery->id) }}" target="_blank" class="group theme-card px-2.5 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium flex items-center gap-1.5">
                        <x-animated-icon name="download" size="14" interaction="click-replay" class="text-emerald-400" />
                        <span>Print Slip</span>
                    </a>
                    @can('deliveries.reprint.request')
                    <button type="button" onclick="document.getElementById('reprint-modal').classList.remove('hidden')" class="bg-amber-600 hover:bg-amber-700 text-white px-2.5 py-1.5 rounded text-xs font-medium flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Request Reprint</span>
                    </button>
                    @endcan
                    <a href="{{ route('sales.orders.show', $delivery->sales_order_id) }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">
                        &larr; Back to Order
                    </a>
                </div>
            </div>
        </x-card>

        @if ($delivery->eway_bill_no)
            <div class="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="p-2 bg-emerald-500/20 text-emerald-400 rounded-lg flex items-center justify-center">
                        <x-animated-icon name="check-circle" size="20" interaction="hover" class="text-emerald-400" />
                    </span>
                    <div>
                        <div class="text-xs font-bold text-emerald-300">GST E-Way Bill Attached</div>
                        <div class="text-xs font-mono text-emerald-400">
                            EWB No: <strong class="text-slate-900 dark:text-slate-100 font-bold">{{ $delivery->eway_bill_no }}</strong>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if ($delivery->eway_bill_valid_until)
                        <div class="sm:text-right text-xs">
                            <span class="theme-muted text-[11px]">Valid Until:</span>
                            <div class="font-mono font-semibold text-slate-900 dark:text-slate-100">
                                {{ \Carbon\Carbon::parse($delivery->eway_bill_valid_until)->format('d M Y, h:i A') }}
                            </div>
                        </div>
                    @endif
                    <a href="{{ route('documents.delivery.eway-bill.pdf', $delivery->id) }}" target="_blank" class="group bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-3 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                        <x-animated-icon name="download" size="13" interaction="click-replay" class="text-white" />
                        <span>Print EWB Slip</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Outward Security Gate Clearance Status Card --}}
        @if ($delivery->hasExitedGate())
            <div class="p-4 rounded-xl border border-sky-500/30 bg-sky-500/10 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="p-2.5 bg-sky-500/20 text-sky-400 rounded-lg flex items-center justify-center">
                            <x-animated-icon name="shield" size="22" interaction="hover" class="text-sky-400" />
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-sky-300">Outward Security Gate Clearance</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                    Factory Exit Verified
                                </span>
                            </div>
                            <div class="text-xs text-slate-800 dark:text-slate-200 mt-0.5">
                                Gate Pass #: <strong class="font-mono text-sky-400 font-bold text-sm">{{ $delivery->gate_pass_number }}</strong>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('documents.delivery.gate-pass.pdf', $delivery->id) }}" target="_blank" class="group bg-sky-600 hover:bg-sky-700 text-white font-medium px-3 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5">
                            <x-animated-icon name="download" size="14" interaction="click-replay" class="text-white" />
                            <span>Print Gate Pass Slip</span>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2.5 border-t border-sky-500/20 text-xs">
                    <div>
                        <span class="theme-muted text-[11px] block">Exited Timestamp</span>
                        <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">
                            {{ $delivery->gate_exited_at->format('d M Y, h:i A') }}
                        </span>
                        <span class="text-[10px] theme-muted block">({{ $delivery->gate_exited_at->diffForHumans() }})</span>
                    </div>
                    <div>
                        <span class="theme-muted text-[11px] block">Security Gatekeeper</span>
                        <span class="font-semibold text-slate-900 dark:text-slate-100">
                            {{ $delivery->gateGuard?->name ?? 'Authorized Guard' }}
                        </span>
                    </div>
                    <div>
                        <span class="theme-muted text-[11px] block">Driver & Contact</span>
                        <span class="font-semibold text-slate-900 dark:text-slate-100">
                            {{ $delivery->driver_name ?? '—' }}
                        </span>
                        @if ($delivery->driver_phone)
                            <span class="text-[10px] font-mono theme-muted block">{{ $delivery->driver_phone }}</span>
                        @endif
                    </div>
                    <div>
                        <span class="theme-muted text-[11px] block">Vehicle & Seal</span>
                        <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">
                            {{ $delivery->vehicle_number ?? '—' }}
                        </span>
                        @if ($delivery->container_seal_number)
                            <span class="text-[10px] font-mono text-sky-400 block">Seal: {{ $delivery->container_seal_number }}</span>
                        @endif
                    </div>
                </div>

                @if ($delivery->gate_security_notes)
                    <div class="p-2.5 rounded bg-black/10 dark:bg-black/30 border border-sky-500/20 text-[11px] text-slate-800 dark:text-slate-300">
                        <strong class="text-sky-400">Security Checkpoint Notes:</strong> {{ $delivery->gate_security_notes }}
                    </div>
                @endif
            </div>
        @else
            <div class="p-4 rounded-xl border border-amber-500/30 bg-amber-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="p-2.5 bg-amber-500/20 text-amber-400 rounded-lg flex items-center justify-center">
                        <x-animated-icon name="alert-circle" size="22" interaction="loop" class="text-amber-400" />
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-amber-300">Perimeter Gate Clearance Required</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                Pending Exit
                            </span>
                        </div>
                        <p class="text-xs theme-muted mt-0.5">
                            Vehicle has not physically exited the factory perimeter. Security guard inspection and outward gate pass verification required before departure.
                        </p>
                    </div>
                </div>
                @can('deliveries.gate_pass.verify')
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="document.getElementById('gate-pass-modal').classList.remove('hidden')" class="group bg-amber-600 hover:bg-amber-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs flex items-center gap-1.5 cursor-pointer">
                            <x-animated-icon name="shield" size="14" interaction="hover-replay" class="text-white" />
                            <span>Verify Gate Exit</span>
                        </button>
                    </div>
                @endcan
            </div>
        @endif

        {{-- Document Reprint Governance & Duplicate Audit Ledger --}}
        <x-card title="Reprint Request & Approval Engine" subtitle="Formal authorization required to re-issue physical goods dispatch documents">
            <div class="space-y-3.5">
                @php
                    $requests = $delivery->reprintRequests->sortByDesc('created_at');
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
                                                <a href="{{ route('documents.delivery.pdf', $delivery->id) }}" target="_blank" class="text-amber-600 dark:text-amber-400 hover:underline font-bold text-xs inline-flex items-center gap-1">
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
                        No previous reprint requests recorded. Physical dispatch challans require authorized manager approval prior to re-issuance.
                    </div>
                @endif
            </div>
        </x-card>

        <x-card title="Dispatched Items Manifest" subtitle="Posted directly to the immutable stock movement audit ledger">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2 px-3">Item SKU</th>
                            <th class="py-2 px-3">Product Name</th>
                            <th class="py-2 px-3">Bin Coordinate</th>
                            <th class="py-2 px-3 text-right">Dispatched Quantity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @foreach ($delivery->items as $item)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono font-semibold text-indigo-400">{{ $item->product->sku }}</td>
                                <td class="py-2 px-3">{{ $item->product->name }}</td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded font-mono font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/30 text-[11px]">
                                        {{ $item->warehouseLocation->code ?? 'Floor Area' }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-rose-400">
                                    -{{ number_format((float)$item->quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    {{-- Request Reprint Modal --}}
    <div id="reprint-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Request Document Reprint</h3>
                </div>
                <button type="button" onclick="document.getElementById('reprint-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <p class="text-xs theme-muted">
                Enterprise policy requires formal authorization before re-issuing physical goods dispatch notes. Approved reprints will carry an immutable <strong>DUPLICATE</strong> watermark.
            </p>

            <form method="POST" action="{{ route('sales.deliveries.reprint-request', $delivery->id) }}" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Reason for Reprint *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Original paper lost by carrier at gate, damaged in transit, etc." class="theme-input rounded px-2.5 py-1.5 text-xs w-full"></textarea>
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

    {{-- Verify Gate Exit Modal --}}
    <div id="gate-pass-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-lg p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-sky-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Outward Security Gate Exit Verification</h3>
                </div>
                <button type="button" onclick="document.getElementById('gate-pass-modal').classList.add('hidden')" class="theme-muted hover:text-slate-200 text-sm font-bold cursor-pointer">&times;</button>
            </div>

            <p class="text-xs theme-muted">
                Inspect physical carrier credentials, verify vehicle registration against dispatch manifest, and certify container seal integrity before recording factory exit.
            </p>

            <form method="POST" action="{{ route('sales.deliveries.gate-pass.verify', $delivery->id) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Driver Full Name *</label>
                        <input type="text" name="driver_name" required value="{{ old('driver_name', $delivery->driver_name) }}" placeholder="e.g. Ramesh Kumar" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Driver Mobile Phone</label>
                        <input type="text" name="driver_phone" value="{{ old('driver_phone', $delivery->driver_phone) }}" placeholder="e.g. +91 98765 43210" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Vehicle Reg Number</label>
                        <input type="text" name="vehicle_number" value="{{ old('vehicle_number', $delivery->vehicle_number) }}" placeholder="e.g. MH-12-AB-1234" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[11px] font-semibold theme-muted uppercase">Container / Cargo Seal #</label>
                        <input type="text" name="container_seal_number" value="{{ old('container_seal_number', $delivery->container_seal_number) }}" placeholder="e.g. SEAL-89214" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Security & Inspection Notes</label>
                    <textarea name="gate_security_notes" rows="2" placeholder="Vehicle condition, seal verified intact, driver ID verified, cargo visual check..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('gate_security_notes', $delivery->gate_security_notes) }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="document.getElementById('gate-pass-modal').classList.add('hidden')" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="group bg-sky-600 hover:bg-sky-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                        <x-animated-icon name="check-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Authorize Exit &amp; Issue Pass</span>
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