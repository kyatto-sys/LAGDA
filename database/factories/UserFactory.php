<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
// FACTORY: USER — para sa MGA TEST lang.
// Gumagawa ng pekeng estudyante na may random na pangalan, email, at
// sr_code sa tamang format (##-#####). Ang password ay 'password' palagi.
// May espesyal na function na unverified() — para gumawa ng estudyante
// na hindi pa na-verify ang email.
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
