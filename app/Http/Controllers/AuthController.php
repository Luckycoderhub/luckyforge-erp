<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Display the compact multi-theme login screen.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $profiles = app(\App\Services\DemoWorkspace::class)->open() ? \App\Services\DemoCatalog::profiles() : [];

        return view('auth.login', compact('profiles'));
    }

    /**
     * Authenticate session credentials.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower($credentials['email']);
        if (str_ends_with($email, '@demo.example')) {
            return app(PreviewController::class)->authenticate($request, substr($email, 0, -strlen('@demo.example')), $credentials['password']);
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials + ['is_active' => true], $remember)) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Authenticated as '.Auth::user()->name);
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Invalid credentials provided. Verify your email and password.']);
    }

    /**
     * Invalidate session and log user out.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Session terminated. You have been logged out.');
    }
}
