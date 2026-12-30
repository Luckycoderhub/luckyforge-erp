<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pick-List {{ $delivery->delivery_number }} - {{ $delivery->warehouse->code }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
        }
        body {
            background-color: #f8fafc;
            padding: 24px;
            font-size: 12px;
            line-height: 1.4;
        }
        .page {
            background: #ffffff;
            max-width: 800px;
            margin: 0 auto;
            padding: 28px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-radius: 6px;
        }
        .no-print {
            max-width: 800px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #4f46e5;
            color: #ffffff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 16px;
        }
        .title {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
            font-weight: 500;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 11px;
        }
        .meta-item label {
            display: block;
            text-transform: uppercase;
            font-size: 9.5px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 2px;
        }
        .meta-item span {
            font-weight: 600;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .banner {
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            color: #3730a3;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th {
            background: #f1f5f9;
            color: #334155;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            padding: 8px 10px;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
            font-size: 11.5px;
        }
        tr:nth-child(even) td {
            background: #fafafa;
        }
        .stop-badge {
            display: inline-block;
            width: 20px;
            height: 20px;
            line-height: 20px;
            text-align: center;
            background: #0f172a;
            color: #ffffff;
            border-radius: 50%;
            font-weight: 700;
            font-size: 10px;
        }
        .bin-tag {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 800;
            font-size: 12px;
            color: #4338ca;
            background: #e0e7ff;
            border: 1px solid #a5b4fc;
            padding: 2px 7px;
            border-radius: 3px;
            white-space: nowrap;
        }
        .sku-tag {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            color: #0f172a;
        }
        .qty-val {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            font-size: 13px;
        }
        .checkbox-box {
            width: 18px;
            height: 18px;
            border: 2px solid #475569;
            border-radius: 3px;
            margin: 0 auto;
        }
        .barcode-strip {
            display: inline-block;
            font-family: "Libre Barcode 39", "Courier New", monospace;
            font-size: 14px;
            letter-spacing: 2px;
            color: #334155;
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 2px;
        }
        .signoff {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 32px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 16px;
        }
        .signoff-box {
            border: 1px solid #e2e8f0;
            padding: 10px;
            border-radius: 4px;
            background: #fcfcfc;
            min-height: 65px;
        }
        .signoff-box label {
            display: block;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 24px;
        }
        .signoff-box .line {
            border-bottom: 1px solid #94a3b8;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .page {
                border: none;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
            th {
                background: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .bin-tag {
                background: #eef2ff !important;
                border-color: #c7d2fe !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('sales.deliveries.show', $delivery->id) }}" class="btn btn-secondary">&larr; Back to Delivery Note</a>
        <button onclick="window.print()" class="btn">
            <svg style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Print Pick-List</span>
        </button>
    </div>

    <div class="page">
        {{-- Header --}}
        <div class="header">
            <div>
                <h1 class="title">Warehouse Order Pick-List</h1>
                <p class="subtitle">Sequential S-Shape Walk Route &bull; Standard Dispatch Manifest</p>
            </div>
            <div style="text-align: right;">
                <div style="font-weight: 800; font-size: 14px; font-family: monospace;">{{ $delivery->delivery_number }}</div>
                <div style="font-size: 10.5px; color: #64748b;">SO: {{ $delivery->salesOrder->so_number }}</div>
            </div>
        </div>

        {{-- Meta Grid --}}
        <div class="meta-grid">
            <div class="meta-item">
                <label>Warehouse Facility</label>
                <span>{{ $delivery->warehouse->code }}</span>
            </div>
            <div class="meta-item">
                <label>Dispatch Date</label>
                <span>{{ $delivery->delivery_date->format('Y-m-d') }}</span>
            </div>
            <div class="meta-item">
                <label>Customer Account</label>
                <span title="{{ $delivery->salesOrder->customer->name }}">{{ Str::limit($delivery->salesOrder->customer->name, 20) }}</span>
            </div>
            <div class="meta-item">
                <label>Total Lines</label>
                <span>{{ $sortedItems->count() }} Pick Stops</span>
            </div>
        </div>

        {{-- Route Optimization Banner --}}
        <div class="banner">
            <span>&bull;</span>
            <span>Items sequenced by ascending Bin Coordinate order for efficient single-pass picking without aisle backtracking.</span>
        </div>

        {{-- Pick Items Table --}}
        <table>
            <thead>
                <tr>
                    <th style="width: 45px; text-align: center;">Stop</th>
                    <th style="width: 140px;">Bin / Rack</th>
                    <th style="width: 110px;">Product SKU</th>
                    <th>Item Description</th>
                    <th style="text-align: right; width: 85px;">Required</th>
                    <th style="width: 90px; text-align: center;">Barcode</th>
                    <th style="width: 50px; text-align: center;">Picked</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sortedItems as $idx => $item)
                    <tr>
                        <td style="text-align: center;">
                            <span class="stop-badge">{{ $idx + 1 }}</span>
                        </td>
                        <td>
                            @if ($item->warehouseLocation)
                                <span class="bin-tag">{{ $item->warehouseLocation->code }}</span>
                            @else
                                <span style="color: #64748b; font-size: 11px; font-family: monospace;">Floor Area</span>
                            @endif
                        </td>
                        <td>
                            <span class="sku-tag">{{ $item->product->sku }}</span>
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $item->product->name }}</div>
                            @if ($item->product->description)
                                <div style="font-size: 10px; color: #64748b;">{{ Str::limit($item->product->description, 45) }}</div>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <span class="qty-val">{{ number_format((float)$item->quantity, 1) }}</span>
                            <span style="font-size: 10px; color: #64748b;">{{ $item->product->unitOfMeasure->symbol }}</span>
                        </td>
                        <td style="text-align: center;">
                            <span class="barcode-strip">*{{ $item->product->sku }}*</span>
                        </td>
                        <td style="text-align: center;">
                            <div class="checkbox-box"></div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">
                            No items in delivery note.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Verification Sign-Off Blocks --}}
        <div class="signoff">
            <div class="signoff-box">
                <label>1. Picked By (Warehouse Clerk)</label>
                <div class="line"></div>
            </div>
            <div class="signoff-box">
                <label>2. QC Verified By (Inspector)</label>
                <div class="line"></div>
            </div>
            <div class="signoff-box">
                <label>3. Marshalling / Staging Bay</label>
                <div class="line"></div>
            </div>
        </div>
    </div>
</body>
</html>
