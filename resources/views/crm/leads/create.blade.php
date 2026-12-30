<x-layouts.app title="Create Lead" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Leads' => route('crm.leads.index'), 'New Lead' => '']">
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Capture New Prospect / Lead</h2>
                <p class="text-xs theme-muted">Register prospective deal parameters, sales rep attribution, and financial forecast</p>
            </div>
            <a href="{{ route('crm.leads.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                &larr; Back to Leads
            </a>
        </div>

        <form method="POST" action="{{ route('crm.leads.store') }}" class="space-y-4">
            @csrf

            {{-- Card 1: Company & Contact Information --}}
            <x-card title="Commercial Account & Contact" subtitle="Enter organization and primary business contact details">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2 bg-indigo-50/50 dark:bg-indigo-950/20 p-3 rounded-lg border border-indigo-200 dark:border-indigo-800/60">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-wide">
                                Link to Existing Customer / Commercial Partner (Optional)
                            </label>
                            <span class="text-[10.5px] theme-muted">Auto-fills company &amp; tax details</span>
                        </div>
                        <select id="partner_id" name="partner_id" onchange="onPartnerSelected(this)" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-medium">
                            <option value="">-- New Prospective Account (No Existing Partner Record) --</option>
                            @foreach ($partners as $p)
                                <option value="{{ $p->id }}" 
                                        data-name="{{ $p->name }}"
                                        data-email="{{ $p->email }}"
                                        data-phone="{{ $p->phone }}"
                                        data-tax="{{ $p->tax_id }}"
                                        data-address="{{ $p->address }}"
                                        {{ (old('partner_id', $selectedPartner?->id ?? request('partner_id')) == $p->id) ? 'selected' : '' }}>
                                    {{ $p->name }} ({{ $p->partner_number }}) - {{ $p->type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Company / Organization Name *</label>
                        <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $selectedPartner?->name) }}" required placeholder="e.g. Apex Industrial Solutions Ltd" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('company_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">GSTIN / Statutory Tax ID</label>
                        <input type="text" id="gstin" name="gstin" value="{{ old('gstin', $selectedPartner?->tax_id) }}" maxlength="15" placeholder="e.g. 27ABCDE1234F1Z5" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                        @error('gstin') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Primary Contact Name *</label>
                        <input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required placeholder="e.g. Vikram Malhotra (VP Procurement)" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('contact_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $selectedPartner?->email) }}" placeholder="contact@company.com" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('email') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Phone / Mobile</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $selectedPartner?->phone) }}" placeholder="+91 98765 43210" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('phone') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Street Address</label>
                        <input type="text" id="address" name="address" value="{{ old('address', $selectedPartner?->address) }}" placeholder="e.g. Plot 42, MIDC Industrial Area" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">City</label>
                        <input type="text" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Mumbai" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">State / Province</label>
                        <input type="text" id="state" name="state" value="{{ old('state') }}" placeholder="e.g. Maharashtra" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>
            </x-card>

            {{-- Card 2: Deal Valuation & Forecast --}}
            <x-card title="Opportunity Value & Velocity" subtitle="Forecast commercial valuation, win probability, and promised schedule">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Estimated Deal Value ({{ $currencySymbol ?? '$' }}) *</label>
                        <input type="number" step="0.01" min="0" name="estimated_value" value="{{ old('estimated_value', '0.00') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        @error('estimated_value') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Win Probability (%) *</label>
                        <input type="number" min="0" max="100" name="probability_percent" value="{{ old('probability_percent', '50') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                        @error('probability_percent') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Expected Close Date</label>
                        <input type="date" name="expected_close_date" value="{{ old('expected_close_date', date('Y-m-d', strtotime('+30 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('expected_close_date') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>
                </div>
            </x-card>

            {{-- Card 3: Stage, Source & Attribution --}}
            <x-card title="Lifecycle Stage & Sales Attribution" subtitle="Assign staff rep and classify lead origin channel">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Initial Stage *</label>
                        <select name="status" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" {{ old('status', 'new') === $st->value ? 'selected' : '' }}>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Priority *</label>
                        <select name="priority" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($priorities as $pr)
                                <option value="{{ $pr->value }}" {{ old('priority', 'medium') === $pr->value ? 'selected' : '' }}>
                                    {{ $pr->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Acquisition Source *</label>
                        <select name="source" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($sources as $sc)
                                <option value="{{ $sc->value }}" {{ old('source', 'direct') === $sc->value ? 'selected' : '' }}>
                                    {{ $sc->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Assigned Sales Rep</label>
                        <select name="assigned_to_id" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            <option value="">Unassigned</option>
                            @foreach ($salesReps as $rep)
                                <option value="{{ $rep->id }}" {{ old('assigned_to_id', auth()->id()) == $rep->id ? 'selected' : '' }}>
                                    {{ $rep->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Notes & Commercial Requirements</label>
                        <textarea name="notes" rows="3" placeholder="Client pain points, expected purchase quantities, delivery requirements..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </x-card>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <a href="{{ route('crm.leads.index') }}" class="theme-card px-4 py-2 rounded text-xs font-semibold border theme-muted hover:text-slate-200">
                    Cancel
                </a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                    Create Lead &amp; Initialize Pipeline
                </button>
            </div>
        </form>
    </div>

    <script>
        function onPartnerSelected(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            if (!opt || !opt.value) return;

            if (opt.dataset.name && document.getElementById('company_name')) {
                document.getElementById('company_name').value = opt.dataset.name;
            }
            if (opt.dataset.tax && document.getElementById('gstin')) {
                document.getElementById('gstin').value = opt.dataset.tax;
            }
            if (opt.dataset.email && document.getElementById('email') && !document.getElementById('email').value) {
                document.getElementById('email').value = opt.dataset.email;
            }
            if (opt.dataset.phone && document.getElementById('phone') && !document.getElementById('phone').value) {
                document.getElementById('phone').value = opt.dataset.phone;
            }
            if (opt.dataset.address && document.getElementById('address') && !document.getElementById('address').value) {
                document.getElementById('address').value = opt.dataset.address;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const selectEl = document.getElementById('partner_id');
            if (selectEl && selectEl.value) {
                onPartnerSelected(selectEl);
            }
        });
    </script>
</x-layouts.app>
