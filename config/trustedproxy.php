<?php

return [
    // shortcut: trust only Render's immediate ingress, configure exact CIDRs if adding proxy hops.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', env('RENDER', false) ? 'REMOTE_ADDR' : ''))))),
];
