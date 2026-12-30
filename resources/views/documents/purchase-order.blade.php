@extends('documents.layouts.pdf', ['documentTitle' => 'Purchase Order ' . $order->po_number])

@section('document-header-meta')
    <h2 class="document-title" style="color: #d97706;">PURCHASE ORDER</h2>
    <div class="doc-meta">
        <strong>PO Number:</strong> <span class="font-mono font-bold">{{ $order->po_number }}</span><br>
        <strong>Order Date:</strong> {{ $order->order_date->format('M d, Y') }}<br>
        <strong>Delivery Deadline:</strong> {{ $order->expected_delivery_date ? $order->expected_delivery_date->format('M d, Y') : 'Prompt' }}<br>
        <strong>Current Status:</strong> {{ $order->status->label() }}
    </div>
@endsection

@section('content')
    {{-- Vendor & Shipping Address Box --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Vendor / Supplier:</div>
                <div class="party-name">{{ $order->supplier->name }}</div>
                <div class="party-details">
                    <strong>Vendor Code:</strong> {{ $order->supplier->partner_number }}<br>
                    <strong>Tax / VAT ID:</strong> {{ $order->supplier->tax_id ?? 'N/A' }}<br>
                    {{ $order->supplier->address ?? 'Supplier address on file' }}<br>
                    <strong>Email:</strong> {{ $order->supplier->email }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Deliver To Warehouse:</div>
                <div class="party-details" style="margin-top: 3px;">
                    <strong>Consignee:</strong> {{ $company->company_name ?? 'Central Intake Facility' }}<br>
                    <strong>Delivery Address:</strong> {{ $company->address ?? 'Receiving Dock #2, Corporate Logistics' }}<br>
                    <strong>Contact / Hours:</strong> {{ $company->phone ?? '+1 (800) 555-0199' }} (08:00 - 16:30 Mon - Fri)<br>
                    <strong>Order Remarks:</strong> {{ $order->notes ?? 'Standard commercial purchasing terms apply.' }}
                </div>
            </td>
        </tr>
    </table>

    @php
        $curr = $company->currency_symbol ?? '$';
    @endphp

    {{-- Line Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 20%;">SKU</th>
                <th class="text-left" style="width: 35%;">Material Description</th>
                <th class="text-right" style="width: 12%;">Qty Ordered</th>
                <th class="text-right" style="width: 13%;">Agreed Price</th>
                <th class="text-right" style="width: 15%;">Total Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr class="{{ $index % 2 === 0 ? 'even' : 'odd' }}">
                    <td class="text-left theme-muted font-mono">{{ $index + 1 }}</td>
                    <td class="font-mono font-bold text-left">{{ $item->product->sku }}</td>
                    <td class="text-left">{{ $item->product->name }}</td>
                    <td class="text-right font-mono">{{ number_format((float)$item->ordered_quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                    <td class="text-right font-mono">{{ $curr }}{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="text-right font-mono font-bold">{{ $curr }}{{ number_format((float)$item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Financial Totals Summary --}}
    <table class="totals-table">
        <tr class="grand-total">
            <td class="text-left">Total Purchase Value:</td>
            <td class="text-right font-mono">{{ $curr }}{{ number_format((float)$order->total_amount, 2) }}</td>
        </tr>
    </table>

    <div class="notes-box">
        <strong>Procurement Conditions:</strong> {{ $company->po_terms ?? 'Standard procurement terms apply. Please cite this PO number on all shipping manifests, packages, and vendor invoices. Delivery must comply with dimensional specifications and quality standards.' }}
    </div>

    {{-- Signatory Block --}}
    <table class="signature-table collapse">
        <tr>
            <td style="width: 50%;">
                <div class="signature-line"></div>
                <div class="signature-caption">Authorized Purchasing Officer</div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div class="signature-line" style="margin-left: auto;"></div>
                <div class="signature-caption">Supplier Confirmation & Date</div>
            </td>
        </tr>
    </table>
@endsection