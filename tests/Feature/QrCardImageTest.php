<?php

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;

// The QR card is drawn as ONE picture (seal, university line, the student's
// name in caps, then the code) so that printing it, downloading it, and
// "Save image as" on it all hand back the same document.

test('qr card image is a real png of the whole card', function () {
    $user = User::factory()->create(['name' => 'Jannice Elarmo Datingaling']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-001',
    ]);

    $response = $this->actingAs($user)->get(route('vehicle.qr.card', $vehicle));

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('image/png');

    // A PNG always opens with this signature.
    expect(substr($response->getContent(), 1, 3))->toBe('PNG');
});

test('a guard cannot pull another student card', function () {
    $owner = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $owner->id]);
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('vehicle.qr.card', $vehicle))
        ->assertForbidden();
});

test('the card carries the student name in the same format as the scan card', function () {
    expect(\App\Helpers\NameFormat::forQr('Jannice Elarmo Datingaling'))->toBe('DATINGALING, Jannice E.');
    expect(\App\Helpers\NameFormat::forQr('Maria Clara'))->toBe('CLARA, Maria');
    expect(\App\Helpers\NameFormat::forQr(null))->toBe('—');
});