@props(['logs' => []])

<x-card title="Activity & Audit History" subtitle="Immutable, tamper-evident transaction logs of all changes to this record">
    @if ($logs->isEmpty())
        <div class="py-4 text-center theme-muted text-[11px]">
            No historical audit entries captured for this document yet.
        </div>
    @else
        <div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-700/50">
            @foreach ($logs as $log)
                <div class="relative group">
                    {{-- Dot Icon --}}
                    <span class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full ring-4 ring-slate-900 {{ $log->action === 'created' ? 'bg-emerald-400' : ($log->action === 'status_changed' ? 'bg-amber-400' : ($log->action === 'deleted' ? 'bg-rose-400' : 'bg-indigo-400')) }}"></span>

                    <div class="theme-card p-2.5 rounded border text-xs">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-200">{{ $log->user->name ?? 'System Automated' }}</span>
                                <x-badge type="{{ $log->actionBadgeColor() }}">
                                    {{ strtoupper(str_replace('_', ' ', $log->action)) }}
                                </x-badge>
                            </div>
                            <span class="theme-muted font-mono text-[10px]">
                                {{ $log->created_at->format('Y-m-d H:i:s') }}
                            </span>
                        </div>

                        {{-- Changed Attributes Diff --}}
                        @if (!empty($log->new_values) && is_array($log->new_values))
                            <div class="mt-2 pt-2 border-t border-inherit space-y-1 font-mono text-[11px]">
                                @foreach ($log->new_values as $key => $newVal)
                                    @php $oldVal = $log->old_values[$key] ?? null; @endphp
                                    <div class="flex items-center gap-2">
                                        <span class="theme-muted uppercase font-semibold text-[10px] w-24 truncate">{{ $key }}:</span>
                                        @if ($oldVal !== null)
                                            <span class="text-rose-400 line-through truncate max-w-xs">{{ is_array($oldVal) ? json_encode($oldVal) : (string)$oldVal }}</span>
                                            <span class="theme-muted">&rarr;</span>
                                        @endif
                                        <span class="text-emerald-400 font-semibold truncate max-w-xs">{{ is_array($newVal) ? json_encode($newVal) : (string)$newVal }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-1.5 flex items-center justify-between text-[10px] theme-muted pt-1 border-t border-slate-800/30">
                            <span>IP: <code class="font-mono">{{ $log->ip_address ?? '127.0.0.1' }}</code></span>
                            <span class="truncate max-w-[200px]" title="{{ $log->user_agent }}">{{ Str::limit($log->user_agent, 30) }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>