<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_profile_page_renders_for_signed_in_user(): void
    {
        $user = $this->admin(['name' => 'Asha Mwangi', 'email' => 'asha@tucasa.test']);

        $this->actingAs($user)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('My profile', false)
            ->assertSee('asha@tucasa.test', false);
    }

    public function test_guests_cannot_reach_the_profile_page(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirect(route('login'));
    }

    public function test_user_can_update_own_name_and_email(): void
    {
        $user = $this->admin(['email' => 'old@tucasa.test']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'New Name',
                'email' => 'new@tucasa.test',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('toast');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@tucasa.test', $user->email);

        $this->assertTrue(
            ActivityLog::where('message', 'like', 'Updated own profile%')->exists(),
        );
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_email_must_be_unique(): void
    {
        $this->admin(['email' => 'taken@tucasa.test']);
        $user = $this->admin(['email' => 'mine@tucasa.test']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => $user->name,
                'email' => 'taken@tucasa.test',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('mine@tucasa.test', $user->fresh()->email);
    }

    public function test_email_may_be_kept_unchanged(): void
    {
        $user = $this->admin(['email' => 'mine@tucasa.test']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Renamed',
                'email' => 'mine@tucasa.test',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $user->fresh()->name);
    }

    public function test_profile_update_cannot_escalate_role_or_activation(): void
    {
        $user = $this->userWithRole('viewer', ['email' => 'viewer@tucasa.test']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Viewer',
                'email' => 'viewer@tucasa.test',
                'role_id' => $user->role_id,
                'is_active' => false,
            ]);

        $user->refresh();
        $this->assertTrue($user->isActive());
        $this->assertSame('viewer', $user->role->slug);
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = $this->admin(['email' => 'me@tucasa.test', 'password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password'), [
                'current_password' => 'old-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
        $this->assertTrue(ActivityLog::where('message', 'like', 'Changed own password%')->exists());
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->admin(['email' => 'me@tucasa.test', 'password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password'), [
                'current_password' => 'wrong-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_requires_matching_confirmation(): void
    {
        $user = $this->admin(['email' => 'me@tucasa.test', 'password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password'), [
                'current_password' => 'old-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_enforces_minimum_length(): void
    {
        $user = $this->admin(['email' => 'me@tucasa.test', 'password' => 'old-password']);

        $this->actingAs($user)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password'), [
                'current_password' => 'old-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_profile_is_self_service_for_low_privilege_users(): void
    {
        $viewer = $this->userWithRole('viewer', ['email' => 'viewer@tucasa.test']);

        $this->actingAs($viewer)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('Change password', false);
    }
}
