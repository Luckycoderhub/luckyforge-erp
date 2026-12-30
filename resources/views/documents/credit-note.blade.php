@extends('documents.layouts.pdf', ['documentTitle' => ($creditNote->isCredit() ? 'Credit Note ' : 'Debit Note ') . $creditNote->credit_note_number])

@section('document-header-meta')
    <h2 class="document-title" style="color: {{ $creditNote->isCredit() ? '#059669' : '#4f46e5' }};">
        {{ $creditNote->isCredit() ? 'STATUTORY CREDIT NOTE' : 'STATUTORY DEBIT NOTE' }}
    </h2>
    <div class="doc-meta">
        <strong>Document #:</strong> <span class="font-mono font-bold">{{ $creditNote->credit_note_number }}</span><br>
        @if ($creditNote->isCancelled())
            <strong>Status:</strong> <span style="color: #dc2626; font-weight: bold; text-transform: uppercase;">CANCELLED (VOID)</span><br>
        @else
            <strong>Status:</strong> <span style="font-weight: bold; text-transform: uppercase;">{{ $creditNote->status }}</span><br>
        @endif
        <strong>Issue Date:</strong> {{ $creditNote->issue_date ? $creditNote->issue_date->format('M d, Y') : date('M d, Y') }}<br>
        @if ($creditNote->invoice)
            <strong>Original Invoice #:</strong> <span class="font-mono">{{ $creditNote->invoice->invoice_number }}</span><br>
            <strong>Invoice Date:</strong> {{ $creditNote->invoice->invoice_date ? $creditNote->invoice->invoice_date->format('M d, Y') : 'N/A' }}<br>
        @endif
        <strong>Statutory Reason:</strong> <span>{{ $creditNote->reason }}</span>
    </div>
@endsection

@section('content')
    {{-- Cancellation Watermark --}}
    @if ($creditNote->isCancelled())
        <div class="watermark-cancelled">
            <div class="watermark-text">CANCELLED</div>
            <div class="watermark-sub">VOID &bull; NOT VALID FOR INPUT TAX CREDIT</div>
        </div>
    @endif

    {{-- GST E-Invoice Compliance Header Box --}}
    @if (!empty($creditNote->irn))
        <table class="w-full collapse" style="margin-bottom: 12px; border: 1px solid #c7d2fe; background-color: #f8faff; padding: 6px 8px;">
            <tr>
                <td style="vertical-align: top; width: 78%; padding: 4px;">
                    <div style="font-size: 8.5px; font-weight: bold; text-transform: uppercase; color: #4338ca; letter-spacing: 0.5px; margin-bottom: 2px;">
                        NIC GST E-Invoice Compliance (Section 34 CGST Act, 2017)
                    </div>
                    <div style="font-size: 8.5px; line-height: 1.35; color: #1e293b; margin-bottom: 3px;">
                        <strong>IRN:</strong>
                        <span class="font-mono" style="font-size: 7.5px; word-break: break-all; color: #312e81; background-color: #e0e7ff; padding: 1px 3px;">
                            {{ $creditNote->irn }}
                        </span>
                    </div>
                    <div style="font-size: 8.5px; line-height: 1.35; color: #334155;">
                        <strong>Ack No:</strong> <span class="font-mono">{{ $creditNote->ack_no ?? 'N/A' }}</span>
                        &nbsp;&bull;&nbsp;
                        <strong>Ack Date:</strong> <span>{{ $creditNote->ack_date ? (is_string($creditNote->ack_date) ? date('M d, Y H:i', strtotime($creditNote->ack_date)) : $creditNote->ack_date->format('M d, Y H:i')) : 'N/A' }}</span>
                    </div>
                </td>
                <td style="vertical-align: middle; text-align: right; width: 22%; padding: 4px;">
                    @if (!empty($qrCodeSvg))
                        <div style="text-align: center; display: inline-block;">
                            <img src="{{ $qrCodeSvg }}" style="width: 80px; height: 80px;" alt="NIC E-Invoice QR">
                            <div style="font-size: 7.5px; font-weight: bold; color: #4338ca; text-transform: uppercase; margin-top: 1px;">
                                GST E-Invoice QR
                            </div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    {{-- Party Addresses Box --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Customer / Recipient:</div>
                <div class="party-name">{{ $creditNote->customer->name ?? 'Valued Customer' }}</div>
                <div class="party-details">
                    <strong>Customer Code:</strong> {{ $creditNote->customer->partner_number ?? 'N/A' }}<br>
                    <strong>GSTIN / Tax ID:</strong> {{ $creditNote->customer->tax_number ?? ($creditNote->customer->tax_id ?? 'URP / Consumer') }}<br>
                    {{ $creditNote->customer->address ?? ($creditNote->customer->city ? $creditNote->customer->city . ', ' . $creditNote->customer->state : 'Address on file') }}<br>
                    <strong>Email:</strong> {{ $creditNote->customer->email ?? 'N/A' }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Issuer / Supplier:</div>
                <div class="party-name">{{ $company->company_name ?? 'LuckyForge ERP' }}</div>
                <div class="party-details">
                    <strong>GSTIN:</strong> {{ $company->tax_id ?? ($company->tax_identifier ?? '23AAACS1234F1Z5') }}<br>
                    {{ $company->address ?? 'Corporate Headquarters & Logistics Hub' }}<br>
                    <strong>Phone:</strong> {{ $company->phone ?? '+91 (755) 490-1200' }}<br>
                    <strong>Email:</strong> {{ $company->email ?? 'billing@enterprisepro.local' }}
                </div>
            </td>
        </tr>
    </table>

    @php
        $curr = $company->currency_symbol ?? '₹';
    @endphp

    {{-- Line Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 20%;">Product / SKU</th>
                <th class="text-left" style="width: 25%;">Item Description</th>
                <th class="text-right" style="width: 10%;">Qty</th>
                <th class="text-right" style="width: 12%;">Unit Rate</th>
                <th class="text-right" style="width: 12%;">Tax Rate</th>
                <th class="text-right" style="width: 16%;">Net Line Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($creditNote->items as $index => $item)
                <tr class="{{ $index % 2 === 0 ? 'even' : 'odd' }}">
                    <td class="text-left theme-muted font-mono">{{ $index + 1 }}</td>
                    <td class="font-mono font-bold text-left">{{ $item->product->sku ?? 'N/A' }}</td>
                    <td class="text-left">
                        {{ $item->product->name ?? 'Standard Item' }}
                        @if ($item->notes)
                            <div style="font-size: 8.5px; color: #64748b;">{{ $item->notes }}</div>
                        @endif
                        @if ($item->return_to_inventory)
                            <div style="font-size: 8.5px; color: #059669; font-weight: bold;">[Restocked to Inventory]</div>
                        @endif
                    </td>
                    <td class="text-right font-mono">{{ number_format((float)$item->quantity, 2) }} {{ $item->product?->unitOfMeasure?->code ?? '' }}</td>
                    <td class="text-right font-mono">{{ $curr }}{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float)$item->tax_rate, 2) }}%</td>
                    <td class="text-right font-mono font-bold">{{ $curr }}{{ number_format((float)$item->line_total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center theme-muted" style="padding: 15px;">
                        No item breakdown recorded for this document.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Financial Summary Block --}}
    <table class="w-full collapse" style="margin-top: 15px;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 20px;">
                @if ($creditNote->notes)
                    <div style="font-size: 9px; font-weight: bold; color: #475569; text-transform: uppercase;">Remarks &amp; Audit Notes:</div>
                    <div style="font-size: 9.5px; color: #334155; margin-top: 3px; line-height: 1.4; background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 6px 8px; border-radius: 4px;">
                        {{ $creditNote->notes }}
                    </div>
                @endif
                <div style="margin-top: 15px; font-size: 9px; color: #64748b;">
                    <strong>Issued By:</strong> {{ $creditNote->createdBy->name ?? 'Authorized Signatory' }}<br>
                    This is a computer generated statutory accounting instrument valid under Section 34 of the Central Goods and Services Tax Act, 2017.
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table class="w-full collapse" style="font-size: 10px;">
                    <tr>
                        <td class="text-left" style="padding: 4px 6px; color: #475569;">Taxable Subtotal:</td>
                        <td class="text-right font-mono" style="padding: 4px 6px;">{{ $curr }}{{ number_format((float)$creditNote->subtotal_amount, 2) }}</td>
                    </tr>
                    @if ((float)$creditNote->cgst_amount > 0 || (float)$creditNote->sgst_amount > 0)
                        <tr>
                            <td class="text-left" style="padding: 4px 6px; color: #475569;">CGST:</td>
                            <td class="text-right font-mono" style="padding: 4px 6px;">{{ $curr }}{{ number_format((float)$creditNote->cgst_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left" style="padding: 4px 6px; color: #475569;">SGST / UTGST:</td>
                            <td class="text-right font-mono" style="padding: 4px 6px;">{{ $curr }}{{ number_format((float)$creditNote->sgst_amount, 2) }}</td>
                        </tr>
                    @elseif ((float)$creditNote->igst_amount > 0)
                        <tr>
                            <td class="text-left" style="padding: 4px 6px; color: #475569;">IGST (Integrated Tax):</td>
                            <td class="text-right font-mono" style="padding: 4px 6px;">{{ $curr }}{{ number_format((float)$creditNote->igst_amount, 2) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="text-left" style="padding: 4px 6px; color: #475569;">Total GST Tax:</td>
                            <td class="text-right font-mono" style="padding: 4px 6px;">{{ $curr }}{{ number_format((float)$creditNote->tax_amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr style="border-top: 1.5px solid #0f172a; font-size: 12px; font-weight: bold;">
                        <td class="text-left" style="padding: 6px; color: #0f172a;">
                            Net {{ $creditNote->isCredit() ? 'Credit' : 'Debit' }} Total:
                        </td>
                        <td class="text-right font-mono" style="padding: 6px; color: {{ $creditNote->isCredit() ? '#059669' : '#4f46e5' }};">
                            {{ $curr }}{{ number_format((float)$creditNote->total_amount, 2) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@endsection
