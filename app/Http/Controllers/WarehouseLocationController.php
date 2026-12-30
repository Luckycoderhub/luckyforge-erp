<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WarehouseLocationController extends Controller
{
    /**
     * Display the bin and rack layout for a specific warehouse.
     */
    public function index(Request $request, int $warehouseId): View
    {
        $warehouse = Warehouse::with(['locations' => function ($q) {
            $q->withCount('stockMovements')->orderBy('code');
        }])->findOrFail($warehouseId);

        $query = $warehouse->locations()->withCount('stockMovements')->orderBy('code');

        if ($request->filled('aisle')) {
            $query->where('aisle', $request->aisle);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('aisle', 'like', "%{$search}%")
                    ->orWhere('rack', 'like', "%{$search}%")
                    ->orWhere('shelf', 'like', "%{$search}%")
                    ->orWhere('bin', 'like', "%{$search}%");
            });
        }

        $locations = $query->paginate(35)->withQueryString();
        $aisles = $warehouse->locations()
            ->reorder()
            ->whereNotNull('aisle')
            ->where('aisle', '!=', '')
            ->distinct()
            ->orderBy('aisle')
            ->pluck('aisle');

        return view('inventory.warehouses.locations', compact('warehouse', 'locations', 'aisles'));
    }

    /**
     * Store an individual storage bin or coordinate.
     */
    public function store(Request $request, int $warehouseId): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.locations.manage'), 403);

        $warehouse = Warehouse::findOrFail($warehouseId);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'aisle' => ['nullable', 'string', 'max:32'],
            'rack' => ['nullable', 'string', 'max:32'],
            'shelf' => ['nullable', 'string', 'max:32'],
            'bin' => ['nullable', 'string', 'max:32'],
            'max_capacity' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Auto-generate unified code if user left it blank or provided components
        if (empty($validated['code']) && ! empty($validated['aisle'])) {
            $validated['code'] = implode('-', array_filter([
                $validated['aisle'],
                $validated['rack'],
                $validated['shelf'],
                $validated['bin'],
            ]));
        }

        $warehouse->locations()->create($validated);

        return back()->with('success', "Storage Location [{$validated['code']}] added to {$warehouse->name}.");
    }

    /**
     * Bulk Generator: Generates an entire aisle grid in seconds.
     */
    public function bulkGenerate(Request $request, int $warehouseId): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.locations.manage'), 403);

        $warehouse = Warehouse::findOrFail($warehouseId);

        if (! $request->has('default_capacity')) {
            $request->merge(['default_capacity' => 500.00]);
        }

        $validated = $request->validate([
            'aisle_prefix' => ['required', 'string', 'max:10'],   // e.g. A01
            'rack_count' => ['required', 'integer', 'min:1', 'max:20'], // e.g. 5 racks
            'shelf_count' => ['required', 'integer', 'min:1', 'max:10'], // e.g. 4 shelves
            'bin_count' => ['required', 'integer', 'min:1', 'max:10'], // e.g. 4 bins
            'default_capacity' => ['required', 'numeric', 'min:1'],
        ]);

        $created = 0;
        for ($r = 1; $r <= $validated['rack_count']; $r++) {
            $rackCode = 'R'.str_pad($r, 2, '0', STR_PAD_LEFT);
            for ($s = 1; $s <= $validated['shelf_count']; $s++) {
                $shelfCode = 'S'.$s;
                for ($b = 1; $b <= $validated['bin_count']; $b++) {
                    $binCode = 'B'.str_pad($b, 2, '0', STR_PAD_LEFT);
                    $fullCode = "{$validated['aisle_prefix']}-{$rackCode}-{$shelfCode}-{$binCode}";

                    $exists = $warehouse->locations()->where('code', $fullCode)->exists();
                    if (! $exists) {
                        $warehouse->locations()->create([
                            'code' => $fullCode,
                            'aisle' => $validated['aisle_prefix'],
                            'rack' => $rackCode,
                            'shelf' => $shelfCode,
                            'bin' => $binCode,
                            'max_capacity' => $validated['default_capacity'],
                            'is_active' => true,
                        ]);
                        $created++;
                    }
                }
            }
        }

        return back()->with('success', "Successfully generated {$created} storage bin locations in {$warehouse->code}.");
    }

    /**
     * Update an existing warehouse storage location / bin.
     */
    public function update(Request $request, int $warehouseId, int $locationId): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.locations.manage'), 403);

        $warehouse = Warehouse::findOrFail($warehouseId);
        $location = $warehouse->locations()->findOrFail($locationId);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'aisle' => ['nullable', 'string', 'max:32'],
            'rack' => ['nullable', 'string', 'max:32'],
            'shelf' => ['nullable', 'string', 'max:32'],
            'bin' => ['nullable', 'string', 'max:32'],
            'max_capacity' => ['required', 'numeric', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $location->update($validated);

        return back()->with('success', "Storage Bin [{$location->code}] updated successfully.");
    }

    /**
     * Remove an empty storage location.
     */
    public function destroy(int $warehouseId, int $locationId): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.locations.manage'), 403);

        $location = WarehouseLocation::where('id', $locationId)->findOrFail($locationId);
        $warehouse = Warehouse::where('id', $warehouseId)->findOrFail($warehouseId);
        if ($location->getTotalStoredVolume() > 0) {
            return back()->with('error', "Cannot delete bin [{$location->code}]: Physical inventory is currently stored inside.");
        }

        $location->delete();

        return back()->with('success', "Location [{$location->code}] removed.");
    }
}
