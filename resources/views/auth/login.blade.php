<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" href="/favicon.svg">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sign In — LuckyForge ERP</title>

    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'classic';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex items-center justify-center p-4 antialiased font-sans text-xs">
    <div class="w-full max-w-4xl space-y-4">
        {{-- Theme Selector Header --}}
        <div class="flex items-center justify-between px-1">
            <span class="text-[11px] theme-muted font-mono">ERP SECURE GATEWAY</span>
            <div class="flex items-center gap-1.5 text-[11px] theme-card px-2 py-1 rounded border">
                <span class="theme-muted">Theme:</span>
                <select id="theme-select" class="bg-transparent border-none text-[11px] font-semibold focus:ring-0 cursor-pointer p-0">
                    <option value="classic" class="text-slate-900 bg-white">Classic</option>
                    <option value="glass" class="text-slate-900 bg-white">Glassmorphism</option>
                    <option value="dark" class="text-slate-900 bg-white">Midnight Dark</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Login Card Container --}}
            <div class="{{ $demoUsers->isEmpty() ? 'lg:col-span-6 lg:col-start-4' : 'lg:col-span-5' }} theme-card rounded-lg p-6 shadow-xl border">
                {{-- Brand Identity --}}
                <div class="flex items-center gap-3 mb-5">
                    <img src="/favicon.svg" alt="" width="40" height="40">
                    <div>
                        <h1 class="text-sm font-bold tracking-tight">LuckyForge ERP</h1>
                        <p class="text-[11px] theme-muted">Sign in with role-assigned credentials</p>
                    </div>
                </div>

                {{-- Flash Messages --}}
                @if (session('success'))
                    <div class="mb-4 p-2.5 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-[11px]">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 p-2.5 rounded bg-rose-500/10 border border-rose-500/30 text-rose-400 text-[11px]">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Login Form --}}
                <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-3">
                    @csrf

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Corporate Email Address</label>
                        <input type="email" id="login-email" name="email" value="{{ old('email') }}" required autofocus placeholder="user@erp.local" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Password</label>
                        <input type="password" id="login-password" name="password" required placeholder="••••••••" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                            <span class="text-[11px] theme-muted">Keep session active</span>
                        </label>
                    </div>

                    <button type="submit" id="login-submit-btn" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded text-xs shadow-xs mt-2 transition-colors cursor-pointer">
                        Sign In to Portal &rarr;
                    </button>
                </form>
            </div>

            @if($demoUsers->isNotEmpty())
            {{-- 1-Click Demo Profiles & Quick Access Section --}}
            <div class="lg:col-span-7 theme-card rounded-lg p-6 shadow-xl border space-y-3.5">
                <div class="flex items-center justify-between border-b border-inherit pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <h2 class="text-xs font-bold uppercase tracking-wider">Quick Sign-In by Role</h2>
                    </div>
                    <span class="text-[10px] theme-muted font-mono">1-Click Direct Access</span>
                </div>

                <p class="text-[11px] theme-muted leading-relaxed">
                    Click any staff profile below to automatically fill credentials and authenticate instantly into their RBAC permission scope:
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[380px] overflow-y-auto pr-1">
                    @forelse ($demoUsers as $du)
                        @php
                            $primaryRole = $du->roles->first();
                            $badgeClass = $primaryRole ? $primaryRole->badgeClasses() : 'bg-slate-500/10 text-slate-400 border-slate-500/20';
                            $roleName = $primaryRole ? $primaryRole->name : ($du->role instanceof \App\Enums\Role ? $du->role->label() : 'Standard User');
                        @endphp
                        <button type="button" 
                                onclick="quickLogin('{{ $du->email }}')" 
                                class="group text-left p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 hover:border-indigo-500/50 bg-slate-50 dark:bg-slate-900/40 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/20 transition-all duration-150 flex items-start gap-2.5 cursor-pointer shadow-2xs">
                            <div class="w-7 h-7 rounded-full bg-indigo-500/10 group-hover:bg-indigo-600 text-indigo-600 dark:text-indigo-400 group-hover:text-white font-bold flex items-center justify-center text-xs shrink-0 transition-colors">
                                {{ strtoupper(substr($du->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-semibold truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">{{ $du->name }}</span>
                                </div>
                                <span class="text-[10px] font-mono theme-muted truncate block">{{ $du->email }}</span>
                                <div class="mt-1">
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-mono uppercase font-bold border {{ $badgeClass }}">
                                        {{ $roleName }}
                                    </span>
                                </div>
                            </div>
                        </button>
                    @empty
                        <div class="col-span-2 text-center py-4 theme-muted italic text-[11px]">
                            No staff profiles found.
                        </div>
                    @endforelse
                </div>

                <div class="pt-2 border-t border-inherit flex items-center justify-between text-[10.5px] theme-muted font-mono">
                    <span>Default Password: <strong class="text-indigo-500 font-bold">password</strong></span>
                    <span>1-Click Sign In</span>
                </div>
            </div>
        @endif
        </div>

        {{-- Security Notice --}}
        <div class="text-center text-[10px] theme-muted">
            <span>Modular Monolith Core • Double-Entry Ledger Protection • Granular RBAC</span>
        </div>
    </div>

    <script>
        @if($demoUsers->isNotEmpty())
        function quickLogin(email, password = 'password') {
            const emailInput = document.getElementById('login-email');
            const passwordInput = document.getElementById('login-password');
            const form = document.getElementById('login-form');
            const btn = document.getElementById('login-submit-btn');

            if (emailInput && passwordInput && form) {
                emailInput.value = email;
                passwordInput.value = password;
                if (btn) {
                    btn.innerHTML = `
                        <svg class="animate-spin -ml-1 mr-2 h-3.5 w-3.5 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Signing In...
                    `;
                }
                form.submit();
            }
        }
        @endif
    </script>
</body>
</html>