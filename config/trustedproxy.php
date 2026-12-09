<?php

return [
    // Comma-separated proxy IPs/CIDRs. Leave empty until the host's proxy ranges are known.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
