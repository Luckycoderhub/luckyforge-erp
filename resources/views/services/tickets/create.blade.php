<x-layouts.app :title="'Log Breakdown / Service Job Card'">
    <div class="space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                    <a href="{{ route('services.tickets.index') }}" class="hover:text-amber-500 transition-colors">Field Service Desk</a>
                    <span>/</span>
                    <span class="text-amber-500">New Breakdown Incident</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-3">
                    <span class="p-2 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/20">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    Dispatch Breakdown & Service Ticket
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Log machine breakdowns, critical industrial equipment failure, or preventive service tickets with telemetry & technician dispatch.
                </p>
            </div>
            <div>
                <a href="{{ route('services.tickets.index') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-slate-700 dark:text-slate-200">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Back to Work Orders
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-sm">
                <div class="font-bold mb-1">Please fix the following validation errors:</div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('services.tickets.store') }}" method="POST" class="space-y-6" x-data="serviceTicketForm()">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Form (2 cols) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Client & Site Section -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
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
                                    🏢 Registered Customer
                                </button>
                                <button type="button" @click="isWalkin = true"
                                        :class="isWalkin ? 'bg-amber-500 text-slate-950 font-bold shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">
                                    🚶 Walk-In / Unregistered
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
                                <select name="customer_id" id="customer_id" :required="!isWalkin" x-model="selectedCustomerId"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                    <option value="">-- Select Customer / Client --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }} ({{ $c->code ?? 'CUST-'.$c->id }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="site_location" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Site / Shopfloor Address <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="site_location" id="site_location" required x-model="siteLocation"
                                       placeholder="e.g. Unit 4, Sector 58 Industrial Area, Faridabad"
                                       value="{{ old('site_location') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- Walk-In Customer Form -->
                        <div x-show="isWalkin" x-cloak class="space-y-4 p-4 rounded-xl bg-amber-500/5 border border-amber-500/20">
                            <div class="flex items-center gap-2 text-xs font-bold text-amber-600 dark:text-amber-400">
                                <span>⚡ Walk-In Client Mode Active</span>
                                <span class="text-[11px] font-normal text-slate-500">— An ad-hoc ticket and customer profile will be created without prior registration.</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        Client / Company Name <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="walkin_customer_name" value="{{ old('walkin_customer_name') }}"
                                           :required="isWalkin" placeholder="e.g. Omkar Precision Tooling"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        Contact Phone / Mobile
                                    </label>
                                    <input type="text" name="walkin_customer_phone" value="{{ old('walkin_customer_phone') }}"
                                           placeholder="e.g. +91 98220 12345"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        Email Address (For Tax Invoice)
                                    </label>
                                    <input type="email" name="walkin_customer_email" value="{{ old('walkin_customer_email') }}"
                                           placeholder="accounts@client.com"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                        GSTIN / Tax ID (Optional)
                                    </label>
                                    <input type="text" name="walkin_customer_gstin" value="{{ old('walkin_customer_gstin') }}"
                                           placeholder="e.g. 27AABCT3518Q1ZV"
                                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm uppercase font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Billing & Dispatch Address
                                </label>
                                <textarea name="walkin_billing_address" rows="2" placeholder="Full workshop or billing address..."
                                          class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ old('walkin_billing_address') }}</textarea>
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

                        <!-- Customer Equipment Preset Selector -->
                        <div x-show="!isWalkin" class="p-4 rounded-xl bg-blue-50/60 dark:bg-blue-950/20 border border-blue-200/70 dark:border-blue-800/40 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <label for="customer_equipment_id" class="block text-xs font-bold text-blue-900 dark:text-blue-300">
                                    ⚙️ Choose From Registered Customer Assets (Auto-Fills Telemetry &amp; AMC Status)
                                </label>
                                <a href="{{ route('services.equipment.index') }}" target="_blank" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                    + Asset Registry
                                </a>
                            </div>
                            <select name="customer_equipment_id" id="customer_equipment_id" x-model="selectedEquipmentId" @change="onEquipmentChange($event.target.value)"
                                    class="w-full px-3 py-2 rounded-xl border border-blue-200 dark:border-blue-800 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                <option value="">-- Or Enter Machine Details Manually Below --</option>
                                <template x-for="eq in filteredEquipments" :key="eq.id">
                                    <option :value="eq.id" x-text="eq.equipment_code + ' - ' + eq.model_name + ' (S/N: ' + eq.serial_number + ')'"></option>
                                </template>
                            </select>
                            <div x-show="coverageBadge" x-cloak class="p-2.5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span>🛡️</span>
                                    <span class="font-semibold" x-text="coverageBadge"></span>
                                </div>
                                <span class="text-[10px] uppercase font-mono px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-200 font-bold">Auto-Detected</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="machine_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Machine / Equipment Name <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="machine_name" id="machine_name" required x-model="machineName"
                                       placeholder="e.g. 6kW Fiber Laser Cutting Bed (Trumpf)"
                                       value="{{ old('machine_name') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>

                            <div>
                                <label for="machine_serial_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                    Machine Serial Number / Chasis No.
                                </label>
                                <input type="text" name="machine_serial_no" id="machine_serial_no" x-model="machineSerialNo"
                                       placeholder="e.g. SN-FLC-2024-9842"
                                       value="{{ old('machine_serial_no') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="fault_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Fault & Symptom Description <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="fault_description" id="fault_description" rows="4" required
                                      placeholder="Describe the failure symptoms, error codes (e.g. Alarm 401 Servo Overload), operational conditions when line stopped..."
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ old('fault_description') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Context & Dispatch (1 col) -->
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
                                <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>🟢 Normal (Scheduled Visit)</option>
                                <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>🟠 High (Partial Line Impairment)</option>
                                <option value="urgent_line_down" {{ old('priority') === 'urgent_line_down' ? 'selected' : '' }}>🔴 Urgent (Complete Line Down / Stoppage)</option>
                            </select>
                        </div>

                        <div>
                            <label for="assigned_technician_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Assign Lead Technician
                            </label>
                            <select name="assigned_technician_id" id="assigned_technician_id"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <option value="">-- Leave Unassigned (Dispatch Desk) --</option>
                                @foreach($technicians as $t)
                                    <option value="{{ $t->id }}" {{ old('assigned_technician_id') == $t->id ? 'selected' : '' }}>
                                        {{ $t->first_name }} {{ $t->last_name }} ({{ $t->department?->name ?? 'Service Engineer' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="scheduled_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1">
                                Scheduled Visit Date & Time
                            </label>
                            <input type="datetime-local" name="scheduled_at" id="scheduled_at"
                                   value="{{ old('scheduled_at') }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="is_warranty_covered" value="1" x-model="isWarrantyCovered"
                                       class="w-4 h-4 text-amber-500 rounded border-slate-300 dark:border-slate-700 focus:ring-amber-500">
                                <div>
                                    <span class="text-sm font-semibold text-slate-900 dark:text-white">Covered by AMC / Warranty</span>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Zero charges billed on labor & covered components</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Submit Actions -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                        <button type="submit" 
                                class="w-full py-3 px-4 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-lg shadow-amber-500/25 transition-all flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Generate Work Order
                        </button>
                        <a href="{{ route('services.tickets.index') }}" 
                           class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center justify-center">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        function serviceTicketForm() {
            const equipments = @json($customerEquipmentsData ?? []);

            return {
                isWalkin: {{ old('is_walkin_customer') ? 'true' : 'false' }},
                selectedCustomerId: '{{ old('customer_id', request('customer_id')) }}',
                selectedEquipmentId: '{{ old('customer_equipment_id', request('customer_equipment_id')) }}',
                machineName: '{{ old('machine_name') }}',
                machineSerialNo: '{{ old('machine_serial_no') }}',
                siteLocation: '{{ old('site_location') }}',
                isWarrantyCovered: {{ old('is_warranty_covered') ? 'true' : 'false' }},
                coverageBadge: '',
                equipments: equipments,

                get filteredEquipments() {
                    if (!this.selectedCustomerId) return this.equipments;
                    return this.equipments.filter(e => e.customer_id == this.selectedCustomerId);
                },

                init() {
                    if (this.selectedEquipmentId) {
                        this.onEquipmentChange(this.selectedEquipmentId);
                    }
                },

                onEquipmentChange(id) {
                    const eq = this.equipments.find(e => e.id == id);
                    if (eq) {
                        this.machineName = eq.model_name;
                        this.machineSerialNo = eq.serial_number;
                        if (eq.plant_location && !this.siteLocation) {
                            this.siteLocation = eq.plant_location;
                        }
                        if (!this.selectedCustomerId) {
                            this.selectedCustomerId = eq.customer_id;
                        }
                        this.isWarrantyCovered = eq.is_warranty_covered;
                        this.coverageBadge = eq.coverage_label;
                    } else {
                        this.coverageBadge = '';
                    }
                }
            };
        }
    </script>
</x-layouts.app>
