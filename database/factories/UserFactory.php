<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->firstName().' '.fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Helpdesk123'),
            'remember_token' => Str::random(10),
            'role' => User::PELAPOR,
            'aktif' => true,
        ];
    }

    public function pic(string $tipe = 'internal'): static
    {
        return $this->state(['role' => User::PIC, 'tipe_pic' => $tipe]);
    }

    public function admin(): static
    {
        return $this->state(['role' => User::ADMIN]);
    }
}
