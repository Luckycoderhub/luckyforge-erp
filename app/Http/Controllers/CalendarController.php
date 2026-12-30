<?php

namespace App\Http\Controllers;

use App\Models\ManufacturingOrder;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $canViewManufacturing = (bool) ($user && $user->hasPermission('manufacturing.view'));
        $canViewSales = (bool) ($user && $user->hasPermission('sales.view'));
        $canViewPurchasing = (bool) ($user && $user->hasPermission('purchasing.view'));
        $canViewProjects = (bool) ($user && $user->hasPermission('projects.view'));

        return view('calendar.index', compact(
            'canViewManufacturing',
            'canViewSales',
            'canViewPurchasing',
            'canViewProjects'
        ));
    }

    /**
     * JSON Feed endpoint consumed by FullCalendar.js
     * Enforces granular RBAC permissions: users only see events for authorized domains.
     */
    public function events(Request $request): JsonResponse
    {
        $user = $request->user();
        $events = [];

        // 1. Manufacturing Orders (Requires manufacturing.view permission)
        if ($user && $user->hasPermission('manufacturing.view')) {
            $mos = ManufacturingOrder::with('product')
                ->whereNotNull('planned_end_date')
                ->get();

            foreach ($mos as $mo) {
                $events[] = [
                    'id' => "mo-{$mo->id}",
                    'title' => "MO: {$mo->mo_number} ({$mo->product->sku})",
                    'start' => $mo->planned_start_date ? $mo->planned_start_date->format('Y-m-d') : $mo->planned_end_date->format('Y-m-d'),
                    'end' => $mo->planned_end_date->copy()->addDay()->format('Y-m-d'),
                    'url' => route('manufacturing.orders.show', $mo->id),
                    'backgroundColor' => '#4f46e5', // Indigo
                    'borderColor' => '#4338ca',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'domain' => 'manufacturing',
                        'status' => $mo->status->label(),
                        'quantity' => "{$mo->planned_quantity} units",
                    ],
                ];
            }
        }

        // 2. Sales Orders (Requires sales.view permission)
        if ($user && $user->hasPermission('sales.view')) {
            $sos = SalesOrder::with('customer')
                ->whereNotNull('delivery_due_date')
                ->get();

            foreach ($sos as $so) {
                $events[] = [
                    'id' => "so-{$so->id}",
                    'title' => "Dispatch: {$so->so_number} - {$so->customer->name}",
                    'start' => $so->delivery_due_date->format('Y-m-d'),
                    'allDay' => true,
                    'url' => route('sales.orders.show', $so->id),
                    'backgroundColor' => '#059669', // Emerald
                    'borderColor' => '#047857',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'domain' => 'sales',
                        'status' => $so->status->label(),
                        'amount' => '$' . number_format((float)$so->total_amount, 2),
                    ],
                ];
            }
        }

        // 3. Purchase Orders (Requires purchasing.view permission)
        if ($user && $user->hasPermission('purchasing.view')) {
            $pos = PurchaseOrder::with('supplier')
                ->whereNotNull('expected_delivery_date')
                ->get();

            foreach ($pos as $po) {
                $events[] = [
                    'id' => "po-{$po->id}",
                    'title' => "PO Inbound: {$po->po_number} ({$po->supplier->name})",
                    'start' => $po->expected_delivery_date->format('Y-m-d'),
                    'allDay' => true,
                    'url' => route('purchasing.orders.show', $po->id),
                    'backgroundColor' => '#d97706', // Amber
                    'borderColor' => '#b45309',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'domain' => 'purchasing',
                        'status' => $po->status->label(),
                        'amount' => '$' . number_format((float)$po->total_amount, 2),
                    ],
                ];
            }
        }

        // 4. Project Milestones & Tasks (Requires projects.view permission)
        if ($user && $user->hasPermission('projects.view')) {
            $milestones = ProjectMilestone::with('project')->whereNotNull('due_date')->get();
            foreach ($milestones as $ms) {
                $events[] = [
                    'id' => "ms-{$ms->id}",
                    'title' => "Milestone: {$ms->title} [{$ms->project->project_number}]",
                    'start' => $ms->due_date->format('Y-m-d'),
                    'allDay' => true,
                    'url' => route('projects.show', $ms->project_id),
                    'backgroundColor' => '#0284c7', // Sky Blue
                    'borderColor' => '#0369a1',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'domain' => 'projects',
                        'status' => $ms->is_reached ? 'Reached' : 'Pending',
                    ],
                ];
            }
        }

        return response()->json($events);
    }
}