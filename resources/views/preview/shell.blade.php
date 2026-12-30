<!doctype html>
<html lang="en" data-theme="classic">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.svg">
    <title>@yield('title') · LuckyForge ERP</title>
    <script>
        try {
            const theme = localStorage.getItem('lf-preview-theme') || localStorage.getItem('erp-theme');
            if (['classic','glass','dark'].includes(theme)) document.documentElement.dataset.theme = theme;
        } catch {}
    </script>
    @vite(['resources/css/preview.css', 'resources/js/preview.js'])
</head>
<body>
    <header class="mast">
        <strong><img src="/favicon.svg" width="38" height="38" alt="">LuckyForge <span>ERP</span></strong>
        <select id="theme-select" aria-label="Color theme">
            <option value="classic">Classic</option>
            <option value="glass">Glassmorphism</option>
            <option value="dark">Midnight Dark</option>
        </select>
    </header>
    @yield('content')
</body>
</html>
