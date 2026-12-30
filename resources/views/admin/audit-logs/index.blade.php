<x-layouts.app title="System Audit Logs & Security Registry" :breadcrumbs="['Administration' => '#', 'Audit Logs' => '']">
    <div class="space-y-4">
        {{-- Header & Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight">System Audit Registry</h2>
                <p class="text-[11px] theme-muted">Immutable activity ledger tracking model creations, edits, status transitions, and deletions</p>
            </div>

            <div class="flex items-center gap-2">
                <x-filter-button target="audit-logs-filter-panel" :active="request()->hasAny(['search', 'user_id', 'action'])" :count="count(array_filter([request('search'), request('user_id'), request('action')]))" />
            </div>
        </div>

        {{-- Filter Panel --}}
        <div id="audit-logs-filter-panel" class="{{ request()->hasAny(['search', 'user_id', 'action']) ? '' : 'hidden' }} theme-card p-3 rounded-md border shadow-xs">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Search Keywords</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search user, IP, model..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Operator User</label>
                    <select name="user_id" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Users</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-48 min-w-[160px]">
                    <label class="block text-[10px] font-semibold theme-muted uppercase mb-1 whitespace-nowrap">Action Type</label>
                    <select name="action" data-searchable="false" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">All Actions</option>
                        <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>Created</option>
                        <option value="updated" {{ request('action') === 'updated' ? 'selected' : '' }}>Updated</option>
                        <option value="status_changed" {{ request('action') === 'status_changed' ? 'selected' : '' }}>Status Changed</option>
                        <option value="deleted" {{ request('action') === 'deleted' ? 'selected' : '' }}>Deleted</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'user_id', 'action']))
                        <a href="{{ route('admin.audit-logs.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Audit Table --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-inherit text-left text-xs">
                    <thead>
                        <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                            <th class="py-2.5 px-3">Timestamp</th>
                            <th class="py-2.5 px-3">Operator</th>
                            <th class="py-2.5 px-3">Action</th>
                            <th class="py-2.5 px-3">Target Entity</th>
                            <th class="py-2.5 px-3">Diff / Changes</th>
                            <th class="py-2.5 px-3 font-mono">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-inherit">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                <td class="py-2 px-3 font-mono text-[11px] theme-muted whitespace-nowrap">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="py-2 px-3 font-medium text-slate-200 whitespace-nowrap">
                                    {{ $log->user->name ?? 'System' }}
                                </td>
                                <td class="py-2 px-3">
                                    <x-badge type="{{ $log->actionBadgeColor() }}">
                                        {{ strtoupper(str_replace('_', ' ', $log->action)) }}
                                    </x-badge>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px]">
                                    <span class="text-indigo-400 block">{{ class_basename($log->auditable_type) }}</span>
                                    <span class="theme-muted">ID: #{{ $log->auditable_id }}</span>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px]">
                                    @if (!empty($log->new_values) && is_array($log->new_values))
                                        <div class="space-y-0.5">
                                            @foreach ($log->new_values as $key => $newVal)
                                                @php $oldVal = $log->old_values[$key] ?? null; @endphp
                                                <div>
                                                    <span class="theme-muted">{{ $key }}:</span>
                                                    @if ($oldVal !== null)
                                                        <span class="text-rose-400 line-through">{{ Str::limit(is_array($oldVal) ? json_encode($oldVal) : (string)$oldVal, 20) }}</span>
                                                        <span class="theme-muted">&rarr;</span>
                                                    @endif
                                                    <span class="text-emerald-400">{{ Str::limit(is_array($newVal) ? json_encode($newVal) : (string)$newVal, 25) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="theme-muted">—</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px] theme-muted">
                                    {{ $log->ip_address ?? '127.0.0.1' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center theme-muted">
                                    No audit logs matching current filter parameters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="mt-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>