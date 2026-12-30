<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxRateController extends Controller
{
    /**
     * Display a listing of statutory GST tax rates and their usage counts.
     */
    public function index(): View
    {
        $taxRates = TaxRate::withCount(['invoices', 'products'])
            ->orderBy('rate')
            ->get();

        return view('admin.settings.tax_rates.index', compact('taxRates'));
    }

    /**
     * Store a newly created statutory GST slab.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:32', 'unique:tax_rates,code'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $rate = (float) $validated['rate'];
        $igstRate = $rate;
        $cgstRate = round($rate / 2, 2);
        $sgstRate = round($rate / 2, 2);

        $isDefault = $request->boolean('is_default');
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($isDefault) {
            TaxRate::where('is_default', true)->update(['is_default' => false]);
        }

        $taxRate = TaxRate::create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'rate' => $rate,
            'cgst_rate' => $cgstRate,
            'sgst_rate' => $sgstRate,
            'igst_rate' => $igstRate,
            'description' => $validated['description'] ?? null,
            'is_default' => $isDefault,
            'is_active' => $isActive,
        ]);

        return redirect()->route('admin.settings.tax-rates.index')
            ->with('success', "Tax Slab [{$taxRate->name}] ({$taxRate->code}) created successfully.");
    }

    /**
     * Update statutory slab parameters, locking numeric rate if invoices are linked.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $taxRate = TaxRate::withCount('invoices')->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:32', "unique:tax_rates,code,{$taxRate->id}"],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Integrity check: if invoices exist, do not allow changing the numeric rate
        if ($request->filled('rate') && (float) $request->rate != (float) $taxRate->rate) {
            if ($taxRate->invoices_count > 0) {
                return back()->with('error', "Cannot alter numeric rate for [{$taxRate->name}]: It is linked to {$taxRate->invoices_count} commercial invoices. Historical tax rates must remain immutable to preserve financial audit integrity.");
            }

            $newRate = (float) $validated['rate'];
            $taxRate->rate = $newRate;
            $taxRate->igst_rate = $newRate;
            $taxRate->cgst_rate = round($newRate / 2, 2);
            $taxRate->sgst_rate = round($newRate / 2, 2);
        }

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            TaxRate::where('id', '!=', $taxRate->id)->where('is_default', true)->update(['is_default' => false]);
        }

        $taxRate->name = $validated['name'];
        $taxRate->code = strtoupper($validated['code']);
        $taxRate->description = $validated['description'] ?? null;
        $taxRate->is_default = $isDefault;
        $taxRate->is_active = $request->boolean('is_active');
        $taxRate->save();

        return redirect()->route('admin.settings.tax-rates.index')
            ->with('success', "Tax Slab [{$taxRate->name}] updated successfully.");
    }

    /**
     * Delete tax rate with foreign key usage guard.
     */
    public function destroy(int $id): RedirectResponse
    {
        $taxRate = TaxRate::withCount(['invoices', 'products'])->findOrFail($id);

        if ($taxRate->invoices_count > 0 || $taxRate->products_count > 0) {
            return back()->with('error', "Cannot delete [{$taxRate->name}]: It is linked to {$taxRate->invoices_count} invoices and {$taxRate->products_count} catalog products. Deactivate it instead.");
        }

        $name = $taxRate->name;
        $taxRate->delete();

        return redirect()->route('admin.settings.tax-rates.index')
            ->with('success', "Tax Slab [{$name}] removed successfully.");
    }
}
