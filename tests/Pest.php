<?php

// ============================================================
// PEST CONFIGURATION — ang "settings" ng ating test framework.
// Ang pinakamahalaga: ang LINE 17-19 — lahat ng Feature tests ay
// awtomatikong gumagamit ng TestCase + RefreshDatabase (ibig sabihin,
// bawat test ay nagsisimula sa malinis na database — tinatakbo ang
// mga migration mula sa simula, gamit ang SQLite in-memory).
// ============================================================

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
