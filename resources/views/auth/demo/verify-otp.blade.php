<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Demo Access</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full antialiased font-sans text-xs">
    <main class="mx-auto flex min-h-screen max-w-md items-center px-4 py-10">
        <section class="theme-card w-full rounded-2xl border p-6 shadow-xl sm:p-8">
            <div class="mb-6 text-center">
                <span class="mx-auto mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">ERP</span>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-indigo-500">Email verification</p>
                <h1 class="mt-1 text-lg font-bold">Enter your 6-digit code</h1>
                <p class="mt-2 theme-muted">We sent a code to <strong class="break-all">{{ $lead->email }}</strong>. It expires in 10 minutes.</p>
            </div>

            @if (session('success'))
                <p role="status" class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">{{ session('success') }}</p>
            @endif
            @if (session('warning'))
                <p role="alert" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">{{ session('warning') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-rose-300 bg-rose-50 p-3 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('demo.verify.store') }}" class="space-y-4">
                @csrf
                <label for="otp" class="sr-only">6-digit verification code</label>
                <input id="otp"
                       name="otp"
                       type="text"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       pattern="[0-9]{6}"
                       minlength="6"
                       maxlength="6"
                       required
                       autofocus
                       aria-describedby="otp-help"
                       class="theme-input w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-center font-mono text-2xl tracking-[0.5em] text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-indigo-400 dark:focus:ring-indigo-500/20"
                       placeholder="••••••"
                       oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)">
                <p id="otp-help" class="text-center theme-muted">Enter the code from your email.</p>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white transition hover:bg-indigo-700">Verify and continue</button>
            </form>
            <form method="POST" action="{{ route('demo.resend') }}" class="mt-3 text-center">
                @csrf
                <button type="submit" class="font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Send a new code</button>
            </form>
            <p class="mt-5 text-center"><a href="{{ route('demo.register') }}" class="theme-muted underline">Change registration details</a></p>
        </section>
    </main>
</body>
</html>
