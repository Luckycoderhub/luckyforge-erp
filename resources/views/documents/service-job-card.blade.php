@extends('documents.layouts.pdf', ['documentTitle' => 'Job Card ' . $ticket->ticket_number])

@section('document-header-meta')
    <h2 class="document-title" style="color: #b45309; font-size: 18px;">SERVICE JOB CARD</h2>
    <div class="doc-meta">
        <strong>Job Card #:</strong> <span class="font-mono font-bold">{{ $ticket->ticket_number }}</span><br>
        <strong>Status:</strong> <span class="font-bold" style="color: {{ in_array($ticket->status, ['completed', 'invoiced']) ? '#059669' : '#d97706' }};">{{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span><br>
        <strong>Priority:</strong> <span class="font-bold" style="color: {{ $ticket->priority === 'urgent_line_down' ? '#dc2626' : ($ticket->priority === 'high' ? '#d97706' : '#2563eb') }};">{{ strtoupper(str_replace('_', ' ', $ticket->priority)) }}</span><br>
        <strong>Billing Classification:</strong> <span class="font-bold" style="color: {{ $ticket->is_warranty_covered ? '#059669' : '#475569' }};">{{ $ticket->is_warranty_covered ? 'WARRANTY / AMC COVERED' : 'STANDARD CHARGEABLE' }}</span><br>
        <strong>Logged At:</strong> {{ $ticket->created_at->format('d-M-Y H:i') }}
        @if($ticket->completed_at)
            <br><strong>Completed At:</strong> {{ $ticket->completed_at->format('d-M-Y H:i') }}
        @endif
    </div>
@endsection

@section('content')
    {{-- Client Information & Equipment Telemetry Split Ledger --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 15px;">
                <div class="address-title">Customer / Client Particulars:</div>
                <div class="party-name">{{ $ticket->customer_display_name }}</div>
                <div class="party-details">
                    @if($ticket->is_walkin_customer)
                        <span style="display: inline-block; padding: 1px 4px; font-size: 8px; font-weight: bold; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; border-radius: 2px; margin-bottom: 3px;">WALK-IN CLIENT</span><br>
                        <strong>Phone:</strong> {{ $ticket->walkin_customer_phone ?: '—' }}<br>
                    @else
                        <strong>Client Code:</strong> <span class="font-mono font-bold">{{ $ticket->customer?->code ?? ('CUST-' . $ticket->customer_id) }}</span><br>
                        <strong>Phone:</strong> {{ $ticket->customer?->phone ?? '—' }}<br>
                        <strong>Email:</strong> {{ $ticket->customer?->email ?? '—' }}<br>
                    @endif
                    <strong>Site / Plant Address:</strong><br>
                    <span style="color: #0f172a;">{{ $ticket->site_location }}</span>
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 15px; border-left: 1px solid #e2e8f0;">
                <div class="address-title">Machine Asset & Field Engineer:</div>
                <div class="party-name" style="color: #b45309;">{{ $ticket->machine_name }}</div>
                <div class="party-details">
                    @if($ticket->customerEquipment)
                        <strong>Equipment Code:</strong> <span class="font-mono font-bold" style="color: #2563eb;">{{ $ticket->customerEquipment->equipment_code }}</span> ({{ $ticket->customerEquipment->coverage_status_label }})<br>
                    @endif
                    <strong>Serial / Chasis No:</strong> <span class="font-mono font-bold">{{ $ticket->machine_serial_no ?: 'NOT SPECIFIED' }}</span><br>
                    <strong>Assigned Technician:</strong> 
                    @if($ticket->technician)
                        <span class="font-bold">{{ $ticket->technician->full_name }}</span> ({{ $ticket->technician->employee_code }})<br>
                        <span style="font-size: 9px; color: #64748b;">{{ $ticket->technician->designation?->name ?? 'Field Engineer' }} &bull; {{ $ticket->technician->department?->name ?? 'Engineering' }}</span><br>
                    @else
                        <span style="color: #64748b; font-style: italic;">Unassigned / Dispatch Desk</span><br>
                    @endif
                    <strong>Scheduled Visit:</strong> {{ $ticket->scheduled_at ? $ticket->scheduled_at->format('d-M-Y H:i') : ($ticket->dispatched_at ? $ticket->dispatched_at->format('d-M-Y H:i') : 'Immediate Emergency Dispatch') }}<br>
                    <strong>Recorded By:</strong> {{ $ticket->creator?->name ?? 'System User' }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Technical Fault Diagnosis & RCA Box --}}
    <table class="w-full collapse" style="margin-bottom: 15px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc;">
        <thead>
            <tr style="background: #f1f5f9; border-bottom: 1px solid #cbd5e1;">
                <th class="text-left" style="padding: 6px 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; color: #475569; width: 33.3%;">
                    1. Reported Breakdown Symptoms
                </th>
                <th class="text-left" style="padding: 6px 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; color: #475569; width: 33.3%; border-left: 1px solid #cbd5e1;">
                    2. Root Cause Analysis (RCA)
                </th>
                <th class="text-left" style="padding: 6px 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; color: #475569; width: 33.3%; border-left: 1px solid #cbd5e1;">
                    3. Corrective Action & Resolution
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 8px 10px; vertical-align: top; font-size: 9.5px; color: #1e293b; line-height: 1.4;">
                    {{ $ticket->fault_description }}
                </td>
                <td style="padding: 8px 10px; vertical-align: top; font-size: 9.5px; color: #1e293b; line-height: 1.4; border-left: 1px solid #e2e8f0;">
                    {{ $ticket->root_cause_analysis ?: 'Diagnostic inspection carried out on site. Machine wear and electrical telemetry evaluated.' }}
                </td>
                <td style="padding: 8px 10px; vertical-align: top; font-size: 9.5px; color: #1e293b; line-height: 1.4; border-left: 1px solid #e2e8f0;">
                    {{ $ticket->resolution_summary ?: 'Corrective actions performed according to standard equipment maintenance protocols.' }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Consumed Parts & Labor Services Ledger Table --}}
    <div style="font-size: 10px; font-weight: bold; text-transform: uppercase; color: #0f172a; margin-top: 15px; margin-bottom: 4px; letter-spacing: 0.5px;">
        Consumed Replacement Parts & Labor Services Ledger
    </div>
    <table class="w-full collapse items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-left" style="width: 15%;">Component Type</th>
                <th class="text-left" style="width: 40%;">Description / Spare Part</th>
                <th class="text-center" style="width: 8%;">Qty</th>
                <th class="text-right" style="width: 12%;">Unit Rate (₹)</th>
                <th class="text-center" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 12%;">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ticket->items as $index => $item)
                <tr class="{{ $index % 2 === 0 ? 'odd' : 'even' }}">
                    <td class="text-center font-mono">{{ $index + 1 }}</td>
                    <td class="text-left">
                        @if($item->item_type === 'service')
                            <span style="font-weight: bold; color: #4338ca;">LABOR SERVICE</span>
                        @else
                            <span style="font-weight: bold; color: #b45309;">SPARE PART</span>
                        @endif
                        @if($item->is_covered_by_warranty || $ticket->is_warranty_covered)
                            <br><span style="font-size: 8px; color: #059669; font-weight: bold;">[WARRANTY]</span>
                        @endif
                    </td>
                    <td class="text-left">
                        <strong>{{ $item->item_name }}</strong>
                        @if($item->product && $item->product->sku)
                            <div style="font-size: 8.5px; color: #64748b; font-family: 'DejaVu Sans Mono', monospace;">SKU: {{ $item->product->sku }}</div>
                        @elseif($item->serviceItem && $item->serviceItem->code)
                            <div style="font-size: 8.5px; color: #64748b; font-family: 'DejaVu Sans Mono', monospace;">CODE: {{ $item->serviceItem->code }}</div>
                        @endif
                        @if($item->description && $item->description !== $item->item_name)
                            <div style="font-size: 9px; color: #475569;">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td class="text-center font-mono">{{ number_format($item->quantity, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-center font-mono">{{ number_format($item->tax_percent, 1) }}%</td>
                    <td class="text-right font-mono font-bold">
                        @if($item->is_covered_by_warranty || $ticket->is_warranty_covered)
                            <span style="color: #059669;">0.00</span>
                        @else
                            {{ number_format($item->line_total, 2) }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px; color: #64748b; font-style: italic;">
                        No parts or billable labor line items consumed on this work order.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Financial Summary & Totals --}}
    <table class="totals-table collapse">
        <tr>
            <td class="text-left" style="color: #64748b;">Total Labor / Service:</td>
            <td class="text-right font-mono">₹{{ number_format($ticket->total_labor_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="text-left" style="color: #64748b;">Total Consumed Spares:</td>
            <td class="text-right font-mono">₹{{ number_format($ticket->total_parts_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="text-left" style="color: #64748b;">Statutory Tax (GST):</td>
            <td class="text-right font-mono">₹{{ number_format($ticket->total_tax_amount, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="text-left" style="font-size: 11px; font-weight: bold; color: #0f172a;">GRAND TOTAL:</td>
            <td class="text-right font-mono font-bold" style="font-size: 12px; color: #b45309;">
                ₹{{ number_format($ticket->grand_total, 2) }}
            </td>
        </tr>
    </table>

    @if($ticket->is_warranty_covered)
        <div style="margin-top: 10px; padding: 6px 10px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 4px; font-size: 9px; color: #065f46; font-weight: bold;">
            &check; ZERO-RATED BILLING NOTICE: This equipment breakdown was covered under active manufacturer warranty or comprehensive AMC. No invoice charges apply to customer.
        </div>
    @endif

    {{-- Dual Formal Sign-Off Section (Technician & Customer) --}}
    <table class="w-full collapse signature-table" style="margin-top: 35px; border-top: 1px solid #cbd5e1; padding-top: 15px;">
        <tr>
            <!-- Technician Sign-Off -->
            <td style="width: 48%; vertical-align: top; padding-right: 15px;">
                <div style="font-size: 9px; font-weight: bold; text-transform: uppercase; color: #475569; margin-bottom: 6px;">
                    1. Field Service Technician Sign-Off:
                </div>
                <div style="font-size: 8.5px; color: #64748b; margin-bottom: 25px; line-height: 1.35;">
                    I certify that the replacement parts listed above were installed, standard calibration and functional tests were conducted, and the machine was handed over in operational state.
                </div>
                <div class="signature-line" style="width: 90%;"></div>
                <div class="signature-caption">
                    <strong>{{ $ticket->technician?->full_name ?? 'Lead Service Technician' }}</strong><br>
                    <span>ID: {{ $ticket->technician?->employee_code ?? 'EMP-TECH' }} &bull; Date: ____________________</span>
                </div>
            </td>

            <!-- Customer Signature & Stamp -->
            <td style="width: 52%; vertical-align: top; padding-left: 15px; border-left: 1px solid #e2e8f0;">
                <div style="font-size: 9px; font-weight: bold; text-transform: uppercase; color: #475569; margin-bottom: 6px;">
                    2. Customer Acceptance & Work Completion Verification:
                </div>
                <div style="font-size: 8.5px; color: #64748b; margin-bottom: 25px; line-height: 1.35;">
                    I confirm that the service work order detailed above has been satisfactorily verified, machine operation witnessed, and equipment received back in working condition.
                </div>
                <table class="w-full collapse">
                    <tr>
                        <td style="width: 55%; vertical-align: bottom;">
                            @if($ticket->customer_signature)
                                <div style="margin-bottom: 4px;">
                                    <img src="{{ $ticket->customer_signature }}" style="max-height: 48px; max-width: 145px; display: block;" alt="Customer Signature" />
                                </div>
                                <div class="signature-line" style="width: 90%;"></div>
                                <div class="signature-caption">
                                    <strong style="color: #0f172a;">{{ $ticket->signed_by_name ?: 'Authorized Representative' }}</strong><br>
                                    <span style="font-size: 8px; color: #059669; font-weight: bold;">[DIGITALLY VERIFIED SIGN-OFF]</span><br>
                                    <span style="font-size: 7.5px; color: #64748b;">{{ $ticket->signed_at ? $ticket->signed_at->format('d M Y, h:i A') : '' }}</span>
                                </div>
                            @else
                                <div class="signature-line" style="width: 90%;"></div>
                                <div class="signature-caption">
                                    <strong>Authorized Customer Signatory</strong><br>
                                    <span>Name / Date: ____________________</span>
                                </div>
                            @endif
                        </td>
                        <td style="width: 45%; vertical-align: middle; text-align: center;">
                            <div style="height: 55px; border: 1px dashed #94a3b8; border-radius: 4px; padding: 4px; background: #fafafa; display: flex; align-items: center; justify-content: center;">
                                <span style="font-size: 8px; color: #94a3b8; text-transform: uppercase; font-weight: bold;">
                                    Official Company Stamp Box
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@endsection
