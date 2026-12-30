@props([
    'type' => 'neutral',
])

@php
    $classes = match ($type) {
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/20 border-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20 border-rose-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20 border-sky-200',
        'brand' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 border-indigo-200',
        default => 'bg-slate-50 text-slate-700 ring-slate-600/20 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border ring-1 ring-inset {$classes}"]) }}>
    {{ $slot }}
</span>