<?php

namespace App\Http\Controllers;

use App\Services\SystemGuideService;
use Illuminate\Contracts\View\View;

class SystemGuideController extends Controller
{
    public function index(SystemGuideService $guideService): View
    {
        return view('system.guide.index', [
            'modules' => $guideService->getGuideModulesForUser(request()->user()),
        ]);
    }
}
