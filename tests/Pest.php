<?php

// ============================================================
// PEST CONFIGURATION — the "settings" of our test framework.
// Most important: LINE 17-19 — all Feature tests automatically
// use TestCase + RefreshDatabase (meaning,
// every test starts with a clean database — running the
// migrations from scratch, using SQLite in-memory).
// ============================================================

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
