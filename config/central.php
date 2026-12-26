<?php

return [
    'webhook_secret' => env('HONGA_WEBHOOK_SECRET'),
    'enabled' => (bool) env('HONGA_AUTH_ENABLED', false),
    'issuer' => env('HONGA_AUTH_ISSUER', 'honga-yetu'),
    'url' => env('HONGA_AUTH_URL'),
    'client_id' => env('HONGA_AUTH_CLIENT_ID'),
    'client_secret' => env('HONGA_AUTH_CLIENT_SECRET'),
    'redirect_uri' => env('HONGA_AUTH_REDIRECT_URI'),
];
