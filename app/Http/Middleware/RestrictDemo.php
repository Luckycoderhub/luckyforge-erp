<?php

namespace App\Http\Middleware;

use App\Services\DemoWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('preview_handle')) {
            return $next($request);
        }

        // Run before staff auth, route binding and controller dispatch.
        if ($request->routeIs('preview.exit', 'logout')) {
            return $next($request);
        }

        if (!app(DemoWorkspace::class)->account($request->session()->get('preview_handle'))) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response('Demo unavailable.', 403);
        }
        if ($request->routeIs('login', 'dashboard', 'preview.landing')) {
            return redirect()->route('preview.show');
        }
        if (!$request->routeIs('preview.show', 'preview.switch')) {
            return response('Demo access denied.', 403);
        }

        return $next($request)->header('Cache-Control', 'no-store, private');
    }
}
