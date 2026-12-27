<?php

return [
    'version' => '0.3.0',
    'stage' => 'messaging_core',
    'outbound_http_enabled' => (bool) env('OUTBOUND_HTTP_ENABLED', false),
];
