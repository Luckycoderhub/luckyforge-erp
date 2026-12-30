<x-layouts.app title="Warranty Master Policies" :breadcrumbs="['Master Data' => '#', 'Warranty Policies' => '']">
    <div class="space-y-4 max-w-5xl mx-auto">
        {{-- Secondary Nav Tabs --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs overflow-x-auto scrollbar-none">
            <a href="{{ route('master-data.products.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Products Catalogue</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.uoms.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Units of Measure</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.partners.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Partners (Customers & Suppliers)</a>
            <span class="text-slate-400 dark:text-slate-600">â€¢</span>
            <a href="{{ route('master-data.warranty-plans.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 pb-1">Warranty Policies</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- Quick Registration Form --}}
            <x-card title="Add Warranty Policy" subtitle="Define standard or extended coverage policies for line items">
                <form method="POST" action="{{ route('master-data.warranty-plans.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Policy Code *</label>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. WAR-STD-12M" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full uppercase font-mono shadow-2xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Policy Title / Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Standard 12-Month Factory Warranty" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full shadow-2xs">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Duration (Months) *</label>
                            <input type="number" min="1" max="120" name="duration_months" value="{{ old('duration_months', 12) }}" required class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono shadow-2xs text-right">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Max Allowed Claims</label>
                            <input type="number" name="max_claims" value="{{ old('max_claims') }}" min="1" placeholder="Blank = Unlimited" class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full font-mono shadow-2xs text-right">
                            <span class="text-[9.5px] theme-muted block mt-0.5">Blank for Unlimited, 1 for One-Time</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Coverage Scope *</label>
                        <select name="coverage_type" required class="theme-input rounded-md px-2 py-1.5 text-xs w-full shadow-2xs">
                            <option value="comprehensive" {{ old('coverage_type') === 'comprehensive' ? 'selected' : '' }}>Comprehensive</option>
                            <option value="parts_only" {{ old('coverage_type') === 'parts_only' ? 'selected' : '' }}>Parts Only</option>
                            <option value="labor_only" {{ old('coverage_type') === 'labor_only' ? 'selected' : '' }}>Labor Only</option>
                            <option value="limited_chassis" {{ old('coverage_type') === 'limited_chassis' ? 'selected' : '' }}>Limited / Structural</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Terms & Conditions</label>
                        <textarea name="terms_and_conditions" rows="3" placeholder="Defect resolution criteria, exclusion clauses, handling guidelines..." class="theme-input rounded-md px-2.5 py-1.5 text-xs w-full shadow-2xs">{{ old('terms_and_conditions') }}</textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-700 bg-slate-900 text-indigo-600 focus:ring-0">
                        <label for="is_active" class="text-xs text-slate-700 dark:text-slate-300 cursor-pointer">Active and assignable to Sales Orders</label>
                    </div>

                    @can('master_data.products.manage')
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded-md text-xs shadow-xs mt-2 transition-colors">
                            Register Warranty Plan
                        </button>
                    @endcan
                </form>
            </x-card>

            {{-- Policies Table --}}
            <div class="md:col-span-2">
                <x-card title="Registered Warranty Master Plans" subtitle="Standardized warranty coverage policies selectable on physical product line items">
                    <x-slot:headerAction>
                        <x-filter-button target="warranty-plans-filter-panel" :active="request()->filled('search')" :count="request()->filled('search') ? 1 : 0" />
                    </x-slot:headerAction>

                    <div id="warranty-plans-filter-panel" class="{{ request()->filled('search') ? '' : 'hidden' }} mb-3">
                        <form method="GET" action="{{ route('master-data.warranty-plans.index') }}" class="p-2.5 rounded-md theme-card border flex items-center gap-2">
                            <div class="flex-1 min-w-[200px]">
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by policy code, title, or terms..." class="theme-input rounded px-2.5 py-1.5 text-xs w-full shadow-2xs">
                            </div>
                            <button type="submit" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-4 py-1.5 rounded text-xs shadow-2xs transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <span>Search</span>
                            </button>
                            @if (request()->filled('search'))
                                <a href="{{ route('master-data.warranty-plans.index') }}" class="theme-card px-3 py-1.5 rounded text-xs border hover:bg-black/5 dark:hover:bg-white/5 theme-muted transition-colors">
                                    Clear
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Policy Code</th>
                                    <th class="py-2.5 px-3">Title & Terms</th>
                                    <th class="py-2.5 px-3">Claim Allowance</th>
                                    <th class="py-2.5 px-3 text-center">Duration</th>
                                    <th class="py-2.5 px-3 text-center">Scope</th>
                                    <th class="py-2.5 px-3 text-center">Registered</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($plans as $plan)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-semibold text-indigo-600 dark:text-indigo-400">
                                            {{ $plan->code }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-medium text-slate-900 dark:text-slate-100">{{ $plan->name }}</div>
                                            @if ($plan->terms_and_conditions)
                                                <div class="text-[11px] theme-muted truncate max-w-xs">{{ $plan->terms_and_conditions }}</div>
                                            @endif
                                        </td>

                                        <td class="py-2 px-3 font-mono text-[11px]">
    @if($plan->isOneTime())
        <span class="text-amber-400 font-bold">1 Claim (One-Time)</span>
    @elseif($plan->isUnlimited())
        <span class="text-emerald-400">Unlimited Claims</span>
    @else
        <span class="text-slate-200">{{ $plan->max_claims }} Claims Max</span>
    @endif
</td>
                                        <td class="py-2.5 px-3 text-center font-mono">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                                {{ $plan->duration_months }} Months
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono text-[11px]">
                                            <span class="capitalize text-slate-600 dark:text-slate-400">{{ str_replace('_', ' ', $plan->coverage_type) }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono text-[11px]">
                                            <a href="{{ route('sales.warranties.index') }}" title="View installed warranties" class="inline-flex items-center gap-1 hover:underline text-indigo-600 dark:text-indigo-400">
                                                {{ $plan->warranties_count }} units
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if ($plan->is_active)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Active</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-xs theme-muted">
                                            No warranty master plans configured yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($plans->hasPages())
                        <div class="mt-4 border-t border-inherit pt-3">
                            {{ $plans->links() }}
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
