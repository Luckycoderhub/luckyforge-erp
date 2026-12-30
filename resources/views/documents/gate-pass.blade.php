@extends('documents.layouts.pdf', ['documentTitle' => 'Outward Gate Pass ' . $gatePassNo])

@section('document-header-meta')
    <h2 class="document-title" style="color: #0284c7; font-size: 16px; margin-bottom: 2px;">
        SECURITY OUTWARD GATE PASS
    </h2>
    <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase; margin-bottom: 4px;">
        Factory Perimeter &amp; Cargo Exit Clearance
    </div>
    <div class="doc-meta">
        <strong>Gate Pass No:</strong> <span class="font-mono font-bold" style="color: #0284c7; font-size: 11.5px;">{{ $gatePassNo }}</span><br>
        <strong>Delivery Ref #:</strong> <span class="font-mono font-bold">{{ $delivery->delivery_number }}</span><br>
        <strong>Exit Timestamp:</strong> <span class="font-mono font-bold">{{ $delivery->gate_exited_at ? $delivery->gate_exited_at->format('d/m/Y H:i') : date('d/m/Y H:i') }}</span><br>
        <strong>Security Guard:</strong> {{ $delivery->gateGuard?->name ?? auth()->user()?->name ?? 'Authorized Gatekeeper' }}
    </div>
@endsection

@section('content')
    @php
        $customer = $delivery->salesOrder->customer;
        $warehouse = $delivery->warehouse;
    @endphp

    {{-- Gate Security Header Banner --}}
    <div style="margin-top: 4px; margin-bottom: 10px; padding: 6px 10px; background-color: #f0f9ff; border: 1.5px solid #0284c7; border-radius: 4px;">
        <table class="w-full collapse">
            <tr>
                <td style="width: 75%; vertical-align: middle;">
                    <div style="font-size: 10.5px; font-weight: bold; color: #0369a1; text-transform: uppercase; letter-spacing: 0.5px;">
                        Factory Physical Exit Verification &bull; Outward Cargo Cleared
                    </div>
                    <div style="font-size: 8.5px; color: #334155; margin-top: 2px;">
                        This document certifies physical outward verification of loaded goods, container seals, and vehicle credentials against dispatch manifest.
                    </div>
                </td>
                <td style="width: 25%; text-align: right; vertical-align: middle;">
                    @if (extension_loaded('gd') && !empty($qrCodeSvg))
                        <div style="text-align: center; display: inline-block;">
                            <img src="{{ $qrCodeSvg }}" style="width: 70px; height: 70px;" alt="Gate Pass QR">
                            <div style="font-size: 7px; font-weight: bold; color: #0284c7; text-transform: uppercase; margin-top: 1px;">
                                Security Seal QR
                            </div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- Consignee & Vehicle Verification Details --}}
    <table class="w-full address-box collapse" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding: 6px 8px; border-right: 1px solid #cbd5e1;">
                <div class="address-title" style="color: #0369a1; font-weight: bold; text-transform: uppercase; font-size: 9px; margin-bottom: 3px;">
                    Destination / Consignee:
                </div>
                <div class="party-name" style="font-size: 11px; font-weight: bold;">{{ $customer->name }}</div>
                <div class="party-details" style="font-size: 8.5px; color: #334155; margin-top: 2px;">
                    <strong>Customer #:</strong> {{ $customer->partner_number }}<br>
                    <strong>Address:</strong> {{ $customer->address ?? 'Destination on file' }}<br>
                    <strong>Phone:</strong> {{ $customer->phone ?? '—' }} &bull; <strong>Email:</strong> {{ $customer->email }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; padding: 6px 8px;">
                <div class="address-title" style="color: #0369a1; font-weight: bold; text-transform: uppercase; font-size: 9px; margin-bottom: 3px;">
                    Physical Vehicle &amp; Carrier Inspection:
                </div>
                <div class="party-details" style="font-size: 8.5px; color: #334155;">
                    <strong>Vehicle Reg Number:</strong> <span class="font-mono font-bold" style="color: #0f172a;">{{ $delivery->vehicle_number ?? 'Internal Shunt' }}</span><br>
                    <strong>Driver Name:</strong> {{ $delivery->driver_name ?? 'Designated Driver' }}<br>
                    <strong>Driver Contact:</strong> {{ $delivery->driver_phone ?? 'On file with transporter' }}<br>
                    <strong>Carrier / Transporter:</strong> {{ $delivery->transporter_name ?? $delivery->shipping_carrier ?? 'Direct Fleet' }}<br>
                    <strong>Container / Cargo Seal #:</strong> <span class="font-mono font-bold" style="color: #0369a1;">{{ $delivery->container_seal_number ?? 'INSPECTED & INTACT' }}</span>
                </div>
            </td>
        </tr>
    </table>

    {{-- Checkpoint Notes Box --}}
    @if ($delivery->gate_security_notes)
        <div style="margin-bottom: 10px; padding: 5px 8px; background-color: #f8fafc; border-left: 3px solid #0284c7; font-size: 8.5px; color: #334155;">
            <strong>Gate Security Inspection Notes:</strong> {{ $delivery->gate_security_notes }}
        </div>
    @endif

    {{-- Manifest Line Items Checklist --}}
    <table class="items-table" style="margin-bottom: 12px; font-size: 8.5px;">
        <thead>
            <tr style="background-color: #f1f5f9;">
                <th class="text-left" style="width: 5%;">#</th>
                <th class="text-left" style="width: 25%;">SKU</th>
                <th class="text-left" style="width: 45%;">Item Description</th>
                <th class="text-right" style="width: 15%;">Dispatched Qty</th>
                <th class="text-center" style="width: 10%;">Gate Verified</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($delivery->items as $idx => $item)
                <tr>
                    <td class="text-left font-mono">{{ $idx + 1 }}</td>
                    <td class="text-left font-mono font-bold">{{ $item->product->sku }}</td>
                    <td class="text-left">
                        {{ $item->product->name }}
                        @if ($item->warehouseLocation)
                            <span style="font-size: 7.5px; color: #64748b;">(Bay: {{ $item->warehouseLocation->code }})</span>
                        @endif
                    </td>
                    <td class="text-right font-mono font-bold">
                        {{ number_format($item->quantity, 2) }} {{ $item->product->unitOfMeasure?->code ?? 'PCS' }}
                    </td>
                    <td class="text-center font-bold" style="color: #059669;">
                        [ &check; ] OK
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Official Security Signatures & Authorization Box --}}
    <div style="margin-top: 15px; border-top: 1px dashed #cbd5e1; padding-top: 12px;">
        <table class="w-full collapse" style="font-size: 8.5px;">
            <tr>
                <td style="width: 33%; text-align: center; vertical-align: bottom;">
                    <div style="margin-bottom: 35px; border-bottom: 1px solid #94a3b8; width: 85%; margin-left: auto; margin-right: auto;"></div>
                    <strong>{{ $delivery->gateGuard?->name ?? 'Security Gate Officer' }}</strong><br>
                    <span style="color: #64748b;">Authorized Gatekeeper Signature</span>
                </td>
                <td style="width: 34%; text-align: center; vertical-align: bottom;">
                    <div style="margin-bottom: 35px; border-bottom: 1px solid #94a3b8; width: 85%; margin-left: auto; margin-right: auto;"></div>
                    <strong>{{ $delivery->driver_name ?? 'Authorized Driver' }}</strong><br>
                    <span style="color: #64748b;">Carrier Driver Acknowledgment</span>
                </td>
                <td style="width: 33%; text-align: center; vertical-align: bottom;">
                    <div style="margin-bottom: 35px; border-bottom: 1px solid #94a3b8; width: 85%; margin-left: auto; margin-right: auto;"></div>
                    <strong>{{ $warehouse->name }}</strong><br>
                    <span style="color: #64748b;">Warehouse Dispatch Authorization</span>
                </td>
            </tr>
        </table>
    </div>
@endsection
