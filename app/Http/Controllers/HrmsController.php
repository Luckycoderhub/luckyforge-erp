<?php

namespace App\Http\Controllers;

use App\Services\HrmsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HrmsController extends Controller
{
    public function __construct(
        protected HrmsService $hrmsService
    ) {}

    /**
     * Executive HR Command Center & Workforce Overview.
     */
    public function dashboard(Request $request): View
    {
        abort_unless(
            auth()->user()->can('hrms.view') || auth()->user()->isAdmin(),
            403,
            'Unauthorized to access HR Command Center.'
        );

        $date = $request->filled('date') ? Carbon::parse($request->date) : now();
        $metrics = $this->hrmsService->getExecutiveDashboardMetrics($date);

        return view('hrms.dashboard', compact('metrics', 'date'));
    }
}
