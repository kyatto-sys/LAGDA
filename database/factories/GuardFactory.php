<?php

namespace Database\Factories;

use App\Models\Guard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guard>
 */
// FACTORY: GUARD — para sa MGA TEST lang.
// Ang factory ay parang "makinang gumagawa ng pekeng data" para sa mga
// test (hal. Guard::factory()->create()). Nagbibigay ito ng random na
// pangalan, email, at password na 'password' para sa bawat nilikhang guard.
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
