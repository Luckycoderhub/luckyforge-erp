@php
    $isLockedWon = !empty($lead->converted_sales_order_id);
@endphp
<div id="lead-card-{{ $lead->id }}" 
     data-id="{{ $lead->id }}" 
     data-status="{{ $lead->status->value }}"
     data-value="{{ $lead->estimated_value }}"
     draggable="{{ $isLockedWon ? 'false' : 'true' }}" 
     data-locked="{{ $isLockedWon ? 'true' : 'false' }}"
     class="crm-kanban-card theme-card p-3 rounded-lg border shadow-xs hover:shadow-md {{ $isLockedWon ? 'cursor-default ring-1 ring-emerald-500/30' : 'cursor-grab active:cursor-grabbing' }} transition-all space-y-2.5 group relative select-none">
    
    {{-- Card Header: Priority, Locked Badge & Value --}}
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5">
            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $lead->priority->badgeClass() }}">
                {{ $lead->priority->label() }}
            </span>
            @if($isLockedWon)
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30" title="Locked to Won — Converted to Sales Order">
                    🔒 Won
                </span>
            @endif
        </div>

        <span class="font-mono font-bold text-xs text-slate-900 dark:text-slate-100">
            {{ $currencySymbol ?? '$' }}{{ number_format($lead->estimated_value, 2) }}
        </span>
    </div>

    {{-- Company & Contact Details --}}
    <div>
        <a href="{{ route('crm.leads.show', $lead->id) }}" class="font-bold text-xs text-slate-900 dark:text-slate-100 hover:text-indigo-600 block line-clamp-1">
            {{ $lead->company_name }}
        </a>
        <div class="text-[11px] theme-muted flex items-center justify-between mt-0.5">
            <span class="truncate">{{ $lead->contact_name }}</span>
            <span class="font-mono text-[10px] text-indigo-500 font-semibold">{{ $lead->lead_number }}</span>
        </div>
    </div>

    {{-- Deal Intelligence: Probability & Weighted Value --}}
    <div class="flex items-center justify-between pt-1 border-t border-inherit text-[10.5px]">
        <div class="flex items-center gap-1.5">
            <div class="w-10 bg-slate-200 dark:bg-slate-700 h-1.5 rounded-full overflow-hidden">
                <div class="bg-indigo-600 h-full rounded-full" style="width: {{ $lead->probability_percent }}%"></div>
            </div>
            <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ $lead->probability_percent }}%</span>
        </div>

        <span class="font-mono theme-muted" title="Weighted Forecast: {{ $currencySymbol ?? '$' }}{{ number_format($lead->weighted_value, 2) }}">
            Wt: {{ $currencySymbol ?? '$' }}{{ number_format($lead->weighted_value, 0) }}
        </span>
    </div>

    {{-- Card Footer: Rep attribution & Quick Controls --}}
    <div class="flex items-center justify-between pt-1 border-t border-inherit text-[11px]">
        {{-- Sales Rep Attribution --}}
        <div class="flex items-center gap-1.5" title="Assigned to {{ $lead->assignedTo->name ?? 'Unassigned' }}">
            @if($lead->assignedTo?->photo_url)
                <img src="{{ $lead->assignedTo->photo_url }}" alt="{{ $lead->assignedTo->name }}" class="w-5 h-5 rounded-full object-cover border border-inherit">
            @else
                <span class="w-5 h-5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 font-bold text-[9px] flex items-center justify-center border border-indigo-500/30">
                    {{ strtoupper(substr($lead->assignedTo->name ?? 'U', 0, 1)) }}
                </span>
            @endif
            <span class="text-[10px] font-medium theme-muted truncate max-w-[85px]">{{ $lead->assignedTo->name ?? 'Unassigned' }}</span>
        </div>

        {{-- Stage Transition / Action Buttons --}}
        <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
            @if($lead->status === \App\Enums\LeadStatus::WON && !$lead->converted_sales_order_id)
                <form method="POST" action="{{ route('crm.leads.convert', $lead->id) }}" class="inline">
                    @csrf
                    <button type="submit" title="Convert to Sales Order" class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] transition-colors shadow-xs">
                        Convert &rarr;
                    </button>
                </form>
            @elseif($isLockedWon)
                <a href="{{ route('sales.orders.show', $lead->converted_sales_order_id) }}" title="View Converted Sales Order (Locked)" class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold text-[10px] border border-emerald-500/30 flex items-center gap-1 hover:bg-emerald-500/25">
                    <span>🔒</span> SO #{{ $lead->convertedSalesOrder?->so_number }}
                </a>
            @else
                <a href="{{ route('crm.leads.show', $lead->id) }}" class="p-1 rounded theme-muted hover:text-indigo-600 hover:bg-black/5 dark:hover:bg-white/5" title="View Lead Cockpit">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </a>
            @endif
        </div>
    </div>

    {{-- Mobile One-Tap Stage Shifter --}}
    <div class="sm:hidden flex items-center justify-between gap-1 mt-2 pt-2 border-t border-inherit text-xs">
        <span class="text-[10px] theme-muted font-medium">Stage:</span>
        <select onchange="handleMobileStageChange({{ $lead->id }}, this.value)" 
                class="mobile-stage-select theme-input text-[11px] py-1 px-2 rounded font-medium"
                @if($isLockedWon) disabled title="Lead is converted and locked to Won." @endif>
            @foreach(\App\Enums\LeadStatus::cases() as $stage)
                <option value="{{ $stage->value }}" {{ ($lead->status instanceof \App\Enums\LeadStatus ? $lead->status->value : $lead->status) === $stage->value ? 'selected' : '' }}>
                    {{ $stage->label() }}
                </option>
            @endforeach
        </select>
    </div>
</div>
