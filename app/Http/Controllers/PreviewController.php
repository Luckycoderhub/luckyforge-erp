<?php

namespace App\Http\Controllers;

use App\Services\DemoCatalog;
use App\Services\DemoWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PreviewController extends Controller
{
    public function __construct(private DemoWorkspace $workspace) {}

    public function landing(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $profiles = $this->workspace->open() ? DemoCatalog::profiles() : [];

        return view('preview.landing', compact('profiles'));
    }

    public function enter(Request $request): RedirectResponse
    {
        $handle = $request->input('role');
        abort_unless(is_string($handle) && isset(DemoCatalog::profiles()[$handle]), 403);

        return $this->authenticate($request, $handle, DemoCatalog::PASSWORD);
    }

    public function switchRole(Request $request): RedirectResponse
    {
        abort_unless($request->session()->has('preview_handle'), 403);

        return $this->enter($request);
    }

    public function authenticate(Request $request, string $handle, string $password): RedirectResponse
    {
        abort_if($request->user(), 403);
        $account = $this->workspace->account($handle);
        if (!$account || !Hash::check($password, $account['password'])) {
            return redirect()->route('login')->withErrors(['email' => 'Demo unavailable or credentials incorrect.']);
        }

        // No web guard identity, remember cookie, prior OTP proof or intended staff URL.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('preview_handle', $handle);

        return redirect()->route('preview.show');
    }

    public function show(Request $request, ?string $module = null): View
    {
        $profiles = DemoCatalog::profiles();
        $handle = $request->session()->get('preview_handle');
        abort_unless(isset($profiles[$handle]), 403);
        $profile = $profiles[$handle];
        $module ??= array_key_first($profile['modules']);
        abort_unless(isset($profile['modules'][$module]), 403);

        $db = $this->workspace->open();
        abort_unless($db, 403);
        $query = $db->prepare('SELECT code, item, context, status, amount FROM demo_records WHERE module = ? ORDER BY code');
        $query->execute([$module]);
        $rows = $query->fetchAll();

        return view('preview.dashboard', compact('profiles', 'handle', 'profile', 'module', 'rows'));
    }

    public function exitDemo(Request $request): RedirectResponse
    {
        abort_unless($request->session()->has('preview_handle'), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
