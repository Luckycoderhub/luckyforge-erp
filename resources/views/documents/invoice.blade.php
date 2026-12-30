@extends('documents.layouts.pdf', ['documentTitle' => 'Invoice ' . $invoice->invoice_number])

@section('document-header-meta')
    <h2 class="document-title {{ $invoice->isCancelled() ? 'text-cancelled' : '' }}">
        {{ $invoice->isCancelled() ? 'CANCELLED INVOICE' : 'COMMERCIAL INVOICE' }}
    </h2>
    <div class="doc-meta">
        <strong>Invoice #:</strong> <span class="font-mono font-bold">{{ $invoice->invoice_number }}</span><br>
        @if ($invoice->isCancelled())
            <strong>Status:</strong> <span style="color: #dc2626; font-weight: bold; text-transform: uppercase;">CANCELLED (VOID)</span><br>
        @endif
        <strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('M d, Y') }}<br>
        <strong>Payment Due:</strong> {{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'Net 30' }}<br>
        <strong>Sales Order Ref:</strong> <span class="font-mono">{{ $invoice->salesOrder->so_number }}</span>
    </div>
@endsection

@section('content')
    {{-- Re-issued Duplicate Tax Invoice Banner --}}
    @if (!empty($isDuplicate))
        <div style="background-color: #fef3c7; border: 2px dashed #b45309; padding: 6px 10px; margin-bottom: 12px; text-align: center; font-weight: bold; font-size: 10px; color: #92400e; text-transform: uppercase; letter-spacing: 0.5px;">
            *** RE-ISSUED DUPLICATE TAX INVOICE | Approved by {{ $latestApprovedReprint?->approvedBy?->name ?? 'System Admin' }} on {{ $latestApprovedReprint?->approved_at ? $latestApprovedReprint->approved_at->format('M d, Y') : date('M d, Y') }} ***
        </div>
    @endif

    {{-- Cancellation Diagonal Watermark --}}
    @if ($invoice->isCancelled())
        <div class="watermark-cancelled">
            <div class="watermark-text">CANCELLED</div>
            <div class="watermark-sub">VOID &bull; NOT VALID FOR PAYMENT OR INPUT TAX CREDIT</div>
        </div>
    @elseif (!empty($isDuplicate))
        <div class="watermark-duplicate">
            <div class="watermark-text">DUPLICATE</div>
            <div class="watermark-sub">
                OFFICIAL RE-ISSUE &bull; AUTHORIZED BY {{ strtoupper($latestApprovedReprint?->approvedBy?->name ?? 'MANAGEMENT') }}
                &bull; {{ $latestApprovedReprint?->approved_at ? $latestApprovedReprint->approved_at->format('d-M-Y H:i') : date('d-M-Y') }}
                @if(!empty($latestApprovedReprint?->reprint_count))
                    &bull; COPY #{{ $latestApprovedReprint->reprint_count }}
                @endif
            </div>
        </div>
    @endif
    {{-- GST E-Invoice & E-Way Bill Compliance Header Box --}}
    @if (!empty($invoice->irn))
        <table class="w-full collapse" style="margin-bottom: 12px; border: 1px solid #c7d2fe; background-color: #f8faff; padding: 6px 8px;">
            <tr>
                <td style="vertical-align: top; width: 78%; padding: 4px;">
                    <div style="font-size: 8.5px; font-weight: bold; text-transform: uppercase; color: #4338ca; letter-spacing: 0.5px; margin-bottom: 2px;">
                        NIC GST E-Invoice & E-Way Bill Compliance
                    </div>
                    <div style="font-size: 8.5px; line-height: 1.35; color: #1e293b; margin-bottom: 3px;">
                        <strong>IRN:</strong>
                        <span class="font-mono" style="font-size: 7.5px; word-break: break-all; color: #312e81; background-color: #e0e7ff; padding: 1px 3px;">
                            {{ $invoice->irn }}
                        </span>
                    </div>
                    <div style="font-size: 8.5px; line-height: 1.35; color: #334155; margin-bottom: 2px;">
                        <strong>Ack No:</strong> <span class="font-mono">{{ $invoice->ack_no ?? 'N/A' }}</span>
                        &nbsp;&bull;&nbsp;
                        <strong>Ack Date:</strong> <span>{{ $invoice->ack_date ? (is_string($invoice->ack_date) ? date('M d, Y H:i', strtotime($invoice->ack_date)) : $invoice->ack_date->format('M d, Y H:i')) : 'N/A' }}</span>
                    </div>
                    @if (!empty($invoice->eway_bill_no))
                        <div style="font-size: 8.5px; line-height: 1.35; color: #15803d;">
                            <strong>E-Way Bill No:</strong> <span class="font-mono font-bold">{{ $invoice->eway_bill_no }}</span>
                            @if ($invoice->eway_bill_valid_until)
                                &nbsp;&bull;&nbsp;
                                <strong>Validity:</strong> <span>{{ is_string($invoice->eway_bill_valid_until) ? date('M d, Y H:i', strtotime($invoice->eway_bill_valid_until)) : $invoice->eway_bill_valid_until->format('M d, Y H:i') }}</span>
                            @endif
                        </div>
                    @endif
                </td>
                <td style="vertical-align: middle; text-align: right; width: 22%; padding: 4px;">
                    @if (!empty($qrCodeSvg))
                        <div style="text-align: center; display: inline-block;">
                            <img src="{{ $qrCodeSvg }}" style="width: 85px; height: 85px;" alt="NIC E-Invoice QR">
                            <div style="font-size: 7.5px; font-weight: bold; color: #4338ca; text-transform: uppercase; margin-top: 1px;">
                                NIC E-Invoice QR
                            </div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    {{-- Client & Billing Address Box --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Billed To (Customer):</div>
                <div class="party-name">{{ $invoice->customer->name }}</div>
                <div class="party-details">
                    <strong>Account #:</strong> {{ $invoice->customer->partner_number }}<br>
                    <strong>Tax / VAT ID:</strong> {{ $invoice->customer->tax_id ?? 'N/A' }}<br>
                    {{ $invoice->customer->address ?? 'Address on file' }}<br>
                    {{ $invoice->customer->email }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Payment Settlement Details:</div>
                <div class="party-details" style="margin-top: 3px;">
                    <strong>Bank Name:</strong> {{ $company->bank_name ?? 'Standard Commercial Bank' }}<br>
                    <strong>Account Name:</strong> {{ $company->bank_account_name ?? ($company->company_name ?? 'LuckyForge ERP') }}<br>
                    <strong>IBAN / Account #:</strong> {{ $company->bank_account_number ?? 'On File' }}<br>
                    <strong>SWIFT / BIC:</strong> {{ $company->bank_swift_bic ?? 'N/A' }}<br>
                    <strong>Remittance Ref:</strong> {{ $invoice->invoice_number }}
                </div>
            </td>
        </tr>
    </table>

    @php
        $curr = $company->currency_symbol ?? '$';
        $productsSubtotal = (float)($invoice->salesOrder ? $invoice->salesOrder->items->sum('total_price') : 0);
        $servicesSubtotal = (float)($invoice->salesOrder ? $invoice->salesOrder->services->sum('charge_amount') : 0);
        $orderSubtotal = $productsSubtotal + $servicesSubtotal;
        $subtotal = (float)$invoice->subtotal_amount > 0 ? (float)$invoice->subtotal_amount : ($orderSubtotal > 0 ? $orderSubtotal : (float)$invoice->total_amount);

        // Tax snapshot fields
        $taxRate = (float)($invoice->tax_rate ?: ($company->default_tax_rate ?? 0.00));
        $taxAmount = (float)($invoice->tax_amount ?: ($subtotal * ($taxRate / 100)));
        $cgstRate = (float)$invoice->cgst_rate;
        $cgstAmount = (float)$invoice->cgst_amount;
        $sgstRate = (float)$invoice->sgst_rate;
        $sgstAmount = (float)$invoice->sgst_amount;
        $igstRate = (float)$invoice->igst_rate;
        $igstAmount = (float)$invoice->igst_amount;

        $grandTotal = (float)$invoice->total_amount > 0 ? (float)$invoice->total_amount : ($subtotal + $taxAmount);
        $paidTotal = (float)$invoice->paid_amount;
        $balanceRemaining = (float)$invoice->balance_due;
    @endphp

    {{-- Line Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 20%;">SKU</th>
                <th class="text-left" style="width: 35%;">Item Description</th>
                <th class="text-right" style="width: 12%;">Qty</th>
                <th class="text-right" style="width: 13%;">Unit Price</th>
                <th class="text-right" style="width: 15%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->salesOrder->items as $index => $item)
                <tr class="{{ $index % 2 === 0 ? 'even' : 'odd' }}">
                    <td class="text-left theme-muted font-mono">{{ $index + 1 }}</td>
                    <td class="font-mono text-left">
                        <span class="font-bold">{{ $item->product->sku }}</span>
                        <div style="font-size: 8px; color: #64748b; font-weight: normal;">HSN: {{ $item->product->hsn_code ?: '8418' }}</div>
                    </td>
                    <td class="text-left">
                        <div>{{ $item->product->name }}</div>
                        @if($item->warrantyPlan)
                            <div style="font-size: 8.5px; color: #4f46e5; margin-top: 2px;">
                                Coverage: {{ $item->warrantyPlan->name }} ({{ $item->warrantyPlan->duration_months }} Months) [Complimentary]
                            </div>
                        @endif
                    </td>
                    <td class="text-right font-mono">{{ number_format((float)$item->ordered_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                    <td class="text-right font-mono">{{ $curr }}{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="text-right font-mono font-bold">{{ $curr }}{{ number_format((float)$item->total_price, 2) }}</td>
                </tr>
            @endforeach

            @if($invoice->salesOrder && $invoice->salesOrder->services->isNotEmpty())
                <tr>
                    <td colspan="6" style="background-color: #f8fafc; font-weight: bold; font-size: 8.5px; text-transform: uppercase; color: #475569; padding: 4px 6px;">
                        Commercial Services & Labor Charges
                    </td>
                </tr>
                @foreach($invoice->salesOrder->services as $sIndex => $service)
                    <tr>
                        <td style="text-align: center; font-family: monospace; font-size: 8.5px;">S{{ $sIndex + 1 }}</td>
                        <td style="font-family: monospace; font-size: 8.5px; color: #6366f1;">SERVICE</td>
                        <td>
                            <div style="font-weight: 600; font-size: 9px;">{{ $service->service_name }}</div>
                            @if($service->notes)
                                <div style="font-size: 8px; color: #64748b;">{{ $service->notes }}</div>
                            @endif
                        </td>
                        <td style="text-align: right; font-family: monospace; font-size: 8.5px;">1.00 job</td>
                        <td style="text-align: right; font-family: monospace; font-size: 8.5px;">{{ $curr }}{{ number_format((float)$service->charge_amount, 2) }}</td>
                        <td style="text-align: right; font-family: monospace; font-size: 8.5px; font-weight: 600;">{{ $curr }}{{ number_format((float)$service->charge_amount, 2) }}</td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>

    {{-- Financial Totals Summary --}}
    <table class="totals-table">
        @if ($servicesSubtotal > 0)
            <tr>
                <td class="text-left">Products Subtotal:</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($productsSubtotal, 2) }}</td>
            </tr>
            <tr>
                <td class="text-left">Services Subtotal:</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($servicesSubtotal, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td class="text-left">Subtotal:</td>
            <td class="text-right font-mono font-bold">{{ $curr }}{{ number_format($subtotal, 2) }}</td>
        </tr>
        @if ($cgstAmount > 0 || $sgstAmount > 0)
            <tr>
                <td class="text-left">CGST ({{ number_format($cgstRate, 2) }}%):</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($cgstAmount, 2) }}</td>
            </tr>
            <tr>
                <td class="text-left">SGST ({{ number_format($sgstRate, 2) }}%):</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($sgstAmount, 2) }}</td>
            </tr>
        @elseif ($igstAmount > 0)
            <tr>
                <td class="text-left">IGST ({{ number_format($igstRate, 2) }}%):</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($igstAmount, 2) }}</td>
            </tr>
        @elseif ($taxAmount > 0)
            <tr>
                <td class="text-left">Tax / GST ({{ number_format($taxRate, 2) }}%):</td>
                <td class="text-right font-mono">{{ $curr }}{{ number_format($taxAmount, 2) }}</td>
            </tr>
        @endif
        <tr class="grand-total">
            <td class="text-left">Total Invoiced:</td>
            <td class="text-right font-mono">{{ $curr }}{{ number_format($grandTotal, 2) }}</td>
        </tr>
        @if ($invoice->payments->isNotEmpty() || $paidTotal > 0)
            <tr>
                <td class="text-left" style="color: #059669;">Remitted Payments:</td>
                <td class="text-right font-mono font-bold" style="color: #059669;">
                    -{{ $curr }}{{ number_format($paidTotal, 2) }}
                </td>
            </tr>
            <tr style="border-top: 1px solid #cbd5e1;">
                <td class="text-left font-bold" style="color: #d97706;">Remaining Balance:</td>
                <td class="text-right font-mono font-bold" style="color: #d97706;">
                    {{ $curr }}{{ number_format($balanceRemaining, 2) }}
                </td>
            </tr>
        @endif
    </table>

    {{-- Remittance Note --}}
    <div class="notes-box">
        <strong>Terms & Conditions:</strong> {{ $company->invoice_terms ?? 'Payment due upon agreed terms. Outstanding balances after the due date are subject to statutory interest. Thank you for your business.' }}
    </div>

    {{-- Authorization Block --}}
    <table class="signature-table collapse">
        <tr>
            <td style="width: 50%;">
                <div class="signature-line"></div>
                <div class="signature-caption">Authorized Finance Signatory</div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div class="signature-line" style="margin-left: auto;"></div>
                <div class="signature-caption">Customer Acceptance & Date</div>
            </td>
        </tr>
    </table>
@endsection