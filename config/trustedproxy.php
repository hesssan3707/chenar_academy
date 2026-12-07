<?php

return [
    /*
    | Comma-separated proxy IPs/CIDRs whose forwarded client IP headers are trusted.
    | Leave empty when the application receives requests directly from visitors.
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
