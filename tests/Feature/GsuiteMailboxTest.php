<?php

use Illuminate\Support\Facades\Http;

// TEST: THE ZEROBOUNCE READER OF GSUITEMAILBOX.
//
// The shared Hostinger server cannot ask mail servers directly — outbound
// port 25 is fixed-closed there — so with a ZeroBounce key configured the
// checker's question ("does this mailbox exist?") goes to them over plain
// HTTPS. These tests pin how their answer translates into verdicts: only
// an unmistakable "this mailbox does not exist" may ever refuse an
// approval; every shade of doubt stays UNKNOWN and the approval
// proceeds.

beforeEach(function () {
    // Unique addresses per test also dodge the (array) verdict cache.
    \App\Services\GsuiteMailbox::fake(null);
    config(['services.zerobounce.key' => 'test-key-abc']);
});

afterEach(function () {
    // Nothing may leak into other test files: no fake map, no config.
    \App\Services\GsuiteMailbox::fake(null);
    config(['services.zerobounce.key' => null]);
});

function zbRequest(string $email): ?bool
{
    return \App\Services\GsuiteMailbox::exists($email);
}

test('a zerobounce valid status means the mailbox exists', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response(['status' => 'valid', 'sub_status' => ''])]);

    expect(zbRequest('has.inbox-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeTrue();
});

test('a zerobounce mailbox_not_found verdict refuses', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response([
        'status' => 'invalid', 'sub_status' => 'mailbox_not_found',
    ])]);

    expect(zbRequest('nobody-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeFalse();
});

test('a zerobounce bad_mailbox verdict refuses', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response([
        'status' => 'invalid', 'sub_status' => 'bad_mailbox',
    ])]);

    expect(zbRequest('unsure-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeFalse();
});

test('a zerobounce invalid for another reason stays unknown', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response([
        'status' => 'invalid', 'sub_status' => 'global_suppression',
    ])]);

    expect(zbRequest('suppression-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeNull();
});

test('a zerobounce catch-all or unknown stays unknown', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response(['status' => 'catch-all', 'sub_status' => ''])]);
    expect(zbRequest('catchall-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeNull();

    Http::fake(['api.zerobounce.net/*' => Http::response(['status' => 'unknown', 'sub_status' => ''])]);
    expect(zbRequest('shady-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeNull();
});

test('a zerobounce outage stays unknown — the approval proceeds', function () {
    Http::fake(['api.zerobounce.net/*' => Http::response(['whoops' => true], 500)]);
    expect(zbRequest('outage-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeNull();
});

test('no zerobounce key means no call is made at all', function () {
    config(['services.zerobounce.key' => null]);
    Http::fake(['api.zerobounce.net/*' => Http::response(['status' => 'valid'])]);

    // The keyless run counts as UNKNOWN (no sockets in tests either).
    expect(zbRequest('quiet-' . uniqid() . '@g.batstate-u.edu.ph'))->toBeNull();

    Http::assertNothingSent(); // in particular, no API credit is spent
});
