<?php

/**
 Konfigurasi cors.php.
 */
$appUrl = (string) env('APP_URL', 'http://localhost');
$parsed = parse_url($appUrl);
$defaultOrigin = ($parsed['scheme'] ?? 'http').'://'.($parsed['host'] ?? 'localhost')
    .(isset($parsed['port']) ? ':'.$parsed['port'] : '');

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter([
        env('SIPERIT_CORS_ORIGIN', $defaultOrigin),
    ])),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With', 'X-CSRF-TOKEN', 'X-XSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
