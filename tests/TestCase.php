<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Sign in as a staff member who has already signed in before. */
    protected function actingAsStaff(string $role = 'admin', array $attributes = []): User
    {
        $user = User::factory()->create(['role' => $role, 'last_login_at' => now()->subDay()] + $attributes);
        $this->actingAs($user);

        return $user;
    }
}
