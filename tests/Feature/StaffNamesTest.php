<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_greeting_and_sidebar_use_the_persons_name_for_every_role(): void
    {
        foreach (['super_admin' => 'admin.dashboard', 'admin' => 'admin.dashboard', 'reviewer' => 'review.dashboard'] as $role => $route) {
            $user = $this->actingAsStaff($role, ['name' => 'Aicha Mint Sidi']);

            $this->get(route($route))->assertOk()
                ->assertSee(', Aicha', false)
                ->assertSeeInOrder(['ms-user__name', 'Aicha Mint Sidi', 'ms-user__role', $user->role->label()], false);
        }
    }

    public function test_first_name_handles_extra_spaces_and_arabic(): void
    {
        $this->assertSame('محمد', (new User(['name' => '  محمد  الأمين ']))->firstName());
        $this->assertSame('Mariem', (new User(['name' => 'Mariem']))->firstName());
    }

    public function test_anyone_can_change_their_own_name(): void
    {
        $user = $this->actingAsStaff('reviewer', ['name' => 'External Reviewer']);

        $this->from('/account/security')->put('/account/name', ['name' => '  Sidi   Mohamed Cheikh '])
            ->assertRedirect('/account/security')->assertSessionHas('status');

        $this->assertSame('Sidi Mohamed Cheikh', $user->fresh()->name);
        $this->assertTrue(AuditLog::where('action', 'account.name_changed')->where('user_id', $user->id)->exists());

        $this->from('/account/security')->put('/account/name', ['name' => ''])
            ->assertSessionHasErrors('name', null, 'name');
    }

    public function test_demo_seeder_renames_old_placeholders_but_not_hand_edited_names(): void
    {
        User::factory()->superAdmin()->create(['name' => 'Super Admin', 'email' => 'super@maurisafe.test']);
        User::factory()->admin()->create(['name' => 'Fatimetou Boye', 'email' => 'admin@maurisafe.test']);

        $this->seed(DemoStaffSeeder::class);

        $this->assertSame('Yahya Ould Taleb', User::where('email', 'super@maurisafe.test')->value('name'));
        $this->assertSame('Fatimetou Boye', User::where('email', 'admin@maurisafe.test')->value('name'));
        $this->assertSame('Hamza Ould Dahi', User::where('email', 'reviewer@maurisafe.test')->value('name'));
    }
}
