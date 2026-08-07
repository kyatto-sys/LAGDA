<?php

namespace Database\Factories;

use App\Models\Guard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guard>
 */
// FACTORY: GUARD — FOR TESTS ONLY.
// A factory is like a "machine that makes fake data" for
// tests (e.g., Guard::factory()->create()). It provides a random
// name, email, and 'password' as the password for each guard created.
class GuardFactory extends Factory
{
    protected $model = Guard::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }
}
