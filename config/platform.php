<?php

return [
    'version' => '0.2.0',
    'stage' => 'identity_and_channels',
    'outbound_http_enabled' => (bool) env('OUTBOUND_HTTP_ENABLED', false),
];
