<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    // =========================================================================
    // 1. WAREHOUSE LOCATIONS & STOCK LEVELS
    // =========================================================================

    public function warehousesIndex(Request $request): View
    {
        $query = Warehouse::withCount(['stockMovements', 'locations'])->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $warehouses = $query->paginate(9)->withQueryString();

        // Calculate global stock summary per warehouse
        $warehouseStats = [];
        $allProducts = Product::where('is_active', true)->get();

        foreach ($warehouses as $wh) {
            $totalOnHand = 0.0;
            $totalReserved = 0.0;

            foreach ($allProducts as $product) {
                $totalOnHand += $this->inventoryService->getOnHandQuantity($product, $wh);
                $totalReserved += $this->inventoryService->getReservedQuantity($product, $wh);
            }

            $warehouseStats[$wh->id] = [
                'total_on_hand' => $totalOnHand,
                'total_reserved' => $totalReserved,
                'total_available' => max(0.0, $totalOnHand - $totalReserved),
            ];
        }

        return view('inventory.warehouses.index', compact('warehouses', 'warehouseStats'));
    }

    public function warehousesShow(int $id, Request $request): View
    {
        $warehouse = Warehouse::with(['locations' => function ($q) {
            $q->where('is_active', true)->orderBy('code');
        }])->findOrFail($id);
        $query = Product::with('unitOfMeasure')->where('is_active', true)->orderBy('sku');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $products = $query->paginate(15)->withQueryString();

        $stockMatrix = [];
        $reservationDetails = [];
        $productBinMap = [];

        foreach ($products as $product) {
            $onHand = $this->inventoryService->getOnHandQuantity($product, $warehouse);
            $reserved = $this->inventoryService->getReservedQuantity($product, $warehouse);
            $available = $this->inventoryService->getAvailableQuantity($product, $warehouse);

            $stockMatrix[] = [
                'product' => $product,
                'on_hand' => $onHand,
                'reserved' => $reserved,
                'available' => $available,
            ];

            // 1. Trace active stock reservations
            $resQuery = \App\Models\StockReservation::active()
                ->where('warehouse_id', $warehouse->id)
                ->where('product_id', $product->id)
                ->with('reference')
                ->get();

            $details = [];
            foreach ($resQuery as $res) {
                $ref = $res->reference;
                $refType = 'Stock Reservation';
                $orderNumber = 'RES-' . $res->id;
                $customerOrPlan = 'Internal Reservation';
                $date = $res->created_at ? $res->created_at->format('Y-m-d') : now()->format('Y-m-d');
                $qty = (float) $res->quantity;

                if ($ref instanceof \App\Models\SalesOrderItem) {
                    $so = $ref->salesOrder;
                    $refType = 'Sales Order';
                    $orderNumber = $so?->so_number ?? ('SO Item #' . $ref->id);
                    $customerOrPlan = $so?->customer?->name ?? 'Customer Order';
                    $date = $so?->order_date ? (is_string($so->order_date) ? $so->order_date : $so->order_date->format('Y-m-d')) : $date;
                } elseif ($ref instanceof \App\Models\SalesOrder) {
                    $refType = 'Sales Order';
                    $orderNumber = $ref->so_number ?? ('SO #' . $ref->id);
                    $customerOrPlan = $ref->customer?->name ?? 'Customer Order';
                    $date = $ref->order_date ? (is_string($ref->order_date) ? $ref->order_date : $ref->order_date->format('Y-m-d')) : $date;
                } elseif ($ref instanceof \App\Models\ManufacturingOrder) {
                    $refType = 'Work Order';
                    $orderNumber = $ref->mo_number ?? ('MO #' . $ref->id);
                    $customerOrPlan = 'Assembly: ' . ($ref->product?->name ?? 'Manufacturing');
                    $date = $ref->planned_start_date ? (is_string($ref->planned_start_date) ? $ref->planned_start_date : $ref->planned_start_date->format('Y-m-d')) : $date;
                } elseif ($ref instanceof \App\Models\ManufacturingOrderItem) {
                    $mo = $ref->manufacturingOrder;
                    $refType = 'Work Order';
                    $orderNumber = $mo?->mo_number ?? ('MO #' . $ref->manufacturing_order_id);
                    $customerOrPlan = 'Assembly: ' . ($mo?->product?->name ?? 'Manufacturing');
                    $date = $mo?->planned_start_date ? (is_string($mo->planned_start_date) ? $mo->planned_start_date : $mo->planned_start_date->format('Y-m-d')) : $date;
                } else {
                    if (!empty($res->notes)) {
                        $customerOrPlan = $res->notes;
                    }
                }

                $details[] = [
                    'reference_type' => $refType,
                    'order_number' => $orderNumber,
                    'customer_or_plan' => $customerOrPlan,
                    'quantity' => $qty,
                    'date' => $date,
                ];
            }

            // Also check confirmed sales orders directly if not captured in StockReservation table
            if (empty($details)) {
                $soItemsQuery = \App\Models\SalesOrderItem::where('product_id', $product->id)
                    ->where('reserved_quantity', '>', 0)
                    ->whereHas('salesOrder', function ($q) {
                        $q->where('status', \App\Enums\SalesOrderStatus::CONFIRMED);
                    });

                if (\Illuminate\Support\Facades\Schema::hasColumn('sales_orders', 'warehouse_id')) {
                    $soItemsQuery->whereHas('salesOrder', function ($q) use ($warehouse) {
                        $q->where('warehouse_id', $warehouse->id);
                    });
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn('sales_order_items', 'warehouse_id')) {
                    $soItemsQuery->where('warehouse_id', $warehouse->id);
                } else {
                    $soItemsQuery->whereHas('salesOrder.deliveryNotes', function ($dn) use ($warehouse) {
                        $dn->where('warehouse_id', $warehouse->id);
                    });
                }

                $soItems = $soItemsQuery->with(['salesOrder.customer'])->get();

                foreach ($soItems as $soItem) {
                    $so = $soItem->salesOrder;
                    if ($so) {
                        $details[] = [
                            'reference_type' => 'Sales Order',
                            'order_number' => $so->so_number,
                            'customer_or_plan' => $so->customer?->name ?? 'Customer Order',
                            'quantity' => (float) $soItem->reserved_quantity,
                            'date' => $so->order_date ? (is_string($so->order_date) ? $so->order_date : $so->order_date->format('Y-m-d')) : now()->format('Y-m-d'),
                        ];
                    }
                }
            }

            // Also check Manufacturing Orders in confirmed or in_progress status reserving raw material components
            $moItems = \App\Models\ManufacturingOrderItem::where('product_id', $product->id)
                ->whereHas('manufacturingOrder', function ($q) use ($warehouse) {
                    $q->where('source_warehouse_id', $warehouse->id)
                      ->whereIn('status', [
                          \App\Enums\ManufacturingOrderStatus::CONFIRMED,
                          \App\Enums\ManufacturingOrderStatus::IN_PROGRESS,
                      ]);
                })
                ->with(['manufacturingOrder.product'])
                ->get();

            foreach ($moItems as $moItem) {
                $mo = $moItem->manufacturingOrder;
                $exists = collect($details)->contains(fn ($d) => $d['order_number'] === $mo->mo_number);
                if (!$exists) {
                    $details[] = [
                        'reference_type' => 'Work Order',
                        'order_number' => $mo->mo_number,
                        'customer_or_plan' => 'Assembly: ' . ($mo->product?->name ?? 'Production MO'),
                        'quantity' => (float) $moItem->required_quantity,
                        'date' => $mo->planned_start_date ? (is_string($mo->planned_start_date) ? $mo->planned_start_date : $mo->planned_start_date->format('Y-m-d')) : now()->format('Y-m-d'),
                    ];
                }
            }

            $reservationDetails[$product->id] = $details;

            // 2. Map active bin locations holding this product
            $activeBins = $warehouse->locations
                ->filter(function ($loc) use ($product) {
                    return $loc->getProductStock($product) > 0;
                })
                ->map(function ($loc) use ($product) {
                    return [
                        'id' => $loc->id,
                        'code' => $loc->code,
                        'aisle' => $loc->aisle ?? 'Zone',
                        'stock' => $loc->getProductStock($product),
                    ];
                })
                ->values()
                ->toArray();

            $productBinMap[$product->id] = $activeBins;
        }

        $productTypes = ProductType::cases();

        return view('inventory.warehouses.show', compact('warehouse', 'products', 'stockMatrix', 'productTypes', 'reservationDetails', 'productBinMap'));
    }

    // =========================================================================
    // 2. STOCK MOVEMENT LEDGER EXPLORER
    // =========================================================================

    public function ledgerIndex(Request $request): View
    {
        $query = StockMovement::with(['product.unitOfMeasure', 'warehouse'])->latest('created_at');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('sku', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
            });
        }

        $movements = $query->paginate(20)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('sku')->get();
        $movementTypes = StockMovementType::cases();

        return view('inventory.ledger.index', compact('movements', 'warehouses', 'products', 'movementTypes'));
    }

    // =========================================================================
    // 3. PHYSICAL STOCK ADJUSTMENTS & CYCLE COUNTS
    // =========================================================================

    public function adjustmentsCreate(): View
    {
        abort_unless(auth()->user()->can('inventory.adjust') || auth()->user()->isAdmin(), 403, 'Unauthorized to adjust inventory.');

        $warehouses = Warehouse::where('is_active', true)->with(['locations' => function ($q) {
            $q->where('is_active', true)->orderBy('code');
        }])->orderBy('name')->get();
        $products = Product::with('unitOfMeasure')->where('is_active', true)->orderBy('sku')->get();

        return view('inventory.adjustments.create', compact('warehouses', 'products'));
    }

    public function adjustmentsStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('inventory.adjust') || auth()->user()->isAdmin(), 403, 'Unauthorized to adjust inventory.');

        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'warehouse_location_id' => ['nullable', 'exists:warehouse_locations,id'],
            'product_id' => ['required', 'exists:products,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $product = Product::findOrFail($validated['product_id']);
        $direction = $validated['direction'];
        $quantity = (float) $validated['quantity'];

        $location = !empty($validated['warehouse_location_id'])
            ? WarehouseLocation::where('warehouse_id', $warehouse->id)->find($validated['warehouse_location_id'])
            : null;

        // Determine Movement Type
        $type = ($direction === 'in')
            ? StockMovementType::ADJUSTMENT_IN
            : StockMovementType::ADJUSTMENT_OUT;

        // If adjusting out, verify physical availability
        if ($direction === 'out') {
            $onHand = $this->inventoryService->getOnHandQuantity($product, $warehouse);
            if ($quantity > $onHand) {
                return back()->withInput()->with('error', "Cannot adjust out {$quantity} units. Only {$onHand} units on hand in {$warehouse->code}.");
            }

            if ($location) {
                $binStock = $location->getProductStock($product);
                if ($quantity > $binStock) {
                    return back()->withInput()->with('error', "Cannot adjust out {$quantity} units. Only {$binStock} units on hand in Bin {$location->code}.");
                }
            }
        }

        try {
            $unitCost = isset($validated['unit_cost']) && $validated['unit_cost'] !== ''
                ? (float) $validated['unit_cost']
                : (float) $product->standard_cost;

            $this->inventoryService->recordMovement(
                product: $product,
                warehouse: $warehouse,
                type: $type,
                direction: $direction,
                quantity: $quantity,
                unitCost: $unitCost,
                notes: $validated['notes'],
                location: $location
            );

            return redirect()->route('inventory.ledger.index', ['warehouse_id' => $warehouse->id])
                ->with('success', "Stock adjustment of {$quantity} {$product->unitOfMeasure->symbol} recorded for {$product->sku}" . ($location ? " in bin {$location->code}." : "."));
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
