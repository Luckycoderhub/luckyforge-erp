<x-layouts.app title="Create Production Plan" :breadcrumbs="['Manufacturing' => '#', 'Plans' => route('manufacturing.plans.index'), 'New' => '']">
    <form method="POST" action="{{ route('manufacturing.plans.store') }}" class="space-y-4 max-w-2xl mx-auto">
        @csrf

        <x-card title="Master Production Schedule (MPS)" subtitle="Plan target manufacturing volumes against an approved Bill of Materials">
            <div class="space-y-3">
                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Plan Number *</label>
                    <input type="text" name="plan_number" value="{{ old('plan_number', 'PLAN-' . date('Ymd') . '-' . rand(100, 999)) }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Product (Active BOM Required) *</label>
                    <select name="product_id" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                        <option value="">Select Target Product...</option>
                        @foreach ($products as $prod)
                            <option value="{{ $prod->id }}" {{ old('product_id') == $prod->id ? 'selected' : '' }}>
                                {{ $prod->name }} ({{ $prod->sku }} - BOM: {{ $prod->boms->first()->bom_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Output Quantity *</label>
                        <input type="number" step="0.0001" name="target_quantity" value="{{ old('target_quantity', '100.0000') }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono font-bold text-right">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Planned Start Date</label>
                        <input type="date" name="planned_start_date" value="{{ old('planned_start_date', date('Y-m-d')) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Target Due Date</label>
                        <input type="date" name="planned_end_date" value="{{ old('planned_end_date', date('Y-m-d', strtotime('+14 days'))) }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">Operational Notes / Reason</label>
                    <textarea name="notes" rows="2" placeholder="e.g. Replenishment build for upcoming commercial distribution orders" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2 border-t border-inherit pt-3">
                <a href="{{ route('manufacturing.plans.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 font-medium">Cancel</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-xs">Initialize Plan</button>
            </div>
        </x-card>
    </form>
</x-layouts.app>