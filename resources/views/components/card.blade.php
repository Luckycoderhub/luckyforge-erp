@props([
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'theme-card rounded-md shadow-xs overflow-hidden transition-all duration-150']) }}>
    @if ($title || isset($headerAction))
        <div class="px-4 py-2.5 border-b border-inherit flex items-center justify-between">
            <div>
                @if ($title)
                    <h3 class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs theme-muted mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($headerAction))
                <div>{{ $headerAction }}</div>
            @endif
        </div>
    @endif

    <div class="p-3 sm:p-4">
        {{ $slot }}
    </div>

    @if (isset($footer))
        <div class="px-4 py-2 border-t border-inherit text-xs theme-muted bg-black/5 dark:bg-white/5">
            {{ $footer }}
        </div>
    @endif
</div>