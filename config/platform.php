<?php

return [
    'version' => '0.4.0',
    'stage' => 'erp_integration_simulation',
    'outbound_http_enabled' => (bool) env('OUTBOUND_HTTP_ENABLED', false),
];
