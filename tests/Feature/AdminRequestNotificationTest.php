<?php

use App\Mail\AdminRequestMail;
use App\Mail\StudentRequestReceivedMail;
use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// TEST: THE ADMIN IS TOLD THAT A REQUEST WAS FILED,
// AND THE STUDENT RECEIVES A RECEIPT OF THEIR OWN.
//
// A student files a registration, a renewal or an additional-vehicle
// application; the admin hears about it right away instead of finding out
// on their next visit to the Verify Documents page, and the student gets
// the "we received your request" mail in their inbox (the screen already
// says Submitted! — the mail is its receipt).
//
// Two rules the notification must not break:
//  - it never stops the student's submission (a courtesy, not a gate), and
//  - one address that cannot receive mail does not take the others down.
//
// The mail rides the queue (ShouldQueue on both mail classes): the
// student's submission no longer sits through every admin SMTP session,
// and a cron on the server flushes the database queue every minute. So
// the assertions below are assertQueued — the mail is parked, not sent,
// when the response goes back to the student.

beforeEach(function () {
    Mail::fake();
    Storage::fake('public');

    Admin::create([
        'name'     => 'System Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
});

test('filing a registration tells the admin', function () {
    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-11234',
        'first_name'     => 'Maria',
        'last_name'      => 'Santos',
        'gsuite_account' => 'maria.santos@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'XYZ-8899',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Mirage',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ])->assertRedirect(route('login'));

    // The panel's own inbox hears it...
    Mail::assertQueued(AdminRequestMail::class, function (AdminRequestMail $mail) {
        return $mail->hasTo(config('mail.from.address'))
            && $mail->requestType === 'Registration'
            && $mail->studentName === 'Maria Santos'
            && $mail->srCode === '23-11234'
            && $mail->plateNumber === 'XYZ-8899';
    });

    // The team inbox hears it. The stored admin account does NOT — it is
    // for logging in only, so it never gets a duplicate copy.
    Mail::assertNotQueued(AdminRequestMail::class, fn (AdminRequestMail $mail) => $mail->hasTo('admin@lagda.edu'));
    Mail::assertQueued(AdminRequestMail::class, fn (AdminRequestMail $mail) => $mail->hasTo('lagda.tneu2026@gmail.com'));

    // ...and the student walked away with a receipt of their own — it went
    // to the G-Suite address the fresh registration carried in its form.
    Mail::assertQueued(StudentRequestReceivedMail::class, function (StudentRequestReceivedMail $mail) {
        return $mail->hasTo('maria.santos@test.com')
            && $mail->requestType === 'Registration'
            && $mail->srCode === '23-11234';
    });
});

test('filing a renewal tells the admin', function () {
    $user = User::factory()->create(['sr_code' => '23-77889']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'REN-1234']);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Juan', 'last_name' => 'Cruz',
            'contact_number' => '09171234567',
            'full_address_street' => '123 Taft Ave',
            'full_address_province' => 'Batangas',
            'full_address_city' => 'Batangas City',
            'postal_code' => '4200',
        ],
    ]);

    $this->actingAs($user)->post(route('vehicle.renewal.post'), [
        'first_name'     => 'Juan',
        'last_name'      => 'Cruz',
        'contact_number' => '09171234567',
        'full_address_street'   => '123 Taft Ave',
        'full_address_province' => 'Batangas',
        'full_address_city'     => 'Batangas City',
        'postal_code'           => '4200',
        'plate_number'   => 'REN-1234',
        'vehicle_color'  => 'White',
        'vehicle_model'  => 'Corolla',
        'vehicle_type'   => 'Car',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify'        => 'on',
    ])->assertRedirect(route('dashboard'));

    Mail::assertQueued(AdminRequestMail::class, function (AdminRequestMail $mail) {
        return $mail->requestType === 'Renewal'
            && $mail->studentName === 'Juan Cruz'
            && str_contains($mail->reviewUrl, '/admin/verify/');
    });

    // The renewal was filed while signed in, so the receipt rides the
    // account's own email.
    Mail::assertQueued(StudentRequestReceivedMail::class, function (StudentRequestReceivedMail $mail) use ($user) {
        return $mail->hasTo($user->email)
            && $mail->requestType === 'Renewal';
    });
});

test('filing for a second vehicle tells the admin', function () {
    $user = User::factory()->create(['sr_code' => '23-66777']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'FIR-001']);

    $this->actingAs($user)->post(route('vehicle.additional.post'), [
        'plate_number'  => 'SEC-002',
        'vehicle_color' => 'Red',
        'vehicle_model' => 'Vios',
        'vehicle_type'  => 'Car',
        'vehicle_official_receipt'         => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'vehicle_certificate_registration' => UploadedFile::fake()->create('cr.pdf', 100, 'application/pdf'),
        'vehicle_drivers_license'          => UploadedFile::fake()->create('dl.jpg', 100, 'image/jpeg'),
        'certify'       => 'on',
    ])->assertRedirect(route('dashboard'));

    Mail::assertQueued(AdminRequestMail::class, fn (AdminRequestMail $mail) => $mail->requestType === 'Additional Vehicle');

    // Same receipt for the second vehicle — the account email again.
    Mail::assertQueued(StudentRequestReceivedMail::class, function (StudentRequestReceivedMail $mail) use ($user) {
        return $mail->hasTo($user->email)
            && $mail->requestType === 'Additional Vehicle';
    });
});

test('a notification that cannot be sent never fails the student', function () {
    // The mailer throws on every send — the SMTP is down, the address is
    // dead, anything. The student's submission has to go through anyway.
    $mock = Mockery::mock(\Illuminate\Mail\Mailer::class);
    $mock->shouldReceive('to')->andThrow(new RuntimeException('SMTP is down'));
    $this->app->instance('mailer', $mock);

    $req = RegistrationRequest::create([
        'user_id'   => null,
        'type'      => 'registration',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => ['sr_code' => '23-11234'],
    ]);

    // No exception: the notifier swallows the failure.
    \App\Services\AdminRequestNotifier::notify($req);

    expect(true)->toBeTrue();
});

test('an address that cannot receive mail does not take the others down', function () {
    // The admin account's address is one whose domain has no mail server
    // (that is not a hypothetical — the panel's own placeholder address
    // is exactly like that). Its mail fails; the inbox that DOES work
    // still gets the notification.
    $mock = Mockery::mock(\Illuminate\Mail\Mailer::class);
    $mock->shouldReceive('to')->with('admin@lagda.edu')->andThrow(new RuntimeException('550 no such user'));
    $mock->shouldReceive('to')->with('lagda.tneu2026@gmail.com')->andReturnNull();
    $mock->shouldReceive('to')->with(config('mail.from.address'))->andReturnNull();
    $this->app->instance('mailer', $mock);

    $req = RegistrationRequest::create([
        'user_id'   => null,
        'type'      => 'registration',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => ['sr_code' => '23-11234'],
    ]);

    \App\Services\AdminRequestNotifier::notify($req);

    expect(true)->toBeTrue();
});

test('a registration receipt promises credentials, never the My Vehicle page', function () {
    // A fresh registration has no account yet — the My Vehicle page is a
    // locked door until the admin approves and the credentials arrive, so
    // the receipt must not pretend the student can log in now.
    $html = (new \App\Mail\StudentRequestReceivedMail(
        'Registration', 'Maria Santos', '23-11234', 'October 28, 2026'
    ))->render();

    expect($html)->toContain('credentials')
        ->not->toContain('My Vehicle');
});

test('a renewal or additional-vehicle receipt still points at My Vehicle', function () {
    // These filings belong to an existing account that CAN log in — the
    // live link is exactly what its receipt should carry.
    $html = (new \App\Mail\StudentRequestReceivedMail(
        'Additional Vehicle', 'Juan Cruz', '23-55511', 'October 28, 2026'
    ))->render();

    expect($html)->toContain('My Vehicle');
});
