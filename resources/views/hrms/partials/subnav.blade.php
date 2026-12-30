<div class="theme-card border rounded-2xl p-2 mb-6 shadow-sm bg-white dark:bg-slate-900/60 backdrop-blur-md overflow-x-auto
">
    <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none py-1 px-1 min-w-max">
        @php
            $navTabs = [
                ['route' => 'hrms.workspace', 'label' => 'My Workspace'],
                ['route' => 'hrms.dashboard', 'label' => 'Command Center', 'gate' => 'hrms.view'],
                ['route' => 'hrms.employees.index', 'label' => 'Employees', 'gate' => 'hrms.view'],
                ['route' => 'hrms.attendance.index', 'label' => 'Attendance', 'gate' => 'hrms.attendance.manage'],
                ['route' => 'hrms.shifts.index', 'label' => 'Shifts & Fences', 'gate' => 'hrms.shifts.manage'],
                ['route' => 'hrms.shifts.roster', 'label' => 'Shift Roster', 'gate' => 'hrms.shifts.manage'],
                ['route' => 'hrms.tasks.index', 'label' => 'Tasks Board', 'gate' => 'hrms.tasks.manage'],
                ['route' => 'hrms.departments.index', 'label' => 'Departments', 'gate' => 'hrms.departments.manage'],
                ['route' => 'hrms.payroll.index', 'label' => 'Statutory Payroll', 'gate' => 'hrms.payroll.manage'],
                ['route' => 'hrms.leaves.index', 'label' => 'Leave Desk'],
                ['route' => 'hrms.fines.index', 'label' => 'Fines Ledger', 'gate' => 'hrms.fines.manage'],
                ['route' => 'hrms.grievances.index', 'label' => 'Grievances'],
            ];
        @endphp

        @foreach($navTabs as $tab)
            @if(
                !isset($tab['gate'])
                || auth()->user()->can($tab['gate'])
                || ($tab['route'] === 'hrms.tasks.index' && auth()->user()->can('hrms.view'))
                || auth()->user()->isAdmin()
                || ($tab['route'] !== 'hrms.tasks.index' && auth()->user()->hasRole('hr_manager'))
            )
                @php $isActive = request()->routeIs($tab['route'] . '*'); @endphp
                <a href="{{ route($tab['route']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-all whitespace-nowrap {{ $isActive ? 'bg-indigo-600 text-white shadow-md shadow-indigo-500/20 font-bold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60' }}">
                    {{ $tab['label'] }}
                </a>
            @endif
        @endforeach
    </div>
</div>
