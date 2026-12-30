<x-layouts.app title="Dynamic Sidebar Studio" :breadcrumbs="['Administration' => route('admin.roles.index'), 'Sidebar Studio' => '']">
    <div x-data="sidebarSortableStudio()" class="space-y-6">
        {{-- Top Actions Bar with Reset & Modal Trigger --}}
        <div class="flex items-center justify-between pb-2">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">Dynamic Navigation &amp; Sidebar Studio</h1>
                <p class="text-xs text-slate-500 mt-1">Drag and drop rows to reorder navigation items across the ERP system.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.sidebar.icons.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-700 hover:border-indigo-400">Shared SVG Icons</a>
                <button type="button" @click="saveOrder()" :disabled="!hasUnsavedChanges"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-md cursor-pointer"
                    <span x-text="hasUnsavedChanges ? 'Save New Order' : 'Order Saved'"></span>
                    <span x-text="hasUnsavedChanges ? 'Save New Order' : 'Order Saved'"></span>
                </button>
                <button type="button" @click="openCreateModal()" class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 transition-all cursor-pointer">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover" class="text-indigo-600 dark:text-indigo-400" />
                    <span>Add Item</span>
                </button>
                <form action="{{ route('admin.sidebar.reset') }}" method="POST" onsubmit="return confirm('Restore standard factory navigation layout?');">
                    @csrf
                    <button type="submit" class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border border-rose-300 dark:border-rose-900/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-all cursor-pointer">
                        <x-animated-icon name="refresh" size="14" interaction="hover" class="text-rose-600 dark:text-rose-400" />
                        <span>Reset to Factory Defaults</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Flash notifications --}}
        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs">
                {{ session('success') }}
            </div>
        @endif

        {{-- Sortable Container --}}
        <div class="theme-card border rounded-2xl p-4 shadow-sm">
            <div class="space-y-4" id="sections-container">
                @foreach($groupedItems as $section => $items)
                    <div class="section-card border border-slate-200 dark:border-slate-800 rounded-xl p-3.5 bg-slate-50/50 dark:bg-slate-900/40 transition-all"
                         data-section="{{ $section }}"
                         draggable="true"
                         @dragstart.self="onSectionDragStart($event, '{{ addslashes($section) }}')"
                         @dragover.prevent="onSectionDragOver($event)"
                         @drop="onSectionDrop($event, '{{ addslashes($section) }}')">
                        <div class="section-drag-handle text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 pb-2 mb-2.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between cursor-grab active:cursor-grabbing select-none"
                             title="Drag entire section to reorder">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400 hover:text-indigo-500 font-mono text-xs px-1 cursor-grab">:: Section:</span>
                                <span>{{ $section ?: 'General Navigation' }}</span>
                            </div>
                            <span class="text-[10px] font-mono text-slate-400 font-normal">{{ count($items) }} items</span>
                        </div>
                        <div class="space-y-1.5 sortable-group" data-section="{{ $section }}">
                            @foreach($items as $item)
                                <div draggable="true"
                                     @dragstart.stop="onDragStart($event, {{ $item->id }})"
                                     @dragover.prevent.stop="onDragOver($event)"
                                     @drop.stop="onDrop($event, {{ $item->id }})"
                                     data-id="{{ $item->id }}"
                                     class="flex items-center justify-between p-2.5 rounded-lg border border-slate-200/80 dark:border-slate-700/60 bg-white dark:bg-slate-800 hover:border-indigo-400 cursor-grab active:cursor-grabbing transition-all select-none">
                                    <div class="flex items-center gap-3">
                                        <span class="text-slate-400 text-sm cursor-grab">::</span>
                                        <span class="text-base">{!! $item->getIconSvg() !!}</span>
                                        <div>
                                            <div class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $item->title ?? $item->name ?? $item->label }}</div>
                                            <div class="text-[10px] font-mono text-slate-400">{{ $item->route ?? $item->route_name }}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($item->badge)
                                            <span class="text-[10px] px-2 py-0.5 rounded font-mono font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">
                                                {{ $item->badge }}
                                            </span>
                                        @endif
                                        <span class="text-[10px] font-mono px-2 py-0.5 rounded {{ $item->is_active ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $item->is_active ? 'Active' : 'Hidden' }}
                                        </span>
                                        <button type="button" @click="openEditModal({{ json_encode($item) }})"
                                                class="flex items-center gap-1 px-2.5 py-1 text-xs rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 cursor-pointer">
                                            <x-animated-icon name="edit" size="13" interaction="hover" />
                                            <span>Edit</span>
                                        </button>
                                        <form action="{{ route('admin.sidebar.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Delete item?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg border border-rose-200 dark:border-rose-900/40 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 cursor-pointer" title="Delete">
                                                <x-animated-icon name="trash" size="13" interaction="hover" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Interactive Item Editor Modal --}}
        <div x-show="editModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="editModalOpen = false"
             @keydown.escape.window="editModalOpen = false">
            <div @click.stop class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Navigation Item</h3>
                <form :action="'{{ url('/admin/sidebar/items') }}/' + editingItem.id" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Title / Label</label>
                        <input type="text" name="title" x-model="editingItem.title" required class="w-full text-xs p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Icon</label>
                            <select name="icon" x-model="editingItem.icon" class="w-full text-xs p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                                @foreach ($iconList as $iconSlug => $iconLabel)
                                    <option value="{{ $iconSlug }}">{{ $iconLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Badge Text</label>
                            <input type="text" name="badge" x-model="editingItem.badge" class="w-full text-xs p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Route Name</label>
                        <input type="text" name="route" x-model="editingItem.route" class="w-full text-xs p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Required Permission (Optional)</label>
                        <input type="text" name="required_permission" x-model="editingItem.required_permission" class="w-full text-xs p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-slate-900 dark:text-white focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" name="is_active" id="is_active_toggle" value="1" :checked="editingItem.is_active" class="rounded text-indigo-600">
                        <label for="is_active_toggle" class="text-xs text-slate-700 dark:text-slate-300 font-medium">Visible in Sidebar Navigation</label>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold rounded-xl bg-indigo-600 text-white hover:bg-indigo-500 cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function sidebarSortableStudio() {
        return {
            draggedId: null,
            draggedSection: null,
            hasUnsavedChanges: false,
            editModalOpen: false,
            editingItem: {},

            onSectionDragStart(e, section) {
                this.draggedSection = section;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', 'section:' + section);
            },
            onSectionDragOver(e) {
                e.preventDefault();
            },
            onSectionDrop(e, targetSection) {
                e.preventDefault();
                if (!this.draggedSection || this.draggedSection === targetSection) return;

                const draggedEl = document.querySelector(`.section-card[data-section="${CSS.escape(this.draggedSection)}"]`);
                const targetEl = document.querySelector(`.section-card[data-section="${CSS.escape(targetSection)}"]`);

                if (draggedEl && targetEl && draggedEl.parentElement === targetEl.parentElement) {
                    targetEl.parentElement.insertBefore(draggedEl, targetEl);
                    this.hasUnsavedChanges = true;
                }
                this.draggedSection = null;
            },

            onDragStart(e, id) {
                this.draggedId = id;
                e.dataTransfer.effectAllowed = 'move';
            },
            onDragOver(e) {
                e.preventDefault();
            },
            onDrop(e, targetId) {
                e.preventDefault();
                if (this.draggedId === targetId) return;

                const draggedEl = document.querySelector(`[data-id="${this.draggedId}"]`);
                const targetEl = document.querySelector(`[data-id="${targetId}"]`);

                if (draggedEl && targetEl && draggedEl.parentElement === targetEl.parentElement) {
                    targetEl.parentElement.insertBefore(draggedEl, targetEl);
                    this.hasUnsavedChanges = true;
                }
            },
            openCreateModal() {
                this.editingItem = { id: '', title: '', route: '', icon: 'doc', is_active: true };
                this.editModalOpen = true;
            },
            openEditModal(item) {
                this.editingItem = Object.assign({}, item);
                if (!this.editingItem.title) {
                    this.editingItem.title = item.label || item.name || '';
                }
                this.editModalOpen = true;
            },
            saveOrder() {
                const sections = [];
                document.querySelectorAll('.section-card[data-section]').forEach(el => {
                    sections.push(el.getAttribute('data-section'));
                });

                const items = [];
                let order = 10;
                document.querySelectorAll('[data-id]').forEach(el => {
                    const id = parseInt(el.getAttribute('data-id'), 10);
                    if (id) {
                        items.push({ id: id, sort_order: order });
                        order += 10;
                    }
                });

                fetch('{{ route('admin.sidebar.reorder-sections') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ sections: sections })
                })
                .then(() => {
                    return fetch('{{ route('admin.sidebar.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ items: items })
                    });
                })
                .then(res => res.json())
                .then(data => {
                    this.hasUnsavedChanges = false;
                    alert('Sidebar order updated successfully!');
                    window.location.reload();
                })
                .catch(err => {
                    console.error(err);
                    alert('Failed to save order.');
                });
            }
        };
    }
    </script>
</x-layouts.app>
