<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $documentTitle ?? 'Enterprise Document' }}</title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
            size: a4 portrait;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* Utility Layout Tables */
        .w-full { width: 100%; }
        .collapse { border-collapse: collapse; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'DejaVu Sans Mono', 'DejaVu Sans', monospace; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        /* Document Header */
        .header-table td { vertical-align: top; }
        .company-name { font-size: 18px; font-weight: bold; color: #0f172a; margin: 0; }
        .company-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
        .document-title { font-size: 20px; font-weight: bold; color: #4338ca; text-align: right; margin: 0; }
        .doc-meta { font-size: 10px; color: #475569; text-align: right; margin-top: 3px; }

        /* Party Addresses Box */
        .address-box {
            margin-top: 15px;
            margin-bottom: 20px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 0;
        }
        .address-title { font-size: 9px; font-weight: bold; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .party-name { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 3px; }
        .party-details { font-size: 10px; color: #475569; line-height: 1.35; margin-top: 2px; }

        /* Line Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .items-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 8px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .items-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10.5px;
        }
        .items-table tr.odd td { background-color: #ffffff; }
        .items-table tr.even td { background-color: #fdfdfe; }

        /* Totals Summary */
        .totals-table {
            width: 40%;
            margin-left: auto;
            margin-top: 15px;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 4px 6px;
            font-size: 10.5px;
        }
        .grand-total td {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            border-top: 2px solid #cbd5e1;
            border-bottom: 2px solid #cbd5e1;
            padding-top: 6px;
            padding-bottom: 6px;
        }

        /* Notes & Terms Box */
        .notes-box {
            margin-top: 25px;
            padding: 8px 10px;
            background-color: #f8fafc;
            border-left: 3px solid #6366f1;
            font-size: 9.5px;
            color: #475569;
        }

        /* Signatory & Footer */
        .signature-table {
            margin-top: 40px;
            width: 100%;
            page-break-inside: avoid;
        }
        .signature-line {
            width: 80%;
            border-bottom: 1px solid #94a3b8;
            margin-bottom: 4px;
        }
        .signature-caption {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
            font-size: 8.5px;
            color: #94a3b8;
        }

        /* Cancellation Watermark */
        .watermark-cancelled {
            position: fixed;
            top: 25%;
            left: 5%;
            right: 5%;
            text-align: center;
            transform: rotate(-30deg);
            z-index: 9999;
            border: 6px dashed #dc2626;
            padding: 18px 12px;
            background-color: #fef2f2;
            opacity: 0.85;
        }
        .watermark-text {
            font-size: 64px;
            font-weight: 900;
            color: #dc2626;
            letter-spacing: 12px;
            line-height: 1;
        }
        .watermark-sub {
            font-size: 11px;
            font-weight: bold;
            color: #b91c1c;
            letter-spacing: 2px;
            margin-top: 8px;
            text-transform: uppercase;
        }
        .text-cancelled {
            color: #dc2626 !important;
        }

        /* Duplicate Document Watermark */
        .watermark-duplicate {
            position: fixed;
            top: 25%;
            left: 5%;
            right: 5%;
            text-align: center;
            transform: rotate(-30deg);
            z-index: 9999;
            border: 6px dashed #d97706;
            padding: 18px 12px;
            background-color: #fffbeb;
            opacity: 0.88;
        }
        .watermark-duplicate .watermark-text {
            font-size: 64px;
            font-weight: 900;
            color: #b45309;
            letter-spacing: 12px;
            line-height: 1;
        }
        .watermark-duplicate .watermark-sub {
            font-size: 11px;
            font-weight: bold;
            color: #92400e;
            letter-spacing: 2px;
            margin-top: 8px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    {{-- Document Header --}}
    <table class="w-full header-table collapse" style="margin-bottom: 12px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                @if (extension_loaded('gd') && !empty($company->logo_base64))
                    <div style="margin-bottom: 5px;">
                        <img src="{{ $company->logo_base64 }}" alt="Logo" style="max-height: 44px; max-width: 180px; object-fit: contain;">
                    </div>
                @elseif (extension_loaded('gd') && !empty($company->logo_path))
                    <div style="margin-bottom: 5px;">
                        <img src="{{ asset('storage/' . $company->logo_path) }}" alt="Logo" style="max-height: 44px; max-width: 180px; object-fit: contain;">
                    </div>
                @endif
                <h1 class="company-name" style="font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; letter-spacing: -0.2px;">{{ $company->company_name ?? 'LuckyForge ERP' }}</h1>
                <div class="company-sub" style="font-size: 9.5px; color: #475569; line-height: 1.35; margin-top: 3px;">
                    @if(!empty($company->company_tagline))
                        <div style="font-weight: 600; color: #4338ca; margin-bottom: 2px;">{{ $company->company_tagline }}</div>
                    @endif
                    {{ $company->address ?? 'Plot 44, Tech Industrial Park, Sector 8' }}<br>
                    <strong>GSTIN / Tax ID:</strong> <span class="font-mono font-bold">{{ $company->tax_id ?? 'N/A' }}</span> &bull; 
                    <strong>Email:</strong> {{ $company->email ?? 'support@enterprisepro.local' }} &bull; 
                    <strong>Phone:</strong> {{ $company->phone ?? '+1 (800) 555-0199' }}
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                @yield('document-header-meta')
            </td>
        </tr>
    </table>

    {{-- Main Document Content --}}
    @yield('content')

    {{-- Universal Footer --}}
    <table class="w-full footer collapse">
        <tr>
            <td class="text-left">{{ $company->company_name ?? 'LuckyForge ERP' }} &copy; {{ date('Y') }} &bull; Double-Entry Immutable Ledger</td>
            <td class="text-right">Generated: {{ date('Y-m-d H:i') }} UTC</td>
        </tr>
    </table>
</body>
</html>