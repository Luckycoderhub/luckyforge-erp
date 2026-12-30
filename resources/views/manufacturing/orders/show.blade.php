<x-layouts.app title="MO: {{ $order->mo_number }}" :breadcrumbs="['Manufacturing' => '#', 'Orders' => route('manufacturing.orders.index'), $order->mo_number => '']">
    <div class="space-y-4">
        {{-- Status Overview Banner --}}
        <x-card>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base font-bold font-mono text-indigo-400">{{ $order->mo_number }}</span>
                        @if ($order->status->value === 'completed')
                            <x-badge type="success">Completed</x-badge>
                        @elseif ($order->status->value === 'in_progress')
                            <x-badge type="warning">In Progress</x-badge>
                        @else
                            <x-badge type="brand">Confirmed</x-badge>
                        @endif
                        <span class="text-[11px] theme-muted font-mono">BOM: {{ $order->bom->bom_number }} Rev {{ $order->bom->revision }}</span>
                    </div>
                    <p class="text-sm font-semibold">{{ $order->product->name }} ({{ $order->product->sku }})</p>
                    <p class="theme-muted text-[11px]">Routing: <span class="font-mono">{{ $order->sourceWarehouse->name }} &rarr; {{ $order->destinationWarehouse->name }}</span></p>
                </div>

                {{-- Production KPI counters --}}
                <div class="flex items-center gap-4 text-center">
                    <div class="theme-card px-3 py-1.5 rounded border">
                        <span class="text-[10px] theme-muted uppercase block">Planned</span>
                        <span class="font-bold font-mono text-sm">{{ number_format((float)$order->planned_quantity, 1) }}</span>
                    </div>
                    <div class="theme-card px-3 py-1.5 rounded border">
                        <span class="text-[10px] text-emerald-400 uppercase block">Accepted (FG)</span>
                        <span class="font-bold font-mono text-sm text-emerald-400">{{ number_format((float)$order->completed_quantity, 1) }}</span>
                    </div>
                    <div class="theme-card px-3 py-1.5 rounded border">
                        <span class="text-[10px] text-rose-400 uppercase block">Scrap / Rejected</span>
                        <span class="font-bold font-mono text-sm text-rose-400">{{ number_format((float)$order->rejected_quantity, 1) }}</span>
                    </div>
                </div>
            </div>
        </x-card>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Column 1 & 2: Materials Issue & Shop Floor Operations --}}
            <div class="lg:col-span-2 space-y-4">
                {{-- Material Consumption Registry --}}
                <x-card title="Raw Material Staging & Consumption" subtitle="Issue required component stock from source warehouse into the job order">
                    <form method="POST" action="{{ route('manufacturing.orders.issue', $order->id) }}">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-inherit text-left text-xs">
                                <thead>
                                    <tr class="theme-muted font-semibold uppercase text-[10px] tracking-wider border-b border-inherit">
                                        <th class="py-2 px-2">Component SKU</th>
                                        <th class="py-2 px-2 text-right">Required</th>
                                        <th class="py-2 px-2 text-right">Consumed</th>
                                        <th class="py-2 px-2 text-right">Available in WH</th>
                                        <th class="py-2 px-2 text-right w-28">Issue Now</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-inherit">
                                    @foreach ($order->items as $index => $item)
                                        @php
                                            $available = $stockMap[$item->product_id] ?? 0.0;
                                            $remainingNeeded = max(0.0, (float)$item->planned_quantity - (float)$item->consumed_quantity);
                                        @endphp
                                        <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition-colors">
                                            <td class="py-2 px-2">
                                                <span class="font-medium font-mono text-indigo-400">{{ $item->product->sku }}</span>
                                                <span class="theme-muted block text-[11px]">{{ $item->product->name }}</span>
                                                <input type="hidden" name="issues[{{ $index }}][product_id]" value="{{ $item->product_id }}">
                                            </td>
                                            <td class="py-2 px-2 text-right font-mono">{{ number_format((float)$item->planned_quantity, 2) }}</td>
                                            <td class="py-2 px-2 text-right font-mono text-emerald-400 font-semibold">{{ number_format((float)$item->consumed_quantity, 2) }}</td>
                                            <td class="py-2 px-2 text-right font-mono theme-muted">{{ number_format($available, 2) }}</td>
                                            <td class="py-2 px-2 text-right">
                                                <input type="number" step="0.0001" name="issues[{{ $index }}][quantity]" value="{{ $remainingNeeded }}" min="0" max="{{ $remainingNeeded }}" class="theme-input rounded px-1.5 py-1 text-xs text-right font-mono w-full" {{ $order->status->value === 'completed' ? 'disabled' : '' }}>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($order->status->value !== 'completed')
                            @can('manufacturing.work_orders.complete')
                                <div class="mt-3 flex justify-end">
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3.5 py-1.5 rounded text-xs shadow-xs">
                                        Issue Materials to Floor
                                    </button>
                                </div>
                            @endcan
                        @endif
                    </form>
                </x-card>
{{-- Quick Add Operation Form (For This Order Only) --}}
@if ($order->status->value !== 'completed')
    @can('manufacturing.work_orders.complete')
        <form method="POST" action="{{ route('manufacturing.orders.operations.store', $order->id) }}" class="mt-3 p-2.5 rounded theme-card border flex items-center gap-2">
            @csrf
            <input type="text" name="name" placeholder="New Operation Name (e.g. Laser Marking, Zinc Plating)" required class="theme-input rounded px-2.5 py-1 text-xs flex-1">
            <input type="number" name="sequence" placeholder="Seq #" min="1" class="theme-input rounded px-2 py-1 text-xs w-16 font-mono text-center">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-3 py-1 rounded text-xs shrink-0">
                + Add Operation Step
            </button>
        </form>
    @endcan
@endif
                {{-- Operation Sequence Stepper --}}
                <x-card title="Work Center Operations Sequence" subtitle="Advance the physical manufacturing stages">
                    <div class="space-y-2">
                        @foreach ($order->operations as $op)
                            <div class="flex items-center justify-between p-2 rounded theme-card border">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center font-mono text-[10px] {{ $op->status->value === 'completed' ? 'bg-emerald-500/20 text-emerald-400 font-bold border border-emerald-500/40' : 'theme-card border' }}">
                                        {{ $op->sequence }}
                                    </span>
                                    <div>
                                        <span class="font-medium {{ $op->status->value === 'completed' ? 'line-through theme-muted' : '' }}">{{ $op->name }}</span>
                                        @if ($op->completed_at)
                                            <span class="theme-muted block text-[10px] font-mono">Completed at {{ $op->completed_at->format('H:i') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    @if ($op->status->value === 'completed')
                                        <x-badge type="success">Done</x-badge>
                                    @else
                                        @can('manufacturing.work_orders.complete')
                                            <form method="POST" action="{{ route('manufacturing.orders.advance-op', ['id' => $order->id, 'operationId' => $op->id]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="theme-card hover:bg-emerald-500 hover:text-white px-2.5 py-1 rounded text-[11px] font-medium border transition-colors" {{ $order->status->value === 'completed' ? 'disabled' : '' }}>
                                                    Mark Completed &check;
                                                </button>
                                            </form>

                                            @if ($order->status->value !== 'completed')
                                                <form method="POST" action="{{ route('manufacturing.orders.operations.destroy', ['id' => $order->id, 'operationId' => $op->id]) }}" onsubmit="return confirm('Remove operation [{{ $op->name }}]?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Remove Operation" class="text-rose-400 hover:text-rose-300 font-bold px-1.5 py-0.5 rounded text-xs leading-none">
                                                        &times;
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <x-badge type="warning">Pending</x-badge>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- Column 3: Quality Control & Output Intake --}}
            <div class="space-y-4">
                <x-card title="Quality Inspection & Output" subtitle="Post accepted finished goods into warehouse inventory">
                    @if ($order->status->value !== 'completed')
                        @can('manufacturing.work_orders.complete')
                            <form method="POST" action="{{ route('manufacturing.orders.record-output', $order->id) }}" class="space-y-3">
                                @csrf
                                @php
                                    $remainingToProduce = $order->remaining_output_quantity;
                                @endphp

                                <div>
                                    <label class="block text-[11px] font-semibold text-emerald-400 uppercase mb-1">Accepted Finished Units *</label>
                                    <input type="number" step="0.0001" name="accepted_quantity" value="{{ $remainingToProduce }}" min="0" max="{{ $remainingToProduce }}" required class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-emerald-400 font-bold">
                                    <span class="theme-muted text-[10px]">Credited immediately to {{ $order->destinationWarehouse->code }}.</span>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-rose-400 uppercase mb-1">Rejected / Scrap Units</label>
                                    <input type="number" step="0.0001" name="rejected_quantity" value="0.0000" min="0" max="{{ $remainingToProduce }}" class="theme-input rounded px-2.5 py-1.5 text-xs w-full font-mono text-rose-400">
                                    <span class="theme-muted text-[10px]">Quarantined; excluded from usable stock.</span>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold theme-muted uppercase mb-1">QC Rejection Reason</label>
                                    <input type="text" name="rejection_reason" placeholder="e.g. Paint finish bubble / dimensional flaw" class="theme-input rounded px-2.5 py-1.5 text-xs w-full">
                                </div>

                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 rounded text-xs shadow-xs mt-2">
                                    Post Finished Goods Receipt
                                </button>
                            </form>
                        @else
                            <div class="p-3 rounded bg-amber-500/10 border border-amber-500/30 text-amber-400 text-center">
                                <span class="block font-bold">Execution Restricted</span>
                                <span class="text-[11px]">You do not have permission to post QC output to warehouse inventory.</span>
                            </div>
                        @endcan
                    @else
                        <div class="p-3 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-center">
                            <span class="block font-bold">Manufacturing Order Closed</span>
                            <span class="text-[11px]">All output units have been inspected, accepted, and credited to the finished goods stock ledger.</span>
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Activity & Audit Trail --}}
        <x-activity-timeline :logs="$order->auditLogs" />
    </div>
</x-layouts.app>