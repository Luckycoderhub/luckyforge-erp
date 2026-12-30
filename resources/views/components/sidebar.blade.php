@php
    $rawNav = app(\App\Models\SidebarItem::class)->getStructuredNav(auth()->user());

    // Normalize: getStructuredNav() always returns array_values($sections)
    // where each $sec = ['label' => ..., 'items' => [...Eloquent models OR arrays...]]
    // Use data_get() for full array/object compatibility
    $navGroups = [];
    if (!empty($rawNav)) {
        foreach ($rawNav as $sec) {
            $secLabel = data_get($sec, 'label') ?? 'Navigation';
            $secItems = data_get($sec, 'items') ?? [];
            if (!empty($secItems)) {
                $navGroups[$secLabel] = $secItems;
            }
        }
    }

    $animKeyMap = [
        'cal'      => 'calendar',
        'calendar' => 'calendar',
        'kanban'   => 'activity',
        'crm'      => 'activity',
        'trendup'  => 'trending-up',
        'trend'    => 'trending-up',
        'truck'    => 'truck',
        'receipt'  => 'archive',
        'shield'   => 'shield',
        'users'    => 'users',
        'user'     => 'user',
        'cog'      => 'settings',
        'sliders'  => 'settings',
        'alert'    => 'alert-circle',
        'cube'     => 'package',
        'bag'      => 'package',
        'clip'     => 'edit',
    ];
@endphp

<div>
    {{-- MOBILE BACKDROP OVERLAY (< lg) --}}
    <div id="sidebar-backdrop"
         x-show="mobileOpen"
         x-cloak
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="window.dispatchEvent(new CustomEvent('close-mobile-sidebar'))"
         class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-sm lg:hidden">
    </div>

    {{-- SIDEBAR COMPONENT --}}
    <aside id="erp-sidebar"
           @mouseenter="sidebarHovered = true"
           @mouseleave="sidebarHovered = false"
           :class="{
               'translate-x-0': mobileOpen,
               'lg:w-64': sidebarExpanded,
               'lg:w-18': !sidebarExpanded,
               'z-50': mobileOpen
           }"
           x-cloak
           class="fixed inset-y-0 left-0 z-40 h-screen w-72 -translate-x-full border-r border-slate-200 bg-white transition-all duration-300 ease-in-out dark:border-slate-800 dark:bg-slate-900 select-none flex flex-col justify-between shadow-2xl lg:translate-x-0 lg:shadow-none">

        {{-- TOP SECTION: BRAND & CONTROLS --}}
        <div class="flex flex-col flex-1 min-h-0">
            <div class="relative h-16 flex items-center px-2 border-b border-slate-200/80 dark:border-slate-800/80 justify-between shrink-0 lg:px-3">
                {{-- Brand Identity --}}
                <div class="flex items-center gap-3 overflow-hidden">
                    <img src="/favicon.svg" width="32" height="32" alt="" class="shrink-0">
                    <div x-show="sidebarExpanded || mobileOpen" x-transition.opacity class="leading-tight truncate">
                        <div class="font-bold text-sm text-slate-900 dark:text-white tracking-tight truncate">LuckyForge ERP</div>
                        <div class="text-[9px] font-mono font-medium tracking-wider text-slate-400 uppercase">Enterprise Monolith</div>
                    </div>
                </div>

                {{-- Desktop pin toggle stays visible in both dock states. --}}
                <button type="button"
                        id="sidebar-pin-btn"
                        @click="window.dispatchEvent(new CustomEvent('toggle-sidebar-collapse'))"
                        :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'"
                        class="hidden lg:flex absolute right-2 top-1/2 h-6 w-6 -translate-y-1/2 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-1 text-slate-400 transition-colors hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-800 dark:hover:text-indigo-400 cursor-pointer">
                    <svg class="w-4 h-4 transition-transform duration-200" :class="!sidebarCollapsed ? 'text-indigo-600 rotate-45' : 'rotate-0'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="17" x2="12" y2="22"/>
                        <path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/>
                    </svg>
                    <span class="sr-only" aria-hidden="true">
                        <x-animated-icon name="sidebar" size="14" interaction="hover" />
                    </span>
                </button>

                {{-- Mobile Close Button (Visible ONLY on Mobile < lg) --}}
                <button type="button"
                        @click="window.dispatchEvent(new CustomEvent('close-mobile-sidebar'))"
                        aria-label="Close Navigation Drawer"
                        class="lg:hidden p-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            {{-- Scrollable Navigation Tree --}}
            <nav id="sidebar-nav-scroll" class="flex-1 overflow-y-auto px-2.5 py-3 space-y-4 scrollbar-none min-h-0">
                @foreach ($navGroups as $section => $items)
                    <div class="space-y-1">
                        <div x-show="sidebarExpanded || mobileOpen"
                             class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 px-2.5 mb-1 truncate">
                            {{ $section }}
                        </div>
                        <div x-show="!sidebarExpanded && !mobileOpen" class="w-6 h-px bg-slate-200 dark:bg-slate-800 mx-auto my-2"></div>

                        @foreach ($items as $rawItem)
                            @php
                                $urlPattern = data_get($rawItem, 'url_pattern');
                                $routeName  = data_get($rawItem, 'route_name') ?: data_get($rawItem, 'route');
                                $iconCode   = data_get($rawItem, 'icon');
                                $routeCheck = $urlPattern ?: ($routeName ?: '');
                                $isActive   = $routeCheck ? request()->routeIs($routeCheck) : false;
                                $itemTitle  = data_get($rawItem, 'title') ?: (data_get($rawItem, 'name') ?: data_get($rawItem, 'label', ''));
                                $targetUrl  = ($routeName && \Illuminate\Support\Facades\Route::has($routeName))
                                    ? route($routeName)
                                    : url($urlPattern ?? '#');
                                $animKey    = $animKeyMap[$iconCode] ?? null;
                                $svgIcon    = is_object($rawItem) && method_exists($rawItem, 'getIconSvg')
                                    ? $rawItem->getIconSvg()
                                    : \App\Models\SidebarItem::resolveIconSvg($iconCode, $routeName);
                            @endphp

                            <div class="relative group" data-active="{{ $isActive ? 'true' : 'false' }}">
                                <a href="{{ $targetUrl }}"
                                   @click="window.dispatchEvent(new CustomEvent('close-mobile-sidebar'))"
                                   :class="{
                                       'justify-center px-0': !sidebarExpanded && !mobileOpen,
                                       'justify-start px-2.5': sidebarExpanded || mobileOpen,
                                       'bg-indigo-600 text-white font-bold shadow-md shadow-indigo-500/20': {{ $isActive ? 'true' : 'false' }},
                                       'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white': !{{ $isActive ? 'true' : 'false' }}
                                   }"
                                   class="flex items-center h-10 rounded-xl text-xs font-semibold transition-all">

                                    <div class="flex items-center gap-3 min-w-0" :class="(!sidebarExpanded && !mobileOpen) ? 'justify-center w-full' : ''">
                                        <span class="w-6 h-6 flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-115 {{ $isActive ? 'text-white' : 'text-slate-400 dark:text-slate-500' }}">
                                            @if($animKey)
                                                <x-animated-icon
                                                    :name="$animKey"
                                                    :size="18"
                                                    interaction="hover"
                                                    trigger="closest:a"
                                                    class="{{ $isActive ? 'text-white' : '' }}"
                                                />
                                            @else
                                                {!! $svgIcon !!}
                                            @endif
                                        </span>
                                        <span x-show="sidebarExpanded || mobileOpen" x-transition.opacity class="truncate leading-none">
                                            {{ $itemTitle }}
                                        </span>
                                    </div>
                                </a>

                                {{-- Floating Hover Tooltip (Desktop Collapsed Only) --}}
                                <div x-show="!sidebarExpanded && !mobileOpen"
                                     x-cloak
                                     class="hidden lg:group-hover:flex absolute left-full top-1/2 -translate-y-1/2 ml-3 px-3 py-1.5 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-medium shadow-2xl z-50 whitespace-nowrap pointer-events-none items-center border border-slate-700">
                                    {{ $itemTitle }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </div>

        {{-- BOTTOM FOOTER DOCK --}}
        <div class="p-2.5 border-t border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-900/40 shrink-0">
            <div class="flex items-center" :class="(!sidebarExpanded && !mobileOpen) ? 'justify-center' : 'justify-between'">
                <div x-show="sidebarExpanded || mobileOpen" x-transition.opacity class="flex items-center gap-2.5 overflow-hidden">
                    <span class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}
                    </span>
                    <div class="truncate leading-tight">
                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-slate-400 capitalize truncate">{{ str_replace('_', ' ', (auth()->user()?->role instanceof \BackedEnum ? auth()->user()->role->value : (string)(auth()->user()?->role ?? 'Staff'))) }}</div>
                    </div>
                </div>

                @if(auth()->user()?->isAdmin() || auth()->user()?->can('sidebar.manage.global'))
                    <button type="button"
                            @click="window.dispatchEvent(new CustomEvent('open-sidebar-studio'))"
                            title="Open Navigation Studio"
                            class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-400 transition-colors shrink-0 shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                @endif
                @can('sidebar.customize.personal')
                    <button type="button"
                            @click="window.dispatchEvent(new CustomEvent('open-personal-sidebar'))"
                            title="Personalize My Sidebar"
                            aria-label="Personalize My Sidebar"
                            class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-400 transition-colors shrink-0 shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h10M4 18h16"/><circle cx="18" cy="12" r="2"/>
                        </svg>
                    </button>
                @endcan
            </div>
        </div>
    </aside>
</div>
