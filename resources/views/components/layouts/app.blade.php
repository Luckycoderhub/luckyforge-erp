<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{!! str_replace('&amp;', '&', e(html_entity_decode($title ?? 'Workspace', ENT_QUOTES | ENT_HTML5, 'UTF-8'))) !!} · LuckyForge ERP</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <script>
        // Apply the saved visual theme before render to prevent layout shift.
        (function() {
            var savedTheme = localStorage.getItem('erp-theme') || localStorage.getItem('erp-style') || 'classic';
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.documentElement.setAttribute('data-style', savedTheme);
            if (savedTheme !== 'classic') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body x-data="erpAppShell"
      @toggle-sidebar-collapse.window="toggleSidebarCollapse()"
      @toggle-mobile-sidebar.window="toggleMobileSidebar()"
      @close-mobile-sidebar.window="closeMobileSidebar()"
      @keydown.escape.window="closeMobileSidebar()"
      class="h-full antialiased font-sans text-xs">
    <div class="min-h-full flex">
        {{-- Fixed Mini-Rail & Hover Expandable Sidebar --}}
        <x-sidebar />

        {{-- Main content offsets match the fixed desktop dock; mobile stays full width. --}}
        <div id="main-content-wrapper"
             :class="sidebarExpanded ? 'lg:pl-64' : 'lg:pl-18'"
             class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-in-out pl-0">
            {{-- Impersonation Alert Banner --}}
            @if (session()->has('impersonator_id'))
                <div class="bg-amber-500 text-slate-950 px-4 sm:px-6 py-2 text-xs font-semibold flex flex-wrap items-center justify-between gap-2 shadow-md border-b border-amber-600 z-30">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-950 text-amber-400 font-bold text-[10.5px]">
                            &#9889;
                        </span>
                        <span>
                            <strong>Impersonation Active:</strong> Currently signed in as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}). System permissions are scoped to this profile.
                        </span>
                    </div>
                    <form method="POST" action="{{ route('impersonate.leave') }}" class="inline">
                        @csrf
                        <button type="submit" class="bg-slate-950 hover:bg-slate-900 text-amber-400 hover:text-amber-300 px-3 py-1 rounded text-xs font-bold transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                            <span>Return to Super Admin &rarr;</span>
                        </button>
                    </form>
                </div>
            @endif

            <x-header :title="$title ?? 'Operations Hub'" :breadcrumbs="$breadcrumbs ?? []" />

            {{-- Flash Alert Notifications --}}
            @if (session('success'))
                <div class="mx-4 sm:mx-6 mt-3 p-3 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
                    <span class="font-medium">{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200 font-bold">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="mx-4 sm:mx-6 mt-3 p-3 rounded-md bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
                    <span class="font-medium">{{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-200 font-bold">&times;</button>
                </div>
            @endif

            <main class="flex-1 p-3 sm:p-4 lg:p-5 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>

            <footer class="py-2.5 px-6 border-t theme-card text-[11px] theme-muted flex justify-between items-center">
                <span>Enterprise Manufacturing &copy; {{ date('Y') }}</span>
                <span class="font-mono">LuckyForge ERP</span>
            </footer>
        </div>
    </div>

    {{-- =========================================================
         GLOBAL COMMAND PALETTE (Ctrl+K / Cmd+K)
         Full keyboard navigation: ↑↓ navigate, ↵ open, Esc close
         ========================================================= --}}
    @php
        $paletteNav = collect(app(\App\Models\SidebarItem::class)->getStructuredNav(auth()->user()))
            ->flatMap(fn($sec) => collect(data_get($sec, 'items', []))
                ->map(fn($item) => [
                    'label'   => data_get($item, 'label') ?: data_get($item, 'title', ''),
                    'section' => data_get($sec, 'label', ''),
                    'url'     => (($r = data_get($item, 'route') ?: data_get($item, 'route_name', '')) && \Illuminate\Support\Facades\Route::has($r))
                                    ? route($r) : '',
                ])
            )
            ->filter(fn($command) => !empty($command['label']) && !empty($command['url']))
            ->values();
    @endphp

    <script type="application/json" id="erp-nav-data">@json($paletteNav, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>

    <div id="erp-command-palette"
         role="dialog"
         aria-modal="true"
         aria-label="ERP Quick Navigation"
         x-data="erpCommandPalette"
         x-show="isOpen"
         x-cloak
         class="fixed inset-0 z-[200]"
         @open-command-palette.window="open()"
         @keydown.window.ctrl.k.prevent="open()"
         @keydown.window.meta.k.prevent="open()"
         @keydown.escape.window="if(isOpen) close()">

        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click.self="close()"></div>

        {{-- Palette Panel --}}
        <div class="relative mx-auto mt-[10vh] w-full max-w-xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
             @click.stop
             @keydown.arrow-down.prevent="selectNext()"
             @keydown.arrow-up.prevent="selectPrev()"
             @keydown.enter.prevent="navigateSelected()">

            {{-- Search Input --}}
            <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-200 dark:border-slate-700">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input x-ref="paletteInput"
                       type="text"
                       x-model="query"
                       @input="selectedIndex = 0"
                       placeholder="Search navigation, modules, actions..."
                       autocomplete="off"
                       class="flex-1 bg-transparent text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 outline-none">
                <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-500 border border-slate-200 dark:border-slate-700">Esc</kbd>
            </div>

            {{-- Results List --}}
            <div class="max-h-80 overflow-y-auto p-2">
                <template x-if="filteredItems.length === 0">
                    <div class="py-8 text-center text-xs text-slate-400">
                        No modules found for &ldquo;<span x-text="query"></span>&rdquo;
                    </div>
                </template>
                <template x-for="(item, idx) in filteredItems" :key="idx">
                    <a :href="item.url"
                       @click="close()"
                       :class="idx === selectedIndex
                           ? 'bg-indigo-600 text-white'
                           : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800'"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                        <span class="flex-1 truncate" x-text="item.title"></span>
                        <span x-show="item.section"
                              x-text="item.section"
                              :class="idx === selectedIndex ? 'text-indigo-200' : 'text-slate-400'"
                              class="text-[10px] font-mono shrink-0 hidden sm:block"></span>
                    </a>
                </template>
            </div>

            {{-- Keyboard Hint Footer --}}
            <div class="px-4 py-2 border-t border-slate-200 dark:border-slate-700 flex items-center gap-4 text-[10px] text-slate-400">
                <span><kbd class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono">↑↓</kbd> Navigate</span>
                <span><kbd class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono">↵</kbd> Open</span>
                <span><kbd class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono">Esc</kbd> Close</span>
            </div>
        </div>
    </div>

    {{-- Sidebar Customizer Quick Modal --}}
    @include('components.sidebar-customizer-modal')

    @stack('scripts')
</body>
</html>
