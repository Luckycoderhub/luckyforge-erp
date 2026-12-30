<x-layouts.app title="User Role Management & Security" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'User Directory' => '']">
    {{-- Self-contained styles (same tokens as the role matrix page) --}}
    <style>
        .rm{--ln:rgb(100 116 139 / .18);--ac:99 102 241;display:flex;flex-direction:column;gap:10px;font-size:11.5px;line-height:1.35}
        .rm svg{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        /* Cards + toolbar */
        .rm-card{border:1px solid var(--ln);border-radius:12px;overflow:hidden;box-shadow:0 1px 2px rgb(15 23 42 / .05),0 8px 24px -14px rgb(15 23 42 / .2)}
        .rm-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px}
        .rm-head{display:flex;align-items:center;gap:10px;min-width:0}
        .rm-ico{flex:none;width:30px;height:30px;border-radius:9px;display:grid;place-items:center;color:rgb(var(--ac));background:linear-gradient(135deg,rgb(var(--ac) / .18),rgb(168 85 247 / .12))}
        .rm-ico svg{width:16px;height:16px}
        .rm-title{font-size:13px;font-weight:600;letter-spacing:-.01em}
        .rm-sub{margin-top:1px;font-size:10.5px}
        .rm-tools{display:flex;flex-wrap:wrap;align-items:center;gap:8px}

        /* Filter panel (visibility is still driven by the Tailwind "hidden" class) */
        .rm-filter{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;padding:10px 12px}
        .rm-grow{flex:1;min-width:220px}
        .rm-sel{width:224px;min-width:180px}
        .rm-acts{display:flex;align-items:center;gap:8px}
        .rm-label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:600}
        .rm-field{width:100%;height:28px;padding:0 10px;border-radius:8px;font-size:11.5px;transition:border-color .15s,box-shadow .15s}
        .rm-field:focus{outline:0;border-color:rgb(var(--ac) / .7);box-shadow:0 0 0 3px rgb(var(--ac) / .16)}

        /* Buttons */
        .rm-btn{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 11px;border-radius:8px;border:1px solid var(--ln);font-size:11.5px;font-weight:500;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s,transform .1s}
        .rm-btn svg{width:13px;height:13px}
        .rm-btn:hover{border-color:rgb(var(--ac) / .5);background-color:rgb(var(--ac) / .07)}
        .rm-btn:active{transform:scale(.97)}
        .rm-btn:focus-visible,.rm-x:focus-visible{outline:2px solid rgb(var(--ac));outline-offset:2px}
        .rm-btn-pri{border-color:transparent;color:#fff;background:linear-gradient(180deg,#6366f1,#4f46e5);box-shadow:0 1px 2px rgb(79 70 229 / .35),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-pri:hover{border-color:transparent;background:linear-gradient(180deg,#6d70f5,#4f46e5);box-shadow:0 4px 12px -3px rgb(79 70 229 / .55),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-pur{border-color:transparent;color:#fff;background:linear-gradient(180deg,#a855f7,#9333ea);box-shadow:0 1px 2px rgb(147 51 234 / .35),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-pur:hover{border-color:transparent;background:linear-gradient(180deg,#b06cf8,#9333ea);box-shadow:0 4px 12px -3px rgb(147 51 234 / .55),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-soft,.rm-btn-amb{--a:var(--ac);height:26px;padding:0 10px;font-size:11px;border-color:rgb(var(--a) / .25);color:rgb(var(--a));color:color-mix(in srgb,rgb(var(--a)) 70%,currentColor);background:rgb(var(--a) / .08)}
        .rm-btn-amb{--a:245 158 11}
        .rm-btn-soft:hover,.rm-btn-amb:hover{border-color:rgb(var(--a) / .5);background:rgb(var(--a) / .16)}

        /* Users table */
        .rm-scroll{overflow-x:auto}
        .rm-t{width:100%;border-collapse:collapse}
        .rm-t th{padding:9px 14px;text-align:left;font-size:10.5px;font-weight:600;white-space:nowrap;background:rgb(100 116 139 / .08);border-bottom:1px solid var(--ln)}
        .rm-t td{padding:8px 14px;vertical-align:middle;border-bottom:1px solid var(--ln);transition:box-shadow .15s}
        .rm-t tbody tr:last-child td{border-bottom:0}
        .rm-t .r{text-align:right}
        .rm-t .nw{white-space:nowrap}
        .rm-t .rm-emp{padding:32px 14px;text-align:center}
        .rm-row:hover td{box-shadow:inset 0 0 0 999px rgb(var(--ac) / .05)}
        .rm-who{display:flex;align-items:center;gap:9px}
        .rm-av{flex:none;display:grid;place-items:center;width:26px;height:26px;border-radius:50%;font-size:10.5px;font-weight:600;color:rgb(var(--ac));background:linear-gradient(135deg,rgb(var(--ac) / .2),rgb(168 85 247 / .14))}
        .rm-name{font-weight:500}
        .rm-you{padding:0 7px;border-radius:999px;font-size:9.5px;font-weight:600;color:rgb(var(--ac));background:rgb(var(--ac) / .12)}
        .rm-badges{display:flex;flex-wrap:wrap;gap:4px}
        .rm-badge{padding:1px 8px;border-radius:6px;font-size:10.5px;font-weight:600;line-height:1.5}
        .rm-none{font-size:10.5px;font-style:italic}
        .rm-tag{display:inline-flex;align-items:center;gap:5px;padding:1px 8px;border-radius:6px;font-size:10.5px;font-weight:500;background:rgb(100 116 139 / .1)}
        .rm-tag i{width:6px;height:6px;border-radius:50%;background:#10b981}
        .rm-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px}
        .rm-pg{padding:10px 12px;border-top:1px solid var(--ln)}

        /* Custom checkbox */
        .rm-cb{appearance:none;-webkit-appearance:none;flex:none;width:15px;height:15px;margin:2px 0 0;border:1.5px solid rgb(100 116 139 / .5);border-radius:5px;background:transparent center/10px no-repeat;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s,transform .1s}
        .rm-cb:hover{border-color:rgb(var(--ac));box-shadow:0 0 0 3px rgb(var(--ac) / .12)}
        .rm-cb:checked{border-color:#6366f1;background-color:#6366f1;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='white' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M3.5 8.5l3 3 6-7'/%3E%3C/svg%3E")}
        .rm-cb:active{transform:scale(.85)}
        .rm-cb:focus-visible{outline:2px solid rgb(var(--ac));outline-offset:2px}

        /* Assign-roles modal (open/close still toggles the "hidden" class) */
        .rm-back{animation:rm-fade .18s ease both}
        .rm-dlg{width:100%;max-width:400px;padding:16px;border:1px solid var(--ln);border-radius:14px;box-shadow:0 24px 60px -12px rgb(15 23 42 / .45);animation:rm-pop .22s cubic-bezier(.2,.8,.2,1) both}
        .rm-dh{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:12px}
        .rm-dh h3{font-size:13px;font-weight:600;letter-spacing:-.01em}
        .rm-tu{margin-top:2px;font-size:11px;font-weight:500}
        .rm-x{display:grid;place-items:center;width:24px;height:24px;border-radius:7px;font-size:16px;line-height:1;transition:background-color .15s}
        .rm-x:hover{background:rgb(100 116 139 / .15)}
        .rm-form{display:flex;flex-direction:column;gap:10px}
        .rm-list{display:flex;flex-direction:column;gap:6px;max-height:260px;overflow-y:auto;padding-right:2px;scrollbar-width:thin;scrollbar-color:rgb(100 116 139 / .4) transparent}
        .rm-opt{display:flex;align-items:flex-start;gap:10px;padding:8px 10px;border:1px solid var(--ln);border-radius:10px;cursor:pointer;user-select:none;transition:background-color .15s,border-color .15s}
        .rm-opt:hover{background:rgb(var(--ac) / .05)}
        .rm-opt:has(input:checked){border-color:rgb(var(--ac) / .5);background:rgb(var(--ac) / .08)}
        .rm-opt-b{flex:1;min-width:0}
        .rm-opt-t{display:flex;align-items:center;justify-content:space-between;gap:6px}
        .rm-sys{font-size:9.5px}
        .rm-opt-d{margin-top:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:10.5px;line-height:1.5}
        .rm-act{display:flex;align-items:center;justify-content:flex-end;gap:8px;padding-top:10px;border-top:1px solid var(--ln)}

        @keyframes rm-fade{from{opacity:0}}
        @keyframes rm-pop{from{opacity:0;transform:translateY(8px) scale(.97)}}
        @media (prefers-reduced-motion:reduce){.rm *{animation:none!important;transition:none!important}}
    </style>

    <div class="rm">
        {{-- Search & Action Bar --}}
        <div class="rm-card theme-card">
            <div class="rm-bar">
                <div class="rm-head">
                    <div class="rm-ico">
                        <x-animated-icon name="users" size="16" interaction="hover-replay" class="text-indigo-400" />
                    </div>
                    <div>
                        <h2 class="rm-title">Staff & Security Directory</h2>
                        <p class="rm-sub theme-muted">Manage system users, assigned security roles, and admin impersonation</p>
                    </div>
                </div>

                <div class="rm-tools">
                    <x-filter-button target="users-filter-panel" :active="request()->hasAny(['search', 'role'])" :count="count(array_filter([request('search'), request('role')]))" />
                    @can('admin.users.manage')
                        <button type="button" onclick="document.getElementById('create-user-modal').classList.remove('hidden')" class="rm-btn rm-btn-pri">
                            <x-animated-icon name="user" size="14" interaction="hover-replay" class="text-white" />
                            <span>Add New User</span>
                        </button>
                    @endcan
                    @can('admin.roles.manage')
                        <a href="{{ route('admin.roles.index') }}" class="rm-btn rm-btn-pur">
                            <x-animated-icon name="shield" size="14" interaction="hover-replay" class="text-purple-400" />
                            <span>Role & Permission Matrix</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Collapsible Filter Panel --}}
        <div id="users-filter-panel" class="{{ request()->hasAny(['search', 'role']) ? '' : 'hidden' }} theme-card rm-card">
            <form method="GET" action="{{ route('admin.users.index') }}" class="rm-filter">
                <div class="rm-grow">
                    <label class="rm-label theme-muted">Search Staff</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search staff by name or email..." class="theme-input rm-field">
                </div>
                <div class="rm-sel">
                    <label class="rm-label theme-muted">Security Role</label>
                    <select name="role" class="theme-input rm-field">
                        <option value="">All Security Roles</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->slug }}" {{ $roleFilter === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rm-acts">
                    <button type="submit" class="rm-btn rm-btn-pri">Filter</button>
                    @if ($search || $roleFilter)
                        <a href="{{ route('admin.users.index') }}" class="rm-btn theme-card theme-muted">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Users & Roles Table --}}
        <div class="rm-card theme-card">
            <div class="rm-scroll">
                <table class="rm-t">
                    <thead class="theme-muted">
                        <tr>
                            <th>Staff Member</th>
                            <th>Work Email</th>
                            <th>Active Roles</th>
                            <th>Legacy Role</th>
                            <th class="r">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="rm-row">
                                <td class="nw">
                                    <div class="rm-who">
                                        <div class="rm-av">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                        <span class="rm-name">{{ $user->name }}</span>
                                        @if ($user->id === auth()->id())
                                            <span class="rm-you">You</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="nw theme-muted">{{ $user->email }}</td>
                                <td>
                                    <div class="rm-badges">
                                        @forelse ($user->roles as $userRole)
                                            <span class="rm-badge border {{ $userRole->badgeClasses() }}">{{ $userRole->name }}</span>
                                        @empty
                                            <span class="rm-none theme-muted">No RBAC role assigned</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <span class="rm-tag theme-muted">{{ $user->role instanceof \App\Enums\Role ? $user->role->label() : ($user->role ?: 'None') }}</span>
                                </td>
                                <td class="nw r">
                                    <div class="rm-actions">
                                        @can('admin.users.manage')
                                            <a href="{{ route('admin.users.edit', $user->id) }}"
                                               class="rm-btn rm-btn-soft"
                                               title="Edit user and role assignments">
                                                Edit
                                            </a>

                                            <button type="button"
                                                    onclick="openUserRoleModal({{ $user->id }}, '{{ addslashes($user->name) }}', {{ json_encode($user->roles->pluck('id')) }})"
                                                    class="rm-btn rm-btn-soft"
                                                    title="Assign security roles">
                                                Roles
                                            </button>

                                            <button type="button"
                                                    onclick="openResetPasswordModal({{ $user->id }}, '{{ addslashes($user->name) }}')"
                                                    class="rm-btn rm-btn-soft"
                                                    title="Reset password for {{ $user->name }}">
                                                Password
                                            </button>

                                            @if ($user->id !== auth()->id())
                                                <form method="POST" action="{{ route('admin.users.impersonate', $user->id) }}" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            title="Log in as {{ $user->name }} to view the ERP with their permissions"
                                                            class="rm-btn rm-btn-amb">
                                                        <svg viewBox="0 0 24 24"><path d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                                                        <span>Impersonate</span>
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" class="inline" onsubmit="return confirm('Permanently delete staff user [{{ addslashes($user->name) }}]? This action cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            title="Delete user {{ $user->name }}"
                                                            class="rm-btn rm-btn-soft text-rose-500 hover:text-rose-600 hover:border-rose-300">
                                                        <svg viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        <span>Delete</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="rm-tag theme-muted"><i></i>Active</span>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="rm-emp theme-muted">
                                    No staff users found matching your search query.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="rm-pg">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        {{-- User Role Assignment Modal --}}
        <div id="user-role-modal" class="rm-back fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="rm-dlg theme-card">
                <div class="rm-dh">
                    <div>
                        <h3>Assign Roles</h3>
                        <p id="modal-user-name" class="rm-tu"></p>
                    </div>
                    <button type="button" onclick="document.getElementById('user-role-modal').classList.add('hidden')" class="rm-x theme-muted" aria-label="Close">&times;</button>
                </div>

                <form id="user-role-form" method="POST" action="" class="rm-form">
                    @csrf
                    @method('PUT')

                    <div class="rm-list">
                        @foreach ($roles as $r)
                            <label class="rm-opt">
                                <input type="checkbox"
                                       name="roles[]"
                                       value="{{ $r->id }}"
                                       id="user-role-chk-{{ $r->id }}"
                                       class="rm-cb user-role-checkbox">
                                <div class="rm-opt-b">
                                    <div class="rm-opt-t">
                                        <span class="rm-badge border {{ $r->badgeClasses() }}">{{ $r->name }}</span>
                                        @if ($r->is_system)
                                            <span class="rm-sys theme-muted">System Core</span>
                                        @endif
                                    </div>
                                    <p class="rm-opt-d theme-muted">{{ $r->description }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="rm-act">
                        <button type="button" onclick="document.getElementById('user-role-modal').classList.add('hidden')" class="rm-btn theme-card">Cancel</button>
                        <button type="submit" class="rm-btn rm-btn-pri">Save Assignments</button>
                    </div>
                </form>
            </div>
        </div>
        {{-- Create New User Modal --}}
        <div id="create-user-modal" class="rm-back fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="rm-dlg theme-card max-w-md w-full">
                <div class="rm-dh">
                    <div>
                        <h3 class="text-sm font-semibold">Add New Staff User</h3>
                        <p class="rm-tu theme-muted">Create system account and configure initial permissions</p>
                    </div>
                    <button type="button" onclick="document.getElementById('create-user-modal').classList.add('hidden')" class="rm-x theme-muted" aria-label="Close">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" class="rm-form space-y-3">
                    @csrf

                    <div>
                        <label class="rm-label theme-muted">Full Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. John Doe" class="theme-input rm-field">
                    </div>

                    <div>
                        <label class="rm-label theme-muted">Work Email Address <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" required placeholder="john.doe@company.com" class="theme-input rm-field">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="rm-label theme-muted">Password <span class="text-rose-500">*</span></label>
                            <input type="password" name="password" required minlength="8" placeholder="Min 8 chars" class="theme-input rm-field">
                        </div>
                        <div>
                            <label class="rm-label theme-muted">Confirm Password <span class="text-rose-500">*</span></label>
                            <input type="password" name="password_confirmation" required minlength="8" placeholder="Repeat password" class="theme-input rm-field">
                        </div>
                    </div>

                    <div>
                        <label class="rm-label theme-muted">Primary Security Role (Dropdown)</label>
                        <select name="role" class="theme-input rm-field mb-2">
                            <option value="">-- Choose Role (Includes HR Manager) --</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->slug }}">{{ $r->name }} ({{ $r->slug }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="rm-label theme-muted">Assign Additional Security Roles</label>
                        <div class="rm-list max-h-36">
                            @foreach ($roles as $r)
                                <label class="rm-opt">
                                    <input type="checkbox" name="roles[]" value="{{ $r->id }}" class="rm-cb">
                                    <div class="rm-opt-b">
                                        <div class="rm-opt-t">
                                            <span class="rm-badge border {{ $r->badgeClasses() }}">{{ $r->name }}</span>
                                            @if ($r->is_system)
                                                <span class="rm-sys theme-muted">System Core</span>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="rm-act pt-3">
                        <button type="button" onclick="document.getElementById('create-user-modal').classList.add('hidden')" class="rm-btn theme-card">Cancel</button>
                        <button type="submit" class="rm-btn rm-btn-pri">Create Staff Account</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Reset Password Modal --}}
        <div id="reset-password-modal" class="rm-back fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="rm-dlg theme-card max-w-sm w-full">
                <div class="rm-dh">
                    <div>
                        <h3 class="text-sm font-semibold">Reset Staff Password</h3>
                        <p id="reset-password-user-name" class="rm-tu theme-muted"></p>
                    </div>
                    <button type="button" onclick="document.getElementById('reset-password-modal').classList.add('hidden')" class="rm-x theme-muted" aria-label="Close">&times;</button>
                </div>

                <form id="reset-password-form" method="POST" action="" class="rm-form space-y-3">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="rm-label theme-muted">New Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required minlength="8" placeholder="Min 8 characters" class="theme-input rm-field">
                    </div>

                    <div>
                        <label class="rm-label theme-muted">Confirm New Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Repeat new password" class="theme-input rm-field">
                    </div>

                    <div class="rm-act pt-3">
                        <button type="button" onclick="document.getElementById('reset-password-modal').classList.add('hidden')" class="rm-btn theme-card">Cancel</button>
                        <button type="submit" class="rm-btn rm-btn-pri">Update Credentials</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openUserRoleModal(userId, userName, assignedRoleIds) {
            const modal = document.getElementById('user-role-modal');
            const form = document.getElementById('user-role-form');
            const nameEl = document.getElementById('modal-user-name');

            form.action = `{{ url('/admin/users') }}/${userId}/roles`;
            nameEl.textContent = `Target User: ${userName}`;

            document.querySelectorAll('.user-role-checkbox').forEach(cb => {
                const roleId = parseInt(cb.value);
                cb.checked = assignedRoleIds.includes(roleId);
            });

            modal.classList.remove('hidden');
        }

        function openResetPasswordModal(userId, userName) {
            const modal = document.getElementById('reset-password-modal');
            const form = document.getElementById('reset-password-form');
            const nameEl = document.getElementById('reset-password-user-name');

            form.action = `{{ url('/admin/users') }}/${userId}/password`;
            nameEl.textContent = `Target User: ${userName}`;

            form.reset();
            modal.classList.remove('hidden');
        }
    </script>
</x-layouts.app>