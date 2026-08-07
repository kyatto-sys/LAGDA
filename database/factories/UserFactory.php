<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
// FACTORY: USER — FOR TESTS ONLY.
// Creates a fake student with a random name, email, and
// sr_code in the correct format (##-#####). The password is always 'password'.
// Has a special function unverified() — to create a student
// whose email has not been verified yet.
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'sr_code' => fake()->unique()->numerify('##-#####'),
            'department' => 'CICS',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'setup_completed' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
