<x-layouts.app title="ERP Operations Guide" :breadcrumbs="['Operations' => '#', 'System Guide' => '']">
    <div class="mx-auto max-w-7xl space-y-5">
        <section class="guide-bento-card relative overflow-hidden p-5 sm:p-7">
            <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-indigo-500/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-indigo-500/20 bg-indigo-500/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-500" aria-hidden="true"></span>
                        Interactive operations guide
                    </span>
                    <h1 class="mt-3 text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                        Understand each workflow at a glance
                    </h1>
                    <p class="theme-muted mt-2 max-w-2xl text-sm leading-relaxed">
                        Explore a connected process map, walk through the steps at your own pace, or see how each decision changes the outcome. Guides are tailored to your role and permissions.
                    </p>
                </div>
                <div class="grid grid-cols-3 gap-2 lg:min-w-[350px]" aria-label="Guide view types">
                    <div class="rounded-xl border border-slate-200/80 bg-white/70 p-2.5 dark:border-slate-700 dark:bg-slate-950/35">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">01</span>
                        <span class="mt-1 block text-[10px] font-semibold text-slate-700 dark:text-slate-200">Workflow</span>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-white/70 p-2.5 dark:border-slate-700 dark:bg-slate-950/35">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">02</span>
                        <span class="mt-1 block text-[10px] font-semibold text-slate-700 dark:text-slate-200">Walkthrough</span>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 bg-white/70 p-2.5 dark:border-slate-700 dark:bg-slate-950/35">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">03</span>
                        <span class="mt-1 block text-[10px] font-semibold text-slate-700 dark:text-slate-200">Decisions</span>
                    </div>
                </div>
            </div>
        </section>

        @if($modules === [])
            <section class="guide-bento-card p-6 text-center">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">No role-specific guides are available</h2>
                <p class="theme-muted mt-2 text-xs">Ask your system administrator to review your account permissions.</p>
            </section>
        @else
            <div class="flex items-center justify-between gap-3 px-1">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Your operational playbooks</h2>
                    <p class="theme-muted mt-1 text-[11px]">{{ count($modules) }} guide{{ count($modules) === 1 ? '' : 's' }} available to your account</p>
                </div>
                <span class="hidden rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-[10px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-900/70 dark:text-slate-300 sm:inline-flex">
                    Choose a view on any card
                </span>
            </div>
            <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-2">
                @foreach($modules as $module)
                    @include('system.guide.partials.guide-card', ['module' => $module])
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
