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
    // A real request always carries the session; the handler hands back a
    // fresh token through it.
    $request->setLaravelSession(app('session.store'));

    return app(\Illuminate\Foundation\Exceptions\Handler::class)
        ->render($request, new HttpException(419, 'Token mismatch.'));
}

test('a 419 for a visitor who is not signed in goes to the login, not the session-expired page', function () {
    $response = renderFourNineteen('/vehicleregistration');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('/login');
    expect($response->getContent())->not->toContain('Session Expired');
});

test('a stale token on somebody who IS signed in is refreshed, not a dead end', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = renderFourNineteen('/dashboard');

    // The session is ALIVE — only the token in the form that was posted
    // was stale (a double-click on "Sign In" leaves exactly that behind).
    // So: not the 419 page, but a fresh token and back to where they were
    // going.
    expect($response->getStatusCode())->toBe(302);
    expect($response->getContent())->not->toContain('Session Expired');
});

test('a 419 for a visitor at the admin panel goes to the admin login', function () {
    $response = renderFourNineteen('/admin/accounts');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('/login');
    expect($response->getContent())->not->toContain('Session Expired');
});
