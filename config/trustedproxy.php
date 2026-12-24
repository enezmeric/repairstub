<?php

return [

    // Addresses of the reverse proxies in front of the app, comma separated ("*" trusts whoever
    // connects). Empty means no proxy is trusted and X-Forwarded-* headers are ignored.
    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
