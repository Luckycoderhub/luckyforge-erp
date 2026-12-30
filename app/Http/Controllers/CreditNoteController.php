<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\Warehouse;
use App\Services\Compliance\EInvoiceService;
use App\Services\CreditNoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CreditNoteController extends Controller
{
    public function __construct(
        protected CreditNoteService $creditNoteService,
        protected EInvoiceService $eInvoiceService
    ) {}

    /**
     * Display register of Credit and Debit Notes.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to view Credit / Debit Notes register.'
        );

        $query = CreditNote::with(['invoice', 'customer', 'createdBy'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('credit_note_number', 'LIKE', "%{$search}%")
                    ->orWhere('irn', 'LIKE', "%{$search}%")
                    ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_number', 'LIKE', "%{$search}%"))
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'LIKE', "%{$search}%"));
            });
        }

        if ($request->filled('type') && in_array($request->input('type'), ['credit', 'debit'])) {
            $query->where('note_type', $request->input('type'));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['draft', 'approved', 'cancelled'])) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', $request->input('to_date'));
        }

        $creditNotes = $query->paginate(15)->withQueryString();

        // High-level financial KPIs
        $stats = [
            'total_credits_count' => CreditNote::where('note_type', 'credit')->count(),
            'total_credits_sum' => (float) CreditNote::where('note_type', 'credit')->where('status', 'approved')->sum('total_amount'),
            'total_debits_count' => CreditNote::where('note_type', 'debit')->count(),
            'total_debits_sum' => (float) CreditNote::where('note_type', 'debit')->where('status', 'approved')->sum('total_amount'),
            'pending_approval_count' => CreditNote::where('status', 'draft')->count(),
            'total_tax_credited' => (float) CreditNote::where('note_type', 'credit')->where('status', 'approved')->sum('tax_amount'),
        ];

        return view('finance.credit-notes.index', compact('creditNotes', 'stats'));
    }

    /**
     * Show form to issue a new Credit or Debit Note against a sales invoice.
     */
    public function create(Request $request): View
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.create') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to issue Credit / Debit Notes.'
        );

        $noteType = $request->query('note_type', 'credit');
        if (! in_array($noteType, ['credit', 'debit'])) {
            $noteType = 'credit';
        }

        $selectedInvoice = null;
        if ($request->filled('invoice_id')) {
            $selectedInvoice = Invoice::with([
                'customer',
                'salesOrder.items.product.unitOfMeasure',
                'salesOrder.items.taxRate',
                'taxRate',
                'creditNotes',
            ])->find($request->input('invoice_id'));
        }

        // Only active/delivered/issued invoices can have credit notes issued
        $invoices = Invoice::with('customer')
            ->whereNotIn('status', ['cancelled'])
            ->latest('id')
            ->limit(50)
            ->get();

        $products = Product::with(['unitOfMeasure', 'taxRate'])->where('is_active', true)->get();
        $warehouses = Warehouse::with('locations')->where('is_active', true)->get();
        $taxRates = TaxRate::where('is_active', true)->get();
        $reasons = CreditNote::REASONS;
        $statutoryReasons = $reasons;

        return view('finance.credit-notes.create', compact(
            'selectedInvoice',
            'invoices',
            'products',
            'warehouses',
            'taxRates',
            'reasons',
            'statutoryReasons',
            'noteType'
        ));
    }

    /**
     * Fetch line items and customer details of an invoice for Credit/Debit Note auto-population.
     */
    public function getInvoiceDetails(int $id): JsonResponse
    {
        $invoice = Invoice::with(['customer', 'items.product', 'items.taxRate', 'creditNotes.items'])->findOrFail($id);

        // Calculate remaining creditable quantities per invoice item
        $items = $invoice->items->map(function ($item) use ($invoice) {
            $alreadyCreditedQty = \App\Models\CreditNoteItem::where(function ($q) use ($item) {
                $q->where('sales_order_item_id', $item->id);
                if (\Illuminate\Support\Facades\Schema::hasColumn('credit_note_items', 'invoice_item_id')) {
                    $q->orWhere('invoice_item_id', $item->id);
                }
            })
            ->whereHas('creditNote', function ($q) {
                $q->where('status', '!=', 'cancelled');
            })->sum('quantity');

            $invoicedQty = (float) ($item->quantity ?? $item->ordered_quantity ?? 0);
            $availableQty = max(0, $invoicedQty - (float) $alreadyCreditedQty);
            $isService = ($item->product?->type?->value ?? (string) $item->product?->type) === 'service';

            return [
                'invoice_item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? ($item->item_description ?? ('Item #' . $item->id)),
                'product_sku' => $item->product?->sku ?? 'SVC',
                'hsn_code' => $item->product?->hsn_code ?? '',
                'invoiced_qty' => $invoicedQty,
                'already_credited_qty' => (float) $alreadyCreditedQty,
                'max_qty' => $availableQty,
                'quantity' => $availableQty > 0 ? min(1, $availableQty) : 0, // Default return qty
                'unit_price' => (float) $item->unit_price,
                'tax_percent' => (float) ($item->tax_percent ?? $item->taxRate?->rate ?? $invoice->tax_rate ?? 18.00),
                'is_interstate' => (bool) $invoice->is_interstate,
                'return_to_inventory' => (bool) ($item->product && ! $isService),
            ];
        });

        return response()->json([
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer_name' => $invoice->customer?->name,
            'customer_gstin' => $invoice->customer?->tax_identifier ?? $invoice->customer?->tax_number ?? $invoice->customer?->tax_id,
            'is_interstate' => (bool) $invoice->is_interstate,
            'items' => $items,
        ]);
    }

    /**
     * Store newly created Credit or Debit Note.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.create') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to issue Credit / Debit Notes.'
        );

        $validated = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'note_type' => ['required', 'in:credit,debit'],
            'reason' => ['required', 'string'],
            'issue_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.sales_order_item_id' => ['nullable', 'exists:sales_order_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.return_to_inventory' => ['nullable', 'boolean'],
            'items.*.warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'items.*.warehouse_location_id' => ['nullable', 'exists:warehouse_locations,id'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $note = $this->creditNoteService->createCreditNote($validated, auth()->user());

            return redirect()
                ->route('finance.credit-notes.show', $note->id)
                ->with('success', sprintf(
                    '%s #%s successfully created in Draft state.',
                    $note->isDebit() ? 'Debit Note' : 'Credit Note',
                    $note->credit_note_number
                ));
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Error generating Credit Note: ' . $e->getMessage());
        }
    }

    /**
     * Show details of a specific Credit or Debit Note.
     */
    public function show(int $id): View
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to view Credit / Debit Note details.'
        );

        $creditNote = CreditNote::with([
            'invoice.salesOrder',
            'customer',
            'createdBy',
            'items.product.unitOfMeasure',
            'items.warehouse',
            'items.warehouseLocation',
        ])->findOrFail($id);

        return view('finance.credit-notes.show', compact('creditNote'));
    }

    /**
     * Authorize and approve a Credit/Debit Note, triggering ledger & stock reversals.
     */
    public function approve(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.approve') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to authorize Credit / Debit Notes.'
        );

        $note = CreditNote::findOrFail($id);

        try {
            $this->creditNoteService->approveCreditNote($note, auth()->user());

            return redirect()
                ->route('finance.credit-notes.show', $note->id)
                ->with('success', "{$note->credit_note_number} successfully approved and posted to financial ledger.");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Failed to approve note: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a Credit/Debit Note and rescind E-Invoice IRN if active.
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.approve') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to cancel Credit / Debit Notes.'
        );

        $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $note = CreditNote::findOrFail($id);

        try {
            $this->creditNoteService->cancelCreditNote(
                $note,
                $request->input('reason', 'Cancelled by Finance Administrator'),
                auth()->user()
            );

            return redirect()
                ->route('finance.credit-notes.show', $note->id)
                ->with('success', "{$note->credit_note_number} has been cancelled.");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Cancellation failed: ' . $e->getMessage());
        }
    }

    /**
     * Transmit Credit Note payload to GST E-Invoice IRP Gateway.
     */
    public function generateEInvoice(int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('finance.credit_note.einvoice') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to transmit E-Invoice payloads to IRP.'
        );

        $note = CreditNote::findOrFail($id);

        if (! $note->isApproved()) {
            return back()->with('error', 'Credit Note must be approved before transmitting to GST IRP.');
        }

        try {
            $result = $this->eInvoiceService->generateCreditNoteEInvoice($note);

            if ($result['success'] ?? false) {
                return redirect()
                    ->route('finance.credit-notes.show', $note->id)
                    ->with('success', "E-Invoice IRN ({$result['irn']}) generated successfully from IRP Gateway!");
            }

            return back()->with('error', 'E-Invoice generation failed: ' . ($result['message'] ?? 'Unknown portal error'));
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'E-Invoice Error: ' . $e->getMessage());
        }
    }
}
