<x-layouts.app :title="'Job Card ' . $ticket->ticket_number">
    <div class="space-y-6" x-data="{ 
        dispatchModalOpen: false, 
        addItemModalOpen: false, 
        completeModalOpen: false, 
        itemType: 'service' 
    }">
        <!-- Header & Breadcrumb -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('services.tickets.index') }}" class="hover:text-amber-500 transition-colors">Field Service Desk</a>
                    <span>/</span>
                    <span>Work Orders</span>
                    <span>/</span>
                    <span class="text-amber-500">{{ $ticket->ticket_number }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $ticket->ticket_number }}
                    </h1>
                    @php
                        $priorityClasses = [
                            'urgent_line_down' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                            'high' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                            'normal' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700'
                        ];
                        $statusClasses = [
                            'logged' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            'technician_dispatched' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20',
                            'in_progress' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20',
                            'completed' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20',
                            'invoiced' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20',
                            'cancelled' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20',
                        ];
                    @endphp
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg border {{ $priorityClasses[$ticket->priority] ?? 'bg-slate-100' }}">
                        {{ strtoupper(str_replace('_', ' ', $ticket->priority)) }}
                    </span>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg {{ $statusClasses[$ticket->status] ?? 'bg-slate-100' }}">
                        {{ strtoupper(str_replace('_', ' ', $ticket->status)) }}
                    </span>
                    @if($ticket->is_warranty_covered)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            AMC / WARRANTY ACTIVE
                        </span>
                    @endif
                </div>
            </div>

            <!-- Action Buttons Cockpit -->
            <div class="flex flex-wrap items-center gap-2">
                @if($ticket->status === 'logged')
                    @can('services.tickets.dispatch')
                    <button @click="dispatchModalOpen = true" 
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md shadow-blue-600/20 transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Dispatch Technician
                    </button>
                    @endcan
                @elseif($ticket->status === 'technician_dispatched')
                    @can('services.tickets.complete')
                    <form action="{{ route('services.tickets.start-work', $ticket) }}" method="POST">
                        @csrf
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-sm font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-md shadow-amber-500/20 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Start Repair Work
                        </button>
                    </form>
                    @endcan
                @elseif($ticket->status === 'in_progress')
                    @can('services.tickets.complete')
                    <button @click="addItemModalOpen = true" 
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 dark:hover:bg-slate-600 text-white transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Labor / Spare Part
                    </button>

                    <button @click="completeModalOpen = true" 
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Complete Repair Job
                    </button>
                    @endcan
                @elseif($ticket->status === 'completed' && !$ticket->invoice_id)
                    @can('services.tickets.invoice')
                    <form action="{{ route('services.tickets.convert-invoice', $ticket) }}" method="POST"
                          onsubmit="return confirm('Generate GST Tax Invoice for this completed breakdown ticket? Consumed parts and billable labor will be attached.');">
                        @csrf
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-sm font-bold bg-purple-600 hover:bg-purple-700 text-white shadow-md shadow-purple-600/20 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Generate Tax Invoice
                        </button>
                    </form>
                    @endcan
                @elseif($ticket->invoice_id)
                    @can('services.tickets.invoice')
                    <a href="{{ route('finance.invoices.show', $ticket->invoice_id) }}" 
                       class="px-4 py-2 rounded-xl text-sm font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 hover:bg-purple-500/20 transition-all flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        View Tax Invoice #{{ $ticket->invoice?->invoice_number }}
                    </a>
                    @endcan
                @endif

                @if($ticket->status !== 'invoiced')
                    @can('services.tickets.edit')
                    <a href="{{ route('services.tickets.edit', $ticket->id) }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold border border-amber-500/30 text-amber-600 dark:text-amber-400 hover:bg-amber-500/10 transition-colors flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit Job Card
                    </a>
                    @endcan
                @endif

                <a href="{{ route('services.tickets.pdf', $ticket->id) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl text-sm font-semibold border border-indigo-500/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/10 transition-colors flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Print PDF
                </a>

                <a href="{{ route('services.tickets.index') }}" 
                   class="px-3.5 py-2 rounded-xl text-sm font-medium border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 transition-colors">
                    Back
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-sm font-semibold flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        <!-- Visual Stepper Progress Bar -->
        @php
            $steps = [
                'logged' => ['title' => 'Logged & Ticketed', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                'technician_dispatched' => ['title' => 'Dispatched', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                'in_progress' => ['title' => 'In Repair / Diagnostic', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
                'completed' => ['title' => 'Repair Complete', 'icon' => 'M5 13l4 4L19 7'],
                'invoiced' => ['title' => 'Invoiced & Closed', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z']
            ];
            $order = ['logged', 'technician_dispatched', 'in_progress', 'completed', 'invoiced'];
            $currentIndex = array_search($ticket->status, $order);
            if ($currentIndex === false && $ticket->status === 'cancelled') $currentIndex = -1;
        @endphp

        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                @foreach($order as $idx => $st)
                    @php
                        $isPassed = $currentIndex !== -1 && $currentIndex >= $idx;
                        $isCurrent = $ticket->status === $st;
                    @endphp
                    <div class="flex items-center gap-3 p-3 rounded-xl border {{ $isCurrent ? 'bg-amber-500/10 border-amber-500/30' : ($isPassed ? 'bg-emerald-500/5 border-emerald-500/20' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-800 opacity-60') }}">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $isCurrent ? 'bg-amber-500 text-slate-950 font-bold' : ($isPassed ? 'bg-emerald-500 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-500') }}">
                            @if($isPassed && !$isCurrent)
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            @else
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $steps[$st]['icon'] }}"/>
                                </svg>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Step {{ $idx + 1 }}</div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $steps[$st]['title'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Telemetry & Technician Profile Bento Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Machine Context Card -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                        Machine & Asset Specs
                    </h3>
                    <span class="text-xs text-slate-500 font-mono">{{ $ticket->machine_serial_no ?? 'N/A' }}</span>
                </div>
                <div>
                    <div class="text-base font-bold text-slate-900 dark:text-white">{{ $ticket->machine_name }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                        {{ $ticket->site_location }}
                    </div>
                </div>
                @if($ticket->customerEquipment)
                    <div class="p-2.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/20 border border-blue-200/60 dark:border-blue-800/40 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-blue-700 dark:text-blue-300 font-mono">
                                ⚙️ {{ $ticket->customerEquipment->equipment_code }}
                            </span>
                            <span class="text-[10.5px] px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-200 font-semibold">
                                {{ $ticket->customerEquipment->coverage_status_label }}
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-500">Asset: {{ $ticket->customerEquipment->model_name }}</div>
                    </div>
                @endif
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-xs space-y-1">
                    <span class="font-bold text-slate-600 dark:text-slate-400">Reported Breakdown Fault:</span>
                    <p class="text-slate-800 dark:text-slate-200 bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700/50 italic">
                        "{{ $ticket->fault_description }}"
                    </p>
                </div>
            </div>

            <!-- Customer & Plant Owner -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        Customer & Facility
                    </h3>
                    @if($ticket->is_walkin_customer)
                        <span class="text-xs px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400 font-mono font-bold">
                            Walk-In / Non-Registered
                        </span>
                    @else
                        <span class="text-xs px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-mono">
                            {{ $ticket->customer?->code ?? 'CUST-'.$ticket->customer_id }}
                        </span>
                    @endif
                </div>
                <div>
                    @if($ticket->is_walkin_customer)
                        <div class="text-base font-bold text-slate-900 dark:text-white">{{ $ticket->walkin_customer_name ?: 'Outside Walk-In Client' }}</div>
                        <div class="text-xs text-slate-500 mt-1">
                            {{ $ticket->walkin_customer_email ?? 'No email' }} &bull; {{ $ticket->walkin_customer_phone ?? 'No phone' }}
                        </div>
                        @if($ticket->walkin_customer_gstin)
                            <div class="text-[11px] font-mono text-slate-400 mt-1">GSTIN: {{ $ticket->walkin_customer_gstin }}</div>
                        @endif
                        @if($ticket->walkin_billing_address)
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $ticket->walkin_billing_address }}</div>
                        @endif
                    @else
                        <div class="text-base font-bold text-slate-900 dark:text-white">{{ $ticket->customer?->name }}</div>
                        <div class="text-xs text-slate-500 mt-1">
                            {{ $ticket->customer?->email ?? 'No email on file' }} &bull; {{ $ticket->customer?->phone ?? 'No phone' }}
                        </div>
                    @endif
                </div>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500">
                    <span>Logged By: {{ $ticket->creator?->name ?? 'System' }}</span>
                    <span>{{ $ticket->created_at->format('d M Y, H:i') }}</span>
                </div>
            </div>

            <!-- Assigned Field Technician -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Lead Service Technician
                    </h3>
                    @if($ticket->status === 'logged')
                        @can('services.tickets.dispatch')
                        <button @click="dispatchModalOpen = true" class="text-xs font-bold text-amber-500 hover:underline">
                            Assign Now
                        </button>
                        @endcan
                    @endif
                </div>
                @if($ticket->assignedTechnician)
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-sm border border-emerald-500/20">
                            {{ substr($ticket->assignedTechnician->first_name, 0, 1) }}{{ substr($ticket->assignedTechnician->last_name, 0, 1) }}
                        </div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $ticket->assignedTechnician->first_name }} {{ $ticket->assignedTechnician->last_name }}
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $ticket->assignedTechnician->department?->name ?? 'Field Service' }} &bull; {{ $ticket->assignedTechnician->phone ?? 'Phone N/A' }}
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-slate-400 block">Scheduled:</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-300">
                                {{ $ticket->scheduled_at ? $ticket->scheduled_at->format('d M, H:i') : 'Immediate' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Dispatched:</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-300">
                                {{ $ticket->dispatched_at ? $ticket->dispatched_at->format('d M, H:i') : 'Pending' }}
                            </span>
                        </div>
                    </div>
                @else
                    <div class="py-4 text-center">
                        <div class="text-xs text-slate-500 italic">No technician currently dispatched to this breakdown.</div>
                        @can('services.tickets.dispatch')
                        <button @click="dispatchModalOpen = true" class="mt-2 text-xs font-bold text-blue-500 hover:underline">
                            + Dispatch Engineer
                        </button>
                        @endcan
                    </div>
                @endif
            </div>
        </div>

        @if($ticket->status === 'completed' || $ticket->status === 'invoiced')
            <!-- Root Cause & Resolution Report -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-500 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Breakdown Root Cause Analysis & Engineering Resolution
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Root Cause Analysis</div>
                        <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $ticket->root_cause_analysis ?? 'No root cause documented.' }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Resolution Summary & Test Run</div>
                        <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $ticket->resolution_summary ?? 'No resolution documented.' }}</p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Service Ticket Items & Consumed Spares Table -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        Consumed Spare Parts & Diagnostic Labor Lines
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Warehouses stock movements are automatically deducted upon breakdown work completion.
                    </p>
                </div>

                @if($ticket->status === 'in_progress')
                    @can('services.tickets.complete')
                    <button @click="addItemModalOpen = true" 
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-md shadow-amber-500/20 transition-all flex items-center gap-1.5 self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Item
                    </button>
                    @endcan
                @endif
            </div>

            <div class="erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3 px-4">Type</th>
                            <th class="py-3 px-4">Item & Description</th>
                            <th class="py-3 px-4">HSN/SAC</th>
                            <th class="py-3 px-4 text-right">Qty</th>
                            <th class="py-3 px-4 text-right">Unit Price</th>
                            <th class="py-3 px-4 text-right">Tax (%)</th>
                            <th class="py-3 px-4 text-right">Total (₹)</th>
                            <th class="py-3 px-4 text-center">Warranty</th>
                            @if($ticket->status === 'in_progress' && auth()->user()->can('services.tickets.complete'))
                                <th class="py-3 px-4 text-right">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($ticket->items as $item)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4">
                                    @if($item->item_type === 'spare_part')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                            SPARE PART
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            SERVICE LABOR
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $item->description }}</div>
                                    @if($item->warehouseLocation)
                                        <div class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                            <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                            Warehouse: {{ $item->warehouseLocation->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs font-mono text-slate-500">{{ $item->hsn_sac_code ?? '-' }}</td>
                                <td class="py-3 px-4 text-right font-mono font-medium">{{ number_format($item->quantity, 2) }}</td>
                                <td class="py-3 px-4 text-right font-mono text-slate-600 dark:text-slate-300">₹{{ number_format($item->unit_price, 2) }}</td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-slate-500">{{ number_format($item->tax_percent, 1) }}%</td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white">₹{{ number_format($item->line_total, 2) }}</td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->is_covered_by_warranty)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            Covered
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                @if($ticket->status === 'in_progress' && auth()->user()->can('services.tickets.complete'))
                                    <td class="py-3 px-4 text-right">
                                        <form action="{{ route('services.tickets.remove-item', [$ticket, $item]) }}" method="POST"
                                              onsubmit="return confirm('Remove this line item?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-rose-500 hover:bg-rose-500/10 transition-colors">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $ticket->status === 'in_progress' && auth()->user()->can('services.tickets.complete') ? 9 : 8 }}" class="py-8 text-center text-slate-400 text-sm italic">
                                    No spare parts or labor lines logged yet.
                                    @if($ticket->status === 'in_progress' && auth()->user()->can('services.tickets.complete'))
                                        <br>
                                        <button @click="addItemModalOpen = true" class="mt-2 text-xs font-bold text-amber-500 hover:underline">
                                            + Add labor or spare parts now
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @php
                $serviceCostChartOptions = [
                    'chart' => ['type' => 'bar', 'height' => 250],
                    'series' => [[
                        'name' => 'Amount (₹)',
                        'data' => [
                            (float) $ticket->total_labor_amount,
                            (float) $ticket->total_parts_amount,
                            (float) $ticket->total_tax_amount,
                        ],
                    ]],
                    'xaxis' => ['categories' => ['Labor', 'Spare parts', 'GST']],
                    'colors' => ['#f59e0b'],
                    'plotOptions' => ['bar' => ['borderRadius' => 5, 'columnWidth' => '45%']],
                    'dataLabels' => ['enabled' => false],
                    'yaxis' => ['min' => 0, 'forceNiceScale' => true],
                    'grid' => ['strokeDashArray' => 4],
                ];
            @endphp
            <div class="erp-bento-card mb-4 rounded-2xl border p-4">
                <h3 class="mb-2 text-sm font-bold text-slate-900 dark:text-white">Job cost breakdown</h3>
                <x-apex-chart :options="$serviceCostChartOptions" label="Job ticket labor, spare parts, and GST amounts" />
            </div>

            <!-- Financial Summary Card -->
            <div class="flex justify-end pt-2">
                <div class="w-full md:w-80 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>Total Labor Amount:</span>
                        <span class="font-mono font-semibold">₹{{ number_format($ticket->total_labor_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>Total Spare Parts Amount:</span>
                        <span class="font-mono font-semibold">₹{{ number_format($ticket->total_parts_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600 dark:text-slate-400">
                        <span>GST Tax Amount:</span>
                        <span class="font-mono font-semibold">₹{{ number_format($ticket->total_tax_amount, 2) }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex justify-between text-sm font-bold text-slate-900 dark:text-white">
                        <span>Billable Grand Total:</span>
                        <span class="font-mono text-amber-500">₹{{ number_format($ticket->grand_total, 2) }}</span>
                    </div>
                </div>
        </div>

        <!-- Touchscreen Customer Acceptance & Digital Signature Pad -->
        @can('services.tickets.complete')
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4"
             x-data="digitalSignaturePad()">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                        Customer Site Sign-Off &amp; Touchscreen Signature Pad
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Capture on-site customer acknowledgment &amp; digital sign-off. Automatically embedded into the official printable A4 job card PDF.
                    </p>
                </div>

                @if($ticket->customer_signature)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 self-start sm:self-auto">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Digitally Verified &amp; Signed
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 self-start sm:self-auto">
                        ⏳ Pending Client Sign-Off
                    </span>
                @endif
            </div>

            @if($ticket->customer_signature)
                <!-- Verified Sign-Off Card -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                    <div class="space-y-2">
                        <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Signee Authorization</div>
                        <div class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                            <span>✍️</span>
                            <span>{{ $ticket->signed_by_name ?: ($ticket->customer?->name ?? 'Authorized Representative') }}</span>
                        </div>
                        <div class="text-xs text-slate-500 flex items-center gap-1">
                            <span>📅 Timestamp:</span>
                            <span class="font-mono font-medium text-slate-700 dark:text-slate-300">{{ $ticket->signed_at ? $ticket->signed_at->format('d M Y, h:i A') : 'Recorded' }}</span>
                        </div>
                        <div class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                            ✓ Job card hand-off and machinery repair operation confirmed.
                        </div>
                    </div>
                    <div class="flex flex-col items-start md:items-end gap-2">
                        <div class="p-2 bg-white rounded-xl border border-slate-200 shadow-xs inline-block">
                            <img src="{{ $ticket->customer_signature }}" alt="Digital Signature" class="max-h-24 max-w-xs object-contain" />
                        </div>
                        @if($ticket->status !== 'invoiced')
                            <button type="button" @click="showPad = !showPad" class="text-xs text-slate-500 hover:text-amber-500 underline transition cursor-pointer">
                                <span x-text="showPad ? 'Hide Re-Signing Pad' : 'Re-Sign / Update Digital Signature'"></span>
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Interactive Touchscreen Canvas -->
            <div x-show="!{{ $ticket->customer_signature ? 'true' : 'false' }} || showPad" x-cloak class="space-y-4 pt-1">
                <form action="{{ route('services.tickets.sign', $ticket) }}" method="POST" @submit.prevent="submitSignature($el)" class="space-y-4">
                    @csrf
                    <input type="hidden" name="customer_signature" x-ref="signatureInput" value="">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                                Client Signee Name &amp; Designation <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="signed_by_name" required x-ref="nameInput"
                                   value="{{ old('signed_by_name', $ticket->signed_by_name ?: ($ticket->is_walkin_customer ? $ticket->walkin_customer_name : $ticket->customer?->name)) }}"
                                   placeholder="e.g. Ramesh Kumar (Plant Head)"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div class="flex items-end justify-between md:justify-end gap-2">
                            <button type="button" @click="clearPad()"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 transition cursor-pointer">
                                Clear Canvas
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-md shadow-indigo-600/20 transition flex items-center gap-2 cursor-pointer">
                                <span>Save &amp; Embed Signature</span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between">
                            <span>Draw signature using finger, stylus, or mouse:</span>
                            <span class="font-mono text-[10px] text-slate-400">Touch-Optimized Canvas (600x180)</span>
                        </div>
                        <div class="w-full border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl bg-white overflow-hidden p-1 shadow-inner">
                            <canvas x-ref="canvas" width="600" height="180"
                                    class="w-full h-40 cursor-crosshair touch-none bg-white block"></canvas>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        <!-- Cross-Module Optional Link: Field Incident Outlays & Expense Claims -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Linked Field Expenses and Technician Outlays
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Track hotel stays, travel tolls, emergency local parts purchases, or food allowances incurred for this service work order.
                    </p>
                </div>
                @can('expenses.create')
                <a href="{{ route('finance.expenses.create', ['ticket_id' => $ticket->id]) }}" 
                   class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Lodge Site Expense
                </a>
                @endcan
            </div>

            @if($ticket->expenseClaims && $ticket->expenseClaims->count() > 0)
                <div class="erp-table-scroll rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                <th class="py-2.5 px-3">Claim #</th>
                                <th class="py-2.5 px-3">Claimant / Payee</th>
                                <th class="py-2.5 px-3">Title</th>
                                <th class="py-2.5 px-3 text-right">Claimed</th>
                                <th class="py-2.5 px-3 text-right">Approved</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($ticket->expenseClaims as $claim)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="py-2.5 px-3 font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                        {{ $claim->claim_number }}
                                    </td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $claim->claimant_display_name }}
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300">
                                        {{ $claim->title }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold">
                                        ₹{{ number_format($claim->total_claimed_amount, 2) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-500">
                                        ₹{{ number_format($claim->total_approved_amount, 2) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $claim->status }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <a href="{{ route('finance.expenses.show', $claim) }}" class="text-indigo-600 dark:text-indigo-400 font-bold hover:underline">
                                            View &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 dark:border-slate-800 rounded-xl">
                    No field technician expense claims or site travel outlays recorded for this job card.
                </div>
            @endif
        </div>

        <!-- ======================= MODALS ======================= -->

        @can('services.tickets.dispatch')
        <!-- Dispatch Modal -->
        <div x-show="dispatchModalOpen"
             x-cloak
             id="modal-dispatch-technician"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="dispatchModalOpen = false"
             @keydown.escape.window="dispatchModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Dispatch Field Technician
                    </h3>
                    <button @click="dispatchModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('services.tickets.dispatch', $ticket) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="modal_technician_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Select Engineer / Technician <span class="text-rose-500">*</span>
                        </label>
                        <select name="technician_id" id="modal_technician_id" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="">-- Choose Field Engineer --</option>
                            @foreach($technicians as $t)
                                <option value="{{ $t->id }}" {{ $ticket->assigned_technician_id == $t->id ? 'selected' : '' }}>
                                    {{ $t->first_name }} {{ $t->last_name }} ({{ $t->department?->name ?? 'Service Desk' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="modal_scheduled_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Scheduled Visit Date & Time
                        </label>
                        <input type="datetime-local" name="scheduled_at" id="modal_scheduled_at"
                               value="{{ $ticket->scheduled_at ? $ticket->scheduled_at->format('Y-m-d\TH:i') : '' }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="dispatchModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md shadow-blue-600/20 cursor-pointer">
                            Confirm Dispatch
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        <!-- 2. Add Item Modal (Labor / Spare Part) -->
        @can('services.tickets.complete')
        <div x-show="addItemModalOpen"
             x-cloak
             id="modal-add-labor"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="addItemModalOpen = false"
             @keydown.escape.window="addItemModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Service Labor / Spare Part
                    </h3>
                    <button @click="addItemModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('services.tickets.add-item', $ticket) }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Item Type Selector Tabs -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-2">Item Category</label>
                        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <button type="button" @click="itemType = 'service'" 
                                    :class="itemType === 'service' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 font-medium'"
                                    class="py-2 text-xs rounded-lg transition-all text-center">
                                Diagnostic & Labor
                            </button>
                            <button type="button" @click="itemType = 'spare_part'" 
                                    :class="itemType === 'spare_part' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 font-medium'"
                                    class="py-2 text-xs rounded-lg transition-all text-center">
                                Warehouse Spare Part
                            </button>
                        </div>
                        <input type="hidden" name="item_type" :value="itemType">
                    </div>

                    <!-- Service Catalog Picker -->
                    <div x-show="itemType === 'service'">
                        <label for="service_item_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Service Item Catalog
                        </label>
                        <select name="service_item_id" id="service_item_id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">-- Choose From Catalog (or enter custom description) --</option>
                            @foreach($serviceItems as $svc)
                                <option value="{{ $svc->id }}" data-rate="{{ $svc->standard_rate }}" data-tax="{{ $svc->tax_percent }}" data-sac="{{ $svc->sac_code }}" data-name="{{ $svc->name }}">
                                    {{ $svc->service_code }} - {{ $svc->name }} (₹{{ number_format($svc->standard_rate, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Spare Part Product Picker -->
                    <div x-show="itemType === 'spare_part'">
                        <label for="product_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Stock Spare Part (Inventory Item)
                        </label>
                        <select name="product_id" id="product_id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">-- Choose Spare Part Product --</option>
                            @foreach(($products ?? $spareProducts ?? []) as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->selling_price ?? $p->unit_price ?? 0 }}" data-tax="{{ $p->tax_rate ?? 18 }}" data-name="{{ $p->name }}">
                                    {{ $p->sku ?? 'SKU-'.$p->id }} - {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Warehouse Selection for Spare Parts -->
                    <div x-show="itemType === 'spare_part'">
                        <label for="warehouse_location_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Deduct From Warehouse Location
                        </label>
                        <select name="warehouse_location_id" id="warehouse_location_id"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">-- Main Default Warehouse --</option>
                            @foreach(($warehouses ?? $locations ?? []) as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->code ?? '' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Line Description -->
                    <div>
                        <label for="item_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Line Item Description <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="description" id="item_description" required
                               placeholder="e.g. Servo Motor Replacement / Diagnostic Inspection"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>

                    <!-- Pricing Details -->
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="item_quantity" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Qty <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="0.01" name="quantity" id="item_quantity" required value="1.00"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>

                        <div>
                            <label for="item_unit_price" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Unit Rate (₹) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="0.01" name="unit_price" id="item_unit_price" required value="0.00"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>

                        <div>
                            <label for="item_tax_percent" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Tax %
                            </label>
                            <input type="number" step="0.01" name="tax_percent" id="item_tax_percent" value="18.00"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="pt-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_covered_by_warranty" value="1"
                                   class="w-4 h-4 text-amber-500 rounded border-slate-300 dark:border-slate-700 focus:ring-amber-500">
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Exempt from charge (Covered under AMC warranty)</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="addItemModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-md shadow-amber-500/20">
                            Add Line Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        <!-- 3. Complete Repair Modal -->
        @can('services.tickets.complete')
        <div x-show="completeModalOpen"
             x-cloak
             id="modal-complete-repair"
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center"
             @click.self="completeModalOpen = false"
             @keydown.escape.window="completeModalOpen = false"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div @click.stop class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Complete Breakdown Repair
                    </h3>
                    <button @click="completeModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>
                @endcan

                <form action="{{ route('services.tickets.complete', $ticket) }}" method="POST" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Submitting this completion form will finalize the work order, deduct all consumed spare parts from warehouse stock, and mark the machine operational.
                    </p>

                    <div>
                        <label for="root_cause_analysis" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Root Cause Analysis (RCA) <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="root_cause_analysis" id="root_cause_analysis" rows="3" required
                                  placeholder="What caused the machine breakdown? (e.g. Contamination in cooling line causing high thermal cutoff, worn planetary gear mesh...)"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="resolution_summary" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                            Resolution Summary & Field Test Results <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="resolution_summary" id="resolution_summary" rows="3" required
                                  placeholder="Action taken to restore machine (e.g. Replaced faulty servo motor, flushed hydraulic valve, completed 45-min dry cycle and cut test with zero alarms...)"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="completeModalOpen = false" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20">
                            Mark Repair Completed
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function digitalSignaturePad() {
            return {
                showPad: false,
                hasDrawn: false,
                ctx: null,
                isDrawing: false,

                init() {
                    this.$nextTick(() => {
                        this.setupCanvas();
                    });

                    this.$watch('showPad', (val) => {
                        if (val) {
                            this.$nextTick(() => this.setupCanvas());
                        }
                    });
                },

                setupCanvas() {
                    const canvas = this.$refs.canvas;
                    if (!canvas) return;

                    this.ctx = canvas.getContext('2d');
                    this.ctx.strokeStyle = '#0f172a';
                    this.ctx.lineWidth = 2.5;
                    this.ctx.lineCap = 'round';
                    this.ctx.lineJoin = 'round';

                    const getPos = (e) => {
                        const rect = canvas.getBoundingClientRect();
                        const scaleX = canvas.width / rect.width;
                        const scaleY = canvas.height / rect.height;
                        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
                        return {
                            x: (clientX - rect.left) * scaleX,
                            y: (clientY - rect.top) * scaleY
                        };
                    };

                    const start = (e) => {
                        e.preventDefault();
                        this.isDrawing = true;
                        const pos = getPos(e);
                        this.ctx.beginPath();
                        this.ctx.moveTo(pos.x, pos.y);
                    };

                    const draw = (e) => {
                        if (!this.isDrawing) return;
                        e.preventDefault();
                        const pos = getPos(e);
                        this.ctx.lineTo(pos.x, pos.y);
                        this.ctx.stroke();
                        this.hasDrawn = true;
                    };

                    const stop = (e) => {
                        if (this.isDrawing) {
                            e.preventDefault();
                            this.isDrawing = false;
                        }
                    };

                    canvas.onmousedown = start;
                    canvas.onmousemove = draw;
                    window.onmouseup = stop;

                    canvas.addEventListener('touchstart', start, { passive: false });
                    canvas.addEventListener('touchmove', draw, { passive: false });
                    window.addEventListener('touchend', stop);
                },

                clearPad() {
                    const canvas = this.$refs.canvas;
                    if (this.ctx && canvas) {
                        this.ctx.clearRect(0, 0, canvas.width, canvas.height);
                        this.hasDrawn = false;
                    }
                },

                submitSignature(form) {
                    const canvas = this.$refs.canvas;
                    if (!this.hasDrawn) {
                        alert('Please draw your digital signature on the touchscreen pad before saving.');
                        return;
                    }
                    const dataUrl = canvas.toDataURL('image/png');
                    this.$refs.signatureInput.value = dataUrl;
                    form.submit();
                }
            };
        }
    </script>
</x-layouts.app>
