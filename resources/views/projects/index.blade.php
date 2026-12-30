<x-layouts.app title="Projects Portfolio" :breadcrumbs="['Projects' => '']">
    <div class="space-y-4">
        {{-- Search & Filter Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Engineering Projects Portfolio</h2>
                <p class="text-[11px] theme-muted">Track milestones, deliverables, task completion, and project cost budgets</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="projects-filter-panel" :active="request()->hasAny(['search', 'status', 'priority'])" :count="count(array_filter([request('search'), request('status'), request('priority')]))" />
                @can('projects.manage')
                    <a href="{{ route('projects.create') }}" class="group inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs transition-colors">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>Create New Project</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="projects-filter-panel" class="{{ request()->hasAny(['search', 'status', 'priority']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Projects</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Project #, Name, or Client..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>
                <div class="w-full sm:w-44 min-w-[150px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Project Status</label>
                    <select name="status" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="on_hold" {{ request('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                    </select>
                </div>
                <div class="w-full sm:w-44 min-w-[150px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Priority</label>
                    <select name="priority" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Priorities</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status', 'priority']))
                        <a href="{{ route('projects.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- High-Density Projects Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Project Number</th>
                            <th class="py-2.5 px-3">Title / Deliverable</th>
                            <th class="py-2.5 px-3">Client / Partner</th>
                            <th class="py-2.5 px-3">Manager</th>
                            <th class="py-2.5 px-3 text-center">Priority</th>
                            <th class="py-2.5 px-3 w-32">Task Progress</th>
                            <th class="py-2.5 px-3 text-right">Budget & Costs</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($projects as $project)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-indigo-400">
                                    <a href="{{ route('projects.show', $project->id) }}" class="hover:underline">
                                        {{ $project->project_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-medium block text-slate-900 dark:text-slate-100">{{ $project->name }}</span>
                                    <span class="theme-muted text-[11px] truncate max-w-xs block">{{ $project->description ?? 'No description specified' }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if ($project->customer)
                                        <span class="font-medium">{{ $project->customer->name }}</span>
                                        <span class="theme-muted block text-[10px] font-mono">{{ $project->customer->partner_number }}</span>
                                    @else
                                        <span class="theme-muted text-[11px]">Internal Initiative</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 theme-muted font-medium">
                                    {{ $project->manager->name ?? 'Unassigned' }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if ($project->priority->value === 'urgent')
                                        <x-badge type="danger">Urgent</x-badge>
                                    @elseif ($project->priority->value === 'high')
                                        <x-badge type="warning">High</x-badge>
                                    @elseif ($project->priority->value === 'medium')
                                        <x-badge type="brand">Medium</x-badge>
                                    @else
                                        <x-badge type="neutral">Low</x-badge>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    @php $progress = $project->progress_percentage; @endphp
                                    <div class="space-y-1">
                                        <div class="flex justify-between text-[10px] font-mono">
                                            <span class="theme-muted">{{ $project->tasks->where('status.value', 'done')->count() }}/{{ $project->tasks->count() }} Tasks</span>
                                            <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $progress }}%</span>
                                        </div>
                                        <div class="w-full bg-slate-200 dark:bg-slate-700/40 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-indigo-600 dark:bg-indigo-500 h-1.5 rounded-full" style="width: {{ $progress }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono">
                                    <span class="font-bold text-slate-900 dark:text-slate-100 block">{{ $currencySymbol }}{{ number_format((float)$project->budget, 2) }}</span>
                                    <span class="text-[10px] font-semibold {{ $project->budget_variance >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $project->budget_variance >= 0 ? 'Rem: ' . $currencySymbol . number_format((float)$project->budget_variance, 2) : 'Over: -' . $currencySymbol . number_format(abs((float)$project->budget_variance), 2) }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if ($project->status->value === 'completed')
                                        <x-badge type="success">Completed</x-badge>
                                    @elseif ($project->status->value === 'in_progress')
                                        <x-badge type="warning">In Progress</x-badge>
                                    @elseif ($project->status->value === 'on_hold')
                                        <x-badge type="danger">On Hold</x-badge>
                                    @else
                                        <x-badge type="neutral">Planning</x-badge>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <a href="{{ route('projects.show', $project->id) }}" class="text-indigo-400 hover:underline font-medium text-[11px]">
                                        Workspace &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center theme-muted">
                                    No active projects registered. Click "+ Create New Project" to initiate planning.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($projects->hasPages())
                <div class="mt-3">
                    {{ $projects->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>