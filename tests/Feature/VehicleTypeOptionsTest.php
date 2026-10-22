<?php

use App\Models\User;
use App\Models\Vehicle;

// TEST: THE VEHICLE TYPES ARE CAR, MOTORCYCLE, TRICYCLE, E-BIKE — AND NO
// "OTHERS".
//
// "Others" was a shape of a hole in the data: the gate's charts counted it
// separately, the sticker logic had nothing to say about it, and a student
// could file under it and land in a category nobody could act on. A
// vehicle that is none of the four is an E-Bike or a mistake.

beforeEach(function () {
    $this->user = User::factory()->create(['setup_completed' => true]);
    Vehicle::factory()->create(['user_id' => $this->user->id]);
});

test('no student form offers "Others" as a vehicle type', function () {
    foreach (['vehicle.register', 'vehicle.additional', 'vehicle.renewal'] as $page) {
        $html = $this->actingAs($this->user)->get(route($page))->assertOk()->getContent();

        // The four real types are all there...
        foreach (['Car', 'Motorcycle', 'Tricycle', 'E-Bike'] as $type) {
            expect($html)->toContain('value="' . $type . '"');
        }

        // ...and the hole in them is closed.
        expect($html)->not->toContain('value="Others"');
    }
});
