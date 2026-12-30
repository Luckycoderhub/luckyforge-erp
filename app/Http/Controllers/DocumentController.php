<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\DeliveryNote;
use App\Models\DocumentReprintRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    /**
     * Generate printable PDF for a Commercial Invoice.
     */
    public function invoice(Request $request, int $id): Response
    {
        return $this->invoicePdf($request, $id);
    }

    /**
     * Generate printable PDF for a Commercial Invoice with optional download.
     */
    public function invoicePdf(Request|int $request, ?int $id = null): Response
    {
        if (is_int($request)) {
            $id = $request;
            $request = request();
        }

        $invoice = Invoice::with([
            'customer',
            'salesOrder.items.product.unitOfMeasure',
            'salesOrder.items.warrantyPlan',
            'salesOrder.services',
            'payments',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();
        $taxIdentifier = $company->tax_identifier ?? $company->tax_id ?? '23AAACS1234F1Z5';

        $qrData = $invoice->signed_qr_code ?: ($invoice->irn ? "GSTIN:{$taxIdentifier}|INV:{$invoice->invoice_number}|IRN:{$invoice->irn}" : null);
        $qrCodeSvg = null;
        if ($qrData) {
            if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(100)->margin(1)->generate($qrData);
                $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            } elseif (class_exists(\BaconQrCode\Renderer\ImageRenderer::class)) {
                $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(100, 1),
                    new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
                );
                $writer = new \BaconQrCode\Writer($renderer);
                $svg = $writer->writeString($qrData);
                $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            }
        }

        $latestApprovedReprint = DocumentReprintRequest::with('approvedBy')
            ->where('document_type', 'invoice')
            ->where('document_id', $invoice->id)
            ->where('status', 'approved')
            ->latest('approved_at')
            ->first();

        $isDuplicate = (bool) $latestApprovedReprint;

        if ($latestApprovedReprint) {
            $latestApprovedReprint->increment('reprint_count');
        }

        $pdf = Pdf::loadView('documents.invoice', compact('invoice', 'company', 'qrCodeSvg', 'isDuplicate', 'latestApprovedReprint'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "Invoice-{$invoice->invoice_number}" . ($isDuplicate ? "-DUPLICATE" : "") . ".pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * Generate printable PDF for a Delivery Note / Dispatch Slip.
     */
    public function deliveryNote(Request $request, int $id): Response
    {
        $delivery = DeliveryNote::with([
            'salesOrder.customer',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.warehouseLocation',
            'reprintRequests.approvedBy',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();

        $latestApprovedReprint = $delivery->reprintRequests()
            ->where('status', 'approved')
            ->latest('approved_at')
            ->first();

        $isDuplicate = (bool) $latestApprovedReprint;

        if ($latestApprovedReprint) {
            $latestApprovedReprint->increment('reprint_count');
        }

        $pdf = Pdf::loadView('documents.delivery-note', compact('delivery', 'company', 'isDuplicate', 'latestApprovedReprint'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "DeliveryNote-{$delivery->delivery_number}" . ($isDuplicate ? "-DUPLICATE" : "") . ".pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * Generate printable PDF for a Vendor Purchase Order.
     */
    public function purchaseOrder(Request $request, int $id): Response
    {
        $order = PurchaseOrder::with([
            'supplier',
            'items.product.unitOfMeasure',
            'items.taxRate',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();

        $pdf = Pdf::loadView('documents.purchase-order', compact('order', 'company'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "PurchaseOrder-{$order->po_number}.pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * Generate dedicated Printable E-Way Bill Consignment Slip (Form GST EWB-01) for a Delivery Note.
     */
    public function ewayBillPdf(Request $request, int $id): Response
    {
        $delivery = DeliveryNote::with([
            'salesOrder.customer',
            'salesOrder.items.taxRate',
            'salesOrder.items.product.unitOfMeasure',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.warehouseLocation',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();
        $ewbNo = $delivery->eway_bill_no ?: 'EWB' . date('Ymd') . str_pad((string)$delivery->id, 4, '0', STR_PAD_LEFT);
        $taxIdentifier = $company->tax_identifier ?? $company->tax_id ?? '23AAACS1234F1Z5';

        $qrData = "EWB:{$ewbNo}|GSTIN:{$taxIdentifier}|DOC:{$delivery->delivery_number}|DT:" . ($delivery->delivery_date ? $delivery->delivery_date->format('Y-m-d') : date('Y-m-d'));
        $qrCodeSvg = null;
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(110)->margin(1)->generate($qrData);
            $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
        } elseif (class_exists(\BaconQrCode\Renderer\ImageRenderer::class)) {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(110, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $writer = new \BaconQrCode\Writer($renderer);
            $svg = $writer->writeString($qrData);
            $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
        }

        $pdf = Pdf::loadView('documents.eway-bill', compact('delivery', 'company', 'ewbNo', 'qrCodeSvg'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "EWayBill-{$ewbNo}.pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * Generate dedicated printable Outward Security Gate Pass PDF for a Delivery Note.
     */
    public function gatePassPdf(Request $request, int $id): Response
    {
        $delivery = DeliveryNote::with([
            'salesOrder.customer',
            'warehouse',
            'items.product.unitOfMeasure',
            'items.warehouseLocation',
            'gateGuard',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();
        $gatePassNo = $delivery->gate_pass_number ?: 'GP-' . date('Ym') . '-' . str_pad((string)$delivery->id, 4, '0', STR_PAD_LEFT);
        $taxIdentifier = $company->tax_identifier ?? $company->tax_id ?? '23AAACS1234F1Z5';

        $qrData = "GATEPASS:{$gatePassNo}|DOC:{$delivery->delivery_number}|VEHICLE:{$delivery->vehicle_number}|EXIT:" . ($delivery->gate_exited_at ? $delivery->gate_exited_at->toIso8601String() : 'PENDING');
        $qrCodeSvg = null;
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(110)->margin(1)->generate($qrData);
            $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
        } elseif (class_exists(\BaconQrCode\Renderer\ImageRenderer::class)) {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(110, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $writer = new \BaconQrCode\Writer($renderer);
            $svg = $writer->writeString($qrData);
            $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
        }

        $pdf = Pdf::loadView('documents.gate-pass', compact('delivery', 'company', 'gatePassNo', 'qrCodeSvg'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "GatePass-{$gatePassNo}.pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * Generate printable PDF for a Credit or Debit Note.
     */
    public function creditNote(Request $request, int $id): Response
    {
        $creditNote = CreditNote::with([
            'invoice.salesOrder',
            'customer',
            'createdBy',
            'items.product.unitOfMeasure',
            'items.warehouse',
        ])->findOrFail($id);

        $company = CompanySetting::first() ?? CompanySetting::getSettings();
        $taxIdentifier = $company->tax_identifier ?? $company->tax_id ?? '23AAACS1234F1Z5';

        $qrData = $creditNote->signed_qr_code ?: ($creditNote->irn ? "GSTIN:{$taxIdentifier}|DOC:{$creditNote->credit_note_number}|IRN:{$creditNote->irn}" : null);
        $qrCodeSvg = null;
        if ($qrData) {
            if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(100)->margin(1)->generate($qrData);
                $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            } elseif (class_exists(\BaconQrCode\Renderer\ImageRenderer::class)) {
                $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(100, 1),
                    new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
                );
                $writer = new \BaconQrCode\Writer($renderer);
                $svg = $writer->writeString($qrData);
                $qrCodeSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            }
        }

        $pdf = Pdf::loadView('documents.credit-note', compact('creditNote', 'company', 'qrCodeSvg'))
            ->setPaper('a4', 'portrait')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        $fileName = "{$creditNote->credit_note_number}.pdf";

        return $request->boolean('download')
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }
}
