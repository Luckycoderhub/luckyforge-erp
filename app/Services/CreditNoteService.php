<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Compliance\EInvoiceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditNoteService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected EInvoiceService $eInvoiceService
    ) {}

    /**
     * Generate the next sequential Credit/Debit Note number.
     * E.g. CN-202610-0001 or DN-202610-0001
     */
    public function generateNextNumber(string $noteType = 'credit'): string
    {
        $prefix = ($noteType === 'debit') ? 'DN' : 'CN';
        $period = date('Ym');
        $basePattern = "{$prefix}-{$period}-";

        $latest = CreditNote::where('credit_note_number', 'LIKE', "{$basePattern}%")
            ->orderByDesc('id')
            ->first();

        if ($latest) {
            $parts = explode('-', $latest->credit_note_number);
            $seq = isset($parts[2]) ? (int) $parts[2] + 1 : 1;
        } else {
            $seq = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $period, $seq);
    }

    /**
     * Create a new draft Credit or Debit Note with statutory GST breakdown.
     */
    public function createCreditNote(array $data, ?User $creator = null): CreditNote
    {
        return DB::transaction(function () use ($data, $creator) {
            $invoice = Invoice::with(['customer', 'salesOrder'])->findOrFail($data['invoice_id']);
            $noteType = $data['note_type'] ?? 'credit';
            $customer = $invoice->customer ?? $invoice->salesOrder?->customer;

            if (! $customer) {
                throw new InvalidArgumentException("Invoice #{$invoice->invoice_number} does not have an associated customer.");
            }

            // Determine intra-state vs inter-state GST applicability
            $company = CompanySetting::first() ?? CompanySetting::getSettings();
            $sellerGstin = $company->tax_id ?? '23AAACS1234F1Z5';
            $sellerState = substr(trim($sellerGstin), 0, 2);

            $buyerGstin = $customer->tax_id ?? '27AABCM8899K1Z2';
            $buyerState = substr(trim($buyerGstin), 0, 2);
            $isInterState = (!empty($sellerState) && !empty($buyerState) && $sellerState !== $buyerState);

            $noteNumber = $data['credit_note_number'] ?? $this->generateNextNumber($noteType);

            $creditNote = CreditNote::create([
                'credit_note_number' => $noteNumber,
                'note_type' => $noteType,
                'invoice_id' => $invoice->id,
                'customer_id' => $customer->id,
                'reason' => $data['reason'] ?? '01-Sales Return',
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator?->id ?? auth()->id(),
                'subtotal_amount' => 0,
                'tax_amount' => 0,
                'cgst_amount' => 0,
                'sgst_amount' => 0,
                'igst_amount' => 0,
                'total_amount' => 0,
            ]);

            $subtotal = 0.0;
            $cgstTotal = 0.0;
            $sgstTotal = 0.0;
            $igstTotal = 0.0;

            $itemsData = $data['items'] ?? [];
            if (empty($itemsData)) {
                throw new InvalidArgumentException("At least one adjustment item is required to issue a Credit/Debit Note.");
            }

            foreach ($itemsData as $itemRow) {
                $qty = max(0.0001, (float) ($itemRow['quantity'] ?? 1));
                $unitPrice = max(0.0, (float) ($itemRow['unit_price'] ?? 0));
                $lineSubtotal = round($qty * $unitPrice, 4);

                $taxRate = (float) ($itemRow['tax_rate'] ?? 0);
                if ($taxRate <= 0 && !empty($itemRow['product_id'])) {
                    $prod = Product::find($itemRow['product_id']);
                    $taxRate = (float) ($prod?->taxRate?->rate ?? $invoice->tax_rate ?? 18.00);
                }

                $lineTaxAmount = round($lineSubtotal * ($taxRate / 100), 4);
                $lineTotal = round($lineSubtotal + $lineTaxAmount, 4);

                if ($isInterState) {
                    $cgstRate = 0.0;
                    $cgstAmount = 0.0;
                    $sgstRate = 0.0;
                    $sgstAmount = 0.0;
                    $igstRate = $taxRate;
                    $igstAmount = $lineTaxAmount;
                } else {
                    $cgstRate = round($taxRate / 2, 2);
                    $cgstAmount = round($lineTaxAmount / 2, 4);
                    $sgstRate = round($taxRate / 2, 2);
                    $sgstAmount = round($lineTaxAmount / 2, 4);
                    $igstRate = 0.0;
                    $igstAmount = 0.0;
                }

                CreditNoteItem::create([
                    'credit_note_id' => $creditNote->id,
                    'product_id' => $itemRow['product_id'] ?? null,
                    'sales_order_item_id' => $itemRow['sales_order_item_id'] ?? $itemRow['invoice_item_id'] ?? null,
                    'invoice_item_id' => $itemRow['invoice_item_id'] ?? $itemRow['sales_order_item_id'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                    'tax_rate_id' => $itemRow['tax_rate_id'] ?? null,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTaxAmount,
                    'cgst_rate' => $cgstRate,
                    'cgst_amount' => $cgstAmount,
                    'sgst_rate' => $sgstRate,
                    'sgst_amount' => $sgstAmount,
                    'igst_rate' => $igstRate,
                    'igst_amount' => $igstAmount,
                    'line_total' => $lineTotal,
                    'return_to_inventory' => !empty($itemRow['return_to_inventory']),
                    'warehouse_id' => $itemRow['warehouse_id'] ?? null,
                    'warehouse_location_id' => $itemRow['warehouse_location_id'] ?? null,
                    'notes' => $itemRow['notes'] ?? null,
                ]);

                $subtotal += $lineSubtotal;
                $cgstTotal += $cgstAmount;
                $sgstTotal += $sgstAmount;
                $igstTotal += $igstAmount;
            }

            $taxTotal = round($cgstTotal + $sgstTotal + $igstTotal, 4);
            $grandTotal = round($subtotal + $taxTotal, 4);

            // Validation: Credit note total must not exceed the original invoice total amount
            if ($noteType === 'credit') {
                $existingApprovedCredits = (float) $invoice->creditNotes()
                    ->where('note_type', 'credit')
                    ->where('status', 'approved')
                    ->sum('total_amount');

                if (($existingApprovedCredits + $grandTotal) > ((float) $invoice->total_amount + 0.01)) {
                    throw new InvalidArgumentException(
                        sprintf(
                            "Credit Note total (%0.2f) exceeds original invoice #%s balance/total value (%0.2f).",
                            $grandTotal,
                            $invoice->invoice_number,
                            $invoice->total_amount
                        )
                    );
                }
            }

            $creditNote->update([
                'subtotal_amount' => $subtotal,
                'tax_amount' => $taxTotal,
                'cgst_amount' => $cgstTotal,
                'sgst_amount' => $sgstTotal,
                'igst_amount' => $igstTotal,
                'total_amount' => $grandTotal,
            ]);

            return $creditNote->fresh(['items.product', 'customer', 'invoice']);
        });
    }

    /**
     * Authorize and approve Credit Note, posting ledger adjustments and stock reversal if flagged.
     */
    public function approveCreditNote(CreditNote $note, ?User $approver = null): CreditNote
    {
        if ($note->isApproved()) {
            throw new InvalidArgumentException("Credit Note #{$note->credit_note_number} has already been approved.");
        }

        if ($note->isCancelled()) {
            throw new InvalidArgumentException("Cancelled Credit Note #{$note->credit_note_number} cannot be approved.");
        }

        return DB::transaction(function () use ($note, $approver) {
            $note->load(['items.product', 'invoice.salesOrder']);

            // Reversal into inventory if flagged on items
            foreach ($note->items as $item) {
                if ($item->return_to_inventory && $item->product) {
                    $whId = $item->warehouse_id
                        ?? $note->invoice->salesOrder?->warehouse_id
                        ?? Warehouse::first()?->id;

                    if ($whId) {
                        $warehouse = Warehouse::find($whId);
                        if ($warehouse) {
                            $location = $item->warehouseLocation;
                            $this->inventoryService->recordMovement(
                                product: $item->product,
                                warehouse: $warehouse,
                                type: StockMovementType::CUSTOMER_RETURN,
                                direction: 'in',
                                quantity: (float) $item->quantity,
                                unitCost: (float) $item->unit_price,
                                reference: $item,
                                notes: "Customer return adjustment against Credit Note {$note->credit_note_number}",
                                location: $location
                            );
                        }
                    }
                }
            }

            $note->update([
                'status' => 'approved',
            ]);

            return $note->fresh();
        });
    }

    /**
     * Cancel Credit Note with statutory checks.
     */
    public function cancelCreditNote(CreditNote $note, string $reason = 'Cancelled', ?User $user = null): CreditNote
    {
        if ($note->isCancelled()) {
            return $note;
        }

        return DB::transaction(function () use ($note, $reason) {
            // If IRN is active, transmit cancellation to IRP
            if ($note->isEinvoiceGenerated()) {
                $cancelRes = $this->eInvoiceService->cancelCreditNoteEInvoice($note, '1', $reason);
                if (! ($cancelRes['success'] ?? false)) {
                    throw new InvalidArgumentException("E-Invoice Cancellation Failed: " . ($cancelRes['message'] ?? 'Unknown error'));
                }
            } else {
                $note->update([
                    'status' => 'cancelled',
                    'einvoice_status' => 'cancelled',
                ]);
            }

            return $note->fresh();
        });
    }
}
