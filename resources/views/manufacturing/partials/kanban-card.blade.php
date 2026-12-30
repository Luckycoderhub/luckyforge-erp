<div data-operation-id="{{ $op->id }}" class="kanban-card theme-card p-3 rounded-md border border-slate-200 dark:border-slate-800 shadow-xs cursor-grab active:cursor-grabbing hover:border-indigo-500 transition-all">
    {{-- Card Header: Order # & Sequence Badge --}}
    <div class="flex items-center justify-between gap-1 mb-1.5">
        <a href="{{ route('manufacturing.orders.show', $op->manufacturingOrder->id) }}" class="font-mono font-bold text-indigo-600 dark:text-indigo-400 hover:underline text-[11px]">
            {{ $op->manufacturingOrder->mo_number }}
        </a>
        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
            Seq #{{ $op->sequence }}
        </span>
    </div>

    {{-- Workstation Station Tag --}}
    <div class="mb-2">
        <span class="font-bold text-slate-900 dark:text-slate-100 text-xs block">
            {{ $op->name }}
        </span>
        <span class="theme-muted text-[11px] block truncate">
            {{ $op->manufacturingOrder->product->name }}
        </span>
    </div>

    {{-- Order Volume & Due Date Details --}}
    <div class="flex items-center justify-between text-[10.5px] pt-2 border-t border-slate-200 dark:border-slate-800 font-mono">
        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">
            {{ number_format((float)$op->manufacturingOrder->planned_quantity, 0) }} {{ $op->manufacturingOrder->product->unitOfMeasure->symbol }}
        </span>
        <span class="theme-muted">
            @if ($op->completed_at)
                Done: {{ $op->completed_at->format('H:i') }}
            @elseif ($op->manufacturingOrder->planned_end_date)
                Due: {{ $op->manufacturingOrder->planned_end_date->format('M d') }}
            @else
                In Progress
            @endif
        </span>
    </div>
</div>