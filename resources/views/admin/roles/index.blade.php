<x-layouts.app title="Role & Permission Access Matrix" :breadcrumbs="['Administration' => route('admin.settings.edit'), 'Security Roles' => '']">
    @php
        $swatches = [
            'indigo'  => ['#6366f1', 'Standard corporate'],
            'emerald' => ['#10b981', 'Logistics / warehouse'],
            'amber'   => ['#f59e0b', 'Procurement / purchasing'],
            'purple'  => ['#a855f7', 'Executive / management'],
            'blue'    => ['#3b82f6', 'Sales & commercial'],
            'rose'    => ['#f43f5e', 'Quality & auditing'],
        ];
    @endphp

    {{-- Self-contained styles: translucent slate/indigo tones work in light and dark themes --}}
    <style>
        .rm{--ln:rgb(100 116 139 / .18);--ac:99 102 241;display:flex;flex-direction:column;gap:10px;font-size:11.5px;line-height:1.35}
        .rm svg{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .rm-ac{font-weight:600;color:rgb(var(--ac));color:color-mix(in srgb,rgb(var(--ac)) 70%,currentColor)}
        .rm-sup{font-weight:600;color:#a855f7;color:color-mix(in srgb,#a855f7 75%,currentColor)}
        .rm-mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace}

        /* Cards + toolbar */
        .rm-card{border:1px solid var(--ln);border-radius:12px;overflow:hidden;box-shadow:0 1px 2px rgb(15 23 42 / .05),0 8px 24px -14px rgb(15 23 42 / .2)}
        .rm-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px}
        .rm-head{display:flex;align-items:center;gap:10px;min-width:0}
        .rm-ico{flex:none;width:30px;height:30px;border-radius:9px;display:grid;place-items:center;color:rgb(var(--ac));background:linear-gradient(135deg,rgb(var(--ac) / .18),rgb(168 85 247 / .12))}
        .rm-ico svg{width:16px;height:16px}
        .rm-title{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-size:13px;font-weight:600;letter-spacing:-.01em}
        .rm-sub{margin-top:1px;font-size:10.5px}
        .rm-chip{padding:1px 7px;border-radius:999px;font-size:9.5px;font-weight:600;letter-spacing:0;color:rgb(var(--ac));background:rgb(var(--ac) / .1)}
        .rm-tools{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
        .rm-search{position:relative;width:200px}
        .rm-search svg{position:absolute;left:9px;top:50%;width:13px;height:13px;margin-top:-6.5px;pointer-events:none}
        .rm-search .rm-field{padding-left:28px}

        /* Fields + buttons */
        .rm-field{width:100%;height:28px;padding:0 10px;border-radius:8px;font-size:11.5px;transition:border-color .15s,box-shadow .15s}
        textarea.rm-field{height:auto;padding:6px 10px;resize:vertical}
        .rm-field:focus{outline:0;border-color:rgb(var(--ac) / .7);box-shadow:0 0 0 3px rgb(var(--ac) / .16)}
        .rm-btn{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 11px;border-radius:8px;border:1px solid var(--ln);font-size:11.5px;font-weight:500;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s,transform .1s}
        .rm-btn svg{width:13px;height:13px}
        .rm-btn:hover{border-color:rgb(var(--ac) / .5);background-color:rgb(var(--ac) / .07)}
        .rm-btn:active{transform:scale(.97)}
        .rm-btn:focus-visible,.rm-edit:focus-visible,.rm-x:focus-visible{outline:2px solid rgb(var(--ac));outline-offset:2px}
        .rm-btn-pri{border-color:transparent;color:#fff;background:linear-gradient(180deg,#6366f1,#4f46e5);box-shadow:0 1px 2px rgb(79 70 229 / .35),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-pri:hover{border-color:transparent;background:linear-gradient(180deg,#6d70f5,#4f46e5);box-shadow:0 4px 12px -3px rgb(79 70 229 / .55),inset 0 1px 0 rgb(255 255 255 / .18)}
        .rm-btn-del{border-color:transparent;color:#f43f5e;background:rgb(244 63 94 / .1)}
        .rm-btn-del:hover{border-color:transparent;background:rgb(244 63 94 / .18)}

        /* Status pill */
        .rm-pill{--s:16 185 129;display:inline-flex;align-items:center;gap:6px;height:24px;max-width:240px;padding:0 10px;border:1px solid rgb(var(--s) / .25);border-radius:999px;font-size:10.5px;font-weight:500;color:rgb(var(--s));color:color-mix(in srgb,rgb(var(--s)) 70%,currentColor);background:rgb(var(--s) / .1);transition:background-color .2s,border-color .2s}
        .rm-pill[data-state=busy]{--s:245 158 11}
        .rm-pill[data-state=err]{--s:244 63 94}
        .rm-pill i{flex:none;width:6px;height:6px;border-radius:50%;background:rgb(var(--s))}
        .rm-pill[data-state=busy] i{animation:rm-pulse .8s ease-in-out infinite}
        .rm-pill span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

        /* Matrix table: opaque sticky cells inherit the card surface */
        .rm-scroll{overflow:auto;max-height:calc(100vh - 190px);background:inherit;scrollbar-width:thin;scrollbar-color:rgb(100 116 139 / .4) transparent}
        .rm-t{width:100%;min-width:max-content;border-collapse:separate;border-spacing:0;background:inherit}
        .rm-t thead,.rm-t tbody,.rm-t tr{background:inherit}
        .rm-t th,.rm-t td{padding:6px 10px;text-align:center;vertical-align:middle;background-color:inherit;border-right:1px solid var(--ln);border-bottom:1px solid var(--ln)}
        .rm-t th:last-child,.rm-t td:last-child{border-right:0}
        .rm-t th{position:sticky;top:0;z-index:20;padding:8px 10px;background-image:linear-gradient(rgb(100 116 139 / .09),rgb(100 116 139 / .09))}
        .rm-t .c1{position:sticky;left:0;z-index:10;min-width:250px;text-align:left}
        .rm-t th.c1{z-index:30}
        .rm-t th.rl{min-width:112px}
        .rm-h{font-size:10.5px;font-weight:600}
        .rm-nm{display:flex;align-items:center;justify-content:space-between;gap:8px;max-width:280px}
        .rm-nm b{overflow:hidden;font-weight:500;text-overflow:ellipsis;white-space:nowrap}
        .rm-slug{flex:none;padding:1px 6px;border-radius:5px;font:500 9.5px ui-monospace,SFMono-Regular,Menlo,monospace;background:rgb(100 116 139 / .12)}
        .rm-desc{max-width:280px;margin-top:1px;overflow:hidden;font-size:10px;text-overflow:ellipsis;white-space:nowrap}
        .rm-mod td{padding:6px 12px;text-align:left;border-right:0;background-image:linear-gradient(rgb(var(--ac) / .07),rgb(var(--ac) / .07))}
        .rm-mh{display:flex;align-items:center;gap:8px;font-size:11px}
        .rm-mh i{width:6px;height:6px;border-radius:50%;background:rgb(var(--ac))}
        .rm-mh small{font-size:10px}
        .rm-row td{transition:box-shadow .15s}
        .rm-row:hover td{box-shadow:inset 0 0 0 999px rgb(var(--ac) / .06)}
        .rm-empty td{padding:28px 10px;border:0}

        /* Role column header */
        .rm-role{display:flex;flex-direction:column;align-items:center;gap:4px}
        .rm-role>div{display:flex;align-items:center;gap:4px}
        .rm-badge{padding:1px 8px;border-radius:6px;font-size:10.5px;font-weight:600;line-height:1.5}
        .rm-meta{gap:8px!important;font-size:9.5px;font-variant-numeric:tabular-nums;white-space:nowrap}
        .rm-edit{display:grid;place-items:center;width:18px;height:18px;border-radius:6px;opacity:.5;transition:opacity .15s,background-color .15s,color .15s}
        .rm-edit:hover{opacity:1;color:rgb(var(--ac));background:rgb(var(--ac) / .12)}
        .rm-edit svg{width:11px;height:11px}
        .rm-lock{display:inline-grid;place-items:center;width:17px;height:17px;border-radius:6px;font-size:10px;font-weight:700;color:#a855f7;background:rgb(168 85 247 / .12)}

        /* Custom checkbox */
        .rm-cb{appearance:none;-webkit-appearance:none;display:inline-block;vertical-align:middle;width:15px;height:15px;margin:0;border:1.5px solid rgb(100 116 139 / .5);border-radius:5px;background:transparent center/10px no-repeat;cursor:pointer;transition:background-color .15s,border-color .15s,box-shadow .15s,transform .1s}
        .rm-cb:hover{border-color:rgb(var(--ac));box-shadow:0 0 0 3px rgb(var(--ac) / .12)}
        .rm-cb:checked{border-color:#6366f1;background-color:#6366f1;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='white' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M3.5 8.5l3 3 6-7'/%3E%3C/svg%3E")}
        .rm-cb:active{transform:scale(.85)}
        .rm-cb:focus-visible{outline:2px solid rgb(var(--ac));outline-offset:2px}
        .rm-cb:disabled{opacity:.5;cursor:progress}
        .f-on{animation:rm-on .7s ease-out}
        .f-off{animation:rm-off .7s ease-out}

        /* Footer legend */
        .rm-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:7px 12px;border-top:1px solid var(--ln);background:rgb(100 116 139 / .06);font-size:10.5px}
        .rm-leg{display:flex;flex-wrap:wrap;align-items:center;gap:14px}
        .rm-leg span{display:inline-flex;align-items:center;gap:5px}

        /* Modals */
        .rm-modal{position:fixed;inset:0;z-index:50;display:none;align-items:center;justify-content:center;padding:16px;background:rgb(15 23 42 / .5);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);animation:rm-fade .18s ease both}
        .rm-modal.is-open{display:flex}
        .rm-dlg{width:100%;max-width:380px;padding:16px;border:1px solid var(--ln);border-radius:14px;box-shadow:0 24px 60px -12px rgb(15 23 42 / .45);animation:rm-pop .22s cubic-bezier(.2,.8,.2,1) both}
        .rm-dh{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
        .rm-dh h3{font-size:13px;font-weight:600;letter-spacing:-.01em}
        .rm-x{display:grid;place-items:center;width:24px;height:24px;border-radius:7px;font-size:16px;line-height:1;transition:background-color .15s}
        .rm-x:hover{background:rgb(100 116 139 / .15)}
        .rm-form{display:flex;flex-direction:column;gap:10px}
        .rm-label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:600}
        .rm-act{display:flex;align-items:center;justify-content:flex-end;gap:8px;padding-top:10px;border-top:1px solid var(--ln)}
        .rm-act.between{justify-content:space-between}
        .rm-sws{display:flex;gap:10px;padding:3px}
        .rm-sw{position:relative;cursor:pointer}
        .rm-sw input{position:absolute;inset:0;margin:0;opacity:0;cursor:pointer}
        .rm-sw span{display:block;width:22px;height:22px;border-radius:50%;background:var(--c);box-shadow:inset 0 0 0 1px rgb(0 0 0 / .08);transition:transform .15s}
        .rm-sw:hover span{transform:scale(1.12)}
        .rm-sw input:checked+span{outline:2px solid var(--c);outline-offset:2px}
        .rm-sw input:focus-visible+span{box-shadow:0 0 0 4px rgb(var(--ac) / .35)}

        @keyframes rm-fade{from{opacity:0}}
        @keyframes rm-pop{from{opacity:0;transform:translateY(8px) scale(.97)}}
        @keyframes rm-pulse{50%{opacity:.3}}
        @keyframes rm-on{from{box-shadow:inset 0 0 0 999px rgb(16 185 129 / .28)}}
        @keyframes rm-off{from{box-shadow:inset 0 0 0 999px rgb(244 63 94 / .24)}}
        @media (prefers-reduced-motion:reduce){.rm *{animation:none!important;transition:none!important}}
    </style>

    <div class="rm">
        {{-- Toolbar --}}
        <div class="rm-card theme-card">
            <div class="rm-bar">
                <div class="rm-head">
                    <div class="rm-ico">
                        <x-animated-icon name="shield" size="18" interaction="hover-replay" class="text-indigo-400" />
                    </div>
                    <div>
                        <h2 class="rm-title">
                            <span>Role-Permission Matrix</span>
                            <span class="rm-chip">2D Interactive Grid</span>
                            <span class="rm-chip">{{ count($roles) }} roles</span>
                            <span class="rm-chip">{{ $permissionsByModule->count() }} modules</span>
                        </h2>
                        <p class="rm-sub theme-muted">Tick a box to grant or revoke an ability. Changes apply instantly.</p>
                    </div>
                </div>

                <div class="rm-tools">
                    <div class="rm-search">
                        <svg viewBox="0 0 24 24" class="theme-muted"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" id="matrix-search-input" placeholder="Filter abilities or slugs…" autocomplete="off" oninput="filterMatrix(this.value)" class="theme-input rm-field">
                    </div>

                    <div id="matrix-status-pill" class="rm-pill" data-state="ok" role="status" aria-live="polite">
                        <i></i><span id="matrix-status-text">Synced</span>
                    </div>

                    @can('admin.roles.manage')
                    <button type="button" onclick="rmOpen('create-role-modal')" class="rm-btn rm-btn-pri">
                        <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                        <span>New role</span>
                    </button>
                    @endcan

                    <a href="{{ route('admin.users.index') }}" class="rm-btn theme-card">
                        <x-animated-icon name="users" size="14" interaction="hover-replay" class="text-slate-400" />
                        <span>User roles</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Matrix --}}
        <div class="rm-card theme-card">
            <div class="rm-scroll">
                <table class="rm-t">
                    <thead>
                        <tr>
                            <th scope="col" class="c1">
                                <div class="rm-nm">
                                    <span class="rm-h theme-muted">Module and ability</span>
                                    <span class="rm-chip">{{ $permissionsByModule->flatten()->count() }} total</span>
                                </div>
                            </th>

                            @foreach ($roles as $role)
                                <th scope="col" class="rl">
                                    <div class="rm-role">
                                        <div>
                                            <span class="rm-badge border {{ $role->badgeClasses() }}">{{ $role->name }}</span>
                                            @if (!$role->is_system)
                                                <button type="button" class="rm-edit theme-muted"
                                                        onclick="openEditRoleModal({{ json_encode($role) }})"
                                                        title="Edit {{ $role->name }}" aria-label="Edit {{ $role->name }}">
                                                    <svg viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                            @endif
                                        </div>
                                        <div class="rm-meta theme-muted">
                                            @if ($role->slug === 'admin')
                                                <span class="rm-sup">Full access</span>
                                            @else
                                                <span>{{ $role->users_count }} staff</span>
                                                <span id="role-count-{{ $role->id }}" class="rm-ac">{{ count($matrix[$role->id] ?? []) }} perms</span>
                                            @endif
                                        </div>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($permissionsByModule as $moduleName => $permissions)
                            <tr class="rm-mod matrix-module-header" data-module="{{ $moduleName }}">
                                <td colspan="{{ count($roles) + 1 }}">
                                    <div class="rm-mh">
                                        <i></i>
                                        <span class="rm-ac">{{ $moduleName }}</span>
                                        <small class="theme-muted">{{ $permissions->count() }} abilities</small>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($permissions as $perm)
                                <tr class="rm-row matrix-perm-row"
                                    data-module="{{ $moduleName }}"
                                    data-perm-search="{{ $moduleName }} {{ $perm->name }} {{ $perm->slug }} {{ $perm->description }}">

                                    <td class="c1">
                                        <div class="rm-nm">
                                            <b>{{ $perm->name }}</b>
                                            <code class="rm-slug theme-muted">{{ $perm->slug }}</code>
                                        </div>
                                        @if ($perm->description)
                                            <p class="rm-desc theme-muted">{{ $perm->description }}</p>
                                        @endif
                                    </td>

                                    @foreach ($roles as $role)
                                        <td>
                                            @if ($role->slug === 'admin')
                                                <span class="rm-lock" title="Administrators have universal access">✓</span>
                                            @else
                                                @php $isAssigned = isset($matrix[$role->id][$perm->id]); @endphp
                                                <input type="checkbox" class="rm-cb matrix-checkbox"
                                                       data-role-id="{{ $role->id }}"
                                                       data-perm-id="{{ $perm->id }}"
                                                       data-role-name="{{ $role->name }}"
                                                       data-perm-name="{{ $perm->name }}"
                                                       {{ $isAssigned ? 'checked' : '' }}
                                                       onchange="toggleMatrixPermission(this)"
                                                       aria-label="{{ $perm->name }} for {{ $role->name }}"
                                                       title="{{ $isAssigned ? 'Revoke' : 'Grant' }} {{ $perm->name }} for {{ $role->name }}">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach

                        <tr id="matrix-empty" class="rm-empty" style="display:none">
                            <td colspan="{{ count($roles) + 1 }}" class="theme-muted">No abilities match your filter. Try a different name or slug.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="rm-foot theme-muted">
                <div class="rm-leg">
                    <span><i class="rm-lock">✓</i> Administrator (locked)</span>
                    <span><input type="checkbox" class="rm-cb" checked disabled style="opacity:1;cursor:default"> Granted</span>
                    <span><input type="checkbox" class="rm-cb" disabled style="opacity:1;cursor:default"> Not granted</span>
                </div>
                <span>Each change is saved as you tick the box.</span>
            </div>
        </div>

        {{-- Modal: new role --}}
        <div id="create-role-modal" class="rm-modal" role="dialog" aria-modal="true" aria-labelledby="create-role-title">
            <div class="rm-dlg theme-card">
                <div class="rm-dh">
                    <h3 id="create-role-title">New role</h3>
                    <button type="button" class="rm-x theme-muted" onclick="rmClose('create-role-modal')" aria-label="Close">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.roles.store') }}" class="rm-form">
                    @csrf
                    <div>
                        <label class="rm-label theme-muted">Role name *</label>
                        <input type="text" name="name" required placeholder="e.g. Shop-floor expeditor" class="theme-input rm-field">
                    </div>
                    <div>
                        <label class="rm-label theme-muted">Slug</label>
                        <input type="text" name="slug" placeholder="Generated from the name if left empty" class="theme-input rm-field rm-mono">
                    </div>
                    <div>
                        <label class="rm-label theme-muted">Badge color</label>
                        <div class="rm-sws">
                            @foreach ($swatches as $key => [$hex, $hint])
                                <label class="rm-sw" style="--c:{{ $hex }}" title="{{ ucfirst($key) }}: {{ $hint }}">
                                    <input type="radio" name="badge_color" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }}>
                                    <span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="rm-label theme-muted">Description</label>
                        <textarea name="description" rows="2" placeholder="What this role is responsible for…" class="theme-input rm-field"></textarea>
                    </div>
                    <div class="rm-act">
                        <button type="button" onclick="rmClose('create-role-modal')" class="rm-btn theme-card">Cancel</button>
                        <button type="submit" class="rm-btn rm-btn-pri">Create role</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: edit / delete role --}}
        <div id="edit-role-modal" class="rm-modal" role="dialog" aria-modal="true" aria-labelledby="edit-role-title">
            <div class="rm-dlg theme-card">
                <div class="rm-dh">
                    <h3 id="edit-role-title">Edit role</h3>
                    <button type="button" class="rm-x theme-muted" onclick="rmClose('edit-role-modal')" aria-label="Close">&times;</button>
                </div>

                <form id="edit-role-form" method="POST" action="" class="rm-form">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="rm-label theme-muted">Role name *</label>
                        <input type="text" id="edit-role-name" name="name" required class="theme-input rm-field">
                    </div>
                    <div>
                        <label class="rm-label theme-muted">Badge color</label>
                        <div class="rm-sws">
                            @foreach ($swatches as $key => [$hex, $hint])
                                <label class="rm-sw" style="--c:{{ $hex }}" title="{{ ucfirst($key) }}: {{ $hint }}">
                                    <input type="radio" name="badge_color" value="{{ $key }}">
                                    <span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="rm-label theme-muted">Description</label>
                        <textarea id="edit-role-description" name="description" rows="2" class="theme-input rm-field"></textarea>
                    </div>
                    <div class="rm-act between">
                        <button type="button" id="delete-role-btn" class="rm-btn rm-btn-del">Delete role</button>
                        <div style="display:flex;gap:8px">
                            <button type="button" onclick="rmClose('edit-role-modal')" class="rm-btn theme-card">Cancel</button>
                            <button type="submit" class="rm-btn rm-btn-pri">Save changes</button>
                        </div>
                    </div>
                </form>

                <form id="delete-role-form" method="POST" action="" style="display:none">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>

    <script>
        function rmEl(id) { return document.getElementById(id); }

        function rmOpen(id) {
            var m = rmEl(id);
            m.classList.add('is-open');
            setTimeout(function () { var f = m.querySelector('input[type=text]'); if (f) f.focus(); }, 50);
        }

        function rmClose(id) { rmEl(id).classList.remove('is-open'); }

        if (!window.__rmBound) {
            window.__rmBound = true;
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') document.querySelectorAll('.rm-modal.is-open').forEach(function (m) { rmClose(m.id); });
            });
            document.addEventListener('mousedown', function (e) {
                if (e.target.classList && e.target.classList.contains('rm-modal')) rmClose(e.target.id);
            });
        }

        var rmTimer;
        function setMatrixStatus(state, text, revertMs) {
            clearTimeout(rmTimer);
            rmEl('matrix-status-pill').dataset.state = state;
            rmEl('matrix-status-text').textContent = text;
            if (revertMs) rmTimer = setTimeout(function () { setMatrixStatus('ok', 'Synced'); }, revertMs);
        }

        function rmFlash(cell, granted) {
            if (!cell) return;
            var cls = granted ? 'f-on' : 'f-off';
            cell.classList.remove('f-on', 'f-off');
            void cell.offsetWidth;
            cell.classList.add(cls);
            setTimeout(function () { cell.classList.remove(cls); }, 700);
        }

        async function toggleMatrixPermission(checkbox) {
            const roleId = checkbox.dataset.roleId;
            const assigned = checkbox.checked ? 1 : 0;

            checkbox.disabled = true;
            setMatrixStatus('busy', `Updating ${checkbox.dataset.roleName}…`);

            try {
                const response = await fetch('{{ route("admin.roles.toggle") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        role_id: roleId,
                        permission_id: checkbox.dataset.permId,
                        assigned: assigned
                    })
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'The server rejected this change.');
                }

                const counter = rmEl(`role-count-${roleId}`);
                if (counter) {
                    const next = Math.max(0, (parseInt(counter.textContent) || 0) + (assigned ? 1 : -1));
                    counter.textContent = `${next} perms`;
                }

                setMatrixStatus('ok', data.message || 'Saved', 2500);
                rmFlash(checkbox.closest('td'), assigned);
            } catch (err) {
                checkbox.checked = !assigned;
                setMatrixStatus('err', err.message, 5000);
            } finally {
                checkbox.disabled = false;
            }
        }

        function filterMatrix(query) {
            const q = (query || '').toLowerCase().trim();
            const visibleModules = {};
            let shown = 0;

            document.querySelectorAll('.matrix-perm-row').forEach(function (row) {
                const hit = !q || (row.dataset.permSearch || '').toLowerCase().includes(q);
                row.style.display = hit ? '' : 'none';
                if (hit) { shown++; visibleModules[row.dataset.module] = true; }
            });

            document.querySelectorAll('.matrix-module-header').forEach(function (header) {
                header.style.display = visibleModules[header.dataset.module] ? '' : 'none';
            });

            rmEl('matrix-empty').style.display = shown ? 'none' : '';
        }

        function openEditRoleModal(role) {
            const url = `{{ url('/admin/roles') }}/${role.id}`;
            rmEl('edit-role-form').action = url;
            rmEl('delete-role-form').action = url;

            rmEl('edit-role-name').value = role.name;
            rmEl('edit-role-description').value = role.description || '';

            const swatch = document.querySelector(`#edit-role-form input[name="badge_color"][value="${role.badge_color || 'indigo'}"]`);
            if (swatch) swatch.checked = true;

            const delBtn = rmEl('delete-role-btn');
            delBtn.style.display = role.is_system ? 'none' : '';
            delBtn.onclick = function () {
                if (confirm(`Delete the role "${role.name}"? All attached user permissions will be revoked.`)) {
                    rmEl('delete-role-form').submit();
                }
            };

            rmOpen('edit-role-modal');
        }
    </script>
</x-layouts.app>