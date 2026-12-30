@props(['options', 'label' => 'Interactive data chart'])

<div x-data="erpApexChart" class="erp-chart-shell" role="img" aria-label="{{ $label }}">
    <div x-ref="chart"></div>
    <script type="application/json" data-chart-options>@json($options)</script>
    <p x-show="error" x-cloak role="status" class="px-3 py-5 text-center text-xs text-rose-600 dark:text-rose-300">
        This chart could not be displayed. Refresh the page or contact support if the issue continues.
    </p>
</div>
