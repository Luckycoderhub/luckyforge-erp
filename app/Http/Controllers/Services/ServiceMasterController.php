<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\ServiceItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ServiceMasterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCatalogAccess();

        $query = ServiceItem::query();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('service_code', 'like', "%{$s}%")
                  ->orWhere('sac_code', 'like', "%{$s}%");
            });
        }

        if ($request->filled('billing_type')) {
            $query->where('billing_type', $request->billing_type);
        }

        if ($request->has('active') && $request->active !== '') {
            $query->where('is_active', (bool) $request->active);
        }

        $services = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('services.catalog.index', compact('services'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeCatalogManagement();

        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'sac_code' => 'nullable|string|max:16',
            'billing_type' => 'required|in:fixed_visit,hourly,contract',
            'standard_rate' => 'required|numeric|min:0',
            'tax_percent' => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['service_code'] = !empty($request->service_code) ? $request->service_code : ServiceItem::generateCode();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sac_code'] = $validated['sac_code'] ?: '9987';

        ServiceItem::create($validated);

        return redirect()->route('services.catalog.index')->with('success', "Service master item '{$validated['name']}' created successfully.");
    }

    public function update(Request $request, ServiceItem $serviceItem): RedirectResponse
    {
        $this->authorizeCatalogManagement();

        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'sac_code' => 'nullable|string|max:16',
            'billing_type' => 'required|in:fixed_visit,hourly,contract',
            'standard_rate' => 'required|numeric|min:0',
            'tax_percent' => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sac_code'] = $validated['sac_code'] ?: '9987';

        $serviceItem->update($validated);

        return redirect()->route('services.catalog.index')->with('success', "Service master item '{$serviceItem->name}' updated successfully.");
    }

    public function toggle(int|ServiceItem $serviceItem): RedirectResponse|JsonResponse
    {
        $this->authorizeCatalogManagement();

        if (!$serviceItem instanceof ServiceItem) {
            $serviceItem = ServiceItem::findOrFail($serviceItem);
        }

        $serviceItem->update(['is_active' => !$serviceItem->is_active]);

        $statusStr = $serviceItem->is_active ? 'Active' : 'Inactive';
        $message = "Service [{$serviceItem->service_code}] status updated to {$statusStr}.";

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $serviceItem->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(ServiceItem $serviceItem): RedirectResponse
    {
        $this->authorizeCatalogManagement();

        if ($serviceItem->ticketItems()->exists()) {
            return back()->with('error', "Service item '{$serviceItem->name}' is already used on job cards and cannot be deleted.");
        }

        $serviceItem->delete();

        return back()->with('success', "Service item '{$serviceItem->name}' deleted successfully.");
    }

    private function authorizeCatalogAccess(): void
    {
        abort_unless(auth()->user()?->can('services.catalog.access'), Response::HTTP_FORBIDDEN,
            'Access Denied: You do not have permission to view the Service Master Catalog.');
    }

    private function authorizeCatalogManagement(): void
    {
        abort_unless(auth()->user()?->can('services.catalog.manage'), Response::HTTP_FORBIDDEN,
            'Access Denied: You do not have permission to manage the Service Master Catalog.');
    }
}
