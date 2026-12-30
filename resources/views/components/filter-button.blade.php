@props([
    'target',
    'active' => false,
    'count' => 0,
    'label' => 'Filters',
])

<button type="button" 
        onclick="const el = document.getElementById('{{ $target }}'); if (el) { el.classList.toggle('hidden'); if (!el.classList.contains('hidden')) { const input = el.querySelector('input[type=text], select'); if (input) input.focus(); } }" 
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-xs font-semibold border transition-all duration-150 cursor-pointer select-none shadow-2xs ' . ($active ? 'bg-indigo-500/10 text-indigo-400 border-indigo-500/40 hover:bg-indigo-500/15 ring-1 ring-indigo-500/30' : 'theme-card border-inherit text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/5')]) }}>
    <x-animated-icon name="filter" size="14" interaction="click-replay" class="{{ $active ? 'text-indigo-400' : 'text-slate-400' }}" />
    <span>{{ $label }}</span>
    @if ($active)
        <span class="inline-flex items-center justify-center min-w-[18px] h-4 px-1 rounded-full text-[10px] font-bold bg-indigo-600 text-white leading-none">
            {{ $count > 0 ? $count : '•' }}
        </span>
    @endif
</button>
