<x-layouts.app title="Employee Directory & Workforce Registry" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Employees' => '']">
    <div class="space-y-4">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">Workforce Profiles &amp; Master Directory</h2>
                <p class="text-[11px] theme-muted">Manage staff profiles, department assignments, statutory records, and system user bindings</p>
            </div>

            <div class="flex items-center gap-2">
                @can('hrms.employees.manage')
                    <form method="POST" action="{{ route('hrms.employees.sync-users') }}" class="inline-block" onsubmit="return confirm('Map and synchronize all unlinked ERP users into employees?')">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 theme-card border hover:bg-black/5 dark:hover:bg-white/5 text-slate-800 dark:text-slate-200 font-medium px-3 py-1.5 rounded-md text-xs transition-colors cursor-pointer" title="Auto-map unlinked users into workforce directory">
                            <span>⚡ Sync Unlinked ERP Users</span>
                        </button>
                    </form>
                    <a href="{{ route('hrms.employees.create') }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded-md text-xs shadow-xs transition-colors">
                        <span>+ Register Employee</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Panel --}}
        <div class="theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('hrms.employees.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs">
                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Search Staff</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, EMP code, email..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Department</label>
                    <select name="department_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Status</label>
                    <select name="status" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1">Employment Type</label>
                    <select name="employment_type" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Types</option>
                        @foreach ($employmentTypes as $et)
                            <option value="{{ $et->value }}" {{ request('employment_type') === $et->value ? 'selected' : '' }}>
                                {{ $et->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs transition-colors flex-1 cursor-pointer">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'department_id', 'status', 'employment_type']))
                        <a href="{{ route('hrms.employees.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Employees Table --}}
        <x-card>
            <div class="erp-table-scroll">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Employee</th>
                            <th class="py-2.5 px-3">Department &amp; Title</th>
                            <th class="py-2.5 px-3">Contact</th>
                            <th class="py-2.5 px-3">Reporting Manager</th>
                            <th class="py-2.5 px-3">Contract</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($employees as $emp)
                            <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 font-bold text-xs flex items-center justify-center shrink-0 border border-indigo-500/30">
                                            @if($emp->avatar_url)
                                                <img src="{{ $emp->avatar_url }}" alt="{{ $emp->full_name }}" class="w-full h-full rounded-full object-cover">
                                            @else
                                                {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) }}
                                            @endif
                                        </div>
                                        <div>
                                            <a href="{{ route('hrms.employees.show', $emp->id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400 block">
                                                {{ $emp->full_name }}
                                            </a>
                                            <span class="font-mono text-[10.5px] text-indigo-600 dark:text-indigo-400 font-semibold">{{ $emp->employee_code }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-medium text-slate-800 dark:text-slate-200 block">{{ $emp->department->name ?? '—' }}</span>
                                    <span class="theme-muted text-[11px] block">{{ $emp->designation->name ?? '—' }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <a href="mailto:{{ $emp->email }}" class="text-indigo-600 dark:text-indigo-400 hover:underline block">{{ $emp->email }}</a>
                                    <span class="theme-muted font-mono text-[10.5px]">{{ $emp->phone ?? '—' }}</span>
                                </td>
                                <td class="py-2.5 px-3 text-[11px]">
                                    @if($emp->reportingManager)
                                        <a href="{{ route('hrms.employees.show', $emp->reportingManager->id) }}" class="text-slate-700 dark:text-slate-300 hover:underline font-medium">
                                            {{ $emp->reportingManager->full_name }}
                                        </a>
                                    @else
                                        <span class="theme-muted italic">None (Executive)</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $emp->employment_type->badgeClass() }}">
                                        {{ $emp->employment_type->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $emp->status->badgeClass() }}">
                                        {{ $emp->status->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <a href="{{ route('hrms.employees.show', $emp->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px] mr-2">
                                        View 360° &rarr;
                                    </a>
                                    @can('hrms.employees.manage')
                                        <a href="{{ route('hrms.employees.edit', $emp->id) }}" class="theme-muted hover:text-slate-800 dark:hover:text-slate-200 text-[11px] font-medium mr-2">
                                            Edit
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center theme-muted text-xs">
                                    No employees found matching the given filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($employees->hasPages())
                <div class="mt-3">
                    {{ $employees->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
