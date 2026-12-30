<?php

namespace App\Services\Compliance;

use App\Enums\InvoiceStatus;
use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\DeliveryNote;
use App\Models\EInvoiceSetting;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EInvoiceService
{
    private EInvoiceSetting $settings;
    private string $baseUrl;

    public function __construct()
    {
        $this->settings = EInvoiceSetting::firstOrCreate(['id' => 1]);
        $this->baseUrl = $this->settings->environment === 'production'
            ? ($this->settings->production_base_url ?: 'https://einvoice1.gst.gov.in')
            : ($this->settings->sandbox_base_url ?: 'https://einv-apisandbox.nic.in');
    }

    /**
     * Retrieve a valid Bearer Token (Cached until expiry)
     */
    public function getAuthToken(): string
    {
        if ($this->settings->auth_token && $this->settings->token_expires_at && Carbon::now()->lt($this->settings->token_expires_at)) {
            return $this->settings->auth_token;
        }

        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            $token = 'MOCK_TOKEN_' . bin2hex(random_bytes(16));
            $this->settings->update([
                'auth_token' => $token,
                'token_expires_at' => Carbon::now()->addHours(5),
            ]);
            return $token;
        }

        $response = Http::withHeaders([
            'client_id' => $this->settings->client_id ?? '',
            'client_secret' => $this->settings->client_secret ?? '',
            'Gstin' => $this->settings->gstin ?? '',
        ])->post("{$this->baseUrl}/eivital/v1.04/auth", [
            'UserName' => $this->settings->username ?? '',
            'Password' => $this->settings->getDecryptedPassword() ?? '',
            'AppKey' => base64_encode(random_bytes(32)),
            'ForceRefreshAccessToken' => true,
        ]);

        if (! $response->successful() || ($response->json('status') === 0)) {
            $msg = $response->json('errorDetails.0.errorMessage') ?? $response->json('message') ?? null;
            if (! $msg) {
                if ($response->status() === 404) {
                    $msg = 'IRP Endpoint returned 404 (Your IP is not whitelisted by the Indian government IRP portal). Please enable Mock Mode.';
                } else {
                    $msg = 'HTTP ' . $response->status() . ' error from IRP gateway.';
                }
            }
            throw new \RuntimeException("E-Invoice Authentication Failed: {$msg}");
        }

        $token = $response->json('data.AuthToken');
        if (empty($token)) {
            throw new \RuntimeException("E-Invoice Authentication Failed: No AuthToken returned from IRP.");
        }

        $expiry = Carbon::now()->addHours(5); // Typical token validity is 6 hours

        $this->settings->update([
            'auth_token' => $token,
            'token_expires_at' => $expiry,
        ]);

        return $token;
    }

    /**
     * Test handshake with portal
     */
    public function testAuthentication(): array
    {
        // If mock_mode is active or credentials are dummy, simulate successful handshake
        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            return [
                'success' => true,
                'message' => 'Sandbox Simulator Active: Handshake verified successfully with Mock IRP Engine.',
            ];
        }

        try {
            $token = $this->getAuthToken();
            return ['success' => !empty($token), 'message' => 'Token generated successfully from Government Portal.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate E-Invoice (IRN) and Integrated E-Way Bill
     */
    public function generateEInvoice(Invoice $invoice, ?DeliveryNote $delivery = null): array
    {
        $invoice->load(['salesOrder.customer', 'salesOrder.items.product', 'salesOrder.deliveryNotes']);

        if (! $delivery && $invoice->salesOrder) {
            $delivery = $invoice->salesOrder->deliveryNotes()->latest()->first();
        }

        $company = CompanySetting::first() ?? CompanySetting::getSettings();

        // If mock_mode is active or credentials are dummy, simulate complete IRP response
        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            $mockIrn = hash('sha256', $invoice->invoice_number . microtime());
            $mockAck = '11' . date('ymd') . rand(100000, 999999);
            $mockEwb = $delivery ? ('28' . date('ymd') . rand(1000, 9999)) : null;
            $sellerGstin = $this->settings->gstin ?: ($company->tax_id ?? '23AAACS1234F1Z5');
            $mockQr = "GSTIN:{$sellerGstin}|INV:{$invoice->invoice_number}|IRN:{$mockIrn}";

            $invoice->update([
                'irn' => $mockIrn,
                'ack_no' => $mockAck,
                'ack_date' => now(),
                'signed_invoice' => 'MOCK_SIGNED_INVOICE_' . bin2hex(random_bytes(8)),
                'signed_qr_code' => $mockQr,
                'eway_bill_no' => $mockEwb,
                'eway_bill_valid_until' => $mockEwb ? now()->addDays(3) : null,
                'einvoice_status' => 'generated',
                'einvoice_error' => null,
            ]);

            if ($delivery && $mockEwb) {
                $delivery->update([
                    'eway_bill_no' => $mockEwb,
                    'eway_bill_valid_until' => now()->addDays(3),
                ]);
            }

            return ['success' => true, 'irn' => $mockIrn, 'ewb' => $mockEwb];
        }

        $token = $this->getAuthToken();

        $payload = $this->buildGovernmentPayload($invoice, $company, $delivery);

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$token}",
            'client_id' => $this->settings->client_id ?? '',
            'Gstin' => $this->settings->gstin ?? '',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/eivital/v1.04/Invoice", $payload);

        $resData = $response->json();

        if (! $response->successful() || ($resData['status'] ?? 0) === 0) {
            $errorMsg = $resData['errorDetails'][0]['errorMessage'] ?? $resData['message'] ?? 'IRP rejected invoice payload';
            $invoice->update([
                'einvoice_status' => 'failed',
                'einvoice_error' => $errorMsg,
            ]);

            return ['success' => false, 'message' => $errorMsg];
        }

        $data = $resData['data'] ?? [];

        $invoice->update([
            'irn' => $data['Irn'] ?? null,
            'ack_no' => $data['AckNo'] ?? null,
            'ack_date' => isset($data['AckDt']) ? Carbon::parse($data['AckDt']) : now(),
            'signed_invoice' => $data['SignedInvoice'] ?? null,
            'signed_qr_code' => $data['SignedQRCode'] ?? null,
            'eway_bill_no' => $data['EwbNo'] ?? null,
            'eway_bill_valid_until' => isset($data['EwbValidTill']) ? Carbon::parse($data['EwbValidTill']) : null,
            'einvoice_status' => 'generated',
            'einvoice_error' => null,
        ]);

        if ($delivery && !empty($data['EwbNo'])) {
            $delivery->update([
                'eway_bill_no' => $data['EwbNo'],
                'eway_bill_valid_until' => isset($data['EwbValidTill']) ? Carbon::parse($data['EwbValidTill']) : null,
            ]);
        }

        return ['success' => true, 'irn' => $data['Irn'] ?? '', 'ewb' => $data['EwbNo'] ?? null];
    }

    /**
     * Cancel an existing IRN within the statutory 24-hour window
     * 
     * Reasons per GST Portal:
     * 1: Duplicate
     * 2: Data entry mistake
     * 3: Order Cancelled
     * 4: Others
     */
    public function cancelEInvoice(Invoice $invoice, string $reason = '1', string $remarks = 'Order Cancelled by Customer'): array
    {
        if (empty($invoice->irn)) {
            return [
                'success' => false,
                'message' => 'Invoice does not have an active IRN to cancel.',
            ];
        }

        if ($invoice->einvoice_status === 'cancelled') {
            return [
                'success' => false,
                'message' => 'E-Invoice IRN has already been cancelled.',
            ];
        }

        // NIC statutory rule: IRN can only be cancelled within 24 hours of generation
        if ($invoice->ack_date && Carbon::parse($invoice->ack_date)->diffInHours(now()) > 24) {
            return [
                'success' => false,
                'message' => 'IRN cannot be cancelled after 24 hours of generation per GST portal rules. Please issue a Credit Note instead.',
            ];
        }

        // If mock_mode is active or credentials are dummy, simulate successful cancellation
        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            $invoice->update([
                'einvoice_status' => 'cancelled',
                'status' => InvoiceStatus::CANCELLED,
                'einvoice_error' => null,
            ]);

            return [
                'success' => true,
                'message' => 'E-Invoice IRN successfully cancelled (Mock Simulator).',
                'data' => [
                    'Irn' => $invoice->irn,
                    'CancelDate' => now()->format('Y-m-d H:i:s'),
                ],
            ];
        }

        $token = $this->getAuthToken();

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$token}",
            'client_id' => $this->settings->client_id ?? '',
            'Gstin' => $this->settings->gstin ?? '',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/eivital/v1.04/Invoice/Cancel", [
            'Irn' => $invoice->irn,
            'CnlRsn' => (string) $reason,
            'CnlRem' => $remarks,
        ]);

        $resData = $response->json();

        if (! $response->successful() || ($resData['status'] ?? 0) === 0) {
            $errorMsg = $resData['errorDetails'][0]['errorMessage'] ?? $resData['message'] ?? 'IRP rejected cancellation request';
            return ['success' => false, 'message' => $errorMsg];
        }

        $invoice->update([
            'einvoice_status' => 'cancelled',
            'status' => InvoiceStatus::CANCELLED,
            'einvoice_error' => null,
        ]);

        return [
            'success' => true,
            'message' => 'E-Invoice IRN successfully cancelled.',
            'data' => $resData['data'] ?? [],
        ];
    }

    /**
     * Assemble Government Schema INV-01
     */
    public function buildGovernmentPayload(Invoice $invoice, CompanySetting $company, ?DeliveryNote $delivery = null): array
    {
        $so = $invoice->salesOrder;
        $customer = $invoice->customer ?? $so?->customer;

        $items = [];
        $totalTaxable = 0.0;
        $totalTax = 0.0;
        $idx = 1;

        $taxRate = (float)($invoice->tax_rate ?: ($company->default_tax_rate ?? 18.00));

        if ($so && $so->items) {
            foreach ($so->items as $item) {
                $qty = (float)$item->ordered_quantity;
                $price = (float)$item->unit_price;
                $taxable = round($qty * $price, 2);
                $lineTaxRate = (float)($item->product?->taxRate?->rate ?: $taxRate);
                $taxAmount = round($taxable * ($lineTaxRate / 100), 2);
                $totalTaxable += $taxable;
                $totalTax += $taxAmount;

                $items[] = [
                    'SlNo' => (string)$idx++,
                    'PrdDesc' => $item->product?->name ?? 'Industrial Component',
                    'IsServc' => 'N',
                    'HsnCd' => $item->product?->hsn_code ?: '8418',
                    'Qty' => $qty,
                    'Unit' => $item->product?->unitOfMeasure?->code ?? 'PCS',
                    'UnitPrice' => $price,
                    'TotAmt' => $taxable,
                    'AssAmt' => $taxable,
                    'GstRt' => $lineTaxRate,
                    'IgstAmt' => $taxAmount, // Inter-state IGST or CGST/SGST allocation
                    'TotItemVal' => round($taxable + $taxAmount, 2),
                ];
            }
        }

        // Fallback item if no order items attached
        if (empty($items)) {
            $taxable = (float)$invoice->total_amount;
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalTaxable = $taxable;
            $totalTax = $taxAmount;

            $items[] = [
                'SlNo' => '1',
                'PrdDesc' => 'Industrial Equipment / Manufacturing Services',
                'IsServc' => 'N',
                'HsnCd' => '8418',
                'Qty' => 1.0,
                'Unit' => 'PCS',
                'UnitPrice' => $taxable,
                'TotAmt' => $taxable,
                'AssAmt' => $taxable,
                'GstRt' => $taxRate,
                'IgstAmt' => $taxAmount,
                'TotItemVal' => round($taxable + $taxAmount, 2),
            ];
        }

        $sellerGstin = $this->settings->gstin ?: ($company->tax_id ?? '23AAACS1234F1Z5');
        $sellerStateCode = substr($sellerGstin, 0, 2);

        $buyerGstin = $customer?->tax_id ?? '27AABCM8899K1Z2';
        $buyerStateCode = substr($buyerGstin, 0, 2);

        $payload = [
            'Version' => '1.1',
            'TranDtls' => [
                'TaxSch' => 'GST',
                'SupTyp' => 'B2B', // Business-to-Business
            ],
            'DocDtls' => [
                'Typ' => 'INV',
                'No' => $invoice->invoice_number,
                'Dt' => Carbon::parse($invoice->invoice_date)->format('d/m/Y'),
            ],
            'SellerDtls' => [
                'Gstin' => $sellerGstin,
                'LglNm' => $company->company_name ?? 'LuckyForge ERP',
                'Addr1' => $company->address ?? 'Plot 44, Industrial Area Sector B, Govindpura',
                'Loc' => 'Bhopal',
                'Pin' => 462023,
                'Stcd' => $sellerStateCode,
            ],
            'BuyerDtls' => [
                'Gstin' => $buyerGstin,
                'LglNm' => $customer?->name ?? 'Commercial Partner Ltd',
                'Pos' => $buyerStateCode,
                'Addr1' => $customer?->address ?? 'Terminal 3, Logistics Park, Kurla West',
                'Loc' => 'Mumbai',
                'Pin' => 400072,
                'Stcd' => $buyerStateCode,
            ],
            'ValDtls' => [
                'AssVal' => round($totalTaxable, 2),
                'IgstVal' => round($totalTax, 2),
                'TotInvVal' => round($totalTaxable + $totalTax, 2),
            ],
            'ItemList' => $items,
        ];

        // Attach Part-B Transportation Details for simultaneous E-Way Bill generation
        if ($delivery) {
            $payload['EwbDtls'] = [
                'TransId' => $delivery->transporter_id ?? '27AABCT1234D1Z5',
                'TransName' => $delivery->transporter_name ?? ($delivery->shipping_carrier ?? 'Express Cargo Transporter'),
                'Distance' => (int)($delivery->distance_km ?: 120),
                'TransDocNo' => $delivery->tracking_number ?? $delivery->delivery_number,
                'TransDocDt' => Carbon::parse($delivery->delivery_date)->format('d/m/Y'),
                'VehNo' => $delivery->vehicle_number ?? 'MH04AB1234',
                'VehType' => 'R', // Regular road transport
            ];
        }

        return $payload;
    }

    /**
     * Generate E-Invoice (IRN) for Credit Note (CRN) or Debit Note (DBN)
     */
    public function generateCreditNoteEInvoice(CreditNote $note): array
    {
        $note->load(['invoice', 'customer', 'items.product']);
        $company = CompanySetting::first() ?? CompanySetting::getSettings();

        // If mock_mode is active or credentials are dummy, simulate complete IRP response
        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            $mockIrn = hash('sha256', $note->credit_note_number . microtime());
            $mockAck = '11' . date('ymd') . rand(100000, 999999);
            $sellerGstin = $this->settings->gstin ?: ($company->tax_id ?? '23AAACS1234F1Z5');
            $docType = $note->isDebit() ? 'DBN' : 'CRN';
            $mockQr = "GSTIN:{$sellerGstin}|TYP:{$docType}|NO:{$note->credit_note_number}|IRN:{$mockIrn}";

            $note->update([
                'irn' => $mockIrn,
                'ack_no' => $mockAck,
                'ack_date' => now(),
                'signed_invoice' => 'MOCK_SIGNED_' . $docType . '_' . bin2hex(random_bytes(8)),
                'signed_qr_code' => $mockQr,
                'einvoice_status' => 'generated',
                'einvoice_error' => null,
            ]);

            return ['success' => true, 'irn' => $mockIrn];
        }

        $token = $this->getAuthToken();
        $payload = $this->buildCreditNoteGovernmentPayload($note, $company);

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$token}",
            'client_id' => $this->settings->client_id ?? '',
            'Gstin' => $this->settings->gstin ?? '',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/eivital/v1.04/Invoice", $payload);

        $resData = $response->json();

        if (! $response->successful() || ($resData['status'] ?? 0) === 0) {
            $errorMsg = $resData['errorDetails'][0]['errorMessage'] ?? $resData['message'] ?? 'IRP rejected credit note payload';
            $note->update([
                'einvoice_status' => 'failed',
                'einvoice_error' => $errorMsg,
            ]);

            return ['success' => false, 'message' => $errorMsg];
        }

        $data = $resData['data'] ?? [];

        $note->update([
            'irn' => $data['Irn'] ?? null,
            'ack_no' => $data['AckNo'] ?? null,
            'ack_date' => isset($data['AckDt']) ? Carbon::parse($data['AckDt']) : now(),
            'signed_invoice' => $data['SignedInvoice'] ?? null,
            'signed_qr_code' => $data['SignedQRCode'] ?? null,
            'einvoice_status' => 'generated',
            'einvoice_error' => null,
        ]);

        return ['success' => true, 'irn' => $data['Irn'] ?? ''];
    }

    /**
     * Cancel an existing Credit Note IRN within the statutory 24-hour window
     */
    public function cancelCreditNoteEInvoice(CreditNote $note, string $reason = '1', string $remarks = 'Cancelled'): array
    {
        if (empty($note->irn)) {
            return [
                'success' => false,
                'message' => 'Credit Note does not have an active IRN to cancel.',
            ];
        }

        if ($note->einvoice_status === 'cancelled') {
            return [
                'success' => false,
                'message' => 'Credit Note IRN has already been cancelled.',
            ];
        }

        if ($note->ack_date && Carbon::parse($note->ack_date)->diffInHours(now()) > 24) {
            return [
                'success' => false,
                'message' => 'IRN cannot be cancelled after 24 hours of generation per GST portal rules.',
            ];
        }

        if ($this->settings->mock_mode || empty($this->settings->client_id) || str_contains($this->settings->client_id, 'MOCK')) {
            $note->update([
                'einvoice_status' => 'cancelled',
                'status' => 'cancelled',
                'einvoice_error' => null,
            ]);

            return [
                'success' => true,
                'message' => 'Credit Note E-Invoice IRN successfully cancelled (Mock Simulator).',
                'data' => [
                    'Irn' => $note->irn,
                    'CancelDate' => now()->format('Y-m-d H:i:s'),
                ],
            ];
        }

        $token = $this->getAuthToken();

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$token}",
            'client_id' => $this->settings->client_id ?? '',
            'Gstin' => $this->settings->gstin ?? '',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/eivital/v1.04/Invoice/Cancel", [
            'Irn' => $note->irn,
            'CnlRsn' => $reason,
            'CnlRem' => $remarks,
        ]);

        $resData = $response->json();

        if (! $response->successful() || ($resData['status'] ?? 0) === 0) {
            $msg = $resData['errorDetails'][0]['errorMessage'] ?? $resData['message'] ?? 'Cancellation rejected by portal.';
            return ['success' => false, 'message' => $msg];
        }

        $note->update([
            'einvoice_status' => 'cancelled',
            'status' => 'cancelled',
            'einvoice_error' => null,
        ]);

        return [
            'success' => true,
            'message' => 'Credit Note E-Invoice IRN successfully cancelled.',
            'data' => $resData['data'] ?? [],
        ];
    }

    /**
     * Assemble Government Schema CRN-01 / DBN-01
     */
    public function buildCreditNoteGovernmentPayload(CreditNote $note, CompanySetting $company): array
    {
        $invoice = $note->invoice;
        $customer = $note->customer ?? $invoice?->customer;

        $items = [];
        $idx = 1;

        foreach ($note->items as $item) {
            $qty = (float)$item->quantity;
            $price = (float)$item->unit_price;
            $taxable = round($qty * $price, 2);
            $taxRate = (float)$item->tax_rate;

            $items[] = [
                'SlNo' => (string)$idx++,
                'PrdDesc' => $item->product?->name ?? 'Adjustment Item',
                'IsServc' => 'N',
                'HsnCd' => $item->product?->hsn_code ?: '8418',
                'Qty' => $qty,
                'Unit' => $item->product?->unitOfMeasure?->code ?? 'PCS',
                'UnitPrice' => $price,
                'TotAmt' => $taxable,
                'AssAmt' => $taxable,
                'GstRt' => $taxRate,
                'CgstAmt' => round((float)$item->cgst_amount, 2),
                'SgstAmt' => round((float)$item->sgst_amount, 2),
                'IgstAmt' => round((float)$item->igst_amount, 2),
                'TotItemVal' => round((float)$item->line_total, 2),
            ];
        }

        $sellerGstin = $this->settings->gstin ?: ($company->tax_id ?? '23AAACS1234F1Z5');
        $sellerStateCode = substr($sellerGstin, 0, 2);

        $buyerGstin = $customer?->tax_id ?? '27AABCM8899K1Z2';
        $buyerStateCode = substr($buyerGstin, 0, 2);

        $docType = $note->isDebit() ? 'DBN' : 'CRN';

        return [
            'Version' => '1.1',
            'TranDtls' => [
                'TaxSch' => 'GST',
                'SupTyp' => 'B2B',
            ],
            'DocDtls' => [
                'Typ' => $docType,
                'No' => $note->credit_note_number,
                'Dt' => Carbon::parse($note->issue_date)->format('d/m/Y'),
            ],
            'PrecDocDtls' => [
                [
                    'InvNo' => $invoice?->invoice_number ?? 'INV-UNKNOWN',
                    'InvDt' => Carbon::parse($invoice?->invoice_date ?? $note->issue_date)->format('d/m/Y'),
                ],
            ],
            'SellerDtls' => [
                'Gstin' => $sellerGstin,
                'LglNm' => $company->company_name ?? 'LuckyForge ERP',
                'Addr1' => $company->address ?? 'Plot 44, Industrial Area Sector B, Govindpura',
                'Loc' => 'Bhopal',
                'Pin' => 462023,
                'Stcd' => $sellerStateCode,
            ],
            'BuyerDtls' => [
                'Gstin' => $buyerGstin,
                'LglNm' => $customer?->name ?? 'Commercial Partner Ltd',
                'Pos' => $buyerStateCode,
                'Addr1' => $customer?->address ?? 'Terminal 3, Logistics Park, Kurla West',
                'Loc' => 'Mumbai',
                'Pin' => 400072,
                'Stcd' => $buyerStateCode,
            ],
            'ValDtls' => [
                'AssVal' => round((float)$note->subtotal_amount, 2),
                'CgstVal' => round((float)$note->cgst_amount, 2),
                'SgstVal' => round((float)$note->sgst_amount, 2),
                'IgstVal' => round((float)$note->igst_amount, 2),
                'TotInvVal' => round((float)$note->total_amount, 2),
            ],
            'ItemList' => $items,
        ];
    }
}