<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        // Administrators hold universal access across all modules
        if ($request->user()->hasRole('admin')) {
            return $next($request);
        }

        if (! $request->user()->hasRole(...$roles)) {
            $roleLabel = $request->user()->roles->first()?->name
                ?? ($request->user()->role instanceof Role ? $request->user()->role->label() : ($request->user()->role ?: 'None'));

            abort(403, "Access Denied: Your assigned role [{$roleLabel}] is not authorized to access this module.");
        }

        return $next($request);
    }
}
