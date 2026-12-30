@php
    $walkthrough = $module['walkthrough'] ?? $module['steps'] ?? [];
@endphp

<article
    x-data="{
        activeView: 'workflow',
        currentStep: 0,
        stepCount: {{ count($walkthrough) }},
        copied: false,
        copyFailed: false,
        previousStep() {
            if (this.currentStep > 0) this.currentStep--;
        },
        nextStep() {
            if (this.currentStep < this.stepCount - 1) this.currentStep++;
        },
        async copyExample() {
            try {
                await navigator.clipboard.writeText(this.$refs.example.textContent.trim());
                this.copied = true;
                this.copyFailed = false;
            } catch (error) {
                this.copyFailed = true;
                this.copied = false;
            }
        }
    }"
    class="guide-bento-card flex min-w-0 flex-col overflow-hidden"
>
    <div class="p-4 sm:p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-300" aria-hidden="true">
                @switch($module['icon'])
                    @case('clock')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @break
                    @case('users')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        @break
                    @case('box')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v9l9 5 9-5V8M12 13v9"/></svg>
                        @break
                    @case('wrench')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94L14.7 6.3Z"/></svg>
                        @break
                    @case('receipt')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 3h16v18l-3-2-3 2-3-2-3 2-4-2V3Z"/><path d="M8 8h8M8 12h8M8 16h4"/></svg>
                        @break
                    @default
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/><circle cx="12" cy="12" r="4"/></svg>
                @endswitch
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border border-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">{{ $module['category'] }}</span>
                    <span class="rounded-full bg-indigo-500/10 px-2 py-0.5 text-[10px] font-semibold text-indigo-600 dark:text-indigo-300">{{ $module['badge'] }}</span>
                </div>
                <h2 class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ $module['title'] }}</h2>
                <p class="theme-muted mt-1 text-xs leading-relaxed">{{ $module['summary'] }}</p>
            </div>
        </div>
    </div>

    <div class="border-y border-slate-200/80 bg-slate-50/70 px-3 py-2.5 dark:border-slate-700/80 dark:bg-slate-950/30 sm:px-5">
        <div role="group" aria-label="Guide views for {{ $module['title'] }}" class="guide-view-switcher">
            <button type="button" id="guide-{{ $module['id'] }}-workflow-tab"
                    aria-controls="guide-{{ $module['id'] }}-workflow-panel"
                    :aria-pressed="(activeView === 'workflow').toString()"
                    @click="activeView = 'workflow'"
                    :class="activeView === 'workflow' ? 'guide-view-active' : ''"
                    class="guide-view-button">
                <span class="guide-view-number">01</span>
                <span>Workflow</span>
            </button>
            <button type="button" id="guide-{{ $module['id'] }}-walkthrough-tab"
                    aria-controls="guide-{{ $module['id'] }}-walkthrough-panel"
                    :aria-pressed="(activeView === 'walkthrough').toString()"
                    @click="activeView = 'walkthrough'; currentStep = 0"
                    :class="activeView === 'walkthrough' ? 'guide-view-active' : ''"
                    class="guide-view-button">
                <span class="guide-view-number">02</span>
                <span>Walkthrough</span>
            </button>
            <button type="button" id="guide-{{ $module['id'] }}-decision-tab"
                    aria-controls="guide-{{ $module['id'] }}-decision-panel"
                    :aria-pressed="(activeView === 'decision').toString()"
                    @click="activeView = 'decision'"
                    :class="activeView === 'decision' ? 'guide-view-active' : ''"
                    class="guide-view-button">
                <span class="guide-view-number">03</span>
                <span>Decision tree</span>
            </button>
        </div>
    </div>

    <div class="min-w-0 flex-1 p-4 sm:p-5">
        <section x-show="activeView === 'workflow'" x-cloak
                 id="guide-{{ $module['id'] }}-workflow-panel"
                 role="tabpanel" aria-labelledby="guide-{{ $module['id'] }}-workflow-tab"
                 class="space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white">At a glance</h3>
                    <p class="theme-muted mt-1 text-[11px]">Follow the connected stages from start to finish.</p>
                </div>
                <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2 py-1 text-[10px] font-semibold text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/50 dark:text-indigo-300">Process map</span>
            </div>

            @if (!empty($module['workflow_nodes']))
                <div class="guide-flow-scroll scrollbar-none" tabindex="0" aria-label="Scrollable workflow stages">
                    <div class="guide-flow-track">
                        @foreach($module['workflow_nodes'] as $node)
                            <div class="guide-flow-node">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500/10 font-mono text-[10px] font-bold text-indigo-600 dark:text-indigo-300" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="guide-flow-step">Stage {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $node['label'] }}</h4>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $node['desc'] }}</p>
                            </div>
                            @if (!$loop->last)
                                <svg class="guide-flow-arrow" viewBox="0 0 32 20" fill="none" aria-hidden="true" focusable="false">
                                    <path d="M2 10h25m-7-7 7 7-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            @endif
                        @endforeach
                    </div>
                </div>
            @else
                <p class="rounded-xl border border-dashed border-slate-300 p-4 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">Workflow stages have not been defined for this guide.</p>
            @endif
        </section>

        <section x-show="activeView === 'walkthrough'" x-cloak
                 id="guide-{{ $module['id'] }}-walkthrough-panel"
                 role="tabpanel" aria-labelledby="guide-{{ $module['id'] }}-walkthrough-tab"
                 class="space-y-4">
            @if (count($walkthrough))
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white">Guided walkthrough</h3>
                        <p class="theme-muted mt-1 text-[11px]">Complete each step in order to advance the process.</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-indigo-500/10 px-2.5 py-1 text-[10px] font-bold text-indigo-700 dark:text-indigo-300">
                        Step <span x-text="currentStep + 1"></span> of {{ count($walkthrough) }}
                    </span>
                </div>

                <div class="h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800" role="progressbar" aria-label="Walkthrough progress" aria-valuemin="1" aria-valuemax="{{ count($walkthrough) }}" :aria-valuenow="currentStep + 1">
                    <div class="h-full rounded-full bg-gradient-to-r from-indigo-600 to-violet-500 transition-all duration-300" :style="'width: ' + (((currentStep + 1) / stepCount) * 100) + '%'"></div>
                </div>

                <div class="relative min-h-[220px]">
                    @foreach($walkthrough as $step)
                        <div x-show="currentStep === {{ $loop->index }}" x-cloak aria-live="polite" aria-atomic="true"
                             class="guide-step-panel rounded-2xl border border-indigo-100 bg-gradient-to-br from-white to-indigo-50/70 p-4 dark:border-indigo-900/70 dark:from-slate-900 dark:to-indigo-950/40 sm:p-5">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-xs font-bold text-white shadow-sm">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600 dark:text-indigo-300">Your action</span>
                                    <h4 class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ $step['title'] }}</h4>
                                </div>
                            </div>
                            <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-xl border border-slate-200/80 bg-white/80 p-3 dark:border-slate-700 dark:bg-slate-950/40">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">What to click</dt>
                                    <dd class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-200">{{ $step['click_action'] ?? $step['desc'] ?? 'Follow the on-screen action for this step.' }}</dd>
                                </div>
                                <div class="rounded-xl border border-slate-200/80 bg-white/80 p-3 dark:border-slate-700 dark:bg-slate-950/40">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Required fields</dt>
                                    <dd class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-200">{{ $step['required_fields'] ?? 'Complete the fields requested by the form.' }}</dd>
                                </div>
                                <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/80 p-3 dark:border-emerald-900/70 dark:bg-emerald-950/25 sm:col-span-2">
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">Action result</dt>
                                    <dd class="mt-1 text-xs leading-relaxed text-emerald-900 dark:text-emerald-100">{{ $step['result'] ?? 'The workflow advances to the next step.' }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                    <button type="button" @click="previousStep()" :disabled="currentStep === 0"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 px-4 text-xs font-semibold text-slate-700 transition hover:border-indigo-400 hover:text-indigo-700 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-700 dark:text-slate-200 dark:hover:text-indigo-300">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.78 4.22a.75.75 0 0 1 0 1.06L8.06 10l4.72 4.72a.75.75 0 1 1-1.06 1.06l-5.25-5.25a.75.75 0 0 1 0-1.06l5.25-5.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
                        Previous
                    </button>
                    <button type="button" @click="nextStep()" :disabled="currentStep === stepCount - 1"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-45">
                        Next
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.22 15.78a.75.75 0 0 1 0-1.06L11.94 10 7.22 5.28a.75.75 0 1 1 1.06-1.06l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                    </button>
                </div>
            @else
                <p class="rounded-xl border border-dashed border-slate-300 p-4 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">No walkthrough steps are available for this guide.</p>
            @endif
        </section>

        <section x-show="activeView === 'decision'" x-cloak
                 id="guide-{{ $module['id'] }}-decision-panel"
                 role="tabpanel" aria-labelledby="guide-{{ $module['id'] }}-decision-tab"
                 class="space-y-4">
            @if (!empty($module['decisions']['branches']))
                <div class="mx-auto max-w-xl rounded-2xl border border-indigo-200 bg-indigo-50/80 p-4 text-center dark:border-indigo-900 dark:bg-indigo-950/35">
                    <span class="text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-600 dark:text-indigo-300">Decision point</span>
                    <h3 class="mt-1 text-xs font-bold text-slate-900 dark:text-white">{{ $module['decisions']['trigger'] }}</h3>
                </div>

                <div class="guide-decision-stem" aria-hidden="true">
                    <svg viewBox="0 0 100 24" preserveAspectRatio="none" class="h-6 w-full">
                        <path d="M50 0V10M50 10H16V24M50 10V24M50 10H84V24" fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke"/>
                    </svg>
                </div>

                <div class="guide-decision-branches grid gap-3 sm:grid-cols-3">
                    @foreach($module['decisions']['branches'] as $branch)
                        @php
                            $branchClasses = [
                                'emerald' => 'border-emerald-200 bg-emerald-50/80 dark:border-emerald-900/70 dark:bg-emerald-950/25',
                                'amber' => 'border-amber-200 bg-amber-50/80 dark:border-amber-900/70 dark:bg-amber-950/25',
                                'rose' => 'border-rose-200 bg-rose-50/80 dark:border-rose-900/70 dark:bg-rose-950/25',
                            ];
                            $badgeClasses = [
                                'emerald' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
                                'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
                                'rose' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200',
                            ];
                        @endphp
                        <article class="guide-decision-branch rounded-xl border p-3 {{ $branchClasses[$branch['badge_color']] ?? 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-900' }}">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold {{ $badgeClasses[$branch['badge_color']] ?? 'bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-200' }}">{{ $branch['status'] }}</span>
                            <p class="mt-3 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Condition</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-200">{{ $branch['condition'] }}</p>
                            <p class="mt-3 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Outcome</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-200">{{ $branch['outcome'] }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="rounded-xl border border-dashed border-slate-300 p-4 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">Decision branches have not been defined for this guide.</p>
            @endif
        </section>

        @if (!empty($module['example']) || !empty($module['pitfalls']))
            <details class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 dark:border-slate-700 dark:bg-slate-950/25">
                <summary class="cursor-pointer rounded-xl px-3 py-3 text-xs font-semibold text-slate-700 outline-none transition hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-200 dark:hover:text-indigo-300">
                    Reference notes and common checks
                </summary>
                <div class="space-y-3 border-t border-slate-200 px-3 py-3 dark:border-slate-700">
                    @if (!empty($module['example']))
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-[11px] font-bold text-indigo-900 dark:text-indigo-200">{{ $module['example']['title'] }}</h3>
                                <p x-ref="example" class="theme-muted mt-1 text-xs leading-relaxed">{{ $module['example']['text'] }}</p>
                            </div>
                            <button type="button" @click="copyExample()"
                                    class="min-h-10 shrink-0 rounded-lg border border-indigo-300 px-3 text-[10px] font-semibold text-indigo-700 transition hover:bg-white dark:border-indigo-800 dark:text-indigo-200 dark:hover:bg-indigo-900"
                                    aria-label="Copy this example">
                                <span x-text="copied ? 'Copied' : 'Copy example'"></span>
                            </button>
                        </div>
                        <p x-show="copyFailed" role="status" class="text-[10px] text-rose-700 dark:text-rose-300">Copy is unavailable in this browser. You can select and copy the example text.</p>
                    @endif
                    @if (!empty($module['pitfalls']))
                        <div>
                            <h3 class="text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">Common things to check</h3>
                            <ul class="mt-1.5 list-inside list-disc space-y-1 text-[11px] leading-relaxed text-slate-700 dark:text-slate-300">
                                @foreach($module['pitfalls'] as $pitfall)
                                    <li>{{ $pitfall }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </details>
        @endif
    </div>

    <div class="flex flex-col gap-3 border-t border-slate-200/80 bg-slate-50/70 px-4 py-3 dark:border-slate-700/80 dark:bg-slate-950/25 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <p class="text-[10px] text-slate-600 dark:text-slate-300">
            <span class="font-semibold">For:</span> {{ implode(', ', $module['target_roles']) }}
        </p>
        <a href="{{ route($module['action_route']) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
            {{ $module['action_label'] }}
            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 10a.75.75 0 0 1 .75-.75h7.69L10.72 6.53a.75.75 0 1 1 1.06-1.06l4 4a.75.75 0 0 1 0 1.06l-4 4a.75.75 0 1 1-1.06-1.06l2.72-2.72H5.75A.75.75 0 0 1 5 10Z" clip-rule="evenodd"/></svg>
        </a>
    </div>
</article>
