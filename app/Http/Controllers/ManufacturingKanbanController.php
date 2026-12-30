<?php

namespace App\Http\Controllers;

use App\Enums\ManufacturingOrderStatus;
use App\Enums\OperationStatus;
use App\Models\ManufacturingOperation;
use App\Models\ManufacturingOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManufacturingKanbanController extends Controller
{
    /**
     * Display the Kanban Board.
     */
    public function index(Request $request): View
    {
        $selectedStation = $request->query('station', 'all');
        $search = $request->query('search');

        // Only fetch operations for active (confirmed or in-progress) manufacturing orders
        $query = ManufacturingOperation::with([
            'manufacturingOrder.product.unitOfMeasure',
            'manufacturingOrder.destinationWarehouse',
        ])->whereHas('manufacturingOrder', function ($q) {
            $q->whereIn('status', [
                ManufacturingOrderStatus::CONFIRMED,
                ManufacturingOrderStatus::IN_PROGRESS,
            ]);
        });

        if ($selectedStation && $selectedStation !== 'all') {
            $query->where('name', $selectedStation);
        }

        if ($search) {
            $query->whereHas('manufacturingOrder', function ($q) use ($search) {
                $q->where('mo_number', 'like', "%{$search}%")
                  ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $operations = $query->orderBy('sequence')->get();

        // Segregate operations by lifecycle state
        $queued = $operations->where('status', OperationStatus::PENDING);
        $inProgress = $operations->where('status', OperationStatus::IN_PROGRESS);
        $completed = $operations->where('status', OperationStatus::COMPLETED);

        // Fetch distinct stations currently present in the system for filter tabs
        $stations = ManufacturingOperation::select('name')->distinct()->orderBy('name')->pluck('name');

        return view('manufacturing.kanban', compact(
            'queued',
            'inProgress',
            'completed',
            'stations',
            'selectedStation'
        ));
    }

    /**
     * Fast AJAX endpoint to update an operation's state via drag-and-drop.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        abort_unless(auth()->user()->can('manufacturing.kanban.update'), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,in_progress,completed'],
        ]);

        $operation = ManufacturingOperation::with('manufacturingOrder')->findOrFail($id);
        $newStatus = OperationStatus::from($validated['status']);

        $updateData = ['status' => $newStatus];

        if ($newStatus === OperationStatus::COMPLETED) {
            $updateData['completed_at'] = now();
        } elseif ($newStatus === OperationStatus::PENDING) {
            $updateData['completed_at'] = null;
        }

        $operation->update($updateData);

        // Automatic Order Progression: If first operation starts, advance parent MO to IN_PROGRESS
        $mo = $operation->manufacturingOrder;
        if ($newStatus === OperationStatus::IN_PROGRESS && $mo->status === ManufacturingOrderStatus::CONFIRMED) {
            $mo->update([
                'status' => ManufacturingOrderStatus::IN_PROGRESS,
                'actual_start_date' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Operation [{$operation->name}] updated to " . strtoupper($newStatus->value),
            'operation_id' => $operation->id,
            'status' => $newStatus->value,
            'parent_mo_status' => $mo->fresh()->status->value,
        ]);
    }
}