@extends('documents.layouts.pdf', ['documentTitle' => 'Delivery Note ' . $delivery->delivery_number])

@section('document-header-meta')
    <h2 class="document-title" style="color: #059669;">DELIVERY DISPATCH NOTE</h2>
    <div class="doc-meta">
        <strong>Delivery Note #:</strong> <span class="font-mono font-bold">{{ $delivery->delivery_number }}</span><br>
        <strong>Dispatch Date:</strong> {{ $delivery->delivery_date->format('M d, Y') }}<br>
        <strong>Origin Warehouse:</strong> <span class="font-mono">{{ $delivery->warehouse->code }} ({{ $delivery->warehouse->name }})</span><br>
        <strong>Sales Order Ref:</strong> <span class="font-mono">{{ $delivery->salesOrder->so_number }}</span>
    </div>
@endsection

@section('content')
    {{-- Duplicate Audit Watermark --}}
    @if(!empty($isDuplicate))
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

    {{-- Logistics & Consignee Box --}}
    <table class="w-full address-box collapse">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Consignee / Delivery Address:</div>
                <div class="party-name">{{ $delivery->salesOrder->customer->name }}</div>
                <div class="party-details">
                    {{ $delivery->salesOrder->customer->address ?? 'Destination address on file' }}<br>
                    <strong>Contact Phone:</strong> {{ $delivery->salesOrder->customer->phone ?? '—' }}<br>
                    <strong>Email:</strong> {{ $delivery->salesOrder->customer->email }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="address-title">Shipping & Freight Details:</div>
                <div class="party-details" style="margin-top: 3px;">
                    <strong>Carrier / Transport:</strong> {{ $delivery->shipping_carrier ?? 'Direct Logistics' }}<br>
                    <strong>Waybill / Tracking #:</strong> {{ $delivery->tracking_number ?? 'Internal Dispatch' }}<br>
                    <strong>Dispatch Status:</strong> Released from Warehouse Stock<br>
                    <strong>Special Instructions:</strong> {{ $delivery->notes ?? 'Standard freight handling required.' }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Dispatched Line Items --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 25%;">SKU</th>
                <th class="text-left" style="width: 45%;">Item Description</th>
                <th class="text-right" style="width: 25%;">Dispatched Quantity</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($delivery->items as $index => $item)
                <tr class="{{ $index % 2 === 0 ? 'even' : 'odd' }}">
                    <td class="text-left theme-muted font-mono">{{ $index + 1 }}</td>
                    <td class="font-mono font-bold text-left">{{ $item->product->sku }}</td>
                    <td class="text-left">{{ $item->product->name }}</td>
                    <td class="text-right font-mono font-bold" style="font-size: 11px;">
                        {{ number_format((float)$item->quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="notes-box">
        <strong>Receiving Instructions:</strong> {{ $company->delivery_terms ?? 'Inspect items upon arrival. Any discrepancies or visible transport damage must be endorsed on this delivery note and reported to the dispatching warehouse within 48 hours.' }}
    </div>

    {{-- Inspection & Sign-off Block --}}
    <table class="signature-table collapse">
        <tr>
            <td style="width: 33%;">
                <div class="signature-line"></div>
                <div class="signature-caption">Warehouse Dispatch Officer</div>
            </td>
            <td style="width: 33%; text-align: center;">
                <div class="signature-line" style="margin: 0 auto 4px auto;"></div>
                <div class="signature-caption">Freight Carrier Driver</div>
            </td>
            <td style="width: 33%; text-align: right;">
                <div class="signature-line" style="margin-left: auto;"></div>
                <div class="signature-caption">Received In Good Order By</div>
            </td>
        </tr>
    </table>
@endsection