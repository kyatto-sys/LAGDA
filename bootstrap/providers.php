<?php

// ============================================================
// BOOTSTRAP/PROVIDERS — the list of service providers.
// This is the standard content — our AppServiceProvider
// (the one with the view composer for the pendingCount badge on admin pages).
// ============================================================

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
];
