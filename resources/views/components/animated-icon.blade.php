@props([
    'name',
    'size' => 20,
    'interaction' => null,
    'trigger' => 'parent',
    'class' => '',
])

<span
    data-useanimation="{{ $name }}"
    data-size="{{ $size }}"
    @if($interaction) data-interaction="{{ $interaction }}" @endif
    @if($trigger) data-trigger="{{ $trigger }}" @endif
    aria-hidden="true"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center shrink-0 leading-none ' . $class]) }}
    style="width: {{ $size }}px; height: {{ $size }}px; min-width: {{ $size }}px; min-height: {{ $size }}px;"
></span>
