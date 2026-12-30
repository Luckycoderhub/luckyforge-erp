<x-layouts.app title="Warranty Service Cockpit: {{ $warranty->warranty_number }}" :breadcrumbs="['Sales' => '#', 'Warranties & Service' => route('sales.warranties.index'), $warranty->warranty_number => '']">
    <div class="space-y-4 max-w-6xl mx-auto">
        {{-- Flash Notification --}}
        @if (session('success'))
            <div class="theme-card p-3 rounded border border-emerald-500/40 bg-emerald-500/10 text-emerald-400 text-xs flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <span class="font-mono text-[10px] text-emerald-500">SAVED</span>
            </div>
        @endif
        @if (session('error'))
            <div class="theme-card p-3 rounded border border-rose-500/40 bg-rose-500/10 text-rose-400 text-xs flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <span class="font-mono text-[10px] text-rose-500">ERROR</span>
            </div>
        @endif

        {{-- Header Status Card --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-inherit pb-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-indigo-500/10 text-indigo-400 border border-indigo-500/30">
                            Asset Warranty
                        </span>
                        <x-badge type="{{ $warranty->status === 'active' ? ($warranty->isExpired() ? 'danger' : 'success') : 'neutral' }}">
                            {{ $warranty->isExpired() ? 'EXPIRED' : strtoupper($warranty->status) }}
                        </x-badge>
                    </div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-100 font-mono">
                        {{ $warranty->warranty_number }}
                    </h1>
                    <p class="text-xs theme-muted mt-0.5">
                        Hardware Serial: <span class="font-mono font-semibold text-slate-300">{{ $warranty->serial_number ?? 'N/A' }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('sales.warranties.index') }}" class="theme-card hover:bg-black/5 dark:hover:bg-white/5 border px-3 py-1.5 rounded text-xs theme-muted transition-colors">
                        &larr; Back to Registry
                    </a>
                </div>
            </div>

            {{-- 4-Column Asset Breakdown Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-3 text-xs">
                {{-- Column 1: Customer & Contract --}}
                <div class="space-y-1.5">
                    <span class="text-[10px] font-semibold uppercase theme-muted block">Customer Account</span>
                    <span class="font-medium text-slate-200 block text-sm">{{ $warranty->customer->name }}</span>
                    <span class="theme-muted text-[11px] block">{{ $warranty->customer->email ?? 'No email on record' }}</span>
                    <span class="theme-muted text-[11px] block">{{ $warranty->customer->phone ?? 'No phone' }}</span>
                </div>

                {{-- Column 2: Equipment Specs --}}
                <div class="space-y-1.5">
                    <span class="text-[10px] font-semibold uppercase theme-muted block">Covered Equipment</span>
                    <span class="font-medium text-slate-200 block text-sm">{{ $warranty->product->name }}</span>
                    <div class="font-mono text-[11px] theme-muted space-y-0.5">
                        <span>SKU: <strong class="text-indigo-400">{{ $warranty->product->sku }}</strong></span>
                        <span class="block">UOM: {{ $warranty->product->unitOfMeasure->symbol }}</span>
                    </div>
                </div>

                {{-- Column 3: Policy & Dates --}}
                <div class="space-y-1.5 font-mono">
                    <span class="text-[10px] font-semibold uppercase theme-muted block">Coverage Window</span>
                    <span class="text-slate-300 block">
                        Start: <strong>{{ $warranty->start_date->format('M d, Y') }}</strong>
                    </span>
                    <span class="{{ $warranty->isExpired() ? 'text-rose-400 font-bold' : 'text-emerald-400' }} block">
                        End: <strong>{{ $warranty->end_date->format('M d, Y') }}</strong>
                    </span>
                    <span class="text-[11px] theme-muted block mt-1">
                        Policy: {{ $warranty->plan->name }} ({{ ucfirst(str_replace('_', ' ', $warranty->plan->coverage_type)) }})
                    </span>
                    <div class="pt-1 flex items-center gap-2 flex-wrap">
                        <span class="font-sans text-[11px] text-indigo-400 font-semibold">
                            {{ $warranty->plan->allowanceLabel() }}
                        </span>
                        @if(!$warranty->plan->isUnlimited())
                            <span class="text-[10.5px] font-mono px-2 py-0.5 rounded border {{ $warranty->hasReachedClaimLimit() ? 'bg-rose-500/10 border-rose-500/30 text-rose-600 dark:text-rose-400 font-bold' : 'bg-slate-100 dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium' }}">
                                {{ $warranty->usedClaimsCount() }} / {{ $warranty->plan->max_claims }} Claims Used
                            </span>
                        @endif
                    </div>
                    <div class="pt-1.5">
                        @if($warranty->isEligibleForFreeService())
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-sans font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                Free Warranty Coverage Active (₹0 Service Fee)
                            </span>
                        @elseif($warranty->isExpired())
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-sans font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                Warranty Expired (Standard Service Charges Apply)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-sans font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                Claim Limit Exhausted (Paid Service Only)
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Column 4: Originating Sales Agreement --}}
                <div class="space-y-1.5">
                    <span class="text-[10px] font-semibold uppercase theme-muted block">Originating Sales Agreement</span>
                    <div>
                        <span class="theme-muted text-[10px] block">Sales Order:</span>
                        @if($warranty->salesOrder)
                            <a href="{{ route('sales.orders.show', $warranty->sales_order_id) }}" class="font-mono font-bold text-indigo-400 hover:underline">
                                {{ $warranty->salesOrder->so_number }}
                            </a>
                        @else
                            <span class="theme-muted">—</span>
                        @endif
                    </div>
                    @if($warranty->deliveryNote)
                        <div class="pt-1">
                            <span class="theme-muted text-[10px] block">Delivery Note:</span>
                            <a href="{{ route('sales.deliveries.show', $warranty->delivery_note_id) }}" class="font-mono text-[11px] text-emerald-400 hover:underline block">
                                {{ $warranty->deliveryNote->delivery_number }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            @if ($warranty->plan->terms_and_conditions)
                <div class="mt-3 pt-3 border-t border-inherit text-[11px] theme-muted">
                    <strong class="text-slate-300">Policy Terms:</strong> {{ $warranty->plan->terms_and_conditions }}
                </div>
            @endif
        </x-card>

        {{-- RMA Claims & Service Action Section --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Left (2 cols): Claims History Table --}}
            <div class="lg:col-span-2 space-y-4">
                <x-card title="Service & RMA Claim History" subtitle="Chronological history of defect reports, repairs, and component replacements">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Ticket / Date</th>
                                    <th class="py-2.5 px-3">Reported Defect</th>
                                    <th class="py-2.5 px-3">Priority</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3 text-right">Fee</th>
                                    <th class="py-2.5 px-3 text-right">Action / Invoicing</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($warranty->claims as $claim)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono">
                                            <span class="font-bold text-indigo-400 block">{{ $claim->claim_number }}</span>
                                            <span class="text-[10px] theme-muted">{{ $claim->claim_date->format('M d, Y') }}</span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="text-slate-200 block font-medium">{{ $claim->reported_defect }}</span>
                                            @if ($claim->diagnostic_notes)
                                                <span class="text-[10px] theme-muted block mt-0.5">{{ $claim->diagnostic_notes }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase {{ $claim->priority === 'critical' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/30' : ($claim->priority === 'high' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-slate-500/10 text-slate-400 border border-slate-500/30') }}">
                                                {{ $claim->priority }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase {{ $claim->status === 'closed' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-indigo-500/10 text-indigo-400' }}">
                                                {{ ucfirst(str_replace('_', ' ', $claim->status)) }}
                                            </span>
                                            @if($claim->resolution_type)
                                                <span class="text-[10px] theme-muted font-mono block mt-0.5">({{ ucfirst(str_replace('_', ' ', $claim->resolution_type)) }})</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono">
                                            @if((float)$claim->service_charge <= 0)
                                                <span class="text-emerald-400 font-bold">₹0.00 (Free / In-Warranty)</span>
                                            @else
                                                <span class="text-slate-200 font-semibold font-mono">₹{{ number_format((float)$claim->service_charge, 2) }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                @if ($claim->invoice_id)
                                                    <a href="{{ route('documents.invoice.pdf', $claim->invoice_id) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 rounded text-[10px] font-mono font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/30 hover:bg-emerald-500/20 transition-colors" title="View repair invoice PDF">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                        <span>{{ $claim->invoice->invoice_number ?? 'Invoice' }}</span>
                                                    </a>
                                                @elseif ((float)$claim->service_charge > 0)
                                                    @can('warranty.claim.resolve')
                                                    <form method="POST" action="{{ route('sales.warranties.claims.generate-invoice', $claim->id) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-medium text-white bg-amber-600 hover:bg-amber-700 shadow-2xs transition-colors cursor-pointer" title="Generate commercial invoice for this billable repair">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                                            <span>Generate Invoice</span>
                                                        </button>
                                                    </form>
                                                    @endcan
                                                @endif

                                                <button type="button" 
                                                        onclick='openClaimDrawer({
                                                            id: {{ $claim->id }},
                                                            claim_number: @json($claim->claim_number),
                                                            reported_defect: @json($claim->reported_defect),
                                                            priority: @json($claim->priority),
                                                            status: @json($claim->status),
                                                            resolution_type: @json($claim->resolution_type),
                                                            service_charge: {{ (float)$claim->service_charge }},
                                                            diagnostic_notes: @json($claim->diagnostic_notes ?? ""),
                                                            invoice_id: @json($claim->invoice_id),
                                                            invoice_number: @json($claim->invoice?->invoice_number),
                                                            invoice_url: @json($claim->invoice_id ? route('documents.invoice.pdf', $claim->invoice_id) : null),
                                                            update_url: @json(route('sales.warranties.claims.update', $claim->id)),
                                                            invoice_url_post: @json(route('sales.warranties.claims.generate-invoice', $claim->id))
                                                        })'
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-medium theme-card border hover:bg-black/5 dark:hover:bg-white/5 text-indigo-400 hover:text-indigo-300 transition-colors cursor-pointer">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Triage / Manage</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center theme-muted">
                                            No warranty claims or service tickets recorded for this asset.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- Right (1 col): Log New Claim Form --}}
            @can('warranty.claim.create')
            <div>
                <x-card title="Log RMA / Service Ticket" subtitle="Register a new customer defect claim">
                    @if ($warranty->isEligibleForFreeService())
                        <div class="p-2.5 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs mb-3 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                            <span class="font-medium">Eligible for Free Warranty Service (₹0.00 Fee)</span>
                        </div>
                    @else
                        <div class="p-2.5 rounded-md bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs mb-3">
                            <strong class="block font-semibold">Out-of-Warranty / Limit Exhausted:</strong>
                            <p class="text-[11px] mt-0.5 text-amber-200/90 leading-relaxed">
                                @if ($warranty->isExpired())
                                    This asset's warranty period expired on {{ $warranty->end_date->format('M d, Y') }}.
                                @elseif ($warranty->hasReachedClaimLimit())
                                    The warranty claim limit has been exhausted ({{ $warranty->usedClaimsCount() }}/{{ $warranty->plan->max_claims }} claims used).
                                @endif
                                Repairs will be processed as billable service.
                            </p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('sales.warranties.claims.store', $warranty->id) }}" class="space-y-3">
                        @csrf

                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                                Reported Defect / Symptom *
                            </label>
                            <input type="text" name="reported_defect" required placeholder="e.g., Bearing seized after 500 hours" class="theme-input rounded px-3 py-1.5 text-xs w-full">
                            @error('reported_defect')
                                <span class="text-rose-400 text-[10px] block mt-0.5">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                                Priority Level *
                            </label>
                            <select name="priority" required class="theme-input rounded px-3 py-1.5 text-xs w-full">
                                <option value="low">Low - Routine inspection</option>
                                <option value="medium" selected>Medium - Degraded operation</option>
                                <option value="high">High - Production halt</option>
                                <option value="critical">Critical - Safety risk</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                                Diagnostic / Triage Notes
                            </label>
                            <textarea name="diagnostic_notes" rows="3" placeholder="Initial findings, customer operating conditions..." class="theme-input rounded px-3 py-1.5 text-xs w-full"></textarea>
                        </div>

                        <button type="submit" class="group w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded text-xs shadow-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                            <x-animated-icon name="check-circle" size="14" interaction="hover-replay" class="text-white" />
                            <span>Submit Service Ticket &rarr;</span>
                        </button>
                    </form>
                </x-card>
            </div>
            @endcan
        </div>
    </div>

    {{-- RMA Action Drawer Backdrop --}}
    <div id="claim-drawer-backdrop" 
         onclick="closeClaimDrawer()"
         class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 hidden transition-opacity"></div>

    {{-- RMA Action Drawer Panel --}}
    <div id="claim-action-drawer" 
         class="fixed inset-y-0 right-0 w-full sm:w-[480px] theme-card border-l border-inherit shadow-2xl z-50 transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col hidden">
        {{-- Drawer Header --}}
        <div class="p-4 border-b border-inherit flex items-center justify-between theme-card">
            <div>
                <div class="flex items-center gap-2">
                    <span id="drawer-claim-number" class="text-xs font-mono font-bold text-indigo-500 dark:text-indigo-400 px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/30">CLM-XXXX</span>
                    <span id="drawer-claim-priority" class="text-[10px] font-mono font-semibold uppercase px-1.5 py-0.5 rounded theme-card border text-slate-700 dark:text-slate-300">MEDIUM</span>
                </div>
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 mt-1">RMA Claim Triage & Action Drawer</h3>
            </div>
            <button type="button" onclick="closeClaimDrawer()" class="theme-muted hover:text-slate-900 dark:hover:text-white p-1 rounded-md hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer" title="Close drawer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Drawer Body --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-4 text-xs">
            {{-- Defect Summary Box --}}
            <div class="p-3 rounded-md theme-card border space-y-1">
                <span class="text-[10px] font-semibold uppercase theme-muted block">Reported Defect / Symptom</span>
                <p id="drawer-claim-defect" class="text-slate-800 dark:text-slate-200 font-medium leading-relaxed"></p>
            </div>

            {{-- Commercial Repair Invoice Banner / Action --}}
            <div id="drawer-invoice-actions" class="p-3 rounded-md border border-amber-500/40 bg-amber-500/10 hidden">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase text-amber-600 dark:text-amber-400 tracking-wider block">Commercial Repair Invoicing</span>
                        <p id="drawer-invoice-text" class="text-[11px] text-amber-700 dark:text-amber-200/90 font-mono"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a id="drawer-invoice-pdf-link" href="#" target="_blank" class="hidden inline-flex items-center gap-1 px-3 py-1.5 rounded text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-2xs transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>View Repair Invoice (PDF)</span>
                        </a>
                        @can('invoices.create')
                        <form id="drawer-invoice-form" method="POST" action="" class="hidden inline shrink-0" onsubmit="if (!this.action || this.action === window.location.href || this.action.endsWith('/sales/warranties/{{ $warranty->id }}')) { alert('Please select a valid claim before invoicing.'); return false; }">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-xs transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                <span>Generate Repair Invoice</span>
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>

            {{-- Update Form --}}
            <form id="drawer-update-form" method="POST" action="" class="space-y-3.5" onsubmit="if (!this.action || this.action === window.location.href || this.action.endsWith('/sales/warranties/{{ $warranty->id }}')) { alert('Please select a valid claim to update.'); return false; }">
                @csrf
                @method('PUT')
                <input type="hidden" id="drawer-claim-id" name="claim_id" value="">

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                        Workflow Status *
                    </label>
                    <select id="drawer-status" name="status" required data-searchable="false" class="theme-input rounded px-3 py-2 text-xs w-full">
                        <option value="submitted">Submitted (New Intake)</option>
                        <option value="diagnosing">Diagnosing (In Inspection)</option>
                        <option value="approved_repair">Approved Repair (Workshop Scheduled)</option>
                        <option value="approved_replacement">Approved Replacement (Unit Swap)</option>
                        <option value="rejected">Rejected (Warranty Denied)</option>
                        <option value="closed">Closed (Resolved & Delivered)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                        Resolution Type
                    </label>
                    <select id="drawer-resolution-type" name="resolution_type" data-searchable="false" class="theme-input rounded px-3 py-2 text-xs w-full">
                        <option value="">Pending Diagnosis / None</option>
                        <option value="free_repair">Free Repair (Complimentary ₹0 Warranty Coverage)</option>
                        <option value="replacement">Full Unit Replacement</option>
                        <option value="paid_service">Paid Service (Billable Out-of-Warranty)</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <span class="text-[10px] theme-muted mt-1 block">Selecting "Free Repair" automatically sets the service fee to ₹0.00.</span>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                        Service Charge / Repair Fee (₹)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center theme-muted font-mono text-xs">₹</span>
                        <input type="number" step="0.01" min="0" id="drawer-service-charge" name="service_charge" value="0.00" class="theme-input rounded pl-7 pr-3 py-2 text-xs w-full font-mono">
                    </div>
                    <span class="text-[10px] theme-muted mt-1 block">Charges apply to billable repairs. Once saved, you can generate a commercial repair invoice.</span>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                        Diagnostic Findings & Technician Notes
                    </label>
                    <textarea id="drawer-diagnostic-notes" name="diagnostic_notes" rows="4" placeholder="Technician observations, parts repaired/replaced, calibration results..." class="theme-input rounded px-3 py-2 text-xs w-full"></textarea>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    @can('warranties.claim.resolve')
                    <button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded text-xs shadow-xs transition-colors cursor-pointer text-center">
                        Save RMA Changes
                    </button>
                    @endcan
                    <button type="button" onclick="closeClaimDrawer()" class="theme-card hover:bg-black/5 dark:hover:bg-white/5 border theme-muted py-2 px-3 rounded text-xs transition-colors cursor-pointer">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Action Drawer Scripts --}}
    <script>
        function openClaimDrawer(data) {
            const drawer = document.getElementById('claim-action-drawer');
            const backdrop = document.getElementById('claim-drawer-backdrop');
            if (!drawer || !backdrop) return;

            // Populate text elements
            document.getElementById('drawer-claim-number').textContent = data.claim_number;
            document.getElementById('drawer-claim-defect').textContent = data.reported_defect;
            document.getElementById('drawer-claim-priority').textContent = (data.priority || 'MEDIUM').toUpperCase();

            // Set Form Actions & Hidden IDs
            const form = document.getElementById('drawer-update-form');
            if (form) form.action = data.update_url;
            const claimIdInput = document.getElementById('drawer-claim-id');
            if (claimIdInput) claimIdInput.value = data.id;

            // Form inputs
            document.getElementById('drawer-status').value = data.status || 'submitted';
            document.getElementById('drawer-resolution-type').value = data.resolution_type || '';
            document.getElementById('drawer-service-charge').value = (data.service_charge !== null && data.service_charge !== undefined) ? Number(data.service_charge).toFixed(2) : '0.00';
            document.getElementById('drawer-diagnostic-notes').value = data.diagnostic_notes || '';

            // Handle Invoice Section
            const invoiceBox = document.getElementById('drawer-invoice-actions');
            const invoiceForm = document.getElementById('drawer-invoice-form');
            const invoicePdfBtn = document.getElementById('drawer-invoice-pdf-link');
            const invoiceText = document.getElementById('drawer-invoice-text');

            if (invoiceForm && data.invoice_url_post) {
                invoiceForm.action = data.invoice_url_post;
            }

            if (data.invoice_id) {
                invoiceBox.classList.remove('hidden');
                invoiceForm.classList.add('hidden');
                invoicePdfBtn.classList.remove('hidden');
                invoicePdfBtn.href = data.invoice_url;
                invoiceText.textContent = 'Invoice Issued: ' + (data.invoice_number || ('INV #' + data.invoice_id));
            } else if (Number(data.service_charge) > 0) {
                invoiceBox.classList.remove('hidden');
                invoicePdfBtn.classList.add('hidden');
                invoiceForm.classList.remove('hidden');
                invoiceText.textContent = 'Billable Repair (₹' + Number(data.service_charge).toFixed(2) + '): Ready for invoicing';
            } else {
                invoiceBox.classList.add('hidden');
            }

            // Reveal backdrop and slide in drawer
            backdrop.classList.remove('hidden');
            drawer.classList.remove('hidden');
            requestAnimationFrame(() => {
                drawer.classList.remove('translate-x-full');
            });
        }

        function closeClaimDrawer() {
            const drawer = document.getElementById('claim-action-drawer');
            const backdrop = document.getElementById('claim-drawer-backdrop');
            if (!drawer) return;

            drawer.classList.add('translate-x-full');
            if (backdrop) {
                backdrop.classList.add('hidden');
            }
            setTimeout(() => {
                drawer.classList.add('hidden');
            }, 300);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const resSelect = document.getElementById('drawer-resolution-type');
            const feeInput = document.getElementById('drawer-service-charge');
            if (resSelect && feeInput) {
                resSelect.addEventListener('change', function() {
                    if (this.value === 'free_repair') {
                        feeInput.value = '0.00';
                    }
                });
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeClaimDrawer();
                }
            });
        });
    </script>
</x-layouts.app>
