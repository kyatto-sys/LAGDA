<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

// BASE TEST CASE — the foundation of all tests.
// (The actual setup is in Pest.php — this is where Pest sees
// this base class for all feature tests.)
abstract class TestCase extends BaseTestCase
{
    // OVERRIDE: createApplication — same as the framework default,
    // BUT we force APP_ENV=testing in $_SERVER first.
    // Why: Laravel detects the app environment from $_SERVER['APP_ENV'],
    // which PHP inherits from the real OS shell at process start.
    // phpunit.xml <env> cannot overwrite that, so if a developer's
    // terminal has APP_ENV=local exported, every test boots the app
    // as "local" — CSRF stays enabled and ALL POST tests fail with 419.
    // Setting it here makes the suite immune to polluted shells.
    public function createApplication()
    {
        $_SERVER['APP_ENV'] = 'testing';
        $_ENV['APP_ENV'] = 'testing';
        putenv('APP_ENV=testing');

        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
