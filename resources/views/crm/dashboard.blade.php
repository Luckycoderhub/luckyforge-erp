<x-layouts.app title="CRM Performance Bento Dashboard" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Bento Analytics' => '']">
    <div class="space-y-5">
        {{-- Header & Quick Navigation Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-pink-500/15 text-pink-600 dark:text-pink-400 font-bold border border-pink-500/30">
                        <x-animated-icon name="trending-up" size="18" interaction="hover-replay" class="text-pink-500" />
                    </span>
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Enterprise CRM Performance Bento</h2>
                        <p class="text-xs theme-muted">Live pipeline velocity, sales rep performance attribution, and conversion telemetry</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('crm.pipeline') }}" class="group theme-card px-3.5 py-1.5 rounded-md text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors flex items-center gap-1.5 shadow-xs">
                    <x-animated-icon name="activity" size="14" interaction="hover-replay" class="text-pink-500" />
                    <span>Deals Pipeline (Kanban) &rarr;</span>
                </a>
                <a href="{{ route('crm.leads.create') }}" class="group bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-1.5 rounded-md text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs">
                    <x-animated-icon name="plus-circle" size="14" interaction="hover-replay" class="text-white" />
                    <span>New Lead</span>
                </a>
            </div>
        </div>

        {{-- Bento Grid Row 1: Key Executive Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Tile 1: Active Pipeline Value --}}
            <div class="theme-card p-4 rounded-xl border relative overflow-hidden group hover:border-pink-500/50 transition-all duration-200">
                <div class="absolute -right-3 -top-3 w-16 h-16 rounded-full bg-pink-500/10 group-hover:scale-110 transition-transform"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Active Pipeline Value</span>
                    <span class="w-7 h-7 rounded-lg bg-pink-500/10 text-pink-600 dark:text-pink-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black tracking-tight font-mono text-slate-900 dark:text-slate-100">
                    {{ $currencySymbol ?? '$' }}{{ number_format($metrics['pipeline_value'], 2) }}
                </div>
                <div class="mt-2 text-xs flex items-center gap-1.5 text-pink-600 dark:text-pink-400 font-medium">
                    <span>Weighted Forecast:</span>
                    <span class="font-mono font-bold">{{ $currencySymbol ?? '$' }}{{ number_format($metrics['weighted_pipeline_value'], 2) }}</span>
                </div>
            </div>

            {{-- Tile 2: Win Rate % --}}
            <div class="theme-card p-4 rounded-xl border relative overflow-hidden group hover:border-emerald-500/50 transition-all duration-200">
                <div class="absolute -right-3 -top-3 w-16 h-16 rounded-full bg-emerald-500/10 group-hover:scale-110 transition-transform"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Win Conversion Rate</span>
                    <span class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black tracking-tight font-mono text-emerald-600 dark:text-emerald-400">
                    {{ $metrics['win_rate'] }}%
                </div>
                <div class="mt-2 text-xs flex items-center gap-2 theme-muted">
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $metrics['won_deals'] }} Won</span>
                    <span>•</span>
                    <span class="font-semibold text-rose-500">{{ $metrics['lost_deals'] }} Lost</span>
                </div>
            </div>

            {{-- Tile 3: Total Active Leads --}}
            <div class="theme-card p-4 rounded-xl border relative overflow-hidden group hover:border-sky-500/50 transition-all duration-200">
                <div class="absolute -right-3 -top-3 w-16 h-16 rounded-full bg-sky-500/10 group-hover:scale-110 transition-transform"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Active Pipeline Deals</span>
                    <span class="w-7 h-7 rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black tracking-tight font-mono text-slate-900 dark:text-slate-100">
                    {{ $metrics['active_leads'] }}
                    <span class="text-xs font-normal theme-muted">/ {{ $metrics['total_leads'] }} total</span>
                </div>
                <div class="mt-2 text-xs theme-muted">
                    <span class="font-medium text-sky-600 dark:text-sky-400">In qualification & proposal</span>
                </div>
            </div>

            {{-- Tile 4: Won Revenue --}}
            <div class="theme-card p-4 rounded-xl border relative overflow-hidden group hover:border-amber-500/50 transition-all duration-200">
                <div class="absolute -right-3 -top-3 w-16 h-16 rounded-full bg-amber-500/10 group-hover:scale-110 transition-transform"></div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider theme-muted">Total Won Revenue</span>
                    <span class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black tracking-tight font-mono text-amber-600 dark:text-amber-400">
                    {{ $currencySymbol ?? '$' }}{{ number_format($metrics['won_revenue'], 2) }}
                </div>
                <div class="mt-2 text-xs flex items-center gap-1.5 theme-muted">
                    <span>Avg Deal Size:</span>
                    <span class="font-mono font-bold">{{ $currencySymbol ?? '$' }}{{ number_format($metrics['avg_deal_size'], 2) }}</span>
                </div>
            </div>
        </div>

        {{-- Bento Grid Row 2: Sales Rep Leaderboard & Stage Funnel --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Column 1 & 2: Sales Rep Leaderboard (2 cols) --}}
            <div class="lg:col-span-2 theme-card p-5 rounded-xl border shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-inherit pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Sales Representative Performance Leaderboard</h3>
                    </div>
                    <span class="text-xs theme-muted">Ranked by Closed Won Revenue</span>
                </div>

                @if(count($metrics['leaderboard']) === 0)
                    <div class="py-12 text-center text-xs theme-muted">
                        No sales rep performance data recorded yet. Assign leads to sales reps to track velocity.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-inherit text-[11px] font-bold uppercase tracking-wider theme-muted">
                                    <th class="py-2.5 px-3">Rank</th>
                                    <th class="py-2.5 px-3">Sales Representative</th>
                                    <th class="py-2.5 px-3 text-center">Active Deals</th>
                                    <th class="py-2.5 px-3 text-center">Won / Lost</th>
                                    <th class="py-2.5 px-3 text-right">Win Rate</th>
                                    <th class="py-2.5 px-3 text-right">Closed Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit font-medium">
                                @foreach($metrics['leaderboard'] as $rep)
                                    <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-3 px-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $rep['badge']['class'] }}">
                                                {{ $rep['badge']['label'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="flex items-center gap-2.5">
                                                @if($rep['user']->photo_url)
                                                    <img src="{{ $rep['user']->photo_url }}" alt="{{ $rep['user']->name }}" class="w-7 h-7 rounded-full object-cover border border-inherit">
                                                @else
                                                    <span class="w-7 h-7 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xs border border-indigo-500/30">
                                                        {{ strtoupper(substr($rep['user']->name, 0, 2)) }}
                                                    </span>
                                                @endif
                                                <div>
                                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $rep['user']->name }}</div>
                                                    <div class="text-[11px] theme-muted font-normal">{{ $rep['user']->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center font-mono">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold">
                                                {{ $rep['active_count'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-center font-mono text-[11.5px]">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-bold">{{ $rep['won_count'] }}</span>
                                            <span class="theme-muted">/</span>
                                            <span class="text-rose-500 font-bold">{{ $rep['lost_count'] }}</span>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono font-bold">
                                            <span class="{{ $rep['win_rate'] >= 50 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300' }}">
                                                {{ $rep['win_rate'] }}%
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-amber-600 dark:text-amber-400">
                                            {{ $currencySymbol ?? '$' }}{{ number_format($rep['won_revenue'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Column 3: Pipeline Stage Funnel (1 col) --}}
            <div class="theme-card p-5 rounded-xl border shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-inherit pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-pink-500"></span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Pipeline Stage Funnel</h3>
                    </div>
                    <a href="{{ route('crm.pipeline') }}" class="text-[11px] font-semibold text-pink-600 hover:underline">
                        Open Board &rarr;
                    </a>
                </div>

                <div class="space-y-3.5">
                    @foreach($metrics['stage_breakdown'] as $stageKey => $stageInfo)
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $stageInfo['status']->color() }}"></span>
                                    {{ $stageInfo['status']->label() }}
                                </span>
                                <div class="flex items-center gap-2 font-mono text-[11px]">
                                    <span class="font-semibold">{{ $stageInfo['count'] }} deals</span>
                                    <span class="theme-muted font-normal">({{ $stageInfo['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 dark:bg-slate-800 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500" style="width: {{ $stageInfo['percentage'] }}%; background-color: {{ $stageInfo['status']->color() }}"></div>
                            </div>
                            <div class="text-right font-mono text-[11px] theme-muted">
                                {{ $currencySymbol ?? '$' }}{{ number_format($stageInfo['value'], 2) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Bento Grid Row 3: Recent Activity Stream --}}
        <div class="theme-card p-5 rounded-xl border shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-inherit pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Recent Deal Interactions & Commercial Activities</h3>
                </div>
                <a href="{{ route('crm.leads.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                    View All Leads &rarr;
                </a>
            </div>

            @if($metrics['recent_activities']->isEmpty())
                <div class="py-8 text-center text-xs theme-muted">
                    No commercial activities recorded yet. Phone calls, emails, demos, and stage changes will appear here in real time.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($metrics['recent_activities'] as $act)
                        <div class="theme-card p-3 rounded-lg border flex items-start gap-3 hover:border-indigo-500/40 transition-colors">
                            <span class="w-7 h-7 rounded-lg shrink-0 flex items-center justify-center font-bold text-xs" style="background-color: {{ $act->activity_type->color() }}18; color: {{ $act->activity_type->color() }}">
                                @if($act->activity_type->value === 'call')
                                    📞
                                @elseif($act->activity_type->value === 'email')
                                    ✉️
                                @elseif($act->activity_type->value === 'meeting')
                                    📅
                                @elseif($act->activity_type->value === 'stage_change')
                                    🔄
                                @else
                                    📝
                                @endif
                            </span>
                            <div class="min-w-0 flex-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('crm.leads.show', $act->lead_id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 truncate">
                                        {{ $act->lead->company_name }} <span class="font-mono text-indigo-600">({{ $act->lead->lead_number }})</span>
                                    </a>
                                    <span class="text-[10.5px] theme-muted whitespace-nowrap">{{ $act->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-slate-700 dark:text-slate-300 mt-1 line-clamp-2 text-[11.5px]">{{ $act->description }}</p>
                                <div class="mt-1.5 flex items-center gap-2 text-[10.5px] theme-muted">
                                    <span>Logged by <strong>{{ $act->user->name ?? 'System' }}</strong></span>
                                    <span>•</span>
                                    <span class="capitalize">{{ $act->activity_type->label() }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
