<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\CustomerEquipment;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerEquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = CustomerEquipment::with('customer');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('amc_status')) {
            $query->where('amc_status', $request->amc_status);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('equipment_code', 'like', "%{$search}%")
                  ->orWhere('model_name', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('plant_location', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $equipments = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => CustomerEquipment::count(),
            'under_warranty' => CustomerEquipment::where('amc_status', 'under_warranty')->count(),
            'active_amc' => CustomerEquipment::where('amc_status', 'active_amc')->count(),
            'expired' => CustomerEquipment::whereIn('amc_status', ['expired', 'none'])->count(),
        ];

        $customers = Partner::customers()->orderBy('name')->get(['id', 'name']);

        return view('services.equipment.index', compact('equipments', 'stats', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:partners,id',
            'equipment_code' => 'nullable|string|max:32|unique:customer_equipment,equipment_code',
            'model_name' => 'required|string|max:128',
            'serial_number' => 'required|string|max:64|unique:customer_equipment,serial_number',
            'plant_location' => 'nullable|string|max:255',
            'installation_date' => 'nullable|date',
            'warranty_expiry_date' => 'nullable|date',
            'amc_status' => 'required|in:under_warranty,active_amc,expired,none',
            'amc_expiry_date' => 'nullable|date',
            'technical_specs' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($validated['equipment_code'])) {
            $validated['equipment_code'] = CustomerEquipment::generateEquipmentCode();
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $equipment = CustomerEquipment::create($validated);

        return back()->with('success', "Customer Asset [{$equipment->equipment_code}] registered successfully.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $equipment = CustomerEquipment::findOrFail($id);

        $validated = $request->validate([
            'customer_id' => 'required|exists:partners,id',
            'equipment_code' => ['required', 'string', 'max:32', Rule::unique('customer_equipment')->ignore($equipment->id)],
            'model_name' => 'required|string|max:128',
            'serial_number' => ['required', 'string', 'max:64', Rule::unique('customer_equipment')->ignore($equipment->id)],
            'plant_location' => 'nullable|string|max:255',
            'installation_date' => 'nullable|date',
            'warranty_expiry_date' => 'nullable|date',
            'amc_status' => 'required|in:under_warranty,active_amc,expired,none',
            'amc_expiry_date' => 'nullable|date',
            'technical_specs' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $equipment->update($validated);

        return back()->with('success', "Customer Asset [{$equipment->equipment_code}] updated successfully.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $equipment = CustomerEquipment::findOrFail($id);

        if ($equipment->serviceTickets()->exists()) {
            return back()->with('error', "Cannot delete equipment '{$equipment->equipment_code}' because it is linked to field service tickets. You can deactivate it instead.");
        }

        $equipment->delete();

        return back()->with('success', "Customer Asset [{$equipment->equipment_code}] deleted successfully.");
    }

    public function byCustomer(int $customerId): JsonResponse
    {
        $equipment = CustomerEquipment::where('customer_id', $customerId)
            ->where('is_active', true)
            ->orderBy('model_name')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'equipment_code' => $item->equipment_code,
                    'model_name' => $item->model_name,
                    'serial_number' => $item->serial_number,
                    'plant_location' => $item->plant_location,
                    'amc_status' => $item->amc_status,
                    'is_warranty_covered' => $item->hasActiveCoverage(),
                    'has_active_coverage' => $item->hasActiveCoverage(),
                    'coverage_label' => $item->coverage_status_label,
                ];
            });

        return response()->json($equipment);
    }
}
