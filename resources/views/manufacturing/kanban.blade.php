<x-layouts.app title="Shop-Floor Work Center Kanban" :breadcrumbs="['Manufacturing' => '#', 'Kanban Board' => '']">
    <div class="space-y-4">
        {{-- Search & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Shop-Floor Work Center Kanban</h2>
                <p class="text-[11px] theme-muted">Live manufacturing operations, real-time stage progression, and work center queues</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="kanban-filter-panel" :active="request()->hasAny(['search', 'station']) && (request('search') || request('station') !== 'all')" :count="count(array_filter([request('search'), request('station') !== 'all' ? request('station') : null]))" />
                <a href="{{ route('manufacturing.orders.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium transition-colors">
                    Manufacturing Orders &rarr;
                </a>
            </div>
        </div>

        {{-- Collapsible Filter Panel --}}
        <div id="kanban-filter-panel" class="{{ (request()->hasAny(['search', 'station']) && (request('search') || request('station') !== 'all')) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('manufacturing.kanban.index') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
                    <span class="font-semibold uppercase tracking-wider text-[11px] theme-muted mr-1">Work Center:</span>
                    <a href="{{ route('manufacturing.kanban.index', ['search' => request('search')]) }}" 
                       class="px-2.5 py-1 rounded font-medium transition-colors {{ $selectedStation === 'all' ? 'bg-indigo-600 text-white' : 'theme-card border theme-muted hover:text-slate-100' }}">
                        All Workstations
                    </a>
                    @foreach ($stations as $st)
                        <a href="{{ route('manufacturing.kanban.index', ['station' => $st, 'search' => request('search')]) }}" 
                           class="px-2.5 py-1 rounded font-medium transition-colors whitespace-nowrap {{ $selectedStation === $st ? 'bg-indigo-600 text-white' : 'theme-card border theme-muted hover:text-slate-100' }}">
                            {{ $st }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search MO # or SKU..." class="theme-input rounded px-3 py-1 text-xs w-48 font-mono">
                    <input type="hidden" name="station" value="{{ $selectedStation }}">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded text-xs font-medium cursor-pointer">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'station']))
                        <a href="{{ route('manufacturing.kanban.index') }}" class="theme-card px-2 py-1 rounded text-xs border theme-muted hover:text-slate-200">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Kanban Columns Container (3 Swimlanes) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
            {{-- Column 1: Queued / Ready --}}
            <div class="theme-card rounded-lg border border-slate-200 dark:border-slate-700/60 bg-slate-100/50 dark:bg-slate-900/40 p-3 shadow-xs">
                <div class="flex items-center justify-between mb-3 border-b border-inherit pb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">1. Queued / Ready</h3>
                    </div>
                    <span id="badge-count-pending" class="px-2 py-0.5 rounded text-[10.5px] font-mono font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700">
                        {{ $queued->count() }}
                    </span>
                </div>

                <div id="column-pending" data-status="pending" class="kanban-column space-y-2 min-h-[500px]">
                    @foreach ($queued as $op)
                        @include('manufacturing.partials.kanban-card', ['op' => $op])
                    @endforeach
                </div>
            </div>

            {{-- Column 2: Active in Work Center --}}
            <div class="theme-card rounded-lg border border-indigo-200 dark:border-indigo-500/40 bg-indigo-50/40 dark:bg-indigo-950/20 p-3 shadow-xs">
                <div class="flex items-center justify-between mb-3 border-b border-inherit pb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 animate-pulse"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">2. Active On Machine</h3>
                    </div>
                    <span id="badge-count-in_progress" class="px-2 py-0.5 rounded text-[10.5px] font-mono font-bold bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/40">
                        {{ $inProgress->count() }}
                    </span>
                </div>

                <div id="column-in_progress" data-status="in_progress" class="kanban-column space-y-2 min-h-[500px]">
                    @foreach ($inProgress as $op)
                        @include('manufacturing.partials.kanban-card', ['op' => $op])
                    @endforeach
                </div>
            </div>

            {{-- Column 3: Completed / Inspected --}}
            <div class="theme-card rounded-lg border border-emerald-200 dark:border-emerald-500/40 bg-emerald-50/40 dark:bg-emerald-950/20 p-3 shadow-xs">
                <div class="flex items-center justify-between mb-3 border-b border-inherit pb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">3. Operation Completed</h3>
                    </div>
                    <span id="badge-count-completed" class="px-2 py-0.5 rounded text-[10.5px] font-mono font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/40">
                        {{ $completed->count() }}
                    </span>
                </div>

                <div id="column-completed" data-status="completed" class="kanban-column space-y-2 min-h-[500px]">
                    @foreach ($completed as $op)
                        @include('manufacturing.partials.kanban-card', ['op' => $op])
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- SortableJS Drag & Drop Library --}}
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const columns = ['pending', 'in_progress', 'completed'];

            function playChime() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                    osc.frequency.setValueAtTime(880, ctx.currentTime + 0.08); // A5
                    gain.gain.setValueAtTime(0.08, ctx.currentTime);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.18);
                } catch(e) {}
            }

            function updateCounters() {
                columns.forEach(col => {
                    const el = document.getElementById(`column-${col}`);
                    const badge = document.getElementById(`badge-count-${col}`);
                    if (el && badge) {
                        badge.innerText = el.querySelectorAll('.kanban-card').length;
                    }
                });
            }

            columns.forEach(colName => {
                const container = document.getElementById(`column-${colName}`);
                if (!container) return;

                new Sortable(container, {
                    group: 'manufacturing_kanban',
                    animation: 150,
                    ghostClass: 'opacity-40',
                    chosenClass: 'scale-[1.02]',
                    dragClass: 'shadow-2xl',
                    delay: 50, // Slight delay to support mobile touchscreen scrolling
                    delayOnTouchOnly: true,
                    onEnd: async function (evt) {
                        const card = evt.item;
                        const targetCol = evt.to;
                        const newStatus = targetCol.getAttribute('data-status');
                        const operationId = card.getAttribute('data-operation-id');

                        if (evt.from === evt.to) return;

                        updateCounters();

                        try {
                            const response = await fetch(`{{ url('/manufacturing/kanban/operations') }}/${operationId}`, {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ status: newStatus })
                            });

                            const data = await response.json();

                            if (response.ok && data.success) {
                                playChime();
                            } else {
                                alert(data.message || 'Error updating operation state');
                                evt.from.appendChild(card);
                                updateCounters();
                            }
                        } catch (err) {
                            alert('Network error while updating shop-floor status.');
                            evt.from.appendChild(card);
                            updateCounters();
                        }
                    }
                });
            });
        });
    </script>
</x-layouts.app>