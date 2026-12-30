<?php

namespace App\Http\Controllers;

use App\Models\ProductWarranty;
use App\Models\WarrantyClaim;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WarrantyController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProductWarranty::with(['customer', 'product', 'plan', 'claims'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('warranty_number', 'like', "%{$s}%")
                    ->orWhere('serial_number', 'like', "%{$s}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%"));
            });
        }

        $warranties = $query->paginate(20)->withQueryString();

        // Enterprise KPI metrics
        $metrics = [
            'total_active' => ProductWarranty::where('status', 'active')->where('end_date', '>=', now())->count(),
            'expiring_30_days' => ProductWarranty::where('status', 'active')->whereBetween('end_date', [now(), now()->addDays(30)])->count(),
            'open_claims' => WarrantyClaim::whereNotIn('status', ['closed', 'rejected'])->count(),
        ];

        return view('sales.warranties.index', compact('warranties', 'metrics'));
    }

    public function show(int $id): View
    {
        $warranty = ProductWarranty::with(['customer', 'product.unitOfMeasure', 'plan', 'salesOrder', 'deliveryNote', 'claims.invoice'])->findOrFail($id);

        return view('sales.warranties.show', compact('warranty'));
    }

    public function storeClaim(Request $request, int $warrantyId): RedirectResponse
    {
        abort_unless(auth()->user()->can('warranties.claim.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create warranty claims.');

        $warranty = ProductWarranty::with('plan')->findOrFail($warrantyId);

        $validated = $request->validate([
            'reported_defect' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'diagnostic_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Check if free warranty is active or if limit is exhausted
        $isFreeEligible = $warranty->isEligibleForFreeService();
        $resolutionType = $isFreeEligible ? 'free_repair' : 'paid_service';
        $serviceCharge = 0.0000;

        $claim = WarrantyClaim::create([
            'claim_number' => 'CLM-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4)),
            'product_warranty_id' => $warranty->id,
            'customer_id' => $warranty->customer_id,
            'claim_date' => now()->toDateString(),
            'reported_defect' => $validated['reported_defect'],
            'priority' => $validated['priority'],
            'diagnostic_notes' => $validated['diagnostic_notes'] ?? null,
            'status' => 'submitted',
            'resolution_type' => $resolutionType,
            'service_charge' => $serviceCharge,
        ]);

        // If this was a one-time warranty and claim limit is now reached, flag warranty
        if ($warranty->hasReachedClaimLimit()) {
            $warranty->update(['status' => 'claimed']);
        }

        $message = $isFreeEligible
            ? "Service Ticket [{$claim->claim_number}] registered under complimentary warranty."
            : "Service Ticket [{$claim->claim_number}] registered. Note: Warranty claim limit reached or expired; ticket set to billable paid service.";

        return back()->with('success', $message);
    }

    public function updateClaim(Request $request, int $claimId): RedirectResponse
    {
        abort_unless(auth()->user()->can('warranties.claim.resolve') || auth()->user()->isAdmin(), 403, 'Unauthorized to resolve warranty claims.');

        $claim = WarrantyClaim::with('warranty.plan')->findOrFail($claimId);

        $validated = $request->validate([
            'status' => ['required', 'in:submitted,diagnosing,approved_repair,approved_replacement,rejected,closed'],
            'resolution_type' => ['nullable', 'in:free_repair,replacement,paid_service,rejected'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'diagnostic_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['resolution_type'] ?? '') === 'free_repair') {
            $validated['service_charge'] = 0.0000;
        }

        if (in_array($validated['status'], ['closed', 'rejected'])) {
            $validated['resolved_at'] = now();
        }

        $claim->update($validated);

        // If claim was rejected, re-evaluate warranty status (un-exhaust if below limit)
        $warranty = $claim->warranty;
        $isExhaustedByCount = $warranty->plan && ! $warranty->plan->isUnlimited() && ($warranty->usedClaimsCount() >= $warranty->plan->max_claims);

        if ($validated['status'] === 'rejected') {
            if (! $isExhaustedByCount && $warranty->status === 'claimed') {
                $warranty->update(['status' => 'active']);
            }
        } elseif ($isExhaustedByCount) {
            $warranty->update(['status' => 'claimed']);
        }

        return back()->with('success', "Service Ticket [{$claim->claim_number}] updated.");
    }

    /**
     * Generate a Commercial Invoice for a billable (paid_service) RMA Ticket
     */
    public function generateInvoice(int $claimId): \Illuminate\Http\RedirectResponse
    {
        abort_unless(auth()->user()->can('invoices.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to generate invoices.');

        $claim = \App\Models\WarrantyClaim::with(['customer', 'warranty.product'])->findOrFail($claimId);

        if ($claim->invoice_id) {
            return back()->with('error', 'An invoice has already been issued for this service ticket.');
        }

        if ((float) $claim->service_charge <= 0) {
            return back()->with('error', 'Cannot generate invoice for a complimentary (₹0.00) warranty claim.');
        }

        $invoiceNumber = 'INV-RMA-' . date('Ymd') . '-' . rand(100, 999);

        $invoice = \App\Models\Invoice::create([
            'invoice_number' => $invoiceNumber,
            'sales_order_id' => $claim->warranty->sales_order_id ?? 1, // Fallback to originating or primary SO
            'customer_id' => $claim->customer_id,
            'invoice_date' => now()->toDateString(),
            'total_amount' => $claim->service_charge,
            'paid_amount' => 0.0000,
            'status' => 'draft',
            'notes' => "Out-of-Warranty repair charges for Ticket [{$claim->claim_number}] - {$claim->warranty->product->name}",
        ]);

        $claim->update(['invoice_id' => $invoice->id]);

        return redirect()->route('documents.invoice.pdf', $invoice->id)
            ->with('success', "Repair Invoice [{$invoice->invoice_number}] generated successfully.");
    }

    /**
     * Fallback for direct POST to warranty view
     */
    public function handlePostFallback(Request $request, int $id): RedirectResponse
    {
        if ($request->has('reported_defect')) {
            return $this->storeClaim($request, $id);
        }

        if ($request->has('status') && $request->filled('claim_id')) {
            return $this->updateClaim($request, (int) $request->claim_id);
        }

        return redirect()->route('sales.warranties.show', $id)
            ->with('info', 'Please select a specific RMA claim or submit the service ticket form.');
    }
}

