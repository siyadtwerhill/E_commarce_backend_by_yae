<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    | Replace the contents of config/cors.php in your Laravel project with this.
    | Then run: php artisan config:clear
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',  // Vite dev server
        'http://localhost:3000',  // fallback if you use CRA
    ],

    // Set to ['*'] in development, lock down to your real domain in production:
    // 'allowed_origins' => ['https://yourdomain.com'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // IMPORTANT: must be true for Sanctum token auth to work with withCredentials: true
    'supports_credentials' => true,

];