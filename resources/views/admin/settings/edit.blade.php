<x-layouts.app title="Company & Document Settings" :breadcrumbs="['Administration' => '#', 'Settings' => '']">
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="p-3 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
                <span class="font-medium">{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200 font-bold">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-md bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
                <p class="font-bold mb-1">Please correct the following errors:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            {{-- Card 1: Legal Entity Profile --}}
            <x-card title="Legal Entity Profile" subtitle="Organization identity, corporate tax registration, and primary contact details for official documents">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 hidden">
                    <div >
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Company Trade Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings->company_name) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Corporate Tagline / Subtitle</label>
                        <input type="text" name="company_tagline" value="{{ old('company_tagline', $settings->company_tagline) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Tax / VAT ID (GSTIN / EIN)</label>
                        <input type="text" name="tax_id" value="{{ old('tax_id', $settings->tax_id) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Official Billing Email</label>
                        <input type="email" name="email" value="{{ old('email', $settings->email) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Telephone / Hotline</label>
                        <input type="text" name="phone" value="{{ old('phone', $settings->phone) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Corporate Headquarters & Dispatch Address</label>
                        <textarea name="address" rows="2" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('address', $settings->address) }}</textarea>
                    </div>

                    {{-- Company Brand Logo --}}
                    <div class="sm:col-span-2 pt-2 border-t border-inherit">
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1.5">Official Brand Logo (Printable PDF Header)</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 p-3 rounded-lg bg-black/5 dark:bg-white/5 border border-inherit">
                            <div class="w-32 h-16 rounded border border-dashed border-slate-600 bg-white/5 flex items-center justify-center overflow-hidden shrink-0">
                                @if ($settings->logo_path)
                                    <img src="{{ $settings->logo_url }}" alt="Company Logo" class="max-h-14 max-w-28 object-contain">
                                @else
                                    <span class="text-[10px] theme-muted text-center px-1">No Logo Uploaded</span>
                                @endif
                            </div>
                            <div class="flex-1 space-y-1.5">
                                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="theme-input text-xs rounded px-2.5 py-1.5 w-full file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                                <div class="flex items-center justify-between text-[11px] theme-muted">
                                    <span>Recommended: PNG or SVG with transparent background, max 2MB.</span>
                                    @if ($settings->logo_path)
                                        <label class="inline-flex items-center gap-1.5 text-rose-400 hover:text-rose-300 cursor-pointer">
                                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-600 text-rose-600 focus:ring-rose-500">
                                            <span>Remove current logo</span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>

            {{-- Card 2: Banking & Financial Remittance --}}
            <x-card title="Banking & Financial Remittance" subtitle="Settlement accounts, currency symbols, and default taxation rates applied to commercial invoices">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Primary Settlement Bank Name</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $settings->bank_name) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Beneficiary Account Name</label>
                        <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $settings->bank_account_name) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Account Number / IBAN</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $settings->bank_account_number) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">SWIFT / BIC Code</label>
                        <input type="text" name="bank_swift_bic" value="{{ old('bank_swift_bic', $settings->bank_swift_bic) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">System Currency Master & Symbol *</label>
                        <div class="flex gap-2">
                            <select id="currency_preset_selector" onchange="if(this.value){ document.getElementById('currency_symbol_input').value = this.value; }" class="theme-input rounded px-2 py-1.5 text-xs font-mono">
                                <option value="">Select Preset...</option>
                                <option value="₹" {{ old('currency_symbol', $settings->currency_symbol) === '₹' ? 'selected' : '' }}>INR (₹ - Indian Rupee)</option>
                                <option value="$" {{ old('currency_symbol', $settings->currency_symbol) === '$' ? 'selected' : '' }}>USD ($ - US Dollar)</option>
                                <option value="€" {{ old('currency_symbol', $settings->currency_symbol) === '€' ? 'selected' : '' }}>EUR (€ - Euro)</option>
                                <option value="£" {{ old('currency_symbol', $settings->currency_symbol) === '£' ? 'selected' : '' }}>GBP (£ - British Pound)</option>
                                <option value="¥" {{ old('currency_symbol', $settings->currency_symbol) === '¥' ? 'selected' : '' }}>JPY (¥ - Japanese Yen)</option>
                                <option value="CAD $" {{ old('currency_symbol', $settings->currency_symbol) === 'CAD $' ? 'selected' : '' }}>CAD (CAD $ - Canadian Dollar)</option>
                                <option value="AUD $" {{ old('currency_symbol', $settings->currency_symbol) === 'AUD $' ? 'selected' : '' }}>AUD (AUD $ - Australian Dollar)</option>
                                <option value="AED " {{ old('currency_symbol', $settings->currency_symbol) === 'AED ' ? 'selected' : '' }}>AED (AED - UAE Dirham)</option>
                            </select>
                            <input type="text" id="currency_symbol_input" name="currency_symbol" value="{{ old('currency_symbol', $settings->currency_symbol) }}" required maxlength="8" class="theme-input rounded px-2.5 py-1.5 text-xs flex-1 font-mono font-bold text-emerald-400" placeholder="e.g. $, ₹, €">
                        </div>
                        <span class="theme-muted text-[10px] mt-0.5 block">Configures monetary symbol globally across all orders, ledger, invoices, and PDFs.</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Default Tax / VAT Rate (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" name="default_tax_rate" value="{{ old('default_tax_rate', $settings->default_tax_rate) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                </div>
            </x-card>

            {{-- Card 3: Document Legal Disclaimers & Terms --}}
            <x-card title="Document Legal Disclaimers & Terms" subtitle="Standard legal boilerplate and contractual terms printed on printed PDFs">
                <div class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Invoice Payment & Credit Terms</label>
                        <textarea name="invoice_terms" rows="2" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-[11px]">{{ old('invoice_terms', $settings->invoice_terms) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Delivery Dispatch Note Conditions & Inspection Disclaimer</label>
                        <textarea name="delivery_terms" rows="2" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-[11px]">{{ old('delivery_terms', $settings->delivery_terms) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Vendor Purchase Order Procurement Conditions</label>
                        <textarea name="po_terms" rows="2" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-[11px]">{{ old('po_terms', $settings->po_terms) }}</textarea>
                    </div>
                </div>
            </x-card>

            {{-- Card 4: Global Manufacturing Routing Sequences --}}
            <x-card title="Global Manufacturing Routing Sequences" subtitle="Default operation steps automatically generated for all newly scheduled work orders">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">
                        Operation Stations (Comma Separated in Sequence Order)
                    </label>
                    @php
                        $currentOps = is_array($settings->default_routing_operations) 
                            ? implode(', ', $settings->default_routing_operations) 
                            : 'Cutting, Bending, Welding, Painting, Assembly, Quality Inspection';
                    @endphp
                    <input type="text" name="default_routing_operations_csv" value="{{ old('default_routing_operations_csv', $currentOps) }}" class="theme-input rounded px-3 py-2 text-xs w-full font-mono text-slate-100">
                    <p class="text-[10px] theme-muted mt-1">
                        Example: <code class="text-indigo-400">Laser Cutting, CNC Bending, TIG Welding, Powder Coating, Final Assembly, Quality Inspection</code>
                    </p>
                </div>

                <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">
                        Save Company Settings
                    </button>
                </div>
            </x-card>

            <x-card title="  " subtitle="">
                <label for="demo_gate_enabled" class=" hidden flex items-start gap-3 cursor-pointer hidden">
                    <input id="demo_gate_enabled"
                           type="hidden"
                           name="demo_gate_enabled"
                           value="1"
                           @checked(old('demo_gate_enabled', $settings->demo_gate_enabled))
                           class="mt-0.5 rounded border-slate-400 text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="hidden block text-xs font-semibold hidden">Enable demo lead registration and email OTP verification</span>
                        <span class="hidden  mt-1 block text-[11px] theme-muted hidden">When disabled, visitors can access the login screen without registering. Existing administrator sessions remain accessible.</span>
                    </span>
                </label>
            </x-card>
        </form>
    </div>
</x-layouts.app>
