<x-layouts.app title="Edit Lead {{ $lead->lead_number }}" :breadcrumbs="['CRM' => route('crm.dashboard'), 'Leads' => route('crm.leads.index'), $lead->lead_number => route('crm.leads.show', $lead->id), 'Edit' => '']">
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">Edit Lead [{{ $lead->lead_number }}]</h2>
                <p class="text-xs theme-muted">Modify commercial parameters, close probability, and staff attribution</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('crm.leads.show', $lead->id) }}" class="theme-card px-3 py-1.5 rounded text-xs border theme-muted hover:text-slate-200">
                    &larr; View Cockpit
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('crm.leads.update', $lead->id) }}" class="space-y-4">
            @csrf
            @method('PUT')

            {{-- Card 1: Account & Contact --}}
            <x-card title="Commercial Account & Contact" subtitle="Enter organization and primary business contact details">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2 bg-indigo-50/50 dark:bg-indigo-950/20 p-3 rounded-lg border border-indigo-200 dark:border-indigo-800/60">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-300 uppercase tracking-wide">
                                Link to Existing Commercial Partner (Optional)
                            </label>
                            <span class="text-[10.5px] theme-muted">Connects inquiry to master partner record</span>
                        </div>
                        <select id="partner_id" name="partner_id" onchange="onPartnerSelected(this)" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-medium">
                            <option value="">-- No Linked Partner Record --</option>
                            @foreach ($partners as $p)
                                <option value="{{ $p->id }}" 
                                        data-name="{{ $p->name }}"
                                        data-email="{{ $p->email }}"
                                        data-phone="{{ $p->phone }}"
                                        data-tax="{{ $p->tax_id }}"
                                        data-address="{{ $p->address }}"
                                        {{ (old('partner_id', $lead->partner_id) == $p->id) ? 'selected' : '' }}>
                                    {{ $p->name }} ({{ $p->partner_number }}) - {{ $p->type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Company / Organization Name *</label>
                        <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $lead->company_name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('company_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">GSTIN / Statutory Tax ID</label>
                        <input type="text" id="gstin" name="gstin" value="{{ old('gstin', $lead->gstin) }}" maxlength="15" placeholder="e.g. 27ABCDE1234F1Z5" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono uppercase">
                        @error('gstin') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Primary Contact Name *</label>
                        <input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name', $lead->contact_name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        @error('contact_name') <span class="text-rose-500 text-[10.5px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $lead->email) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Phone / Mobile</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $lead->phone) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Street Address</label>
                        <input type="text" id="address" name="address" value="{{ old('address', $lead->address) }}" placeholder="e.g. Plot 42, Industrial Area" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">City</label>
                        <input type="text" id="city" name="city" value="{{ old('city', $lead->city) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">State / Province</label>
                        <input type="text" id="state" name="state" value="{{ old('state', $lead->state) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>
            </x-card>

            {{-- Card 2: Valuation --}}
            <x-card title="Opportunity Value & Velocity" subtitle="Forecast commercial valuation, win probability, and promised schedule">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Estimated Deal Value ({{ $currencySymbol ?? '$' }}) *</label>
                        <input type="number" step="0.01" min="0" name="estimated_value" value="{{ old('estimated_value', $lead->estimated_value) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Win Probability (%) *</label>
                        <input type="number" min="0" max="100" name="probability_percent" value="{{ old('probability_percent', $lead->probability_percent) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Expected Close Date</label>
                        <input type="date" name="expected_close_date" value="{{ old('expected_close_date', $lead->expected_close_date?->format('Y-m-d')) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>
            </x-card>

            {{-- Card 3: Stage, Source & Attribution --}}
            <x-card title="Lifecycle Stage & Sales Attribution" subtitle="Assign staff rep and classify lead origin channel">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Stage Status *</label>
                        <select name="status" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" {{ old('status', $lead->status->value) === $st->value ? 'selected' : '' }}>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Priority *</label>
                        <select name="priority" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($priorities as $pr)
                                <option value="{{ $pr->value }}" {{ old('priority', $lead->priority->value) === $pr->value ? 'selected' : '' }}>
                                    {{ $pr->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Acquisition Source *</label>
                        <select name="source" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($sources as $sc)
                                <option value="{{ $sc->value }}" {{ old('source', $lead->source->value) === $sc->value ? 'selected' : '' }}>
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
                                <option value="{{ $rep->id }}" {{ old('assigned_to_id', $lead->assigned_to_id) == $rep->id ? 'selected' : '' }}>
                                    {{ $rep->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Lost Reason (if marked Closed Lost)</label>
                        <input type="text" name="lost_reason" value="{{ old('lost_reason', $lead->lost_reason) }}" placeholder="e.g. Price too high, chosen competitor..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Notes & Commercial Requirements</label>
                        <textarea name="notes" rows="3" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('notes', $lead->notes) }}</textarea>
                    </div>
                </div>
            </x-card>

            <div class="flex items-center justify-between pt-2">
                @can('crm.lead.delete')
                <button type="button" onclick="if(confirm('Delete lead {{ $lead->lead_number }}?')) document.getElementById('delete-lead-form').submit();" class="text-rose-600 hover:text-rose-700 text-xs font-semibold cursor-pointer">
                    Delete Lead
                </button>
                @else
                <div></div>
                @endcan

                <div class="flex items-center gap-2.5">
                    <a href="{{ route('crm.leads.show', $lead->id) }}" class="theme-card px-4 py-2 rounded text-xs font-semibold border theme-muted hover:text-slate-200">
                        Cancel
                    </a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded text-xs font-semibold cursor-pointer shadow-xs">
                        Save Changes
                    </button>
                </div>
            </div>
        </form>

        <form id="delete-lead-form" method="POST" action="{{ route('crm.leads.destroy', $lead->id) }}" class="hidden">
            @csrf
            @method('DELETE')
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
    </script>
</x-layouts.app>
