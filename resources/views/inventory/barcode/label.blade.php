@php
    $companyName = strtoupper(\App\Models\CompanySetting::getSettings()->company_name ?? 'ENTERPRISE ERP');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label: {{ $product->sku }}</title>
    <style>
        @page { size: 60mm 40mm; margin: 0; }

        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #000; background: #fff; }

        /* The label itself: exactly 60mm x 40mm, content flexes so nothing is ever clipped */
        .label {
            display: flex;
            flex-direction: column;
            width: 60mm;
            height: 40mm;
            padding: 2.5mm 3mm;
            overflow: hidden;
            background: #fff;
            page-break-after: avoid;
        }

        .header {
            display: flex;
            justify-content: space-between;
            gap: 2mm;
            padding-bottom: 1mm;
            margin-bottom: 1mm;
            border-bottom: 0.2mm solid #000;
            font-size: 5.6pt;
            font-weight: 700;
            letter-spacing: 0.1mm;
            white-space: nowrap;
        }
        .header span:first-child { overflow: hidden; text-overflow: ellipsis; }

        .product-title {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            font-size: 6.8pt;
            font-weight: 700;
            line-height: 1.15;
        }

        .barcode-container {
            flex: 1 1 0;
            min-height: 0;
            margin: 1mm 0;
        }
        .barcode-container svg {
            display: block;
            width: 100%;
            height: 100%;
            shape-rendering: crispEdges; /* sharp bars scan more reliably on thermal printers */
        }

        .sku-text {
            margin-bottom: 1mm;
            font-family: 'Courier New', monospace;
            font-size: 6.8pt;
            font-weight: 700;
            letter-spacing: 0.25mm;
            text-align: center;
        }

        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 1mm;
            border-top: 0.2mm solid #000;
            font-size: 5.6pt;
        }

        /* Screen preview: enlarged label on a neutral background (print stays 1:1) */
        @media screen {
            body { padding: 16px; background: #e5e7eb; }
            .toolbar { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; font-size: 12px; color: #4b5563; }
            .toolbar button {
                padding: 6px 14px; border: 0; border-radius: 6px; cursor: pointer;
                font-size: 12px; font-weight: 600; color: #fff; background: #4f46e5;
            }
            .toolbar button:hover { background: #4338ca; }
            .label { zoom: 2.6; box-shadow: 0 1px 6px rgba(0, 0, 0, .25); }
        }

        @media print {
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print Label</button>
        <span>Configured for standard 60mm × 40mm thermal rolls</span>
    </div>

    <div class="label">
        <div class="header">
            <span>{{ $companyName }}</span>
            <span>{{ strtoupper($product->type->value) }}</span>
        </div>

        <div class="product-title">{{ $product->name }}</div>

        <div class="barcode-container">
            {!! $barcodeSvg !!}
        </div>

        <div class="sku-text">*{{ $product->sku }}*</div>

        <div class="footer">
            <span>UOM: {{ $product->unitOfMeasure->symbol }} ({{ $product->unitOfMeasure->code }})</span>
            <span>TAG: {{ date('Y-m-d') }}</span>
        </div>
    </div>

    <script>
        // Print as soon as the label has painted (no waiting on anything else).
        window.addEventListener('load', function () {
            requestAnimationFrame(function () { setTimeout(function () { window.print(); }, 50); });
        });
    </script>
</body>
</html>