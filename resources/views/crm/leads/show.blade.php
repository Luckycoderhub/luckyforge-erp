<x-layouts.app title="Lead {{ $lead->lead_number }} — {{ $lead->company_name }}" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Leads' => route('crm.leads.index'), $lead->lead_number => '']">
    <div class="space-y-5 max-w-7xl mx-auto">
        {{-- Header Cockpit Bar --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border border-indigo-500/30">
                        {{ $lead->lead_number }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $lead->priority->badgeClass() }}">
                        {{ $lead->priority->label() }} Priority
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $lead->status->badgeClass() }}">
                        {{ $lead->status->label() }}
                    </span>
                    @if($lead->partner)
                        <a href="{{ route('master-data.partners.show', $lead->partner->id) }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 text-[11px] font-semibold hover:bg-indigo-500/20 transition-colors">
                            <span>🏢</span> Partner: {{ $lead->partner->name }} ({{ $lead->partner->partner_number }}) &rarr;
                        </a>
                    @endif
                </div>
                <h1 class="text-xl font-black tracking-tight text-slate-900 dark:text-slate-100 mt-1">
                    {{ $lead->company_name }}
                </h1>
                <p class="text-xs theme-muted flex items-center gap-2 mt-0.5">
                    <span>Contact: <strong>{{ $lead->contact_name }}</strong></span>
                    @if($lead->email)
                        <span>•</span>
                        <a href="mailto:{{ $lead->email }}" class="text-indigo-600 hover:underline">{{ $lead->email }}</a>
                    @endif
                    @if($lead->phone)
                        <span>•</span>
                        <a href="tel:{{ $lead->phone }}" class="text-indigo-600 hover:underline">{{ $lead->phone }}</a>
                    @endif
                </p>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-2">
                @if(!$lead->converted_sales_order_id)
                    @can('crm.lead.convert')
                    <button type="button" onclick="openConvertLeadModal()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 shadow-sm cursor-pointer hover:shadow-md">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        🚀 Convert to Sales Order
                    </button>
                    @endcan
                @else
                    <a href="{{ route('sales.orders.show', $lead->converted_sales_order_id) }}" class="bg-emerald-600/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/40 px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 hover:bg-emerald-600/25 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        View Converted Order ({{ $lead->convertedSalesOrder?->so_number }}) &rarr;
                    </a>
                @endif

                @can('crm.lead.edit')
                <a href="{{ route('crm.leads.edit', $lead->id) }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    Edit Lead
                </a>
                @endcan
                <a href="{{ route('crm.pipeline') }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border theme-muted hover:text-slate-200 transition-colors">
                    Pipeline &rarr;
                </a>
            </div>
        </div>

        {{-- Converted Celebration Banner --}}
        @if($lead->isConverted())
            <div class="theme-card p-4 rounded-xl border border-emerald-500/40 bg-emerald-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg shrink-0">
                        🔒
                    </span>
                    <div>
                        <h4 class="text-xs font-bold text-emerald-800 dark:text-emerald-200 uppercase tracking-wider">Opportunity Won &amp; Locked to Sales Order</h4>
                        <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                            Converted on {{ $lead->converted_at->format('M d, Y H:i') }} into Sales Order {{ $lead->convertedSalesOrder?->so_number }}. Stage progression is locked to preserve revenue attribution.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if($lead->convertedPartner)
                        <a href="{{ route('master-data.partners.show', $lead->convertedPartner->id) }}" class="text-xs font-mono font-bold px-2.5 py-1 rounded bg-white/60 dark:bg-black/30 border border-emerald-500/30 hover:underline">
                            Partner: {{ $lead->convertedPartner->name }} ({{ $lead->convertedPartner->partner_number }}) &rarr;
                        </a>
                    @endif
                    @if($lead->convertedSalesOrder)
                        <a href="{{ route('sales.orders.show', $lead->convertedSalesOrder->id) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded text-xs font-bold font-mono">
                            {{ $lead->convertedSalesOrder->so_number }} &rarr;
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Visual Stage Stepper --}}
        <div class="theme-card p-4 rounded-xl border shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider theme-muted mb-3 flex items-center justify-between">
                <span>Pipeline Stage Progression</span>
                <span class="font-mono text-indigo-600 dark:text-indigo-400">
                    Current: {{ $lead->status->label() }}
                    @if($lead->isConverted())
                        <span class="ml-1 text-emerald-600 dark:text-emerald-400 font-bold">(Locked)</span>
                    @endif
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @php
                    $allStages = \App\Enums\LeadStatus::pipelineStages();
                    $currentOrder = $lead->status->stageOrder();
                @endphp

                @foreach ($allStages as $st)
                    @php
                        $isCurrent = $lead->status === $st;
                        $isPast = $st->stageOrder() < $currentOrder;
                        $isLocked = $lead->isConverted() && $st !== \App\Enums\LeadStatus::WON;
                    @endphp

                    <form method="POST" action="{{ route('crm.leads.update-stage', $lead->id) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $st->value }}">
                        
                        <button type="submit" 
                                @if($isLocked) disabled title="Lead is converted into a Sales Order and locked to Won." @endif
                                class="w-full text-left p-2.5 rounded-lg border transition-all text-xs font-semibold
                                {{ $isLocked ? 'opacity-40 cursor-not-allowed bg-slate-500/5' : 'cursor-pointer' }}
                                {{ $isCurrent 
                                    ? 'border-indigo-500 bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 ring-2 ring-indigo-500/30 shadow-xs' 
                                    : ($isPast 
                                        ? 'border-slate-300 dark:border-slate-700 bg-slate-100/50 dark:bg-slate-800/40 text-slate-700 dark:text-slate-300 hover:border-indigo-400' 
                                        : 'theme-card border theme-muted hover:text-slate-200 hover:border-slate-400') }}">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-mono opacity-70">0{{ $st->stageOrder() }}</span>
                                @if($isCurrent)
                                    <span class="w-2 h-2 rounded-full bg-indigo-600 animate-ping"></span>
                                @elseif($isPast)
                                    <span class="text-[10px] text-emerald-600 font-bold">&check;</span>
                                @endif
                            </div>
                            <div class="truncate text-[11px]">{{ $st->shortLabel() }}</div>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Two-Column Cockpit Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Left Column: Deal Intelligence & Commercial Profile (1 col) --}}
            <div class="space-y-4">
                {{-- Financial Valuation Card --}}
                <div class="theme-card p-4 rounded-xl border shadow-xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 border-b border-inherit pb-2">
                        Commercial Forecast & Valuation
                    </h3>

                    <div class="space-y-2.5 text-xs font-medium">
                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Estimated Deal Value:</span>
                            <span class="font-mono font-bold text-base text-slate-900 dark:text-slate-100">
                                {{ $currencySymbol ?? '$' }}{{ number_format($lead->estimated_value, 2) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Win Probability:</span>
                            <div class="flex items-center gap-1.5 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                <span>{{ $lead->probability_percent }}%</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Weighted Pipeline Value:</span>
                            <span class="font-mono font-bold text-pink-600 dark:text-pink-400">
                                {{ $currencySymbol ?? '$' }}{{ number_format($lead->weighted_value, 2) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-inherit">
                            <span class="theme-muted">Expected Close Date:</span>
                            <span class="font-mono font-semibold">
                                {{ $lead->expected_close_date ? $lead->expected_close_date->format('M d, Y') : 'Unscheduled' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Account Profile Card --}}
                <div class="theme-card p-4 rounded-xl border shadow-xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 border-b border-inherit pb-2">
                        Account Parameters & Attribution
                    </h3>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Assigned Representative:</span>
                            @can('crm.lead.reassign')
                                <form method="POST" action="{{ route('crm.leads.reassign', $lead->id) }}" class="inline">
                                    @csrf
                                    <select name="assigned_to_id" onchange="this.form.submit()" class="theme-input text-xs py-1 px-2 rounded font-medium">
                                        <option value="">Unassigned</option>
                                        @foreach($salesReps as $rep)
                                            <option value="{{ $rep->id }}" {{ $lead->assigned_to_id == $rep->id ? 'selected' : '' }}>
                                                {{ $rep->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <div class="flex items-center gap-1.5">
                                    @if($lead->assignedTo?->photo_url)
                                        <img src="{{ $lead->assignedTo->photo_url }}" alt="{{ $lead->assignedTo->name }}" class="w-5 h-5 rounded-full object-cover">
                                    @endif
                                    <span class="font-bold text-slate-900 dark:text-slate-100 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                        {{ $lead->assignedTo->name ?? 'Unassigned' }}
                                    </span>
                                </div>
                            @endcan
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Created By:</span>
                            <span class="font-medium">{{ $lead->createdBy->name ?? 'System' }}</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Acquisition Channel:</span>
                            <span class="capitalize font-medium">{{ str_replace('_', ' ', $lead->source->value) }}</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Linked Partner:</span>
                            @if($lead->associated_partner)
                                <a href="{{ route('master-data.partners.show', $lead->associated_partner->id) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1 text-right">
                                    <span>🏢</span> {{ $lead->associated_partner->name }} ({{ $lead->associated_partner->partner_number }})
                                </a>
                            @else
                                <span class="theme-muted italic">Unlinked Prospect</span>
                            @endif
                        </div>

                        @if($lead->gstin || $lead->partner?->tax_id)
                            <div class="flex items-center justify-between">
                                <span class="theme-muted">GSTIN / Tax ID:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $lead->gstin ?: $lead->partner?->tax_id }}</span>
                            </div>
                        @endif

                        @if($lead->address || $lead->partner?->address)
                            <div class="flex items-start justify-between">
                                <span class="theme-muted">Address:</span>
                                <span class="font-medium text-right max-w-[170px] truncate" title="{{ $lead->address ?: $lead->partner?->address }}">{{ $lead->address ?: $lead->partner?->address }}</span>
                            </div>
                        @endif

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Location:</span>
                            <span class="font-medium">
                                {{ trim(($lead->city ?? '') . ($lead->state ? ', ' . $lead->state : ''), ', ') ?: 'Not specified' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="theme-muted">Created Timestamp:</span>
                            <span class="font-mono text-[11px]">{{ $lead->created_at->format('M d, Y H:i') }}</span>
                        </div>

                        @if($lead->lost_reason)
                            <div class="pt-2 border-t border-inherit">
                                <span class="block text-[10.5px] font-bold uppercase tracking-wider text-rose-500 mb-0.5">Lost Reason</span>
                                <p class="text-rose-600 dark:text-rose-400 font-medium text-[11.5px] bg-rose-500/10 p-2 rounded border border-rose-500/20">
                                    {{ $lead->lost_reason }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Commercial Notes --}}
                @if($lead->notes)
                    <div class="theme-card p-4 rounded-xl border shadow-xs space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 border-b border-inherit pb-2">
                            Commercial Requirements & Notes
                        </h3>
                        <p class="text-xs text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                            {{ $lead->notes }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- Right Column: Interactive Activity Timeline & Quick Logger (2 cols) --}}
            <div class="lg:col-span-2 space-y-4">
                {{-- Quick Activity Logger Card --}}
                @can('crm.activity.manage')
                <div class="theme-card p-4 rounded-xl border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-inherit pb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            Log Commercial Activity
                        </h3>
                        <span class="text-[11px] theme-muted">Timeline updates instantly</span>
                    </div>

                    <form method="POST" action="{{ route('crm.leads.activities.store', $lead->id) }}" class="space-y-3">
                        @csrf

                        <div class="flex flex-wrap items-center gap-2">
                            <label class="text-[11px] font-bold uppercase tracking-wider theme-muted mr-1">Type:</label>
                            @foreach ($activityTypes as $type)
                                @if($type->value !== 'stage_change')
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold border cursor-pointer hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                        <input type="radio" name="activity_type" value="{{ $type->value }}" {{ $loop->first ? 'checked' : '' }} class="text-indigo-600">
                                        <span>
                                            @if($type->value === 'call') 📞 @elseif($type->value === 'email') ✉️ @elseif($type->value === 'meeting') 📅 @else 📝 @endif
                                            {{ $type->label() }}
                                        </span>
                                    </label>
                                @endif
                            @endforeach
                        </div>

                        <div>
                            <textarea name="description" required rows="2" placeholder="Summary of discussion, client questions, pricing discussed, next follow-up action..." class="theme-input rounded px-3 py-2 text-xs w-full"></textarea>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] theme-muted">Next Scheduled:</span>
                                <input type="date" name="scheduled_at" class="theme-input rounded px-2.5 py-1 text-xs font-mono">
                            </div>

                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-md text-xs font-semibold cursor-pointer shadow-xs">
                                Post Activity to Timeline
                            </button>
                        </div>
                    </form>
                </div>
                @endcan

                {{-- Activity Stream Timeline --}}
                <div class="theme-card p-5 rounded-xl border shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-inherit pb-2.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            Activity History & Audit Trail ({{ $lead->activities->count() }})
                        </h3>
                    </div>

                    @if($lead->activities->isEmpty())
                        <div class="py-12 text-center text-xs theme-muted">
                            No interaction history recorded yet. Use the logger above to log phone calls, emails, or notes.
                        </div>
                    @else
                        <div class="relative pl-6 space-y-4 before:content-[''] before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 dark:before:bg-slate-800">
                            @foreach ($lead->activities as $act)
                                <div class="relative group">
                                    {{-- Dot / Icon --}}
                                    <span class="absolute -left-6 top-1 w-5 h-5 rounded-full flex items-center justify-center text-[10px] shadow-xs border border-inherit" style="background-color: {{ $act->activity_type->color() }}22; color: {{ $act->activity_type->color() }}">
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

                                    {{-- Content Bubble --}}
                                    <div class="theme-card p-3 rounded-lg border shadow-xs text-xs space-y-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                                                {{ $act->activity_type->label() }}
                                                <span class="text-[10.5px] theme-muted font-normal">• by {{ $act->user->name ?? 'System' }}</span>
                                            </span>
                                            <span class="text-[10.5px] theme-muted font-mono">{{ $act->created_at->format('M d, Y H:i') }}</span>
                                        </div>
                                        <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line text-[11.5px] leading-relaxed">
                                            {{ $act->description }}
                                        </p>
                                        @if($act->scheduled_at)
                                            <div class="text-[10.5px] text-indigo-600 font-semibold pt-1">
                                                Target schedule: {{ $act->scheduled_at->format('M d, Y') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Convert to Sales Order Modal --}}
    @if(!$lead->converted_sales_order_id)
        <div id="modal-convert-lead" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 lg:p-6 hidden transition-all duration-200 overflow-y-auto" role="dialog" aria-modal="true" onclick="if(event.target === this) closeConvertLeadModal()">
            <div class="relative w-full max-w-4xl theme-modal bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl my-auto flex flex-col max-h-[92vh] sm:max-h-[88vh] overflow-hidden" onclick="event.stopPropagation()">
                <div class="flex items-center justify-between p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 shrink-0">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg shrink-0">
                            🚀
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">Convert Lead to Sales Order</h3>
                            <p class="text-xs theme-muted truncate">{{ $lead->lead_number }} &bull; {{ $lead->company_name }} ({{ $lead->contact_name }})</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeConvertLeadModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg text-lg leading-none cursor-pointer hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('crm.leads.convert', $lead->id) }}" id="form-convert-lead" onsubmit="return validateConvertForm(event)" class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1">
                    @csrf

                    {{-- Customer Profile & Statutory GST Verification --}}
                    <div class="bg-indigo-50/40 dark:bg-indigo-950/20 p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-wide flex items-center gap-1.5">
                                <span>🏛️</span> Customer Account &amp; Statutory GST Verification
                            </h4>
                            <span class="text-[10.5px] theme-muted hidden sm:inline">Verifies legal entity &amp; GSTIN compliance</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Customer / Legal Entity Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="customer_name" required value="{{ old('customer_name', $lead->partner?->name ?? $lead->company_name ?: $lead->contact_name) }}" class="theme-input w-full rounded px-2.5 py-1.5 text-xs font-medium">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Customer GSTIN / Tax ID
                                </label>
                                <input type="text" name="gstin" maxlength="15" value="{{ old('gstin', $lead->gstin ?? $lead->partner?->tax_id) }}" placeholder="e.g. 27ABCDE1234F1Z5" class="theme-input w-full rounded px-2.5 py-1.5 text-xs font-mono uppercase">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Place of Supply / State
                                </label>
                                <input type="text" name="state" value="{{ old('state', $lead->state ?? 'Maharashtra') }}" placeholder="e.g. Maharashtra" class="theme-input w-full rounded px-2.5 py-1.5 text-xs">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    City
                                </label>
                                <input type="text" name="city" value="{{ old('city', $lead->city) }}" placeholder="e.g. Mumbai" class="theme-input w-full rounded px-2.5 py-1.5 text-xs">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Primary Contact Phone
                                </label>
                                <input type="text" name="phone" value="{{ old('phone', $lead->phone ?? $lead->partner?->phone) }}" class="theme-input w-full rounded px-2.5 py-1.5 text-xs font-mono">
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                    Official Billing &amp; Delivery Address
                                </label>
                                <input type="text" name="address" value="{{ old('address', $lead->address ?? $lead->partner?->address) }}" placeholder="e.g. Plot 42, MIDC Industrial Area" class="theme-input w-full rounded px-2.5 py-1.5 text-xs">
                            </div>
                        </div>
                    </div>

                    {{-- Fulfillment Warehouse Dropdown --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 dark:bg-slate-800/40 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Destination / Fulfillment Warehouse <span class="text-rose-500">*</span>
                            </label>
                            <select name="warehouse_id" required class="theme-input w-full rounded-lg px-2.5 py-1.5 text-xs font-medium">
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code }})</option>
                                @endforeach
                            </select>
                            <p class="text-[10.5px] theme-muted mt-1">Warehouse where reserved stock will be allocated and dispatched from.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Target Delivery Due Date
                            </label>
                            <input type="date" name="delivery_due_date" value="{{ $lead->expected_close_date?->format('Y-m-d') ?? now()->addDays(7)->format('Y-m-d') }}" class="theme-input w-full rounded-lg px-2.5 py-1.5 text-xs font-mono">
                            <p class="text-[10.5px] theme-muted mt-1">Pre-filled from lead expected close date.</p>
                        </div>
                    </div>

                    {{-- Line Items Table --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                Product Line Items
                            </h4>
                            <button type="button" onclick="addConvertRow()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-2.5 py-1 rounded text-xs flex items-center gap-1.5 transition-colors cursor-pointer shadow-xs">
                                <span>+</span> Add Product Row
                            </button>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-800/60 theme-muted font-bold uppercase text-[10px] tracking-wider">
                                    <tr>
                                        <th class="py-2.5 px-3 min-w-[220px]">Product</th>
                                        <th class="py-2.5 px-3 min-w-[120px]">Warranty</th>
                                        <th class="py-2.5 px-3 text-right min-w-[80px]">Qty</th>
                                        <th class="py-2.5 px-3 text-right min-w-[95px]">Unit Price ({{ $currencySymbol ?? '$' }})</th>
                                        <th class="py-2.5 px-3 text-center min-w-[120px]">Tax Slab</th>
                                        <th class="py-2.5 px-3 text-right min-w-[100px]">Line Total</th>
                                        <th class="py-2.5 px-2 text-center w-8"></th>
                                    </tr>
                                </thead>
                                <tbody id="convert-line-items-body" class="divide-y divide-slate-200 dark:divide-slate-800">
                                    {{-- Rows populated via JS --}}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Live Totals Summary Bar --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 sm:p-3.5 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-800">
                        <div class="text-xs theme-muted">
                            Initial Lead Valuation: <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $currencySymbol ?? '$' }}{{ number_format($lead->estimated_value, 2) }}</span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 sm:flex sm:items-center sm:gap-5 text-xs font-mono">
                            <div class="min-w-0">
                                <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Subtotal:</span>
                                <span id="convert-subtotal" class="font-bold text-slate-800 dark:text-slate-200 truncate block">{{ $currencySymbol ?? '$' }}0.00</span>
                            </div>
                            <div class="min-w-0">
                                <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Tax:</span>
                                <span id="convert-tax-total" class="font-bold text-slate-800 dark:text-slate-200 truncate block">{{ $currencySymbol ?? '$' }}0.00</span>
                            </div>
                            <div class="min-w-0 pl-2 sm:pl-3 border-l border-slate-300 dark:border-slate-700">
                                <span class="theme-muted block text-[10px] sm:text-[10.5px] truncate">Total:</span>
                                <span id="convert-grand-total" class="font-bold text-xs sm:text-sm text-emerald-600 dark:text-emerald-400 truncate block">{{ $currencySymbol ?? '$' }}0.00</span>
                            </div>
                        </div>
                    </div>

                    {{-- Modal Actions --}}
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-200 dark:border-slate-800 shrink-0">
                        <button type="button" onclick="closeConvertLeadModal()" class="px-3.5 py-2 rounded-lg text-xs font-semibold theme-card border hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 shadow-xs cursor-pointer">
                            <span>🚀</span> Confirm & Launch Sales Order
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            const availableProducts = @json($products ?? []);
            const availableWarranties = @json($warrantyPlans ?? []);
            const availableTaxes = @json($taxRates ?? []);
            const currencySign = "{{ $currencySymbol ?? '$' }}";
            let convertRowIdx = 0;

            function addConvertRow() {
                const tbody = document.getElementById('convert-line-items-body');
                if (!tbody) return;

                const row = document.createElement('tr');
                row.id = `convert-row-${convertRowIdx}`;
                row.className = 'hover:bg-black/5 dark:hover:bg-white/5 transition-colors';

                let prodOptions = '<option value="">-- Choose Product --</option>';
                availableProducts.forEach(p => {
                    const price = parseFloat(p.selling_price || 0).toFixed(2);
                    const uom = (p.unit_of_measure && p.unit_of_measure.symbol) ? p.unit_of_measure.symbol : '';
                    prodOptions += `<option value="${p.id}" data-price="${price}" data-tax="${p.tax_rate_id || ''}" data-warranty="${p.default_warranty_plan_id || ''}">${p.name} (${p.sku}) - ${currencySign}${price} / ${uom}</option>`;
                });

                let warrantyOptions = '<option value="">None</option>';
                availableWarranties.forEach(w => {
                    warrantyOptions += `<option value="${w.id}">${w.name} (${w.duration_months}m)</option>`;
                });

                let taxOptions = '';
                availableTaxes.forEach(t => {
                    taxOptions += `<option value="${t.id}" data-rate="${parseFloat(t.rate)}">${t.name} (${parseFloat(t.rate)}%)</option>`;
                });

                row.innerHTML = `
                    <td class="py-2 px-3">
                        <select name="items[${convertRowIdx}][product_id]" required onchange="onConvertProductSelected(this, ${convertRowIdx})" class="theme-input w-full rounded px-2 py-1.5 text-xs font-medium">
                            ${prodOptions}
                        </select>
                    </td>
                    <td class="py-2 px-3">
                        <select name="items[${convertRowIdx}][warranty_plan_id]" id="convert-warranty-${convertRowIdx}" class="theme-input w-full rounded px-2 py-1.5 text-xs">
                            ${warrantyOptions}
                        </select>
                    </td>
                    <td class="py-2 px-3 text-right">
                        <input type="number" name="items[${convertRowIdx}][ordered_quantity]" id="convert-qty-${convertRowIdx}" value="1" min="0.0001" step="any" required oninput="recalcConvertTotals()" class="theme-input min-w-[80px] w-full rounded px-2 py-1.5 text-xs font-mono text-right">
                    </td>
                    <td class="py-2 px-3 text-right">
                        <input type="number" name="items[${convertRowIdx}][unit_price]" id="convert-price-${convertRowIdx}" value="0.00" min="0" step="0.01" required oninput="recalcConvertTotals()" class="theme-input min-w-[95px] w-full rounded px-2 py-1.5 text-xs font-mono text-right">
                    </td>
                    <td class="py-2 px-3 text-center">
                        <select name="items[${convertRowIdx}][tax_rate_id]" id="convert-tax-${convertRowIdx}" onchange="recalcConvertTotals()" class="theme-input min-w-[120px] w-full rounded px-2 py-1.5 text-xs">
                            ${taxOptions}
                        </select>
                    </td>
                    <td class="py-2 px-3 text-right font-mono font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap" id="convert-linetotal-${convertRowIdx}">
                        ${currencySign}0.00
                    </td>
                    <td class="py-2 px-2 text-center">
                        <button type="button" onclick="removeConvertRow(${convertRowIdx})" class="text-rose-500 hover:text-rose-700 text-sm font-bold p-1 cursor-pointer" title="Remove Row">&times;</button>
                    </td>
                `;

                tbody.appendChild(row);
                convertRowIdx++;
                recalcConvertTotals();
            }

            function onConvertProductSelected(selectEl, idx) {
                const selectedOpt = selectEl.options[selectEl.selectedIndex];
                if (!selectedOpt || !selectedOpt.value) return;

                const price = selectedOpt.getAttribute('data-price');
                const taxId = selectedOpt.getAttribute('data-tax');
                const warrantyId = selectedOpt.getAttribute('data-warranty');

                if (price !== null && document.getElementById(`convert-price-${idx}`)) {
                    document.getElementById(`convert-price-${idx}`).value = parseFloat(price).toFixed(2);
                }
                if (taxId && document.getElementById(`convert-tax-${idx}`)) {
                    document.getElementById(`convert-tax-${idx}`).value = taxId;
                }
                if (warrantyId && document.getElementById(`convert-warranty-${idx}`)) {
                    document.getElementById(`convert-warranty-${idx}`).value = warrantyId;
                }

                recalcConvertTotals();
            }

            function removeConvertRow(idx) {
                const row = document.getElementById(`convert-row-${idx}`);
                if (row) {
                    row.remove();
                    recalcConvertTotals();
                }
            }

            function recalcConvertTotals() {
                let subtotal = 0;
                let totalTax = 0;

                for (let i = 0; i < convertRowIdx; i++) {
                    const qtyEl = document.getElementById(`convert-qty-${i}`);
                    const priceEl = document.getElementById(`convert-price-${i}`);
                    const taxEl = document.getElementById(`convert-tax-${i}`);
                    const lineTotalEl = document.getElementById(`convert-linetotal-${i}`);

                    if (qtyEl && priceEl && lineTotalEl) {
                        const qty = parseFloat(qtyEl.value) || 0;
                        const price = parseFloat(priceEl.value) || 0;
                        const lineSub = qty * price;

                        let taxRatePct = 18;
                        if (taxEl && taxEl.selectedIndex >= 0) {
                            const opt = taxEl.options[taxEl.selectedIndex];
                            if (opt && opt.getAttribute('data-rate')) {
                                taxRatePct = parseFloat(opt.getAttribute('data-rate'));
                            }
                        }

                        const lineTax = lineSub * (taxRatePct / 100);
                        const lineTot = lineSub + lineTax;

                        lineTotalEl.innerText = `${currencySign}${lineTot.toFixed(2)}`;
                        subtotal += lineSub;
                        totalTax += lineTax;
                    }
                }

                const grandTotal = subtotal + totalTax;
                if (document.getElementById('convert-subtotal')) {
                    document.getElementById('convert-subtotal').innerText = `${currencySign}${subtotal.toFixed(2)}`;
                }
                if (document.getElementById('convert-tax-total')) {
                    document.getElementById('convert-tax-total').innerText = `${currencySign}${totalTax.toFixed(2)}`;
                }
                if (document.getElementById('convert-grand-total')) {
                    document.getElementById('convert-grand-total').innerText = `${currencySign}${grandTotal.toFixed(2)}`;
                }
            }

            function validateConvertForm(e) {
                const tbody = document.getElementById('convert-line-items-body');
                const rows = tbody ? tbody.querySelectorAll('tr') : [];
                let hasValidItem = false;

                rows.forEach(row => {
                    const prodSelect = row.querySelector('select[name*="[product_id]"]');
                    const qtyInput = row.querySelector('input[name*="[ordered_quantity]"]');
                    if (prodSelect && prodSelect.value && qtyInput && parseFloat(qtyInput.value) > 0) {
                        hasValidItem = true;
                    }
                });

                if (!hasValidItem) {
                    if (e) e.preventDefault();
                    alert('Please select at least one product and specify quantity (> 0) in the line items table. A Sales Order cannot be created empty.');
                    return false;
                }
                return true;
            }

            function openConvertLeadModal() {
                const m = document.getElementById('modal-convert-lead');
                if (!m) return;
                m.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                const tbody = document.getElementById('convert-line-items-body');
                if (tbody && tbody.children.length === 0 && availableProducts.length > 0) {
                    addConvertRow();
                }
            }

            function closeConvertLeadModal() {
                const m = document.getElementById('modal-convert-lead');
                if (!m) return;
                m.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }

            document.addEventListener('DOMContentLoaded', function () {
                const m = document.getElementById('modal-convert-lead');
                if (m) {
                    m.showModal = openConvertLeadModal;
                    m.close = closeConvertLeadModal;
                }

                if (document.getElementById('convert-line-items-body') && availableProducts.length > 0) {
                    const tbody = document.getElementById('convert-line-items-body');
                    if (tbody.children.length === 0) {
                        addConvertRow();
                    }
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeConvertLeadModal();
                }
            });
        </script>
    @endif
</x-layouts.app>
