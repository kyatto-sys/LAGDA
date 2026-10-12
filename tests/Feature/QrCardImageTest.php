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

// A shared host often has NO fonts installed, and without one the card came
// out with the seal and the code but no name on it — which looks like a bug
// nobody could reproduce locally. The fonts are bundled for that reason, so
// the card reads the same on every server.
test('the font the card draws its text with is bundled with the app', function () {
    expect(resource_path('fonts/regular.ttf'))->toBeFile();
    expect(resource_path('fonts/bold.ttf'))->toBeFile();

    // And the bundled font is really usable where the card is drawn.
    $image = imagecreatetruecolor(10, 10);
    $box = @imagettfbbox(20, 0, resource_path('fonts/bold.ttf'), 'DATINGALING, Jannice E.');

    expect($box)->not->toBeFalse();
    expect($box[2] - $box[0])->toBeGreaterThan(0);
});

test('the card image draws its two text lines', function () {
    $user = User::factory()->create(['name' => 'Jannice Elarmo Datingaling']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-001',
    ]);

    $response = $this->actingAs($user)->get(route('vehicle.qr.card', $vehicle));
    $response->assertOk();

    // Count the dark pixels on the strip that holds the name: without a font
    // that strip stays blank and the card silently loses the student's name.
    $image = imagecreatefromstring($response->getContent());
    $dark = 0;
    for ($y = 245; $y < 300 && $y < imagesy($image); $y++) {
        for ($x = 0; $x < imagesx($image); $x++) {
            $rgb = imagecolorat($image, $x, $y);
            if ((($rgb >> 16) & 0xFF) < 100) {
                $dark++;
            }
        }
    }

    expect($dark)->toBeGreaterThan(200);
});