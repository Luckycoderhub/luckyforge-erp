<x-layouts.app title="Employee Task Delegation & Velocity Board" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Task Delegation' => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500/20 to-indigo-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-xl border border-amber-500/30 shrink-0">
                    📋
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Workforce Task Delegation Board</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30">
                            {{ $allTasks->count() }} Total Tasks
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Agile 4-stage Kanban workflow, task delegation, velocity burn-down, and employee work allocation.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('hrms.tasks.manage')
                    <button type="button" onclick="document.getElementById('delegate-task-modal').classList.remove('hidden')"
                            class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors">
                        <span>+ Delegate New Task</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Filters Bar --}}
        <div class="theme-card p-4 rounded-xl border shadow-2xs">
            <form method="GET" action="{{ route('hrms.tasks.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Search Tasks</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Filter by title, code, description..."
                           class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Assignee</label>
                    <select name="assigned_to_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        <option value="">All Team Members</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(request('assigned_to_id') == $emp->id)>
                                {{ $emp->full_name }} ({{ $emp->department->name ?? 'Staff' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider theme-muted mb-1">Priority</label>
                    <select name="priority" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        <option value="">All Priorities</option>
                        @foreach($priorities as $pri)
                            <option value="{{ $pri->value }}" @selected(request('priority') === $pri->value)>
                                {{ $pri->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors flex-1">
                        Filter Board
                    </button>
                    @if(request()->anyFilled(['search', 'assigned_to_id', 'priority']))
                        <a href="{{ route('hrms.tasks.index') }}" class="theme-card border px-3 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- 4-Stage Kanban Board --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
            @foreach($columns as $colKey => $column)
                <div class="theme-card rounded-2xl border shadow-sm p-4 flex flex-col space-y-3 min-h-[500px]">
                    {{-- Column Header --}}
                    <div class="flex items-center justify-between pb-2 border-b">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full" style="background-color: {{ $column['color'] }}"></span>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                {{ $column['label'] }}
                            </h2>
                        </div>
                        <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-full bg-slate-500/10 theme-muted">
                            {{ $column['items']->count() }}
                        </span>
                    </div>

                    {{-- Cards in Column --}}
                    <div class="space-y-3 overflow-y-auto max-h-[70vh] pr-1">
                        @forelse($column['items'] as $task)
                            <div class="theme-card rounded-xl border shadow-2xs p-3.5 space-y-2.5 transition-all hover:border-indigo-500/50 hover:shadow-sm relative group">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-black/5 dark:bg-white/5 border border-inherit text-indigo-600 dark:text-indigo-400">
                                        {{ $task->task_code }}
                                    </span>
                                    <div class="flex items-center gap-1">
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $task->priority->badgeClass() }}">
                                            {{ $task->priority->label() }}
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-snug">
                                        {{ $task->title }}
                                    </h3>
                                    @if($task->description)
                                        <p class="text-[11px] theme-muted mt-1 line-clamp-2">
                                            {{ $task->description }}
                                        </p>
                                    @endif
                                </div>

                                {{-- Assignee & Due Date --}}
                                <div class="flex items-center justify-between text-[11px] pt-2 border-t border-inherit">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-5 h-5 rounded-full bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 font-bold flex items-center justify-center text-[9px] border border-indigo-500/30 shrink-0">
                                            {{ substr($task->assignedTo->first_name, 0, 1) }}
                                        </div>
                                        <span class="font-medium text-slate-700 dark:text-slate-300 truncate max-w-[100px]" title="{{ $task->assignedTo->full_name }}">
                                            {{ $task->assignedTo->first_name }}
                                        </span>
                                    </div>

                                    @if($task->due_date)
                                        <span class="font-mono text-[10px] {{ $task->isOverdue() ? 'text-rose-600 dark:text-rose-400 font-bold' : 'theme-muted' }}" title="Due Date">
                                            {{ $task->isOverdue() ? '⚠️ Due ' : '📅 ' }}{{ $task->due_date->format('M d') }}
                                        </span>
                                    @endif
                                </div>

                                {{-- Progress / Hours Burn --}}
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[10px] font-mono theme-muted">
                                        <span>Logged: {{ number_format($task->actual_hours, 1) }}h</span>
                                        <span>Est: {{ number_format($task->estimated_hours, 1) }}h</span>
                                    </div>
                                    @php
                                        $burnPct = $task->estimated_hours > 0 ? min(100, round(($task->actual_hours / $task->estimated_hours) * 100)) : 0;
                                    @endphp
                                    <div class="w-full h-1 bg-black/10 dark:bg-white/10 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-500 rounded-full transition-all" style="width: {{ $burnPct }}%"></div>
                                    </div>
                                </div>

                                {{-- Quick Stage Transition Toolbar --}}
                                <div class="flex items-center justify-between pt-1 gap-1">
                                    <form method="POST" action="{{ route('hrms.tasks.update-status', $task->id) }}" class="inline-flex items-center gap-1 w-full">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()"
                                                class="theme-input text-[10px] font-semibold py-1 px-1.5 rounded border w-full">
                                            @foreach($statuses as $st)
                                                <option value="{{ $st->value }}" @selected($task->status === $st)>
                                                    &rarr; Move to {{ $st->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>

                                    @can('hrms.tasks.manage')
                                        <form method="POST" action="{{ route('hrms.tasks.destroy', $task->id) }}"
                                              onsubmit="return confirm('Remove task [{{ $task->task_code }}]?')" class="shrink-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-slate-400 hover:text-rose-600 p-1 text-xs" title="Delete Task">
                                                🗑️
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center border border-dashed rounded-xl theme-muted text-xs">
                                <span>No tasks in {{ $column['label'] }}</span>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Delegate Task Modal --}}
    @can('hrms.tasks.manage')
        <div id="delegate-task-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-lg rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Delegate Enterprise Task</h3>
                        <p class="text-xs theme-muted">Assign work to workforce staff with sprint velocity tracking.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('delegate-task-modal').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.tasks.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Task Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="e.g. Complete Q3 Tax Ledger Audit..."
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Assigned Employee <span class="text-rose-500">*</span></label>
                            <select name="assigned_to_id" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="">Select Assignee...</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Priority <span class="text-rose-500">*</span></label>
                            <select name="priority" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                @foreach($priorities as $pri)
                                    <option value="{{ $pri->value }}" @selected($pri->value === 'medium')>{{ $pri->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Initial Status</label>
                            <select name="status" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                @foreach($statuses as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Estimated Hours</label>
                            <input type="number" step="0.25" min="0.25" max="500" name="estimated_hours" value="2.0" required
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Due Date</label>
                            <input type="date" name="due_date" value="{{ now()->addDays(3)->toDateString() }}"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Task Specification & Acceptance Criteria</label>
                        <textarea name="description" rows="3" placeholder="Provide context, required output, or relevant tickets..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('delegate-task-modal').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors">
                            Delegate Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.app>
