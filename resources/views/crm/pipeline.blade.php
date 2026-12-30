<x-layouts.app title="CRM Deals Pipeline (Kanban)" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Pipeline' => '']">
    <div class="space-y-4">
        {{-- Search, Filters & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Opportunity & Deals Pipeline</h2>
                <p class="text-xs theme-muted">Drag and drop deals across stages, track velocity, and execute 1-click sales order conversions</p>
            </div>

            <div class="flex flex-wrap items-center gap-2" data-print-hide>
                <button type="button" data-print-table class="group theme-card px-3 py-1.5 rounded-md text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors shadow-xs">
                    Print / PDF
                </button>
                <a href="{{ route('crm.dashboard') }}" class="group theme-card px-3 py-1.5 rounded-md text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors shadow-xs flex items-center gap-1.5">
                    <x-animated-icon name="trending-up" size="14" interaction="hover-replay" class="text-pink-500" />
                    <span>&larr; Bento Analytics</span>
                </a>
                @can('crm.lead.create')
                <a href="{{ route('crm.leads.create') }}" class="group bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-1.5 rounded-md text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>New Lead</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Filter & Pipeline Metrics Bar --}}
        <div class="theme-card p-3 rounded-lg border shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs" data-print-hide>
            {{-- Filter Form --}}
            <form method="GET" action="{{ route('crm.pipeline') }}" class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Sales Rep:</span>
                    <select name="assigned_to" onchange="this.form.submit()" class="theme-input rounded px-2.5 py-1 text-xs">
                        <option value="">All Representatives</option>
                        @foreach ($salesReps as $rep)
                            <option value="{{ $rep->id }}" {{ (string) $selectedRep === (string) $rep->id ? 'selected' : '' }}>
                                {{ $rep->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-1.5">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search company, contact, or lead #..." class="theme-input rounded px-2.5 py-1 text-xs w-52 font-mono">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded text-xs font-medium cursor-pointer">
                        Filter
                    </button>
                    @if($selectedRep || $search)
                        <a href="{{ route('crm.pipeline') }}" class="theme-card px-2 py-1 rounded text-xs border theme-muted hover:text-slate-200">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Summary Stats --}}
            <div class="flex items-center gap-4 text-xs font-mono">
                <div>
                    <span class="theme-muted font-sans font-medium text-[11px]">Total Pipeline: </span>
                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $currencySymbol ?? '$' }}{{ number_format($total_pipeline_value, 2) }}</span>
                </div>
                <div>
                    <span class="theme-muted font-sans font-medium text-[11px]">Weighted: </span>
                    <span class="font-bold text-pink-600 dark:text-pink-400">{{ $currencySymbol ?? '$' }}{{ number_format($total_weighted_value, 2) }}</span>
                </div>
            </div>
        </div>

        @php
            $pipelineStages = array_values($columns);
            $pipelineChartOptions = [
                'chart' => ['type' => 'area', 'height' => 280],
                'series' => [
                    ['name' => 'Pipeline value', 'data' => array_map(fn ($column) => (float) $column['total_value'], $pipelineStages)],
                    ['name' => 'Weighted value', 'data' => array_map(fn ($column) => (float) $column['weighted_value'], $pipelineStages)],
                ],
                'xaxis' => ['categories' => array_map(fn ($column) => $column['stage']->shortLabel(), $pipelineStages)],
                'colors' => ['#818cf8', '#ec4899'],
                'stroke' => ['curve' => 'smooth', 'width' => 2],
                'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => 0.3, 'opacityTo' => 0.03]],
                'dataLabels' => ['enabled' => false],
                'yaxis' => ['min' => 0, 'forceNiceScale' => true],
                'grid' => ['strokeDashArray' => 4],
            ];
        @endphp
        <x-card title="Pipeline by stage" subtitle="Current pipeline and probability-weighted value across the displayed stages" class="erp-bento-card rounded-2xl">
            <x-apex-chart :options="$pipelineChartOptions" label="Current and weighted CRM pipeline value by stage" />
        </x-card>

        {{-- 6-Column Kanban Board --}}
        <div class="overflow-x-auto pb-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3.5 min-w-[1300px] items-start">
                @foreach ($columns as $stageKey => $col)
                    <div class="theme-card rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30 p-2.5 shadow-xs flex flex-col">
                        {{-- Column Header --}}
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-inherit">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $col['stage']->color() }}"></span>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 truncate">
                                    {{ $col['stage']->shortLabel() }}
                                </h3>
                            </div>
                            <span id="count-{{ $stageKey }}" class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-inherit">
                                {{ $col['count'] }}
                            </span>
                        </div>

                        {{-- Column Total Value Metric --}}
                        <div class="mb-2.5 px-1 flex items-center justify-between text-[10.5px] font-mono theme-muted">
                            <span>Stage Value:</span>
                            <span id="value-{{ $stageKey }}" class="font-bold text-slate-800 dark:text-slate-200">
                                {{ $currencySymbol ?? '$' }}{{ number_format($col['total_value'], 0) }}
                            </span>
                        </div>

                        {{-- Droppable Cards Container --}}
                        <div id="column-{{ $stageKey }}" 
                             data-status="{{ $stageKey }}" 
                             class="crm-kanban-dropzone space-y-2.5 min-h-[550px] p-1 rounded-lg transition-colors">
                            @foreach ($col['leads']->take(15) as $lead)
                                @include('crm.partials.lead-kanban-card', ['lead' => $lead])
                            @endforeach
                        </div>

                        {{-- Per-Column Load More Pagination --}}
                        @if ($col['count'] > 15)
                            <div class="pt-2 text-center" id="load-more-container-{{ $stageKey }}">
                                <button type="button" 
                                        id="load-more-btn-{{ $stageKey }}" 
                                        onclick="loadMoreColumnDeals('{{ $stageKey }}')"
                                        data-page="2"
                                        class="w-full py-1.5 px-2 rounded-lg text-[11px] font-semibold border border-slate-300 dark:border-slate-700 bg-white/70 dark:bg-slate-800/70 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                    <span>Load 15 More Deals</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Lost Reason Modal --}}
    <div id="lost-reason-modal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="theme-card w-full max-w-md p-5 rounded-xl border shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Closed Lost — Reason Required</h3>
                </div>
                <button type="button" onclick="closeLostModal()" class="theme-muted hover:text-slate-200 text-sm font-bold">&times;</button>
            </div>

            <p class="text-xs theme-muted">Please provide the rationale for marking this deal as lost for conversion post-mortem telemetry:</p>

            <form id="lost-reason-form" onsubmit="submitLostReason(event)" class="space-y-3">
                <input type="hidden" id="lost-lead-id">
                
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Reason Code / Detail *</label>
                    <select id="lost-reason-select" onchange="toggleCustomReason(this.value)" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="Pricing higher than budget">Pricing higher than budget</option>
                        <option value="Competitor selected">Competitor selected</option>
                        <option value="Project cancelled / postponed">Project cancelled / postponed</option>
                        <option value="Product capability gap">Product capability gap</option>
                        <option value="No response after proposal">No response after proposal</option>
                        <option value="Other">Other (custom note)</option>
                    </select>
                </div>

                <div id="custom-reason-container" class="hidden space-y-1.5">
                    <label class="block text-[11px] font-semibold theme-muted uppercase">Custom Reason Note</label>
                    <input type="text" id="lost-custom-note" placeholder="Specific lost reason..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-inherit">
                    <button type="button" onclick="closeLostModal()" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                        Cancel
                    </button>
                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-1.5 rounded text-xs font-semibold cursor-pointer">
                        Confirm Closed Lost
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Notification Toast --}}
    <div id="crm-toast" class="fixed bottom-5 right-5 z-50 hidden px-4 py-2.5 rounded-lg text-xs font-semibold shadow-lg border transition-all"></div>

    {{-- Fast Drag & Drop Script --}}
    <script>
        let draggedCard = null;
        let sourceColumn = null;
        let pendingDrop = null;

        document.addEventListener('DOMContentLoaded', () => {
            initKanbanDraggables();
        });

        function initKanbanDraggables() {
            const cards = document.querySelectorAll('.crm-kanban-card');
            cards.forEach(card => {
                card.addEventListener('dragstart', handleDragStart);
                card.addEventListener('dragend', handleDragEnd);
            });

            const dropzones = document.querySelectorAll('.crm-kanban-dropzone');
            dropzones.forEach(zone => {
                zone.addEventListener('dragover', handleDragOver);
                zone.addEventListener('dragleave', handleDragLeave);
                zone.addEventListener('drop', handleDrop);
            });
        }

        function handleDragStart(e) {
            if (this.dataset.locked === 'true') {
                e.preventDefault();
                showToast('This deal is converted to a Sales Order and locked to Won.', 'info');
                return false;
            }
            draggedCard = this;
            sourceColumn = this.closest('.crm-kanban-dropzone');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.dataset.id);
            setTimeout(() => this.classList.add('opacity-40'), 0);
        }

        function handleDragEnd() {
            if (draggedCard) {
                draggedCard.classList.remove('opacity-40');
            }
            draggedCard = null;
            sourceColumn = null;
            document.querySelectorAll('.crm-kanban-dropzone').forEach(z => {
                z.classList.remove('bg-indigo-500/10', 'ring-2', 'ring-indigo-500/40');
            });
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            this.classList.add('bg-indigo-500/10', 'ring-2', 'ring-indigo-500/40');
        }

        function handleDragLeave() {
            this.classList.remove('bg-indigo-500/10', 'ring-2', 'ring-indigo-500/40');
        }

        function handleDrop(e) {
            e.preventDefault();
            this.classList.remove('bg-indigo-500/10', 'ring-2', 'ring-indigo-500/40');

            if (!draggedCard) return;

            if (draggedCard.dataset.locked === 'true') {
                showToast('This deal is converted to a Sales Order and locked to Won.', 'error');
                return;
            }

            const targetZone = this;
            const targetStatus = targetZone.dataset.status;
            const leadId = draggedCard.dataset.id;
            const currentStatus = draggedCard.dataset.status;

            if (currentStatus === targetStatus) return;

            if (targetStatus === 'lost') {
                pendingDrop = { card: draggedCard, targetZone, targetStatus, leadId };
                openLostModal(leadId);
                return;
            }

            executeStageChange(leadId, targetStatus, null, draggedCard, targetZone);
        }

        function handleMobileStageChange(leadId, newStage) {
            const cardEl = document.getElementById(`lead-card-${leadId}`) || document.getElementById(`kanban-card-${leadId}`);
            if (!cardEl) return;

            if (cardEl.dataset.locked === 'true' && newStage !== 'won') {
                showToast('This deal is converted to a Sales Order and locked to Won.', 'info');
                const sel = cardEl.querySelector('.mobile-stage-select');
                if (sel) sel.value = 'won';
                return;
            }

            if (cardEl.dataset.status === newStage) return;

            const targetZone = document.getElementById(`column-${newStage}`);
            if (!targetZone) return;

            if (newStage === 'lost') {
                pendingDrop = { card: cardEl, targetZone, targetStatus: newStage, leadId };
                openLostModal(leadId);
                return;
            }

            executeStageChange(leadId, newStage, null, cardEl, targetZone);
        }

        function loadMoreColumnDeals(stage) {
            const btn = document.getElementById(`load-more-btn-${stage}`);
            const container = document.getElementById(`column-${stage}`);
            const loadMoreWrapper = document.getElementById(`load-more-container-${stage}`);
            if (!btn || btn.disabled) return;

            const page = parseInt(btn.dataset.page || '2', 10);
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin h-3.5 w-3.5 text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> <span>Loading...</span>`;

            const url = new URL("{{ route('crm.pipeline.column') }}", window.location.origin);
            url.searchParams.set('stage', stage);
            url.searchParams.set('page', page);
            @if(!empty($selectedRep))
                url.searchParams.set('assigned_to', "{{ $selectedRep }}");
            @endif
            @if(!empty($search))
                url.searchParams.set('search', "{{ $search }}");
            @endif

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;

                if (data.success && data.html) {
                    container.insertAdjacentHTML('beforeend', data.html);
                    initKanbanDraggables();
                    recalculateTotals();

                    if (data.has_more) {
                        btn.dataset.page = data.next_page;
                    } else {
                        if (loadMoreWrapper) {
                            loadMoreWrapper.remove();
                        }
                    }
                } else {
                    if (loadMoreWrapper) {
                        loadMoreWrapper.remove();
                    }
                }
            })
            .catch(err => {
                console.error(err);
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                showToast('Failed to load additional deals.', 'error');
            });
        }

        function executeStageChange(leadId, newStatus, lostReason, cardEl, targetZone) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                           || '{{ csrf_token() }}';

            fetch(`/crm/leads/${leadId}/stage`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    status: newStatus,
                    lost_reason: lostReason
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Move card DOM
                    targetZone.appendChild(cardEl);
                    cardEl.dataset.status = newStatus;
                    const stageSelect = cardEl.querySelector('.mobile-stage-select');
                    if (stageSelect) stageSelect.value = newStatus;

                    showToast(data.message, 'success');
                    recalculateTotals();
                } else {
                    showToast(data.message || 'Error updating stage', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Failed to update stage. Please refresh.', 'error');
            });
        }

        function recalculateTotals() {
            document.querySelectorAll('.crm-kanban-dropzone').forEach(zone => {
                const status = zone.dataset.status;
                const cards = zone.querySelectorAll('.crm-kanban-card');
                let count = cards.length;
                let sum = 0.0;
                cards.forEach(c => {
                    sum += parseFloat(c.dataset.value || 0);
                });

                const countEl = document.getElementById(`count-${status}`);
                if (countEl) countEl.textContent = count;

                const valEl = document.getElementById(`value-${status}`);
                if (valEl) {
                    valEl.textContent = '{{ $currencySymbol ?? '$' }}' + Math.round(sum).toLocaleString();
                }
            });
        }

        function openLostModal(leadId) {
            document.getElementById('lost-lead-id').value = leadId;
            document.getElementById('lost-reason-modal').classList.remove('hidden');
        }

        function closeLostModal() {
            document.getElementById('lost-reason-modal').classList.add('hidden');
            pendingDrop = null;
        }

        function toggleCustomReason(val) {
            const custom = document.getElementById('custom-reason-container');
            if (val === 'Other') {
                custom.classList.remove('hidden');
            } else {
                custom.classList.add('hidden');
            }
        }

        function submitLostReason(e) {
            e.preventDefault();
            const leadId = document.getElementById('lost-lead-id').value;
            const selectVal = document.getElementById('lost-reason-select').value;
            const customVal = document.getElementById('lost-custom-note').value;
            const finalReason = selectVal === 'Other' && customVal ? customVal : selectVal;

            if (pendingDrop) {
                executeStageChange(leadId, 'lost', finalReason, pendingDrop.card, pendingDrop.targetZone);
            }
            closeLostModal();
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('crm-toast');
            if (!toast) return;

            toast.textContent = message;
            toast.className = `fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-lg text-xs font-semibold shadow-lg border transition-all ${
                type === 'success' 
                    ? 'bg-emerald-600 text-white border-emerald-500' 
                    : 'bg-rose-600 text-white border-rose-500'
            }`;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }
    </script>
</x-layouts.app>
