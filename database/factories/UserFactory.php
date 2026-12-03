<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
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
            'sipas_user_nama' => fake()->name(),
            'sipas_user_email' => fake()->unique()->safeEmail(),
            'sipas_user_password' => static::$password ??= Hash::make('password'),
            'sipas_user_role' => User::ROLE_MAHASISWA,
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
            'sipas_user_aktif' => true,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'sipas_user_status_verifikasi' => User::STATUS_MENUNGGU,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'sipas_user_role' => User::ROLE_ADMIN,
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'sipas_user_role' => User::ROLE_SUPER_ADMIN,
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
    }
}
