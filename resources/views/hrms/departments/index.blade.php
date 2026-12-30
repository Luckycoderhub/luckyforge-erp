<x-layouts.app title="Organizational Units & Designations Directory" :breadcrumbs="['HRMS' => route('hrms.dashboard'), 'Departments' => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        @include('hrms.partials.subnav')

        {{-- Header Bar --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500/20 to-indigo-500/20 text-purple-600 dark:text-purple-400 flex items-center justify-center font-bold text-xl border border-purple-500/30 shrink-0">
                    🏢
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">Enterprise Departments & Designations</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30">
                            {{ $departments->count() }} Departments
                        </span>
                    </div>
                    <p class="text-xs theme-muted mt-0.5">
                        Manage business divisions, managerial leadership, designation bands, and workforce allocation structure.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('hrms.departments.manage')
                    <button type="button" onclick="document.getElementById('create-designation-modal').classList.remove('hidden')"
                            class="theme-card border px-3.5 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                        <span>+ Add Designation</span>
                    </button>
                    <button type="button" onclick="document.getElementById('create-dept-modal').classList.remove('hidden')"
                            class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors">
                        <span>+ Add Department</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Department Cards Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($departments as $dept)
                <div class="theme-card rounded-2xl border shadow-sm flex flex-col justify-between overflow-hidden">
                    <div class="p-5 space-y-4">
                        {{-- Top Meta --}}
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 border border-indigo-500/30">
                                    {{ $dept->code }}
                                </span>
                                @if($dept->is_active)
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30">
                                        Active
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30">
                                        Inactive
                                    </span>
                                @endif
                            </div>

                            <span class="text-xs font-bold font-mono px-2 py-0.5 rounded-full bg-slate-500/10 theme-muted">
                                👥 {{ $dept->employees_count }} Staff
                            </span>
                        </div>

                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">
                                {{ $dept->name }}
                            </h2>
                            <p class="text-xs theme-muted mt-1">
                                {{ $dept->description ?: 'No operational description provided.' }}
                            </p>
                        </div>

                        {{-- Department Manager --}}
                        <div class="p-3 rounded-xl bg-black/5 dark:bg-white/5 border border-inherit flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Department Lead</div>
                                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                                    {{ $dept->manager->name ?? 'Unassigned' }}
                                </div>
                            </div>
                            @if($dept->manager)
                                <div class="w-7 h-7 rounded-full bg-indigo-600/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xs">
                                    {{ substr($dept->manager->name, 0, 1) }}
                                </div>
                            @endif
                        </div>

                        {{-- Designations List --}}
                        <div class="space-y-2 pt-2 border-t border-inherit">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold uppercase tracking-wider text-[10px] theme-muted">Role Designations</span>
                                <span class="text-[10px] font-mono theme-muted">{{ $dept->designations->count() }} roles</span>
                            </div>

                            <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                                @forelse($dept->designations as $desig)
                                    <div class="p-2 rounded-lg bg-black/5 dark:bg-white/5 border border-inherit flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $desig->name }}</span>
                                            <span class="text-[10px] font-mono theme-muted ml-1">({{ $desig->code }})</span>
                                            <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-mono font-medium">
                                                Base Package: ₹{{ number_format($desig->default_monthly_salary ?? 25000, 2) }}/mo
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] font-mono theme-muted">{{ $desig->employees_count }} assigned</span>
                                            @can('hrms.departments.manage')
                                                @if($desig->employees_count === 0)
                                                    <form method="POST" action="{{ route('hrms.designations.destroy', $desig->id) }}"
                                                          onsubmit="return confirm('Remove designation [{{ $desig->name }}]?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-slate-400 hover:text-rose-500 text-xs" title="Delete designation">
                                                            &times;
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-[11px] theme-muted italic p-2">
                                        No designations mapped to this department yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Card Footer --}}
                    @can('hrms.departments.manage')
                        <div class="p-3 bg-black/5 dark:bg-white/5 border-t border-inherit flex items-center justify-between text-xs">
                            <button type="button"
                                    onclick="openEditDeptModal({{ $dept->id }}, '{{ addslashes($dept->name) }}', '{{ addslashes($dept->code) }}', '{{ addslashes($dept->description ?? '') }}', '{{ $dept->manager_user_id }}', {{ $dept->is_active ? 'true' : 'false' }})"
                                    class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold">
                                Edit Department
                            </button>

                            @if($dept->employees_count === 0)
                                <form method="POST" action="{{ route('hrms.departments.destroy', $dept->id) }}"
                                      onsubmit="return confirm('Delete department [{{ $dept->name }}]?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline text-[11px]">
                                        Delete
                                    </button>
                                </form>
                            @else
                                <span class="text-[10px] theme-muted" title="Has assigned employees">Locked</span>
                            @endif
                        </div>
                    @endcan
                </div>
            @empty
                <div class="col-span-3 theme-card p-12 text-center rounded-2xl border">
                    <div class="text-4xl mb-2">🏢</div>
                    <div class="text-base font-bold text-slate-900 dark:text-slate-100">No departments configured yet.</div>
                    <p class="text-xs theme-muted mt-1">Create your first organizational unit to start onboarding workforce members.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Create Department Modal --}}
    @can('hrms.departments.manage')
        <div id="create-dept-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-md rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Department</h3>
                        <p class="text-xs theme-muted">Add a new operational department to the enterprise.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('create-dept-modal').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.departments.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Department Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Research & Development"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="code" required placeholder="e.g. RND" maxlength="16"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border uppercase font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Manager / Lead</label>
                            <select name="manager_user_id" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="">Select Manager...</option>
                                @foreach($managers as $mgr)
                                    <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Description</label>
                        <textarea name="description" rows="2" placeholder="Mandate and scope of this business unit..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="dept_active_create" value="1" checked class="rounded border-slate-300">
                        <label for="dept_active_create" class="text-xs font-medium text-slate-800 dark:text-slate-200">Active Department</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('create-dept-modal').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors">
                            Create Department
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Department Modal --}}
        <div id="edit-dept-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-md rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Edit Department</h3>
                        <p class="text-xs theme-muted">Update department information.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('edit-dept-modal').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form id="edit-dept-form" method="POST" action="" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Department Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" id="edit_dept_name" required
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="code" id="edit_dept_code" required maxlength="16"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border uppercase font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Manager / Lead</label>
                            <select name="manager_user_id" id="edit_dept_manager" class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                                <option value="">Select Manager...</option>
                                @foreach($managers as $mgr)
                                    <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Description</label>
                        <textarea name="description" id="edit_dept_description" rows="2"
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="edit_dept_active" value="1" class="rounded border-slate-300">
                        <label for="edit_dept_active" class="text-xs font-medium text-slate-800 dark:text-slate-200">Active Department</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('edit-dept-modal').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Create Designation Modal --}}
        <div id="create-designation-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="theme-card w-full max-w-md rounded-2xl border shadow-2xl p-6 relative">
                <div class="flex items-center justify-between pb-3 border-b">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Designation</h3>
                        <p class="text-xs theme-muted">Add a job title under an existing department.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('create-designation-modal').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('hrms.designations.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Department <span class="text-rose-500">*</span></label>
                        <select name="department_id" required class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                            <option value="">Select Department...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Designation Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" required placeholder="e.g. Senior Software Architect"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="code" required placeholder="e.g. ARCH-01" maxlength="16"
                                   class="theme-input w-full text-xs rounded-lg px-3 py-2 border uppercase font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Description</label>
                        <textarea name="description" rows="2" placeholder="Key responsibilities and role profile..."
                                  class="theme-input w-full text-xs rounded-lg px-3 py-2 border"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold theme-muted uppercase tracking-wider mb-1">Default Monthly Salary Template (₹)</label>
                        <input type="number" step="0.01" name="default_monthly_salary" value="25000.00" min="0" placeholder="e.g. 35000.00"
                               class="theme-input w-full text-xs rounded-lg px-3 py-2 border font-mono">
                        <span class="text-[10px] theme-muted">Designation base package applied during payroll when employee has no custom override.</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="desig_active_create" value="1" checked class="rounded border-slate-300">
                        <label for="desig_active_create" class="text-xs font-medium text-slate-800 dark:text-slate-200">Active Role</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t">
                        <button type="button" onclick="document.getElementById('create-designation-modal').classList.add('hidden')"
                                class="theme-card border px-4 py-2 rounded-lg text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition-colors">
                            Create Designation
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditDeptModal(id, name, code, description, managerId, isActive) {
                const form = document.getElementById('edit-dept-form');
                form.action = `/hrms/departments/${id}`;
                document.getElementById('edit_dept_name').value = name;
                document.getElementById('edit_dept_code').value = code;
                document.getElementById('edit_dept_description').value = description;
                document.getElementById('edit_dept_manager').value = managerId || '';
                document.getElementById('edit_dept_active').checked = isActive;
                document.getElementById('edit-dept-modal').classList.remove('hidden');
            }
        </script>
    @endcan
</x-layouts.app>
