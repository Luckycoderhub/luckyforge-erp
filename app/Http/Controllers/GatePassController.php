<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryNoteStatus;
use App\Models\DeliveryNote;
use Illuminate\Http\Request;

class GatePassController extends Controller
{
    /**
     * Dedicated Security Guard Desk overview screen.
     */
    public function index(Request $request)
    {
        $query = DeliveryNote::with(['salesOrder.customer', 'gateGuard'])
            ->where('status', '!=', DeliveryNoteStatus::DRAFT);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_number', 'like', "%{$search}%")
                  ->orWhere('delivery_number', 'like', "%{$search}%")
                  ->orWhere('eway_bill_no', 'like', "%{$search}%")
                  ->orWhere('driver_name', 'like', "%{$search}%")
                  ->orWhereHas('salesOrder.customer', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $pending = (clone $query)->whereNull('gate_exited_at')
            ->latest('id')
            ->paginate(15, ['*'], 'pending_page');

        $cleared = (clone $query)->whereNotNull('gate_exited_at')
            ->latest('gate_exited_at')
            ->paginate(15, ['*'], 'cleared_page');

        return view('logistics.gate_pass.index', compact('pending', 'cleared', 'search'));
    }

    /**
     * Clear and authorize factory exit directly from the Security Desk.
     */
    public function verify(Request $request, int $id)
    {
        return app(SalesController::class)->verifyGatePass($request, $id);
    }
}
