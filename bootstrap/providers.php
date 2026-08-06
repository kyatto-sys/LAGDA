<?php

// ============================================================
// BOOTSTRAP/PROVIDERS — ang listahan ng service providers.
// Ito ang standard na nilalaman — ang ating AppServiceProvider
// (ang may view composer para sa pendingCount badge sa admin pages).
// ============================================================

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
];
