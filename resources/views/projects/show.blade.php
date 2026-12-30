<x-layouts.app title="Project: {{ $project->project_number }}" :breadcrumbs="['Projects' => route('projects.index'), $project->project_number => '']">
    <div class="space-y-4">
        {{-- Overview Header Card --}}
        <x-card>
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $project->project_number }}</span>
                        @if ($project->status->value === 'completed')
                            <x-badge type="success">Completed</x-badge>
                        @elseif ($project->status->value === 'in_progress')
                            <x-badge type="warning">In Progress</x-badge>
                        @else
                            <x-badge type="neutral">Planning</x-badge>
                        @endif

                        @if ($project->priority->value === 'urgent')
                            <x-badge type="danger">Urgent Priority</x-badge>
                        @elseif ($project->priority->value === 'high')
                            <x-badge type="warning">High Priority</x-badge>
                        @endif
                    </div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $project->name }}</h2>
                    <p class="theme-muted text-[11px] mt-0.5">
                        Client: <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $project->customer->name ?? 'Internal Initiative' }}</span> | 
                        Manager: <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $project->manager->name ?? 'Unassigned' }}</span> |
                        Target: <span class="font-mono text-slate-700 dark:text-slate-300">{{ $project->due_date ? $project->due_date->format('Y-m-d') : 'Flexible' }}</span>
                    </p>
                </div>

                {{-- Financial & Progress KPIs --}}
                <div class="flex items-center gap-3">
                    <div class="theme-card px-3 py-1.5 rounded border text-center">
                        <span class="text-[10px] theme-muted uppercase block">Budget</span>
                        <span class="font-bold font-mono text-sm text-slate-900 dark:text-slate-100">{{ $currencySymbol }}{{ number_format((float)$project->budget, 2) }}</span>
                    </div>

                    <div class="theme-card px-3 py-1.5 rounded border text-center">
                        <span class="text-[10px] theme-muted uppercase block">Actual Cost</span>
                        <span class="font-bold font-mono text-sm text-amber-600 dark:text-amber-400">{{ $currencySymbol }}{{ number_format((float)$project->total_cost, 2) }}</span>
                    </div>

                    <div class="theme-card px-3 py-1.5 rounded border text-center">
                        <span class="text-[10px] theme-muted uppercase block">Remaining</span>
                        <span class="font-bold font-mono text-sm {{ $project->budget_variance >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $currencySymbol }}{{ number_format((float)$project->budget_variance, 2) }}
                        </span>
                    </div>

                    <div class="theme-card px-3 py-1.5 rounded border text-center">
                        <span class="text-[10px] theme-muted uppercase block">Progress</span>
                        <span class="font-bold font-mono text-sm text-indigo-400">{{ $project->progress_percentage }}%</span>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Workspace Grid: 2-Column Split --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Column 1 & 2: Tasks Backlog & Milestones --}}
            <div class="lg:col-span-2 space-y-4">
                {{-- Tasks Backlog Card --}}
                <x-card title="Work Tasks & Subtasks" subtitle="Actionable items, team assignees, and progress states">
                    {{-- Quick Task Creation Form --}}
                    @can('projects.manage')
                        <form method="POST" action="{{ route('projects.tasks.store', $project->id) }}" class="mb-3 p-2.5 rounded theme-card border">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                                <div class="sm:col-span-2">
                                    <input type="text" name="title" placeholder="New task title..." required class="theme-input rounded px-2 py-1 text-xs w-full">
                                </div>
                                <div>
                                    <select name="milestone_id" class="theme-input rounded px-2 py-1 text-xs w-full">
                                        <option value="">No Milestone</option>
                                        @foreach ($project->milestones as $ms)
                                            <option value="{{ $ms->id }}">{{ $ms->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <select name="assigned_to" class="theme-input rounded px-2 py-1 text-xs w-full">
                                        <option value="">Assignee...</option>
                                        @foreach ($teamMembers as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex gap-1.5">
                                    <select name="priority" class="theme-input rounded px-1.5 py-1 text-xs flex-1">
                                        <option value="medium">Med</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urg</option>
                                        <option value="low">Low</option>
                                    </select>
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1 rounded text-xs shrink-0">
                                        + Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endcan

                    {{-- Tasks Table --}}
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2 px-2">Task</th>
                                    <th class="py-2 px-2">Milestone</th>
                                    <th class="py-2 px-2">Assignee</th>
                                    <th class="py-2 px-2 text-center">Priority</th>
                                    <th class="py-2 px-2 text-right">Hours Logged</th>
                                    <th class="py-2 px-2 text-right">Update Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($project->tasks as $task)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2 px-2">
                                            <span class="font-medium {{ $task->status->value === 'done' ? 'line-through theme-muted' : 'text-slate-900 dark:text-slate-100' }}">
                                                {{ $task->title }}
                                            </span>
                                            @if ($task->parent_id)
                                                <span class="text-[10px] text-indigo-400 block font-mono">↳ Subtask</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-2 font-mono text-[11px] theme-muted">
                                            {{ $task->milestone->title ?? '—' }}
                                        </td>
                                        <td class="py-2 px-2 theme-muted text-[11px]">
                                            {{ $task->assignee->name ?? 'Unassigned' }}
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            @if ($task->priority->value === 'urgent')
                                                <span class="text-rose-400 font-bold text-[10px]">URGENT</span>
                                            @elseif ($task->priority->value === 'high')
                                                <span class="text-amber-400 font-semibold text-[10px]">HIGH</span>
                                            @else
                                                <span class="theme-muted text-[10px]">{{ strtoupper($task->priority->value) }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-2 text-right font-mono text-indigo-400">
                                            {{ number_format((float)$task->actual_hours, 2) }}h
                                        </td>
                                        <td class="py-2 px-2 text-right">
                                            @can('projects.manage')
                                                <form method="POST" action="{{ route('projects.tasks.status', ['id' => $project->id, 'taskId' => $task->id]) }}" class="inline-flex items-center gap-1.5">
                                                    @csrf
                                                    <input type="number" step="0.25" name="logged_hours" placeholder="+Hrs" min="0" class="theme-input rounded px-1.5 py-0.5 text-[11px] w-14 font-mono text-right">
                                                    <select name="status" onchange="this.form.submit()" class="theme-input rounded px-1 py-0.5 text-[11px] font-medium">
                                                        <option value="todo" {{ $task->status->value === 'todo' ? 'selected' : '' }}>To Do</option>
                                                        <option value="in_progress" {{ $task->status->value === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                                        <option value="review" {{ $task->status->value === 'review' ? 'selected' : '' }}>Review</option>
                                                        <option value="done" {{ $task->status->value === 'done' ? 'selected' : '' }}>Done &check;</option>
                                                        <option value="cancelled" {{ $task->status->value === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                                    </select>
                                                </form>
                                            @else
                                                <span class="text-[11px] font-medium theme-muted">{{ $task->status->value }}</span>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-4 text-center theme-muted text-[11px]">
                                            No tasks logged. Use the form above to add an item.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>

                {{-- Milestones Tracking Card --}}
                <x-card title="Key Project Milestones" subtitle="Phase delivery gates and achievement timestamps">
                    {{-- Quick Milestone Add Form --}}
                    @can('projects.manage')
                        <form method="POST" action="{{ route('projects.milestones.store', $project->id) }}" class="mb-3 p-2.5 rounded theme-card border">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                                <div class="sm:col-span-2">
                                    <input type="text" name="title" placeholder="New milestone title..." required class="theme-input rounded px-2 py-1 text-xs w-full">
                                </div>
                                <div>
                                    <input type="date" name="due_date" class="theme-input rounded px-2 py-1 text-xs w-full">
                                </div>
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-2.5 py-1 rounded text-xs">
                                    + Add Milestone
                                </button>
                            </div>
                        </form>
                    @endcan

                    <div class="space-y-2">
                        @forelse ($project->milestones as $ms)
                            <div class="flex items-center justify-between p-2.5 rounded theme-card border">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center font-mono text-[10px] {{ $ms->is_reached ? 'bg-emerald-500/20 text-emerald-400 font-bold border border-emerald-500/40' : 'theme-card border theme-muted' }}">
                                        {{ $ms->is_reached ? '✓' : '○' }}
                                    </span>
                                    <div>
                                        <span class="font-medium {{ $ms->is_reached ? 'line-through theme-muted' : 'text-slate-900 dark:text-slate-100' }}">{{ $ms->title }}</span>
                                        <span class="theme-muted block text-[10px] font-mono">
                                            Due: {{ $ms->due_date ? $ms->due_date->format('Y-m-d') : 'No date' }}
                                            @if ($ms->reached_at)
                                                | Reached: {{ $ms->reached_at->format('Y-m-d H:i') }}
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    @if ($ms->is_reached)
                                        <x-badge type="success">Reached</x-badge>
                                    @else
                                        @can('projects.manage')
                                            <form method="POST" action="{{ route('projects.milestones.reach', ['id' => $project->id, 'milestoneId' => $ms->id]) }}">
                                                @csrf
                                                <button type="submit" class="theme-card hover:bg-emerald-600 hover:text-white px-2.5 py-1 rounded text-[11px] font-medium border transition-colors">
                                                    Mark Reached &check;
                                                </button>
                                            </form>
                                        @else
                                            <x-badge type="neutral">Pending</x-badge>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center theme-muted text-[11px]">
                                No milestones established for this project.
                            </div>
                        @endforelse
                    </div>
                </x-card>
            </div>

            {{-- Column 3: Expenses & Financial Variance --}}
            <div class="space-y-4">
                {{-- Expenses Card --}}
                <x-card title="Operational Direct Costs" subtitle="Log expenses against allocated project budget">
                    @can('projects.expense.log')
                        <form method="POST" action="{{ route('projects.expenses.store', $project->id) }}" class="space-y-2 mb-3 p-2.5 rounded theme-card border">
                            @csrf
                            <div>
                                <input type="text" name="description" placeholder="Expense description..." required class="theme-input rounded px-2 py-1 text-xs w-full">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.0001" name="amount" placeholder="Amount ({{ $currencySymbol }})" min="0.01" required class="theme-input rounded px-2 py-1 text-xs font-mono font-bold text-amber-400">
                                <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="theme-input rounded px-2 py-1 text-xs">
                            </div>
                            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-1.5 rounded text-xs shadow-xs">
                                Record Direct Cost
                            </button>
                        </form>
                    @endcan

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2 px-2">Expense</th>
                                    <th class="py-2 px-2">Date</th>
                                    <th class="py-2 px-2 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($project->expenses as $exp)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2 px-2">
                                            <span class="font-medium block text-slate-900 dark:text-slate-100">{{ $exp->description }}</span>
                                            <span class="theme-muted block text-[10px]">by {{ $exp->recorder->name ?? 'System' }}</span>
                                        </td>
                                        <td class="py-2 px-2 font-mono text-[10px] theme-muted">
                                            {{ $exp->expense_date->format('Y-m-d') }}
                                        </td>
                                        <td class="py-2 px-2 text-right font-mono font-bold text-amber-600 dark:text-amber-400">
                                            {{ $currencySymbol }}{{ number_format((float)$exp->amount, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-4 text-center theme-muted text-[11px]">
                                            No direct expenses recorded.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-inherit font-semibold text-xs">
                                    <td colspan="2" class="py-2 px-2 text-right">Total Incurred:</td>
                                    <td class="py-2 px-2 text-right font-mono text-amber-400 font-bold">
                                        {{ $currencySymbol }}{{ number_format((float)$project->total_cost, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>