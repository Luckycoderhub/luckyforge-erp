<?php

namespace App\Http\Middleware;

use App\Models\CompanySetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoGateVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->routeIs('preview.*')
            || ($request->routeIs('logout') && $request->session()->has('preview_handle'))
            || ($request->routeIs('login') && app(\App\Services\DemoWorkspace::class)->open())
            || ($request->routeIs('login.submit') && is_string($request->input('email'))
                && str_ends_with(strtolower($request->input('email')), '@demo.example'))
            || $request->user()
            || in_array($request->route()?->getName(), [
                'demo.register',
                'demo.store',
                'demo.verify',
                'demo.verify.store',
                'demo.resend',
            ], true)
            || !CompanySetting::getSettings()->demo_gate_enabled
            || $this->hasRecentVerification($request)
        ) {
            return $next($request);
        }

        return redirect()->route('demo.register');
    }

    private function hasRecentVerification(Request $request): bool
    {
        $verifiedAt = $request->session()->get('demo_gate_verified_at');
        $leadId = $request->session()->get('demo_gate_lead_id');

        return $leadId !== null
            && is_numeric($verifiedAt)
            && now()->timestamp - (int) $verifiedAt < 12 * 60 * 60;
    }
}
