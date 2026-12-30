<?php

namespace App\Http\Controllers;

use App\Enums\BomStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ManufacturingOrderStatus;
use App\Enums\MaterialRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Bom;
use App\Models\GoodsReceipt;
use App\Models\Invoice;
use App\Models\ManufacturingOrder;
use App\Models\MaterialRequest;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use App\Services\ReorderService;
class DashboardController extends Controller
{
    /**
     * Display the ERP System Main Dashboard with live operational metrics.
     */
public function index(ReorderService $reorderService): View    {
        // 1. Projects Telemetry
        
        $activeProjectsCount = Project::whereIn('status', [
            ProjectStatus::PLANNING->value,
            ProjectStatus::IN_PROGRESS->value,
        ])->count();

        $avgProjectProgress = Project::with('tasks')->get()->avg->progress_percentage ?? 0.0;
        $totalProjectBudget = (float) Project::sum('budget');

        // 2. Manufacturing Telemetry
        $activeBomsCount = Bom::where('status', BomStatus::APPROVED->value)
            ->where('is_active', true)
            ->count();

        $activeMosCount = ManufacturingOrder::whereIn('status', [
            ManufacturingOrderStatus::CONFIRMED->value,
            ManufacturingOrderStatus::IN_PROGRESS->value,
        ])->count();

        $completedMosCount = ManufacturingOrder::where('status', ManufacturingOrderStatus::COMPLETED->value)->count();

        // 3. Purchasing Telemetry
        $openPosCount = PurchaseOrder::whereIn('status', [
            PurchaseOrderStatus::SUBMITTED->value,
            PurchaseOrderStatus::APPROVED->value,
            PurchaseOrderStatus::PARTIALLY_RECEIVED->value,
        ])->count();

        $pendingRequisitionsCount = MaterialRequest::whereIn('status', [
            MaterialRequestStatus::DRAFT->value,
            MaterialRequestStatus::SUBMITTED->value,
        ])->count();

        $grnCount = GoodsReceipt::count();

        // 4. Sales & Finance Telemetry
        $unfulfilledOrdersCount = SalesOrder::whereIn('status', [
            SalesOrderStatus::CONFIRMED->value,
            SalesOrderStatus::PARTIALLY_DELIVERED->value,
        ])->count();

        $totalSalesValue = (float) SalesOrder::whereIn('status', [
            SalesOrderStatus::CONFIRMED->value,
            SalesOrderStatus::PARTIALLY_DELIVERED->value,
            SalesOrderStatus::DELIVERED->value,
        ])->sum('total_amount');

        $openReceivables = (float) Invoice::whereIn('status', [
            InvoiceStatus::ISSUED->value,
            InvoiceStatus::PARTIALLY_PAID->value,
        ])->sum(DB::raw('total_amount - paid_amount'));

        // 5. Recent System Stock Ledger Activity
        $recentMovements = StockMovement::with(['product.unitOfMeasure', 'warehouse'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('dashboard', [
            'telemetry' => [
                'projects' => [
                    'active_count' => $activeProjectsCount,
                    'avg_progress' => round($avgProjectProgress, 1),
                    'total_budget' => $totalProjectBudget,
                ],
                'manufacturing' => [
                    'active_boms' => $activeBomsCount,
                    'active_mos' => $activeMosCount,
                    'completed_mos' => $completedMosCount,
                ],
                'purchasing' => [
                    'open_pos' => $openPosCount,
                    'pending_requests' => $pendingRequisitionsCount,
                    'grn_count' => $grnCount,
                ],
                'sales' => [
                    'unfulfilled_orders' => $unfulfilledOrdersCount,
                    'total_sales' => $totalSalesValue,
                    'receivables' => $openReceivables,
                ],
            ],
            'recentMovements' => $recentMovements,
        ]);
    }
}
