<x-layouts.app title="Partner Profile: {{ $partner->name }}" :breadcrumbs="['Master Data' => '#', 'Partners' => route('master-data.partners.index'), $partner->partner_number => '']">
    <div class="space-y-5">
        {{-- Secondary Nav Bar --}}
        <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs">
            <a href="{{ route('master-data.products.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Products Catalogue</a>
            <span class="text-slate-400 dark:text-slate-600">•</span>
            <a href="{{ route('master-data.uoms.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium transition-colors">Units of Measure</a>
            <span class="text-slate-400 dark:text-slate-600">•</span>
            <a href="{{ route('master-data.partners.index') }}" class="font-bold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 dark:border-indigo-400 pb-1">Partners (Customers & Suppliers)</a>
        </div>

        {{-- Partner Header Card --}}
        <div class="theme-card p-5 rounded-2xl border shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-500/30 shrink-0">
                    {{ strtoupper(substr($partner->name, 0, 2)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $partner->name }}</h1>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-500/10 text-slate-700 dark:text-slate-300 border border-slate-500/20">
                            {{ $partner->partner_number }}
                        </span>
                        @if ($partner->type->value === 'supplier')
                            <x-badge type="brand">Supplier</x-badge>
                        @elseif ($partner->type->value === 'customer')
                            <x-badge type="success">Customer</x-badge>
                        @else
                            <x-badge type="warning">Both (Customer & Supplier)</x-badge>
                        @endif

                        <x-badge type="{{ $partner->is_active ? 'success' : 'danger' }}">
                            {{ $partner->is_active ? 'Active' : 'Disabled' }}
                        </x-badge>
                    </div>

                    <p class="text-xs theme-muted flex flex-wrap items-center gap-2 mt-1">
                        @if($partner->tax_id)
                            <span>GSTIN / Tax ID: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $partner->tax_id }}</strong></span>
                        @endif
                        @if($partner->email)
                            <span>•</span>
                            <a href="mailto:{{ $partner->email }}" class="text-indigo-600 hover:underline">{{ $partner->email }}</a>
                        @endif
                        @if($partner->phone)
                            <span>•</span>
                            <a href="tel:{{ $partner->phone }}" class="text-indigo-600 hover:underline font-mono">{{ $partner->phone }}</a>
                        @endif
                        @if($partner->address)
                            <span>•</span>
                            <span class="truncate max-w-sm">{{ $partner->address }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('crm.leads.create', ['partner_id' => $partner->id]) }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-3.5 py-2 rounded-lg text-xs shadow-xs transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ New Lead / Inquiry</span>
                </a>
                <a href="{{ route('master-data.partners.edit', $partner->id) }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                    Edit Profile
                </a>
                <a href="{{ route('master-data.partners.index') }}" class="theme-card px-3 py-2 rounded-lg text-xs font-semibold border theme-muted hover:text-slate-200 transition-colors">
                    &larr; Directory
                </a>
            </div>
        </div>

        {{-- CRM Performance Bento Metrics Grid --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Total CRM Inquiries</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $crmDeals->count() }}
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">Deals</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    {{ $openDeals->count() }} active in pipeline
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Open Pipeline Value</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-xl font-black tracking-tight text-indigo-600 dark:text-indigo-400 font-mono">
                        {{ $currencySymbol ?? '$' }}{{ number_format($openPipelineValue, 2) }}
                    </div>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Across {{ $openDeals->count() }} unqualified/proposal stages
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Won Deal Value</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-xl font-black tracking-tight text-emerald-600 dark:text-emerald-400 font-mono">
                        {{ $currencySymbol ?? '$' }}{{ number_format($wonRevenue, 2) }}
                    </div>
                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 font-bold">
                        {{ $wonDeals->count() }} Won
                    </span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    Converted into active Sales Orders
                </div>
            </div>

            <div class="theme-card p-4 rounded-xl border shadow-2xs">
                <div class="text-[10px] font-bold uppercase tracking-wider theme-muted">Win Conversion Rate</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-2xl font-black tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $conversionRate }}%
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">Rate</span>
                </div>
                <div class="mt-1 text-[11px] theme-muted">
                    {{ $wonDeals->count() }} won / {{ $crmDeals->count() }} total inquiries
                </div>
            </div>
        </div>

        {{-- Tabbed Section --}}
        <div x-data="{ activeTab: 'crm' }" class="space-y-4">
            {{-- Tab Buttons --}}
            <div class="flex items-center gap-2 border-b border-inherit pb-2 text-xs font-semibold">
                <button type="button" 
                        @click="activeTab = 'crm'" 
                        :class="activeTab === 'crm' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>CRM Inquiries &amp; Deals</span>
                    <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-white/20 text-current">
                        {{ $crmDeals->count() }}
                    </span>
                </button>

                <button type="button" 
                        @click="activeTab = 'sales'" 
                        :class="activeTab === 'sales' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Sales Orders</span>
                    <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-white/20 text-current">
                        {{ $salesOrders->count() }}
                    </span>
                </button>

                <button type="button" 
                        @click="activeTab = 'profile'" 
                        :class="activeTab === 'profile' ? 'bg-indigo-600 text-white shadow-xs' : 'theme-card border theme-muted hover:text-slate-200'"
                        class="px-3.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Profile &amp; Statutory Info</span>
                </button>
            </div>

            {{-- TAB 1: CRM Inquiries & Deals --}}
            <div x-show="activeTab === 'crm'" class="space-y-4">
                <x-card>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100">
                                Pre-Sales Inquiries, Opportunities &amp; Won Contracts
                            </h3>
                            <p class="text-xs theme-muted">All CRM leads linked to {{ $partner->name }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                            <a href="{{ route('crm.leads.index', ['partner_id' => $partner->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold theme-card border theme-muted hover:text-slate-800 dark:hover:text-slate-200 transition-colors">
                                <span>View in CRM Directory &rarr;</span>
                            </a>
                            <a href="{{ route('crm.leads.create', ['partner_id' => $partner->id]) }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-1.5 rounded-md text-xs shadow-xs transition-colors">
                                <span>+ Log New Opportunity</span>
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Lead #</th>
                                    <th class="py-2.5 px-3">Opportunity / Contact</th>
                                    <th class="py-2.5 px-3">Stage</th>
                                    <th class="py-2.5 px-3">Priority</th>
                                    <th class="py-2.5 px-3 text-right">Estimated Value</th>
                                    <th class="py-2.5 px-3 text-center">Probability</th>
                                    <th class="py-2.5 px-3 text-right">Weighted Val.</th>
                                    <th class="py-2.5 px-3">Sales Rep</th>
                                    <th class="py-2.5 px-3">Sales Order</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($crmDeals as $lead)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-bold">
                                            <a href="{{ route('crm.leads.show', $lead->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                                {{ $lead->lead_number }}
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-medium text-slate-900 dark:text-slate-100 block">{{ $lead->company_name ?: $partner->name }}</span>
                                            <span class="theme-muted text-[11px] block">{{ $lead->contact_name }} @if($lead->phone) ({{ $lead->phone }}) @endif</span>
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $lead->status->badgeClass() }}">
                                                {{ $lead->status->label() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $lead->priority->badgeClass() }}">
                                                {{ $lead->priority->label() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                            {{ $currencySymbol ?? '$' }}{{ number_format($lead->estimated_value, 2) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono text-[11px]">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-500/10 font-semibold">{{ $lead->probability_percent }}%</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-[11px] theme-muted whitespace-nowrap">
                                            {{ $currencySymbol ?? '$' }}{{ number_format($lead->weighted_value, 2) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px] whitespace-nowrap">
                                            {{ $lead->assignedTo->name ?? 'Unassigned' }}
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap font-mono text-[11px]">
                                            @if($lead->convertedSalesOrder)
                                                <a href="{{ route('sales.orders.show', $lead->convertedSalesOrder->id) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline font-bold">
                                                    {{ $lead->convertedSalesOrder->so_number }}
                                                </a>
                                            @elseif($lead->converted_sales_order_id)
                                                <span class="text-emerald-600 font-bold">SO #{{ $lead->converted_sales_order_id }}</span>
                                            @else
                                                <span class="theme-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <a href="{{ route('crm.leads.show', $lead->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px]">
                                                View Deal &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="py-10 text-center">
                                            <div class="max-w-sm mx-auto space-y-2">
                                                <div class="w-10 h-10 rounded-full bg-indigo-500/15 text-indigo-600 mx-auto flex items-center justify-center font-bold text-lg">
                                                    🎯
                                                </div>
                                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200">No CRM Inquiries Recorded</h4>
                                                <p class="text-[11px] theme-muted">Log pre-sales customer inquiries or new product opportunities directly linked to this partner account.</p>
                                                <div class="pt-2">
                                                    <a href="{{ route('crm.leads.create', ['partner_id' => $partner->id]) }}" class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3 py-1.5 rounded text-xs shadow-xs">
                                                        <span>+ Create First Opportunity</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- TAB 2: Sales Orders --}}
            <div x-show="activeTab === 'sales'" class="space-y-4" style="display: none;">
                <x-card title="Sales Orders & Fulfillment" subtitle="Contract orders fulfilled for {{ $partner->name }}">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-inherit text-left text-xs">
                            <thead>
                                <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                    <th class="py-2.5 px-3">Order #</th>
                                    <th class="py-2.5 px-3">Date</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3 text-right">Items Count</th>
                                    <th class="py-2.5 px-3 text-right">Total Amount</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-inherit">
                                @forelse ($salesOrders as $so)
                                    <tr class="hover:bg-slate-500/5 dark:hover:bg-white/5 transition-colors">
                                        <td class="py-2.5 px-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                            <a href="{{ route('sales.orders.show', $so->id) }}" class="hover:underline">
                                                {{ $so->so_number }}
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px]">
                                            {{ $so->order_date ? \Carbon\Carbon::parse($so->order_date)->format('M d, Y') : '—' }}
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10.5px] font-bold border {{ method_exists($so->status, 'badgeClass') ? $so->status->badgeClass() : 'bg-slate-500/10' }}">
                                                {{ method_exists($so->status, 'label') ? $so->status->label() : ucfirst($so->status->value ?? (string)$so->status) }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-[11px]">
                                            {{ $so->items->count() }} items
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                            {{ $currencySymbol ?? '$' }}{{ number_format($so->total_amount, 2) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <a href="{{ route('sales.orders.show', $so->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold text-[11px]">
                                                View Order &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center theme-muted">
                                            No sales orders created for this partner yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            {{-- TAB 3: Profile & Statutory Info --}}
            <div x-show="activeTab === 'profile'" class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-card title="Statutory & Tax Identity" subtitle="Official registration and tax credentials">
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">Business Legal Name:</span>
                                <span class="font-bold text-slate-900 dark:text-slate-100">{{ $partner->name }}</span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">Partner Identification #:</span>
                                <span class="font-mono font-bold">{{ $partner->partner_number }}</span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">GSTIN / Tax ID:</span>
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $partner->tax_id ?: 'Not Registered' }}</span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">Commercial Classification:</span>
                                <span>{{ $partner->type->label() }}</span>
                            </div>
                            <div class="flex justify-between py-1.5">
                                <span class="theme-muted">Account Status:</span>
                                <x-badge type="{{ $partner->is_active ? 'success' : 'danger' }}">
                                    {{ $partner->is_active ? 'Active' : 'Disabled' }}
                                </x-badge>
                            </div>
                        </div>
                    </x-card>

                    <x-card title="Billing & Contact Coordinates" subtitle="Postal address and primary dispatch communications">
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">Primary Email:</span>
                                <span class="font-medium">{{ $partner->email ?: '—' }}</span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-inherit">
                                <span class="theme-muted">Primary Phone:</span>
                                <span class="font-mono font-medium">{{ $partner->phone ?: '—' }}</span>
                            </div>
                            <div class="py-1.5">
                                <span class="theme-muted block mb-1">Billing & Delivery Address:</span>
                                <p class="text-slate-800 dark:text-slate-200 bg-slate-500/5 p-2.5 rounded-lg border border-inherit">
                                    {{ $partner->address ?: 'No address specified.' }}
                                </p>
                            </div>
                        </div>
                    </x-card>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
