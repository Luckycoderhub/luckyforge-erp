<?php

namespace App\Http\Controllers;

use App\Enums\BomStatus;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\Warehouse;
use App\Services\ProductionPlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductionPlanController extends Controller
{
    public function __construct(
        protected ProductionPlanningService $planService
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->can('manufacturing.view'), 403, 'Unauthorized to view production plans.');

        $query = ProductionPlan::with(['product.unitOfMeasure', 'bom', 'manufacturingOrders', 'materialRequests'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('plan_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $plans = $query->paginate(12)->withQueryString();

        return view('manufacturing.plans.index', compact('plans'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('manufacturing.manage_plans'), 403, 'Unauthorized to manage production plans.');

        $products = Product::whereHas('boms', function ($q) {
            $q->where('status', BomStatus::APPROVED->value)->where('is_active', true);
        })->with(['boms' => fn ($q) => $q->where('status', BomStatus::APPROVED->value)->where('is_active', true), 'unitOfMeasure'])->orderBy('name')->get();

        return view('manufacturing.plans.create', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.manage_plans'), 403, 'Unauthorized to manage production plans.');

        $validated = $request->validate([
            'plan_number' => ['required', 'string', 'max:64', 'unique:production_plans,plan_number'],
            'product_id' => ['required', 'exists:products,id'],
            'target_quantity' => ['required', 'numeric', 'min:0.0001'],
            'planned_start_date' => ['nullable', 'date'],
            'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::with('boms')->findOrFail($validated['product_id']);
        $bom = $product->boms()->where('status', BomStatus::APPROVED->value)->where('is_active', true)->first();

        if (! $bom) {
            return back()->withInput()->with('error', 'Selected product does not have an active approved BOM.');
        }

        $validated['bom_id'] = $bom->id;

        try {
            $plan = $this->planService->createPlan(
                planNumber: $validated['plan_number'],
                product: $product,
                targetQuantity: (float) $validated['target_quantity'],
                demandReference: null,
                startDate: $validated['planned_start_date'] ?? null,
                endDate: $validated['planned_end_date'] ?? null,
                notes: $validated['notes'] ?? null,
            );

            return redirect()->route('manufacturing.plans.show', $plan->id)
                ->with('success', "Production Plan [{$plan->plan_number}] initiated.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id): View
    {
        abort_unless(auth()->user()->can('manufacturing.view'), 403, 'Unauthorized to view production plans.');

        $plan = ProductionPlan::with([
            'product.unitOfMeasure',
            'bom.items.product.unitOfMeasure',
            'materialRequests.items.product',
            'manufacturingOrders',
        ])->findOrFail($id);

        $requirements = $this->planService->calculateGrossRequirements($plan);

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('manufacturing.plans.show', compact('plan', 'requirements', 'warehouses'));
    }

    public function generateRequests(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.manage_plans'), 403, 'Unauthorized to manage production plans.');

        $plan = ProductionPlan::findOrFail($id);

        try {
            $requestNumber = 'MR-'.date('Ymd').'-'.strtoupper(Str::random(4));
            $materialRequest = $this->planService->generateMaterialRequestForShortages($plan, $requestNumber);

            if (! $materialRequest) {
                return back()->with('success', 'Sufficient warehouse inventory on hand. No shortage purchase requests required.');
            }

            return redirect()->route('purchasing.requests.show', $materialRequest->id)
                ->with('success', "Material Shortage Requisition [{$materialRequest->request_number}] raised for Purchasing.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function releaseOrders(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.create'), 403, 'Unauthorized to release work orders.');

        $plan = ProductionPlan::with('bom')->findOrFail($id);

        $validated = $request->validate([
            'source_warehouse_id' => ['required', 'exists:warehouses,id'],
            'destination_warehouse_id' => ['required', 'exists:warehouses,id'],
        ]);

        try {
            $mo = $this->planService->releaseManufacturingOrders(
                plan: $plan,
                sourceWarehouseId: (int) $validated['source_warehouse_id'],
                destinationWarehouseId: (int) $validated['destination_warehouse_id']
            );

            return redirect()->route('manufacturing.orders.show', $mo->id)
                ->with('success', "Manufacturing Order [{$mo->mo_number}] released to shop floor.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
