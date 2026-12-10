<?php

return [
    'render' => env('RENDER', false),
    // Render can include private 10.x proxy hops in its forwarded IP chain.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', env('RENDER', false) ? 'REMOTE_ADDR,10.0.0.0/8' : ''))))),
];
