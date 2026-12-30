<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Request ERP Demo Access</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full antialiased font-sans text-xs">
    <main class="mx-auto flex min-h-screen max-w-xl items-center px-4 py-10">
        <section class="theme-card w-full rounded-2xl border p-6 shadow-xl sm:p-8">
            <div class="mb-6 flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">ERP</span>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-indigo-500">Demo access</p>
                    <h1 class="text-lg font-bold">Tell us about your visit</h1>
                </div>
            </div>
            <p class="mb-5 theme-muted">Register your details. We’ll email a one-time verification code before showing the sign-in page.</p>

            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-rose-300 bg-rose-50 p-3 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('demo.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="mb-1 block font-semibold">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="128" autocomplete="name" class="theme-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="phone" class="mb-1 block font-semibold">Phone</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" required maxlength="32" autocomplete="tel" class="theme-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="email" class="mb-1 block font-semibold">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="160" autocomplete="email" class="theme-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="purpose" class="mb-1 block font-semibold">Purpose / business description <span class="font-normal theme-muted">(optional)</span></label>
                    <textarea id="purpose" name="purpose" rows="4" maxlength="2000" class="theme-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-500/20">{{ old('purpose') }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white transition hover:bg-indigo-700">Continue to email verification</button>
            </form>
        </section>
    </main>
</body>
</html>
