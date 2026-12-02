<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_login_screen_renders(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in', false);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_valid_credentials_authenticate_the_user(): void
    {
        $user = $this->admin(['email' => 'boss@tucasa.test', 'password' => 'password']);

        $this->post(route('login.store'), [
            'email' => 'boss@tucasa.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->admin(['email' => 'boss@tucasa.test', 'password' => 'password']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'boss@tucasa.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_users_cannot_authenticate(): void
    {
        $this->userWithRole('viewer', [
            'email' => 'blocked@tucasa.test',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => 'blocked@tucasa.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_sign_out(): void
    {
        $this->actingAs($this->admin())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_forgot_password_uses_a_neutral_status_for_unknown_emails(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'nobody@tucasa.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('passwords.user'))
            ->assertSessionHasNoErrors();
    }

    public function test_forgot_password_gives_the_same_neutral_status_for_known_emails(): void
    {
        $this->admin(['email' => 'boss@tucasa.test']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'boss@tucasa.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('passwords.user'))
            ->assertSessionHasNoErrors();
    }
}
