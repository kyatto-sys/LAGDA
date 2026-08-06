<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
// FACTORY: VEHICLE — para sa MGA TEST lang.
// Gumagawa ng pekeng sasakyan na naka-link sa isang (pekeng) user.
// Awtomatiko na itong APPROVED at may sticker number (S26-XXX format)
// at valid_until na +1 taon — tulad ng totoong na-approve na sasakyan.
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
