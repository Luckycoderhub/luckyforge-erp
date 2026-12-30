<x-layouts.app :title="'Edit Service Job Card ' . $ticket->ticket_number">
    <div class="space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('services.tickets.index') }}" class="hover:text-amber-500 transition-colors">Field Service Desk</a>
                    <span>/</span>
                    <a href="{{ route('services.tickets.show', $ticket->id) }}" class="hover:text-amber-500 transition-colors">{{ $ticket->ticket_number }}</a>
                    <span>/</span>
                    <span class="text-amber-500">Edit Work Order</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-3">
                    <span class="p-2 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    Edit Service Job Card: {{ $ticket->ticket_number }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Update equipment diagnosis, site location, priority level, technician assignment, and resolution notes.
                </p>
            </div>
            <div>
                <a href="{{ route('services.tickets.show', $ticket->id) }}" 
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    &larr; Return to Job Card
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-sm">
                <div class="font-bold mb-1">Please correct the following errors:</div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('services.tickets.update', $ticket->id) }}" method="POST" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Form (2 cols) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Client & Site Section -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5"
                         x-data="{ isWalkin: {{ old('is_walkin_customer', $ticket->is_walkin_customer ? 'true' : 'false') }} }">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                Client & Plant Location
                            </h2>
                            <!-- Client Type Switcher -->
                            <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800 rounded-xl text-xs font-semibold">
                                <button type="button" @click="isWalkin = false"
                                        :class="!isWalkin ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                                    Registered Customer
                                </button>
                                <button type="button" @click="isWalkin = true"
                                        :class="isWalkin ? 'bg-amber-500 text-slate-950 font-bold shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                                    Walk-In / Direct
                                </button>
                            </div>
                        </div>

                        <input type="hidden" name="is_walkin_customer" :value="isWalkin ? '1' : '0'">

                        <!-- Registered Customer Selection -->
                        <div x-show="!isWalkin" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="customer_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Registered Customer / Client <span class="text-rose-500">*</span>
                                </label>
                                <select name="customer_id" id="customer_id" :required="!isWalkin"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                    <option value="">-- Select Customer / Client --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ old('customer_id', $ticket->customer_id) == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }} ({{ $c->code ?? 'CUST-'.$c->id }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="site_location" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Site / Shopfloor Address <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="site_location" id="site_location" required
                                       value="{{ old('site_location', $ticket->site_location) }}"
                                       placeholder="e.g. Unit 4, Sector 58 Industrial Area, Faridabad"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- Walk-In Customer Form -->
                        <div x-show="isWalkin" x-cloak class="space-y-4 p-4 rounded-xl bg-amber-500/5 border border-amber-500/20">
                            <div class="flex items-center gap-2 text-xs font-bold text-amber-600 dark:text-amber-400">
                                <span>⚡ Walk-In Client Mode Active</span>
                                <span class="text-[11px] font-normal text-slate-500">— Unregistered ad-hoc client details</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        Client / Company Name <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="walkin_customer_name" value="{{ old('walkin_customer_name', $ticket->walkin_customer_name) }}"
                                           :required="isWalkin" placeholder="e.g. Omkar Precision Tooling"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        Contact Phone / Mobile
                                    </label>
                                    <input type="text" name="walkin_customer_phone" value="{{ old('walkin_customer_phone', $ticket->walkin_customer_phone) }}"
                                           placeholder="e.g. +91 98220 12345"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="site_location_walkin" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Site / Breakdown Address <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="site_location_alt" :value="$ticket.site_location" @input="document.getElementById('site_location').value = $event.target.value"
                                       placeholder="Workshop or site address where machine is located..."
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Machine Telemetry Section -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Asset & Machine Telemetry
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="machine_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Machine / Equipment Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="machine_name" id="machine_name" required
                                       placeholder="e.g. 6kW Fiber Laser Cutting Bed (Trumpf)"
                                       value="{{ old('machine_name', $ticket->machine_name) }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>

                            <div>
                                <label for="machine_serial_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Machine Serial Number / Chasis No.
                                </label>
                                <input type="text" name="machine_serial_no" id="machine_serial_no"
                                       placeholder="e.g. SN-FLC-2024-9842"
                                       value="{{ old('machine_serial_no', $ticket->machine_serial_no) }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="fault_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Fault & Symptom Description <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="fault_description" id="fault_description" rows="3" required
                                      placeholder="Describe the failure symptoms, error codes, operational conditions when line stopped..."
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ old('fault_description', $ticket->fault_description) }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <div>
                                <label for="root_cause_analysis" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Root Cause Analysis (RCA)
                                </label>
                                <textarea name="root_cause_analysis" id="root_cause_analysis" rows="3"
                                          placeholder="Technical diagnosis: component wear, electrical short, fluid contamination..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ old('root_cause_analysis', $ticket->root_cause_analysis) }}</textarea>
                            </div>

                            <div>
                                <label for="resolution_summary" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Resolution & Corrective Actions
                                </label>
                                <textarea name="resolution_summary" id="resolution_summary" rows="3"
                                          placeholder="Actions completed: replaced optical sensor, flushed hydraulic valve..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ old('resolution_summary', $ticket->resolution_summary) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Controls (1 col) -->
                <div class="space-y-6">
                    <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Dispatch & Priority
                        </h2>

                        <div>
                            <label for="priority" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Breakdown Severity Priority <span class="text-rose-500">*</span>
                            </label>
                            <select name="priority" id="priority" required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-medium focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <option value="normal" {{ old('priority', $ticket->priority) === 'normal' ? 'selected' : '' }}>🟢 Normal (Scheduled Visit)</option>
                                <option value="high" {{ old('priority', $ticket->priority) === 'high' ? 'selected' : '' }}>🟠 High (Partial Line Impairment)</option>
                                <option value="urgent_line_down" {{ old('priority', $ticket->priority) === 'urgent_line_down' ? 'selected' : '' }}>🔴 Urgent (Complete Line Down / Stoppage)</option>
                            </select>
                        </div>

                        <div>
                            <label for="assigned_technician_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Assigned Lead Technician
                            </label>
                            <select name="assigned_technician_id" id="assigned_technician_id"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <option value="">-- Leave Unassigned (Dispatch Desk) --</option>
                                @foreach($technicians as $t)
                                    <option value="{{ $t->id }}" {{ old('assigned_technician_id', $ticket->assigned_technician_id) == $t->id ? 'selected' : '' }}>
                                        {{ $t->first_name }} {{ $t->last_name }} ({{ $t->department?->name ?? 'Service Engineer' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="is_warranty_covered" value="1"
                                       {{ old('is_warranty_covered', $ticket->is_warranty_covered) ? 'checked' : '' }}
                                       class="mt-1 rounded border-slate-300 dark:border-slate-700 text-amber-500 focus:ring-amber-400">
                                <div class="text-xs">
                                    <span class="font-bold text-slate-900 dark:text-white block">Warranty / AMC Covered</span>
                                    <span class="text-slate-500 dark:text-slate-400">If checked, parts and labor are zero-rated on generated customer invoices.</span>
                                </div>
                            </label>
                        </div>

                        <!-- Current Status Read-Only Pill -->
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 text-xs space-y-1">
                            <div class="text-slate-400 font-semibold uppercase">Current Job Status</div>
                            <div class="font-mono font-bold text-slate-800 dark:text-slate-200 uppercase">{{ str_replace('_', ' ', $ticket->status) }}</div>
                            <div class="text-[11px] text-slate-500">Invoiced tickets are locked from changes. Completed tickets can have notes & RCA updated.</div>
                        </div>

                        <!-- Submit Action -->
                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2">
                            <button type="submit" 
                                    :disabled="submitting"
                                    class="w-full py-3 px-4 rounded-xl text-sm font-bold bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-slate-950 shadow-lg shadow-amber-500/25 transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span x-text="submitting ? 'Saving Changes...' : 'Save Changes'">Save Changes</span>
                            </button>
                            <a href="{{ route('services.tickets.show', $ticket->id) }}" 
                               class="w-full py-2.5 px-4 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 transition-colors block text-center">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
