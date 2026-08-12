<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'gender' => fake()->randomElement(['laki-laki', 'perempuan']),
            'origin_city' => fake()->city(),
            'phone' => '0812'.fake()->numerify('########'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function warga(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(UserRole::Warga->value));
    }

    public function petugas(Agency|int|null $agency = null): static
    {
        return $this->agencyStaff(UserRole::Petugas, $agency);
    }

    public function adminInstansi(Agency|int|null $agency = null): static
    {
        return $this->agencyStaff(UserRole::AdminInstansi, $agency);
    }

    public function superadmin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(UserRole::Superadmin->value));
    }

    protected function agencyStaff(UserRole $role, Agency|int|null $agency): static
    {
        return $this
            ->state(fn () => [
                'agency_id' => $agency instanceof Agency ? $agency->id : ($agency ?? Agency::factory()),
            ])
            ->afterCreating(fn (User $user) => $user->assignRole($role->value));
    }
}
