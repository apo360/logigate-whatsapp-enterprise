<?php

return [
    'version' => '0.8.0',
    'stage' => 'operations_simulation',
    'outbound_http_enabled' => (bool) env('OUTBOUND_HTTP_ENABLED', false),
];
