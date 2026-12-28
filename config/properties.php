<?php

declare(strict_types=1);

return [
    'assets' => [
        'url' => env('APP_ASSET_URL'),
    ],
    'ws' => [
        'url' => env('APP_WS_URL'),
        'url_api' => env('APP_WS_URL_API'),
        'url_api_internal' => env('APP_WS_URL_API_INTERNAL'),
        'api_key' => env('WS_API_KEY'),
    ],
];
