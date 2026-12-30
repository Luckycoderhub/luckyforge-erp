@if (auth()->check() && auth()->user()->can('sidebar.customize.personal'))
    @php
        $personalItems = \App\Models\SidebarItem::getPersonalizableItems(auth()->user());
        $personalPreferences = auth()->user()->sidebarPreferences()->get()->keyBy('sidebar_item_id');
    @endphp
    <div x-data="{ isOpen: false }"
         @open-personal-sidebar.window="isOpen = true"
         x-show="isOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
         role="dialog"
         aria-modal="true"
         aria-label="Personal sidebar preferences"
         @click.self="isOpen = false"
         @keydown.escape.window="isOpen = false">
        <form method="POST" action="{{ route('sidebar.preferences.update') }}" class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            @csrf
            <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Personal Sidebar</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Hide navigation links or set their display order for your account.</p>
                </div>
                <button type="button" @click="isOpen = false" aria-label="Close personal sidebar preferences" class="rounded-lg border border-slate-200 px-2 py-1 text-slate-500 dark:border-slate-700">&times;</button>
            </header>
            <div class="erp-table-scroll flex-1 space-y-4 overflow-y-auto p-4">
                @foreach ($personalItems->groupBy(fn ($item) => $item->section_label ?: 'General Navigation') as $section => $items)
                    <section class="space-y-2">
                        <h3 class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">{{ $section }}</h3>
                        @foreach ($items as $item)
                            @php $preference = $personalPreferences->get($item->id); @endphp
                            <div class="grid grid-cols-[1fr_auto_auto] items-center gap-3 rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-800">
                                <span class="truncate text-xs font-medium text-slate-800 dark:text-slate-200">{{ $item->label }}</span>
                                <label class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                    <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                                    <input type="hidden" name="items[{{ $item->id }}][is_hidden]" value="0">
                                    <input type="checkbox" name="items[{{ $item->id }}][is_hidden]" value="1" @checked($preference?->is_hidden) class="rounded border-slate-300 text-indigo-600">
                                    Hidden
                                </label>
                                <label class="flex items-center gap-1.5 text-[11px] text-slate-500">Order
                                    <input type="number" min="0" name="items[{{ $item->id }}][custom_sort_order]" value="{{ $preference?->custom_sort_order ?? $item->sort_order }}" class="theme-input w-20 rounded px-2 py-1 text-xs">
                                </label>
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>
            <footer class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-800">
                <button type="button" @click="isOpen = false" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold dark:border-slate-700">Cancel</button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save My Preferences</button>
            </footer>
        </form>
    </div>
@endif

@if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->can('sidebar.manage.global')))
    @php
        $studioItems = \App\Models\SidebarItem::orderBy('section_label')->orderBy('sort_order')->get();
        $groupedStudio = $studioItems->groupBy(fn ($item) => $item->section_label ?: 'General Navigation');
    @endphp

    <div x-data="erpSidebarCustomizerModal"
         @open-sidebar-studio.window="isOpen = true"
         @open-modal.window="if ($event.detail === 'sidebar-customizer') isOpen = true"
         x-show="isOpen"
         x-cloak
         data-reorder-sections-url="{{ route('admin.sidebar.reorder-sections') }}"
         data-reorder-url="{{ route('admin.sidebar.reorder') }}"
         data-toggle-url="{{ url('/admin/sidebar') }}"
         class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/70 p-3 backdrop-blur-sm sm:p-6 md:p-10"
         role="dialog"
         aria-modal="true"
         aria-label="Navigation Studio"
         @click.self="close()"
         @keydown.escape.window="close()">
        <div @click.stop
             class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex shrink-0 items-center justify-between border-b border-slate-200 bg-slate-50/70 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-900/70">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-600 dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16M18 10l2 2-2 2" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-900 dark:text-white sm:text-sm">
                            <span>Navigation Studio &amp; Quick Customizer</span>
                            <span x-show="isSaving" class="animate-pulse rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-normal text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">Saving order...</span>
                            <span x-show="saveSuccess" x-cloak class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-normal text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Saved</span>
                        </h2>
                        <p class="text-[11px] text-slate-500">Drag handles to reorder items with instant AJAX persistence.</p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <form method="POST" action="{{ route('admin.sidebar.reset') }}">
                        @csrf
                        <button type="submit"
                                class="cursor-pointer rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition-all hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/30">
                            Reset
                        </button>
                    </form>
                    <button type="button"
                            @click="close()"
                            aria-label="Close Navigation Studio"
                            class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-xs text-slate-400 hover:text-slate-600 dark:border-slate-700 dark:hover:text-white">
                        &times;
                    </button>
                </div>
            </div>

            <div id="customizer-sections-container" class="erp-table-scroll flex-1 space-y-4 overflow-y-auto bg-slate-50/30 p-4 dark:bg-slate-950/20 sm:p-5">
                @foreach ($groupedStudio as $section => $items)
                    <section class="customizer-section-card space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                             data-section-name="{{ $section }}">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="section-drag-handle cursor-grab select-none px-1 font-mono text-xs text-slate-400 hover:text-indigo-500"
                                      title="Drag to reorder section">::</span>
                                <h3 class="truncate text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">{{ $section }}</h3>
                            </div>
                            <span class="shrink-0 text-[10px] font-mono text-slate-400">{{ $items->count() }} items</span>
                        </div>

                        <div class="sortable-customizer-list space-y-1.5" data-section="{{ $section }}">
                            @foreach ($items as $item)
                                <div class="customizer-item-card flex items-center justify-between rounded-lg border border-slate-200/80 bg-slate-50/60 p-2 transition-all hover:border-indigo-400/80 dark:border-slate-800 dark:bg-slate-800/50"
                                     data-id="{{ $item->id }}">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="drag-handle cursor-grab select-none px-1 font-mono text-xs text-slate-400 hover:text-indigo-500"
                                              title="Drag to reorder item">::</span>
                                        <span class="flex h-4 w-4 shrink-0 items-center justify-center text-slate-500 dark:text-slate-400">
                                            {!! $item->getIconSvg() !!}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="truncate text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $item->title ?? $item->name ?? $item->label }}</div>
                                            <div class="truncate text-[10px] font-mono text-slate-400">{{ $item->route ?? $item->route_name }}</div>
                                        </div>
                                    </div>

                                    <button type="button"
                                            id="toggle-btn-{{ $item->id }}"
                                            @click="toggleActive({{ $item->id }})"
                                            class="shrink-0 cursor-pointer rounded-md border px-2 py-0.5 text-[10px] font-semibold transition-all {{ $item->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-600 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-400' : 'border-slate-200 bg-slate-100 text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500' }}">
                                        {{ $item->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-900/50">
                <span class="text-[11px] text-slate-400">Sort order is saved automatically to the database on drag-release.</span>
                <button type="button"
                        @click="close()"
                        class="cursor-pointer rounded-xl bg-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Done
                </button>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/sortablejs/sortable.min.js') }}"
            onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js';"></script>
@endif
