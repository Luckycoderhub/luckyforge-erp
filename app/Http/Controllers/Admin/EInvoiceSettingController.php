<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EInvoiceSetting;
use App\Services\Compliance\EInvoiceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EInvoiceSettingController extends Controller
{
    public function edit(): View
    {
        $settings = EInvoiceSetting::firstOrCreate(['id' => 1]);
        return view('admin.settings.einvoice', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = EInvoiceSetting::firstOrCreate(['id' => 1]);

        $validated = $request->validate([
            'provider' => ['required', 'string', 'in:nic,cleartax,masters_india,iris'],
            'environment' => ['required', 'in:sandbox,production'],
            'sandbox_base_url' => ['required', 'url'],
            'production_base_url' => ['required', 'url'],
            'client_id' => ['required', 'string'],
            'client_secret' => ['required', 'string'],
            'username' => ['required', 'string'],
            'password' => ['nullable', 'string'],
            'gstin' => ['required', 'string', 'size:15'],
            'auto_generate_on_delivery' => ['nullable', 'boolean'],
            'mock_mode' => ['nullable', 'boolean'],
        ]);

        $data = [
            'provider' => $validated['provider'],
            'environment' => $validated['environment'],
            'mock_mode' => $request->boolean('mock_mode'),
            'sandbox_base_url' => $validated['sandbox_base_url'],
            'production_base_url' => $validated['production_base_url'],
            'client_id' => $validated['client_id'],
            'client_secret' => $validated['client_secret'],
            'username' => $validated['username'],
            'gstin' => strtoupper($validated['gstin']),
            'auto_generate_on_delivery' => $request->boolean('auto_generate_on_delivery'),
        ];

        if (!empty($validated['password'])) {
            $data['password'] = encrypt($validated['password']);
        }

        // Invalidate existing auth token on configuration update
        $data['auth_token'] = null;
        $data['token_expires_at'] = null;

        $settings->update($data);

        return back()->with('success', 'E-Invoice and E-Way Bill gateway configuration updated.');
    }

    /**
     * Test API Handshake with Sandbox or Production Portal
     */
    public function testConnection(EInvoiceService $service): RedirectResponse
    {
        $result = $service->testAuthentication();

        if ($result['success']) {
            return back()->with('success', $result['message'] ?? 'Gateway Connected! Handshake verified successfully with Portal.');
        }

        return back()->with('error', 'Authentication Failed: ' . ($result['message'] ?? 'Unable to connect to IRP.'));
    }
}