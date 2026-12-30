<?php

// Only the published portfolio service opts in by default. Never trust the HTTP Host header.
$portfolio = env('RAILWAY_PUBLIC_DOMAIN') === 'luckyforge-erp-production.up.railway.app'
    && env('RAILWAY_ENVIRONMENT_NAME') === 'production';

return [
    'mode' => env('DEMO_MODE', $portfolio),
    'login' => env('DEMO_LOGIN_ENABLED', $portfolio),
    'read_only' => env('DEMO_READ_ONLY', true),
];
