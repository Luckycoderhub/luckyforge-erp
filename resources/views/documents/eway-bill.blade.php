@extends('documents.layouts.pdf', ['documentTitle' => 'E-Way Bill ' . $ewbNo])

@section('document-header-meta')
    <h2 class="document-title" style="color: #0f766e; font-size: 17px; margin-bottom: 2px;">
        FORM GST EWB-01
    </h2>
    <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase; margin-bottom: 4px;">
        (See rule 138 of CGST Rules, 2017)
    </div>
    <div class="doc-meta">
        <strong>E-Way Bill No:</strong> <span class="font-mono font-bold" style="color: #0f766e; font-size: 11.5px;">{{ $ewbNo }}</span><br>
        <strong>Generated Date:</strong> {{ $delivery->delivery_date ? $delivery->delivery_date->format('d/m/Y H:i') : date('d/m/Y H:i') }}<br>
        <strong>Valid Until:</strong> <span class="font-mono font-bold">{{ $delivery->eway_bill_valid_until ? (is_string($delivery->eway_bill_valid_until) ? date('d/m/Y H:i', strtotime($delivery->eway_bill_valid_until)) : $delivery->eway_bill_valid_until->format('d/m/Y H:i')) : date('d/m/Y H:i', strtotime('+3 days')) }}</span><br>
        <strong>Supply Type:</strong> <span class="font-bold">Outward &bull; Supply of Goods</span>
    </div>
@endsection

@section('content')
    @php
        $curr = $company->currency_symbol ?? '₹';
        $customer = $delivery->salesOrder->customer;
        $warehouse = $delivery->warehouse;
        $order = $delivery->salesOrder;

        // Calculate values based on delivered quantities and order unit prices
        $taxableValue = 0;
        $totalTax = 0;
        foreach ($delivery->items as $dItem) {
            $soItem = $order->items->firstWhere('product_id', $dItem->product_id);
            $price = $soItem ? (float)$soItem->unit_price : (float)$dItem->product->standard_cost;
            $rate = $soItem ? (float)$soItem->tax_percent : 18.00;
            $lineSub = (float)$dItem->quantity * $price;
            $lineTax = $lineSub * ($rate / 100);
            $taxableValue += $lineSub;
            $totalTax += $lineTax;
        }
        $totalInvoiceValue = $taxableValue + $totalTax;
    @endphp

    {{-- Official Government Header Banner --}}
    <div style="margin-top: 4px; margin-bottom: 10px; padding: 6px 10px; background-color: #f0fdfa; border: 1.5px solid #0d9488; border-radius: 4px;">
        <table class="w-full collapse">
            <tr>
                <td style="width: 75%; vertical-align: middle;">
                    <div style="font-size: 10.5px; font-weight: bold; color: #115e59; text-transform: uppercase; letter-spacing: 0.5px;">
                        National Informatics Centre &bull; E-Way Bill System
                    </div>
                    <div style="font-size: 8.5px; color: #334155; margin-top: 2px;">
                        Electronic Consignment Transit Pass generated under Central, State, and Integrated Goods and Services Tax Acts.
                    </div>
                </td>
                <td style="width: 25%; text-align: right; vertical-align: middle;">
                    @if (extension_loaded('gd') && !empty($qrCodeSvg))
                        <div style="text-align: center; display: inline-block;">
                            <img src="{{ $qrCodeSvg }}" style="width: 75px; height: 75px;" alt="EWB Verification QR">
                            <div style="font-size: 7px; font-weight: bold; color: #0d9488; text-transform: uppercase; margin-top: 1px;">
                                QR Verification
                            </div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- PART-A: Consignment Information --}}
    <div style="background-color: #0f766e; color: #ffffff; padding: 4px 8px; font-size: 9.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">
        PART-A: Consignment & Supply Details
    </div>
    <table class="w-full collapse" style="border: 1px solid #cbd5e1; border-top: none; margin-bottom: 12px; font-size: 9.5px;">
        <tr>
            <td style="width: 50%; padding: 6px 8px; border-right: 1px solid #cbd5e1; vertical-align: top;">
                <strong style="color: #475569; text-transform: uppercase; font-size: 8.5px; display: block; margin-bottom: 2px;">1. FROM / CONSIGNOR (SUPPLIER)</strong>
                <strong>GSTIN:</strong> <span class="font-mono font-bold">{{ $company->tax_id ?? '23AAACS1234F1Z5' }}</span><br>
                <strong>Name:</strong> {{ $company->company_name ?? 'LuckyForge ERP' }}<br>
                <strong>Dispatch Facility:</strong> {{ $warehouse->name }} ({{ $warehouse->code }})<br>
                <strong>Address:</strong> {{ $warehouse->location ?? $company->address ?? 'Warehouse Dock #1, Central Hub' }}<br>
                <strong>State:</strong> {{ substr($company->tax_id ?? '23', 0, 2) === '23' ? 'Madhya Pradesh (23)' : 'State Tax Jurisdiction' }}
            </td>
            <td style="width: 50%; padding: 6px 8px; vertical-align: top;">
                <strong style="color: #475569; text-transform: uppercase; font-size: 8.5px; display: block; margin-bottom: 2px;">2. TO / CONSIGNEE (RECIPIENT)</strong>
                <strong>GSTIN:</strong> <span class="font-mono font-bold">{{ $customer->tax_id ?? 'URP (Unregistered / Retail)' }}</span><br>
                <strong>Name:</strong> {{ $customer->name }} ({{ $customer->partner_number }})<br>
                <strong>Place of Delivery:</strong> {{ $customer->shipping_address ?? $customer->billing_address ?? 'Customer Commercial Delivery Address on Record' }}<br>
                <strong>Contact:</strong> {{ $customer->phone ?? $customer->email ?? 'N/A' }}<br>
                <strong>State:</strong> {{ !empty($customer->tax_id) && preg_match('/^(\d{2})/', preg_replace('/^GSTIN/i', '', $customer->tax_id), $m) ? 'State Code (' . $m[1] . ')' : 'Destination Jurisdiction' }}
            </td>
        </tr>
        <tr style="border-top: 1px solid #cbd5e1; background-color: #f8fafc;">
            <td style="padding: 5px 8px; border-right: 1px solid #cbd5e1;">
                <strong>Document Type:</strong> Delivery Challan / Dispatch Note<br>
                <strong>Document No:</strong> <span class="font-mono font-bold">{{ $delivery->delivery_number }}</span>
            </td>
            <td style="padding: 5px 8px;">
                <strong>Document Date:</strong> {{ $delivery->delivery_date->format('d/m/Y') }}<br>
                <strong>Origin SO:</strong> <span class="font-mono">{{ $order->so_number }}</span>
            </td>
        </tr>
        <tr style="border-top: 1px solid #cbd5e1;">
            <td style="padding: 5px 8px; border-right: 1px solid #cbd5e1;">
                <strong>Total Taxable Value:</strong> {{ $curr }}{{ number_format($taxableValue, 2) }}<br>
                <strong>Total GST Amount:</strong> {{ $curr }}{{ number_format($totalTax, 2) }}
            </td>
            <td style="padding: 5px 8px;">
                <strong>Total Consignment Value:</strong> <span class="font-mono font-bold" style="color: #0f766e; font-size: 11px;">{{ $curr }}{{ number_format($totalInvoiceValue, 2) }}</span><br>
                <strong>Reason for Transportation:</strong> Outward Supply &bull; Sale / Contract Fulfillment
            </td>
        </tr>
    </table>

    {{-- PART-B: Transportation Details --}}
    <div style="background-color: #334155; color: #ffffff; padding: 4px 8px; font-size: 9.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">
        PART-B: Vehicle & Transporter Details
    </div>
    <table class="w-full collapse" style="border: 1px solid #cbd5e1; border-top: none; margin-bottom: 14px; font-size: 9.5px;">
        <tr style="background-color: #f8fafc;">
            <th style="padding: 4px 6px; text-align: left; border-right: 1px solid #cbd5e1; font-size: 8.5px; text-transform: uppercase;">Mode</th>
            <th style="padding: 4px 6px; text-align: left; border-right: 1px solid #cbd5e1; font-size: 8.5px; text-transform: uppercase;">Vehicle No. / Consignment Note</th>
            <th style="padding: 4px 6px; text-align: left; border-right: 1px solid #cbd5e1; font-size: 8.5px; text-transform: uppercase;">From Location</th>
            <th style="padding: 4px 6px; text-align: left; border-right: 1px solid #cbd5e1; font-size: 8.5px; text-transform: uppercase;">Entered Date</th>
            <th style="padding: 4px 6px; text-align: left; font-size: 8.5px; text-transform: uppercase;">Carrier / Transporter</th>
        </tr>
        <tr>
            <td style="padding: 5px 6px; border-right: 1px solid #cbd5e1; font-weight: bold;">Road</td>
            <td style="padding: 5px 6px; border-right: 1px solid #cbd5e1;" class="font-mono font-bold text-slate-800">
                {{ $delivery->carrier_tracking_ref ?? 'MH-12-RN-8841 (Direct Freight)' }}
            </td>
            <td style="padding: 5px 6px; border-right: 1px solid #cbd5e1;">
                {{ $warehouse->code }} (PIN: 452001)
            </td>
            <td style="padding: 5px 6px; border-right: 1px solid #cbd5e1;">
                {{ $delivery->delivery_date->format('d/m/Y') }}
            </td>
            <td style="padding: 5px 6px;">
                Corporate Dedicated Fleet Logistics
            </td>
        </tr>
    </table>

    {{-- Consignment Manifest Goods Table --}}
    <div style="font-size: 10px; font-weight: bold; color: #1e293b; text-transform: uppercase; margin-bottom: 4px; letter-spacing: 0.5px;">
        Consignment Manifest & Product Line Item Specifications
    </div>
    <table class="items-table" style="margin-top: 0; font-size: 9.5px;">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 18%;">Product SKU</th>
                <th class="text-left" style="width: 32%;">Item Description</th>
                <th class="text-center" style="width: 10%;">HSN Code</th>
                <th class="text-right" style="width: 12%;">Quantity</th>
                <th class="text-right" style="width: 11%;">Unit Value</th>
                <th class="text-right" style="width: 12%;">Taxable Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($delivery->items as $index => $item)
                @php
                    $soItem = $order->items->firstWhere('product_id', $item->product_id);
                    $price = $soItem ? (float)$soItem->unit_price : (float)$item->product->standard_cost;
                    $lineTotal = (float)$item->quantity * $price;
                @endphp
                <tr class="{{ $index % 2 === 0 ? 'even' : 'odd' }}">
                    <td class="text-left font-mono theme-muted">{{ $index + 1 }}</td>
                    <td class="font-mono font-bold text-left text-slate-900">{{ $item->product->sku }}</td>
                    <td class="text-left">
                        <div style="font-weight: 600;">{{ $item->product->name }}</div>
                        @if ($item->warehouseLocation)
                            <div style="font-size: 7.5px; color: #64748b; font-family: monospace;">Dispatched Bin: {{ $item->warehouseLocation->code }}</div>
                        @endif
                    </td>
                    <td class="text-center font-mono font-semibold">{{ $item->product->hsn_code ?: '8418' }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format((float)$item->quantity, 2) }} {{ $item->product->unitOfMeasure->symbol }}</td>
                    <td class="text-right font-mono">{{ $curr }}{{ number_format($price, 2) }}</td>
                    <td class="text-right font-mono font-bold">{{ $curr }}{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Official Statutory Declaration & Signatures --}}
    <table class="signature-table collapse" style="margin-top: 25px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div style="font-size: 8px; color: #64748b; line-height: 1.35; padding-right: 15px;">
                    <strong>Statutory Regulatory Notice:</strong> This document represents a statutory electronic transit consignment slip (Form GST EWB-01). The carrier must produce this consignment slip along with accompanying physical delivery note/commercial invoice for verification by any authorized GST inspection officer in transit.
                </div>
            </td>
            <td style="width: 50%; text-align: right; vertical-align: bottom;">
                <div class="signature-line" style="margin-left: auto;"></div>
                <div class="signature-caption">Authorized Signatory &amp; Dispatch Officer Stamp</div>
            </td>
        </tr>
    </table>
@endsection
