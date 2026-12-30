<x-layouts.app title="Register Partner" :breadcrumbs="['Master Data' => '#', 'Partners' => route('master-data.partners.index'), 'New' => '']">
    <form method="POST" action="{{ route('master-data.partners.store') }}" class="space-y-4 max-w-2xl mx-auto">
        @csrf

        <x-card title="Partner Registration" subtitle="Register a customer account, vendor supplier, or dual commercial partner">
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Partner Number *</label>
                        <input type="text" name="partner_number" value="{{ old('partner_number', 'PRT-' . rand(1000, 9999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Commercial Role *</label>
                        <select name="type" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                            @foreach ($partnerTypes as $pType)
                                <option value="{{ $pType->value }}" {{ old('type') === $pType->value ? 'selected' : '' }}>
                                    {{ $pType->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Business Entity / Company Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Apex Industrial Supplies Ltd" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="billing@domain.com" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+1 (555) 000-0000" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Tax / VAT ID</label>
                        <input type="text" name="tax_id" value="{{ old('tax_id') }}" placeholder="TAX-88412" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Billing & Delivery Address</label>
                    <textarea name="address" rows="2" placeholder="Street address, city, state, postal code..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('address') }}</textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                    <label for="is_active" class="text-xs theme-muted cursor-pointer">Active Commercial Partner</label>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('master-data.partners.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                @can('master_data.partners.manage')
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Register Partner</button>
                @endcan
            </div>
        </x-card>
    </form>
</x-layouts.app>