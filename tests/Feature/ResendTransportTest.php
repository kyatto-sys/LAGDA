<?php

// TEST: THE RESEND MAIL TRANSPORT IS READY TO CARRY PROD MAIL.
//
// Every mail on the deployed site is meant to ride Resend's HTTPS API —
// SMTP lands in the spam folder from the shared host, and its mail ports
// are half-blocked anyway. Laravel ships a `resend` transport in
// config/mail.php; the key rides services.php (RESEND_API_KEY). This test
// pins the wiring: with a key in place, the framework resolves the
// `resend` mailer into a working instance — so a missing composer package
// or a broken config array fails here, in CI, and not on the day the
// first registration email is expected in an inbox.

test('the resend mailer resolves from the services key', function () {
    config(['services.resend.key' => 're_test_key']);

    $mailer = app('mail.manager')->mailer('resend');

    expect($mailer)->toBeInstanceOf(\Illuminate\Mail\Mailer::class);
});
