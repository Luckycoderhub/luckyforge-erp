<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InternalTransferController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Display the bin-to-bin relocation cockpit and transfer audit ledger.
     */
    public function index(Request $request): View
    {
        $warehouses = Warehouse::with(['locations' => function ($q) {
            $q->where('is_active', true)->orderBy('code');
        }])->where('is_active', true)->orderBy('name')->get();

        $products = Product::where('is_active', true)->with('unitOfMeasure')->orderBy('name')->get();

        // Query recent bin-to-bin relocation ledger entries
        $query = StockMovement::with(['product.unitOfMeasure', 'warehouse', 'warehouseLocation'])
            ->whereNotNull('warehouse_location_id')
            ->where('notes', 'like', 'Internal Relocation%')
            ->latest('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $recentTransfers = $query->paginate(20)->withQueryString();

        return view('inventory.transfers.index', compact('warehouses', 'products', 'recentTransfers'));
    }

    /**
     * Execute an atomic bin-to-bin stock transfer within a warehouse.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.transfer') || auth()->user()->isAdmin(), 403, 'Unauthorized to execute internal transfers.');

        if (!$request->has('source_location_id') && $request->has('from_location_id')) {
            $request->merge(['source_location_id' => $request->from_location_id]);
        }
        if (!$request->has('destination_location_id') && $request->has('to_location_id')) {
            $request->merge(['destination_location_id' => $request->to_location_id]);
        }

        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
            'source_location_id' => ['required', 'exists:warehouse_locations,id'],
            'destination_location_id' => ['required', 'exists:warehouse_locations,id', 'different:source_location_id'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $product = Product::findOrFail($validated['product_id']);
        $source = WarehouseLocation::where('warehouse_id', $warehouse->id)->findOrFail($validated['source_location_id']);
        $destination = WarehouseLocation::where('warehouse_id', $warehouse->id)->findOrFail($validated['destination_location_id']);
        $quantity = (float) $validated['quantity'];

        // Ensure source bin has sufficient on-hand balance
        $availableInSource = $source->getProductStock($product);
        if ($quantity > $availableInSource) {
            return back()->withInput()->with('error', "Insufficient stock for SKU [{$product->sku}] in source bin [{$source->code}]. Available in bin: {$availableInSource}, Requested: {$quantity}.");
        }

        try {
            DB::transaction(function () use ($warehouse, $product, $source, $destination, $quantity, $validated) {
                $customNote = !empty($validated['notes']) ? " ({$validated['notes']})" : '';

                // 1. Relocation OUT from source bin
                $this->inventoryService->recordMovement(
                    product: $product,
                    warehouse: $warehouse,
                    type: StockMovementType::ADJUSTMENT_OUT,
                    direction: 'out',
                    quantity: $quantity,
                    unitCost: (float) $product->standard_cost,
                    reference: null,
                    notes: "Internal Relocation to {$destination->code}{$customNote}",
                    location: $source
                );

                // 2. Relocation IN to destination bin
                $this->inventoryService->recordMovement(
                    product: $product,
                    warehouse: $warehouse,
                    type: StockMovementType::ADJUSTMENT_IN,
                    direction: 'in',
                    quantity: $quantity,
                    unitCost: (float) $product->standard_cost,
                    reference: null,
                    notes: "Internal Relocation from {$source->code}{$customNote}",
                    location: $destination
                );
            });

            $redirect = ($request->header('referer') && str_contains($request->header('referer'), 'warehouses'))
                ? redirect()->back()
                : redirect()->route('inventory.transfers.index');

            return $redirect
                ->with('success', "Relocated {$quantity} units of [{$product->sku}] from [{$source->code}] to [{$destination->code}] in {$warehouse->code}. Overall facility balance preserved.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
