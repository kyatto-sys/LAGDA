<?php

use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

// TEST: "SESSION EXPIRED" IS ONLY TRUE FOR SOMEBODY WHO WAS SIGNED IN.
//
// A 419 means a POST arrived with a stale token. For an account that is
// still signed in, that IS a session that expired — the 419 page says so.
// For a visitor who never was signed in — the registration form posted
// without a session, a tab left open overnight — nothing expired: they are
// simply not signed in, and a dead end about an expiry they never had is
// the wrong door. They get the login that fits their corner instead.

function renderFourNineteen(string $uri): mixed
{
    $request = Request::create($uri, 'POST');

    return app(\Illuminate\Foundation\Exceptions\Handler::class)
        ->render($request, new HttpException(419, 'Token mismatch.'));
}

test('a 419 for a visitor who is not signed in goes to the login, not the session-expired page', function () {
    $response = renderFourNineteen('/vehicleregistration');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('/login');
    expect($response->getContent())->not->toContain('Session Expired');
});

test('a 419 for a visitor at the admin panel goes to the admin login', function () {
    $response = renderFourNineteen('/admin/accounts');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('/login');
    expect($response->getContent())->not->toContain('Session Expired');
});

test('a 419 for an account that IS signed in keeps the session-expired page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = renderFourNineteen('/dashboard');

    expect($response->getStatusCode())->toBe(419);
    expect($response->getContent())->toContain('Session Expired');
});
