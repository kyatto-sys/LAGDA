<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
// FACTORY: VEHICLE — FOR TESTS ONLY.
// Creates a fake vehicle linked to a (fake) user.
// It is automatically APPROVED and has a sticker number (S26-XXX format)
// and a valid_until of +1 year — just like a real approved vehicle.
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'vehicle_type' => fake()->randomElement(['Motorcycle', 'Car', 'SUV', 'Van']),
            'sticker_number' => 'S' . now()->format('y') . '-' . str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'plate_number' => strtoupper(fake()->unique()->bothify('???-####')),
            'model' => fake()->word(),
            'color' => fake()->safeColorName(),
            'status' => 'approved',
            'valid_until' => now()->addYear()->toDateString(),
        ];
    }
}
