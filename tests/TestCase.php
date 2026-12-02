<?php

namespace Tests;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Sign in as a staff member who has finished two-factor setup. */
    protected function actingAsStaff(string $role = 'admin', array $attributes = []): User
    {
        $user = User::factory()->withTwoFactor()->create(['role' => $role] + $attributes);
        $this->actingAs($user);

        return $user;
    }

    protected function currentCode(User $user): string
    {
        $totp = app(Totp::class);

        return $totp->codeAt($user->two_factor_secret, $totp->timestep());
    }
}
