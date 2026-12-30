@props([
    'title' => 'Dashboard',
    'breadcrumbs' => [],
])

<header class="h-13 theme-header border-b sticky top-0 z-30 flex items-center justify-between px-3 sm:px-6 lg:px-8 transition-colors">
        {{-- Mobile Drawer Hamburger (Visible on screens < lg) --}}
        <button type="button"
                id="sidebar-toggle-btn"
                @click="window.dispatchEvent(new CustomEvent('toggle-mobile-sidebar'))"
                aria-label="Toggle Navigation Drawer"
                class="lg:hidden p-2 -ml-1 mr-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-300 transition-colors shrink-0 shadow-sm cursor-pointer flex items-center justify-center">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
            <span class="sr-only" aria-hidden="true">
                <x-animated-icon name="menu" size="18" interaction="click-toggle" />
            </span>
        </button>

        <div class="min-w-0 flex-1">
            <nav class="hidden sm:flex items-center space-x-1.5 text-[11px] theme-muted truncate">
                <a href="{{ route('dashboard') }}" class="hover:underline">ERP</a>
                @foreach ($breadcrumbs as $label => $url)
                    <span>/</span>
                    @if ($url)
                        <a href="{{ $url }}" class="hover:underline">{!! html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') !!}</a>
                    @else
                        <span class="font-medium text-indigo-400">{!! html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') !!}</span>
                    @endif
                @endforeach
            </nav>
            <h1 class="text-xs sm:text-sm font-semibold tracking-tight leading-tight truncate" title="{!! strip_tags(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8')) !!}">{!! html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') !!}</h1>
        </div>

    <div class="flex items-center gap-2 sm:gap-3 shrink-0">

        @if(auth()->user()?->isAdmin() || auth()->user()?->can('admin.roles.manage'))
            <a href="{{ route('admin.sidebar.index') }}"
               title="Open Navigation Studio"
               class="hidden sm:flex items-center justify-center w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors shadow-xs">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </a>
        @endif

        {{-- Dynamic Visual Design Style Picker --}}
        <div class="relative ">
            <button type="button"
                    id="style-picker-trigger"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    aria-controls="style-picker-modal"
                    title="Switch dynamic visual design style"
                    class="flex items-center gap-2 text-[11px] theme-card px-2.5 py-1 rounded border hover:border-indigo-500/50 transition-all cursor-pointer">
                <x-animated-icon name="settings" size="15" interaction="hover" class="text-indigo-400" />
                <span class="theme-muted hidden sm:inline">Style:</span>
                <span id="style-current-name" class="font-semibold text-indigo-400 capitalize">Classic</span>
                <svg class="w-3 h-3 theme-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            {{-- Hidden compatibility select for legacy scripts and test harnesses --}}
            <select id="theme-select" class="hidden" aria-hidden="true" tabindex="-1">
                <option value="classic">Classic</option>
                <option value="glass">Glassmorphism</option>
                <option value="clay">Claymorphism</option>
                <option value="bento">Bento Grid</option>
                <option value="swiss">Swiss Editorial</option>
            </select>

            {{-- Backdrop for clicking outside --}}
            <div id="style-picker-backdrop" class="fixed inset-0 bg-slate-950/40 backdrop-blur-xs z-40 hidden"></div>

            {{-- Accessible Style Picker Modal Dialog --}}
            <div id="style-picker-modal"
                 class="style-picker-panel p-4 hidden"
                 role="dialog"
                 aria-modal="true"
                 aria-label="Dynamic Visual Design Engine Style Picker">
                <div class="flex items-center justify-between pb-3 border-b border-inherit">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-indigo-500/15 text-indigo-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold text-slate-100">Visual Design Engine</h3>
                            <p class="text-[10px] theme-muted">Select an aesthetic style</p>
                        </div>
                    </div>
                    <button type="button"
                            id="style-picker-close-btn"
                            class="p-1 rounded text-slate-400 hover:text-slate-100 hover:bg-slate-800 transition-colors cursor-pointer"
                            aria-label="Close style picker">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Interactive Radiogroup with Live Miniature Previews --}}
                <div class="space-y-2 mt-3" role="radiogroup" aria-label="Design Aesthetics">
                    {{-- 1. Classic Corporate --}}
                    <div class="style-picker-option"
                         role="radio"
                         tabindex="0"
                         data-style-target="classic"
                         aria-checked="false">
                        <div data-style="classic" class="mini-style-preview" style="background: #ffffff; border: 1px solid #e2e8f0;">
                            <div style="height: 4px; width: 60%; background: #94a3b8; border-radius: 2px;"></div>
                            <div style="display: flex; gap: 3px; align-items: center;">
                                <div style="height: 12px; flex: 1; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 2px;"></div>
                                <div style="height: 12px; width: 14px; background: #2563eb; border-radius: 2px;"></div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-100">Classic Corporate</span>
                                <span class="style-check-indicator hidden text-blue-500">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                </span>
                            </div>
                            <p class="text-[10.5px] theme-muted truncate">Clean light mode, 1px hairlines & high-density telemetry</p>
                        </div>
                    </div>

                    {{-- 2. Glassmorphism --}}
                    <div class="style-picker-option"
                         role="radio"
                         tabindex="0"
                         data-style-target="glass"
                         aria-checked="false">
                        <div data-style="glass" class="mini-style-preview" style="background: rgba(13,27,42,0.7); border: 1px solid rgba(56,189,248,0.3);">
                            <div style="height: 4px; width: 60%; background: rgba(56,189,248,0.5); border-radius: 3px;"></div>
                            <div style="display: flex; gap: 3px; align-items: center;">
                                <div style="height: 12px; flex: 1; background: rgba(9,19,29,0.7); border: 1px solid rgba(56,189,248,0.3); border-radius: 3px;"></div>
                                <div style="height: 12px; width: 14px; background: #06b6d4; border-radius: 3px; box-shadow: 0 0 6px #06b6d4;"></div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-100">Glassmorphism</span>
                                <span class="style-check-indicator hidden text-cyan-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                </span>
                            </div>
                            <p class="text-[10.5px] theme-muted truncate">Frosted cosmic glass, 16px blur & luminous cyan edge</p>
                        </div>
                    </div>

                    {{-- 3. Claymorphism --}}
                    <div class="style-picker-option"
                         role="radio"
                         tabindex="0"
                         data-style-target="clay"
                         aria-checked="false">
                        <div data-style="clay" class="mini-style-preview" style="background: #221b26; box-shadow: 2px 2px 5px #0c090e, -2px -2px 5px #352a3b; border-radius: 8px;">
                            <div style="height: 4px; width: 60%; background: #a89fae; border-radius: 4px;"></div>
                            <div style="display: flex; gap: 3px; align-items: center;">
                                <div style="height: 12px; flex: 1; background: #1a141e; box-shadow: inset 1px 1px 2px #0d0a10; border-radius: 4px;"></div>
                                <div style="height: 12px; width: 14px; background: #f97316; border-radius: 4px; box-shadow: 1px 1px 3px #0c090e;"></div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-100">Claymorphism</span>
                                <span class="style-check-indicator hidden text-orange-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                </span>
                            </div>
                            <p class="text-[10.5px] theme-muted truncate">Warm cocoa clay, soft 3D tactile depth & terracotta orange</p>
                        </div>
                    </div>

                    {{-- 4. Bento Grid UI --}}
                    <div class="style-picker-option"
                         role="radio"
                         tabindex="0"
                         data-style-target="bento"
                         aria-checked="false">
                        <div data-style="bento" class="mini-style-preview" style="background: #091c15; border: 1px solid rgba(16,185,129,0.35);">
                            <div style="display: flex; gap: 3px; height: 100%;">
                                <div style="flex: 2; background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); border-radius: 4px;"></div>
                                <div style="flex: 1; display: flex; flex-direction: column; gap: 2px;">
                                    <div style="flex: 1; background: rgba(255,255,255,0.08); border-radius: 3px;"></div>
                                    <div style="flex: 1; background: #10b981; border-radius: 3px; box-shadow: 0 0 6px rgba(16,185,129,0.5);"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-100">Bento Grid UI</span>
                                <span class="style-check-indicator hidden text-emerald-400">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                </span>
                            </div>
                            <p class="text-[10.5px] theme-muted truncate">Obsidian tech grid, cyber hairlines & electric mint</p>
                        </div>
                    </div>

                    {{-- 5. Swiss / Editorial UI --}}
                    <div class="style-picker-option"
                         role="radio"
                         tabindex="0"
                         data-style-target="swiss"
                         aria-checked="false">
                        <div data-style="swiss" class="mini-style-preview" style="background: #000000; border: 1px solid #404040; border-radius: 0;">
                            <div style="height: 3px; width: 70%; background: #ffffff;"></div>
                            <div style="display: flex; gap: 2px; align-items: center;">
                                <div style="height: 12px; flex: 1; background: #0a0a0a; border: 1px solid #404040;"></div>
                                <div style="height: 12px; width: 14px; background: #dc2626;"></div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-100 font-mono tracking-wider">SWISS / EDITORIAL</span>
                                <span class="style-check-indicator hidden text-red-500">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                </span>
                            </div>
                            <p class="text-[10.5px] theme-muted truncate font-mono">Zero radius, hairlines, tabular numerals & Swiss red</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function() {
                const VALID_STYLES = ['classic', 'glass', 'clay', 'bento', 'swiss'];
                const triggerBtn = document.getElementById('style-picker-trigger');
                const modal = document.getElementById('style-picker-modal');
                const backdrop = document.getElementById('style-picker-backdrop');
                const closeBtn = document.getElementById('style-picker-close-btn');
                const currentNameEl = document.getElementById('style-current-name');
                const options = document.querySelectorAll('.style-picker-option');
                const compatSelect = document.getElementById('theme-select');

                function openModal() {
                    modal.classList.remove('hidden');
                    backdrop.classList.remove('hidden');
                    triggerBtn.setAttribute('aria-expanded', 'true');
                    const activeOption = document.querySelector('.style-picker-option[aria-checked="true"]');
                    if (activeOption) activeOption.focus();
                }

                function closeModal() {
                    modal.classList.add('hidden');
                    backdrop.classList.add('hidden');
                    triggerBtn.setAttribute('aria-expanded', 'false');
                    triggerBtn.focus();
                }

                function updatePickerUI(style) {
                    if (currentNameEl) {
                        currentNameEl.textContent = style === 'swiss' ? 'Swiss' : (style === 'bento' ? 'Bento' : (style === 'classic' ? 'Classic' : (style === 'glass' ? 'Glass' : 'Clay')));
                    }
                    if (compatSelect) {
                        compatSelect.value = style;
                    }
                    options.forEach(opt => {
                        const target = opt.getAttribute('data-style-target');
                        const isSelected = target === style;
                        opt.setAttribute('aria-checked', isSelected ? 'true' : 'false');
                        const check = opt.querySelector('.style-check-indicator');
                        if (check) {
                            if (isSelected) check.classList.remove('hidden');
                            else check.classList.add('hidden');
                        }
                    });
                }

                function applyStyle(newStyle, persist = true) {
                    if (!VALID_STYLES.includes(newStyle)) newStyle = 'classic';

                    const executeSwitch = () => {
                        document.documentElement.setAttribute('data-style', newStyle);
                        document.documentElement.setAttribute('data-theme', newStyle);
                        if (newStyle === 'classic') {
                            document.documentElement.classList.remove('dark');
                        } else {
                            document.documentElement.classList.add('dark');
                        }
                        updatePickerUI(newStyle);
                    };

                    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (!prefersReducedMotion && document.startViewTransition) {
                        document.startViewTransition(() => {
                            executeSwitch();
                        });
                    } else {
                        executeSwitch();
                    }

                    if (persist) {
                        localStorage.setItem('erp-style', newStyle);
                        localStorage.setItem('erp-theme', newStyle);

                        // Persist to server session if authenticated
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (csrfToken) {
                            fetch("{{ route('profile.style') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ style: newStyle })
                            }).catch(() => {});
                        }
                    }
                }

                // Initial UI state setup
                const activeStyle = document.documentElement.getAttribute('data-style') || 'classic';
                updatePickerUI(activeStyle);

                // Event Listeners
                triggerBtn?.addEventListener('click', () => {
                    const isOpen = !modal.classList.contains('hidden');
                    if (isOpen) closeModal(); else openModal();
                });

                closeBtn?.addEventListener('click', closeModal);
                backdrop?.addEventListener('click', closeModal);

                options.forEach((opt, idx) => {
                    opt.addEventListener('click', () => {
                        const targetStyle = opt.getAttribute('data-style-target');
                        applyStyle(targetStyle);
                        closeModal();
                    });

                    opt.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            const targetStyle = opt.getAttribute('data-style-target');
                            applyStyle(targetStyle);
                            closeModal();
                        } else if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                            e.preventDefault();
                            const next = options[(idx + 1) % options.length];
                            next.focus();
                        } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                            e.preventDefault();
                            const prev = options[(idx - 1 + options.length) % options.length];
                            prev.focus();
                        } else if (e.key === 'Escape') {
                            e.preventDefault();
                            closeModal();
                        }
                    });
                });

                // Global escape key listener
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });

                // Cross-tab synchronization
                window.addEventListener('storage', (e) => {
                    if (e.key === 'erp-style' && e.newValue) {
                        applyStyle(e.newValue, false);
                    }
                });

                // Compatibility select listener
                compatSelect?.addEventListener('change', (e) => {
                    applyStyle(e.target.value);
                });
            })();
        </script>

        {{-- Authenticated User Profile & Logout --}}
        @if (auth()->check())
            <div class="flex items-center gap-1.5 sm:gap-2 pl-2 border-l border-inherit shrink-0">
                @if (session()->has('impersonator_id'))
                    <form method="POST" action="{{ route('impersonate.leave') }}" class="inline">
                        @csrf
                        <button type="submit" title="Return to Super Admin session" class="px-2 py-1 rounded bg-amber-500/15 hover:bg-amber-500/25 text-amber-500 dark:text-amber-400 border border-amber-500/30 text-[10.5px] font-bold flex items-center gap-1 transition-colors cursor-pointer">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                            <span class="hidden sm:inline">Exit</span>
                        </button>
                    </form>
                @endif
                <a href="{{ route('profile.edit') }}" title="My Profile & Security" class="hidden md:flex flex-col text-right hover:opacity-80 transition-opacity">
                    <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</span>
                    <span class="text-[10px] theme-muted font-mono uppercase">
                        {{ auth()->user()->role instanceof \App\Enums\Role ? auth()->user()->role->label() : (auth()->user()->roles->first()?->name ?? 'Staff') }}
                    </span>
                </a>
                <a href="{{ route('profile.edit') }}" title="My Profile & Security" class="w-8 h-8 rounded-lg theme-card border hover:border-indigo-500 transition-colors cursor-pointer flex items-center justify-center shrink-0">
                    @if (auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-6 h-6 rounded-full object-cover">
                    @else
                        <x-animated-icon name="user" size="16" interaction="hover-replay" class="text-slate-400" />
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline-flex shrink-0">
                    @csrf
                    <button type="submit" title="Sign Out" aria-label="Sign Out" class="w-8 h-8 rounded-lg theme-card border hover:bg-rose-500 hover:text-white transition-colors cursor-pointer flex items-center justify-center shrink-0">
                        <x-animated-icon name="log-out" size="16" interaction="click-replay" class="text-slate-400 group-hover:text-white" />
                    </button>
                </form>
            </div>
        @endif
    </div>
</header>
