<?php

$frontendOrigin = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter([
        $frontendOrigin,
        str_replace('localhost', '127.0.0.1', $frontendOrigin),
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
