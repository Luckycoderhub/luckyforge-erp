<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanySettingController extends Controller
{
    /**
     * Display the company settings configuration screen.
     */
    public function edit(): View
    {
        $settings = CompanySetting::getSettings();

        return view('admin.settings.edit', compact('settings'));
    }

    /**
     * Update the company settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_tagline' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'remove_logo' => 'nullable|boolean',
            'tax_id' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'currency_symbol' => 'required|string|max:8',
            'default_tax_rate' => 'required|numeric|min:0|max:100',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'bank_swift_bic' => 'nullable|string|max:50',
            'invoice_terms' => 'nullable|string',
            'delivery_terms' => 'nullable|string',
            'po_terms' => 'nullable|string',
            'default_routing_operations_csv' => 'nullable|string|max:1000',
            'demo_gate_enabled' => 'nullable|boolean',
        ]);

        $validated['demo_gate_enabled'] = $request->boolean('demo_gate_enabled');
        $settings = CompanySetting::getSettings();

        if ($request->hasFile('logo')) {
            if ($settings->logo_path && Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        } elseif ($request->boolean('remove_logo')) {
            if ($settings->logo_path && Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = null;
        }

        if ($request->has('default_routing_operations_csv')) {
            $csv = $request->input('default_routing_operations_csv');
            if (!empty($csv)) {
                $operationsArray = array_map('trim', explode(',', $csv));
                $validated['default_routing_operations'] = array_values(array_filter($operationsArray));
            } else {
                $validated['default_routing_operations'] = null;
            }
        }
    
        $settings->update($validated);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Company profile and document settings updated successfully.');
    }
}
