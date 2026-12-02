<?php

namespace Database\Factories;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => StaffRole::Admin,
            'locale' => 'en',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => StaffRole::SuperAdmin]);
    }

    public function admin(): static
    {
        return $this->state(['role' => StaffRole::Admin]);
    }

    public function reviewer(): static
    {
        return $this->state(['role' => StaffRole::Reviewer]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Two-factor already set up, with a known secret. */
    public function withTwoFactor(?string $secret = null): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => $secret ?? app(Totp::class)->generateSecret(),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
    }
}
