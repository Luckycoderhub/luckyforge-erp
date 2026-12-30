@props([
    'title' => 'ERP System',
    'breadcrumbs' => [],
])

<x-layouts.app :title="$title" :breadcrumbs="$breadcrumbs">
    {{ $slot }}
</x-layouts.app>
