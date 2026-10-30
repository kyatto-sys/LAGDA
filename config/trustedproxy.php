<?php

// TRUSTED PROXIES — which reverse proxies are allowed to speak for the
// client (X-Forwarded-For / -Proto / -Host).
//
// Default: NONE. An untrusted caller cannot spoof its IP address, so the
// login lockout and the login rate limiter key on the address that really
// made the request.
//
// Only set TRUSTED_PROXIES when the app is deployed behind a proxy you
// control (a load balancer, nginx, Cloudflare). Value: comma-separated IPs,
// or the literal REMOTE_ADDR to trust the direct caller.

return [
    'proxies' => env('TRUSTED_PROXIES'),
];
