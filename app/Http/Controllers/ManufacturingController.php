<?php

namespace App\Http\Controllers;

use App\Enums\BomStatus;
use App\Enums\OperationStatus;
use App\Enums\ProductType;
use App\Models\Bom;
use App\Models\ManufacturingOperation;
use App\Models\ManufacturingOrder;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\BomService;
use App\Services\InventoryService;
use App\Services\ManufacturingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManufacturingController extends Controller
{
    public function __construct(
        protected BomService $bomService,
        protected ManufacturingService $manufacturingService,
        protected InventoryService $inventoryService
    ) {}

    // =========================================================================
    // 1. BILL OF MATERIALS (BOM) SCREENS
    // =========================================================================

    /**
     * Display paginated BOM list with filters.
     */

    /**
     * Add a dynamic custom operation sequence to a specific MO
     */
    public function addOperation(Request $request, int $orderId): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.kanban.execute') || auth()->user()->isAdmin(), 403, 'Unauthorized to execute shopfloor operations.');

        $order = ManufacturingOrder::findOrFail($orderId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'sequence' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Default sequence: put it after the highest existing sequence
        $nextSequence = $validated['sequence'] ?? ($order->operations()->max('sequence') + 1);

        $order->operations()->create([
            'name' => $validated['name'],
            'sequence' => $nextSequence,
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Operation [{$validated['name']}] added to sequence.");
    }

    /**
     * Remove an operation from a specific MO (if not yet completed)
     */
    public function removeOperation(int $orderId, int $operationId): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.kanban.execute') || auth()->user()->isAdmin(), 403, 'Unauthorized to execute shopfloor operations.');

        $order = ManufacturingOrder::findOrFail($orderId);
        $operation = $order->operations()->findOrFail($operationId);

        if ($operation->status === 'completed') {
            return back()->with('error', 'Cannot remove an operation that has already been executed and completed.');
        }

        $operation->delete();

        return back()->with('success', "Operation [{$operation->name}] removed from this order.");
    }

    public function bomsIndex(Request $request): View
    {
        abort_unless(auth()->user()->can('manufacturing.bom.view') || auth()->user()->isAdmin(), 403, 'Unauthorized to view bills of materials.');

        $query = Bom::with(['product.unitOfMeasure', 'items.product'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bom_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $boms = $query->paginate(12)->withQueryString();

        return view('manufacturing.boms.index', compact('boms'));
    }

    /**
     * Render BOM creation form.
     */
    public function bomsCreate(): View
    {
        abort_unless(auth()->user()->can('manufacturing.bom.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create bills of materials.');

        $finishedProducts = Product::whereIn('type', [ProductType::FINISHED_GOODS->value, ProductType::SUBASSEMBLY->value])
            ->where('is_active', true)
            ->with('unitOfMeasure')
            ->orderBy('name')
            ->get();

        $rawMaterials = Product::whereIn('type', [ProductType::RAW_MATERIAL->value, ProductType::SUBASSEMBLY->value, ProductType::CONSUMABLE->value])
            ->where('is_active', true)
            ->with('unitOfMeasure')
            ->orderBy('name')
            ->get();

        return view('manufacturing.boms.create', compact('finishedProducts', 'rawMaterials'));
    }

    /**
     * Store new BOM formulation.
     */
    public function bomsStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.bom.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create bills of materials.');

        $validated = $request->validate([
            'bom_number' => ['required', 'string', 'max:64', 'unique:boms,bom_number'],
            'product_id' => ['required', 'exists:products,id'],
            'output_quantity' => ['required', 'numeric', 'min:0.0001'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.scrap_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $bom = $this->bomService->createBom([
                'bom_number' => $validated['bom_number'],
                'product_id' => (int) $validated['product_id'],
                'output_quantity' => (float) $validated['output_quantity'],
                'notes' => $validated['notes'] ?? null,
            ], $validated['items']);

            return redirect()->route('manufacturing.boms.show', $bom->id)
                ->with('success', "BOM [{$bom->bom_number}] Revision {$bom->revision} drafted successfully.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Display BOM detailed bill and requirements.
     */
    public function bomsShow(int $id): View
    {
        abort_unless(auth()->user()->can('manufacturing.bom.view') || auth()->user()->isAdmin(), 403, 'Unauthorized to view bills of materials.');

        $bom = Bom::with(['product.unitOfMeasure', 'items.product.unitOfMeasure'])->findOrFail($id);

        return view('manufacturing.boms.show', compact('bom'));
    }

    /**
     * Approve and activate a BOM revision.
     */
    public function bomsApprove(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.bom.approve') || auth()->user()->isAdmin(), 403, 'Unauthorized to approve bills of materials.');

        $bom = Bom::findOrFail($id);

        try {
            $this->bomService->approveBom($bom);

            return back()->with('success', "BOM [{$bom->bom_number}] Revision {$bom->revision} is now APPROVED and ACTIVE.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function bomsEdit(int $id): View
    {
        abort_unless(auth()->user()->can('manufacturing.bom.edit') || auth()->user()->isAdmin(), 403, 'Unauthorized to edit bills of materials.');

        $bom = Bom::with('items')->findOrFail($id);
        abort_unless($bom->status->canEdit(), 403, 'Only draft bills of materials can be edited.');

        $finishedProducts = Product::whereIn('type', [ProductType::FINISHED_GOODS->value, ProductType::SUBASSEMBLY->value])
            ->where('is_active', true)
            ->with('unitOfMeasure')
            ->orderBy('name')
            ->get();
        $rawMaterials = Product::whereIn('type', [ProductType::RAW_MATERIAL->value, ProductType::SUBASSEMBLY->value, ProductType::CONSUMABLE->value])
            ->where('is_active', true)
            ->with('unitOfMeasure')
            ->orderBy('name')
            ->get();

        return view('manufacturing.boms.create', compact('bom', 'finishedProducts', 'rawMaterials'));
    }

    public function bomsUpdate(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.bom.edit') || auth()->user()->isAdmin(), 403, 'Unauthorized to edit bills of materials.');

        $bom = Bom::findOrFail($id);
        abort_unless($bom->status->canEdit(), 403, 'Only draft bills of materials can be edited.');

        $validated = $request->validate([
            'bom_number' => ['required', 'string', 'max:64', Rule::unique('boms', 'bom_number')->ignore($bom->id)],
            'product_id' => ['required', 'exists:products,id'],
            'output_quantity' => ['required', 'numeric', 'min:0.0001'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.scrap_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $bom = $this->bomService->updateDraftBom(
                $bom,
                [
                    'bom_number' => $validated['bom_number'],
                    'product_id' => (int) $validated['product_id'],
                    'output_quantity' => (float) $validated['output_quantity'],
                    'notes' => $validated['notes'] ?? null,
                ],
                $validated['items']
            );

            return redirect()->route('manufacturing.boms.show', $bom->id)
                ->with('success', "BOM [{$bom->bom_number}] updated.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function bomsDestroy(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.bom.delete') || auth()->user()->isAdmin(), 403, 'Unauthorized to delete bills of materials.');

        $bom = Bom::findOrFail($id);
        abort_unless(in_array($bom->status, [BomStatus::DRAFT, BomStatus::SUBMITTED, BomStatus::CANCELLED], true), 403, 'Approved bills of materials cannot be deleted.');

        $bom->delete();

        return redirect()->route('manufacturing.boms.index')->with('success', "BOM [{$bom->bom_number}] deleted.");
    }

    // =========================================================================
    // 2. MANUFACTURING ORDERS (MO) SCREENS
    // =========================================================================

    /**
     * Display paginated Manufacturing Orders list.
     */
    public function ordersIndex(Request $request): View
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.view') || auth()->user()->isAdmin(), 403, 'Unauthorized to view work orders.');

        $query = ManufacturingOrder::with(['product.unitOfMeasure', 'sourceWarehouse', 'destinationWarehouse'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('mo_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('manufacturing.orders.index', compact('orders'));
    }

    /**
     * Render MO creation screen.
     */
    public function ordersCreate(Request $request): View
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create manufacturing orders.');

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        // Query only products with an active approved BOM
        $manufacturableProducts = Product::whereHas('boms', function ($q) {
            $q->where('status', BomStatus::APPROVED->value)->where('is_active', true);
        })->with('unitOfMeasure')->orderBy('name')->get();

        $selectedProductId = $request->get('product_id');

        return view('manufacturing.orders.create', compact('warehouses', 'manufacturableProducts', 'selectedProductId'));
    }

    /**
     * Store new Manufacturing Order.
     */
    public function ordersStore(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.create') || auth()->user()->isAdmin(), 403, 'Unauthorized to create manufacturing orders.');

        $validated = $request->validate([
            'mo_number' => ['required', 'string', 'max:64', 'unique:manufacturing_orders,mo_number'],
            'product_id' => ['required', 'exists:products,id'],
            'source_warehouse_id' => ['required', 'exists:warehouses,id'],
            'destination_warehouse_id' => ['required', 'exists:warehouses,id'],
            'planned_quantity' => ['required', 'numeric', 'min:0.0001'],
            'planned_start_date' => ['nullable', 'date'],
            'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $mo = $this->manufacturingService->createOrder($validated);

            return redirect()->route('manufacturing.orders.show', $mo->id)
                ->with('success', "Manufacturing Order [{$mo->mo_number}] confirmed and scheduled.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Display live shop-floor MO execution workspace.
     */
    public function ordersShow(int $id): View
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.view') || auth()->user()->isAdmin(), 403, 'Unauthorized to view work orders.');

        $order = ManufacturingOrder::with([
            'product.unitOfMeasure',
            'bom.items.product',
            'sourceWarehouse',
            'destinationWarehouse',
            'items.product.unitOfMeasure',
            'operations',
        ])->findOrFail($id);

        // Fetch current on-hand raw material stock in the source warehouse
        $stockMap = [];
        foreach ($order->items as $item) {
            $stockMap[$item->product_id] = $this->inventoryService->getAvailableQuantity($item->product, $order->sourceWarehouse);
        }

        return view('manufacturing.orders.show', compact('order', 'stockMap'));
    }

    /**
     * Issue raw materials into production WIP.
     */
    public function ordersIssueMaterials(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.complete') || auth()->user()->isAdmin(), 403, 'Unauthorized to complete work orders.');

        $order = ManufacturingOrder::findOrFail($id);

        $validated = $request->validate([
            'issues' => ['required', 'array', 'min:1'],
            'issues.*.product_id' => ['required', 'exists:products,id'],
            'issues.*.quantity' => ['required', 'numeric', 'min:0'],
        ]);

        // Filter out items with 0 quantity
        $issues = array_filter($validated['issues'], fn ($i) => (float) $i['quantity'] > 0);

        if (empty($issues)) {
            return back()->with('error', 'Please specify a quantity greater than zero to issue.');
        }

        try {
            $this->manufacturingService->issueMaterials($order, $issues);

            return back()->with('success', 'Raw materials issued successfully into production.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Advance operation sequence status.
     */
    public function ordersAdvanceOperation(Request $request, int $id, int $operationId): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.complete') || auth()->user()->isAdmin(), 403, 'Unauthorized to complete work orders.');

        $order = ManufacturingOrder::findOrFail($id);
        $operation = ManufacturingOperation::where('manufacturing_order_id', $order->id)->findOrFail($operationId);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
        ]);

        $this->manufacturingService->advanceOperation($operation, OperationStatus::from($validated['status']));

        return back()->with('success', "Operation [{$operation->name}] updated to {$operation->fresh()->status->label()}.");
    }

    /**
     * Record completed/rejected units with QC inspection.
     */
    public function ordersRecordOutput(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->can('manufacturing.work_orders.complete') || auth()->user()->isAdmin(), 403, 'Unauthorized to complete work orders.');

        $order = ManufacturingOrder::findOrFail($id);

        $validated = $request->validate([
            'accepted_quantity' => ['required', 'numeric', 'min:0'],
            'rejected_quantity' => ['nullable', 'numeric', 'min:0'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->manufacturingService->recordProductionOutput(
                mo: $order,
                acceptedQuantity: (float) $validated['accepted_quantity'],
                rejectedQuantity: (float) ($validated['rejected_quantity'] ?? 0.0),
                rejectionReason: $validated['rejection_reason'] ?? null
            );

            return back()->with('success', 'Production output recorded. Usable finished goods stock credited to warehouse.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
