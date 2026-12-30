<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Payment;
use App\Services\PlatformSettings;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function mockGoogleProviderUser(array $attributes): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn(GoogleUser::fake($attributes));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }

    public function test_student_can_register_with_only_account_details_and_hashed_password(): void
    {
        $this->post('/register', [
            'name' => 'Test Student',
            'email' => 'New@Example.com',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'role' => 'admin', // must be ignored
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Secret1234', $user->password);
        $this->assertTrue(Hash::check('Secret1234', $user->password));
        $this->assertDatabaseMissing('user_skill_listings', ['user_id' => $user->id]);
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $user->id,
            'entry_kind' => 'transaction',
            'amount' => 1,
            'type' => 'signup_bonus',
        ]);
    }

    public function test_registration_page_does_not_ask_for_skill_schedules(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertDontSee('Start time')
            ->assertDontSee('End time')
            ->assertDontSee('teach_start_time')
            ->assertDontSee('learn_start_time');
    }

    public function test_chatbot_is_not_loaded_on_login_or_registration_pages(): void
    {
        foreach ([route('login'), route('admin.login'), route('register')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('data-chatbot-widget')
                ->assertDontSee('chatbot-widget.js')
                ->assertDontSee('chatbot-widget.css');
        }
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_registration_can_be_closed_by_admin_setting(): void
    {
        app(PlatformSettings::class)->update(['allow_registration' => false]);

        $this->post('/register', [
            'name' => 'Blocked', 'email' => 'blocked@example.com',
            'password' => 'Secret1234', 'password_confirmation' => 'Secret1234',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.com']);
    }

    public function test_google_redirect_reports_missing_credentials(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_callback_rejects_invalid_oauth_state(): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_sign_in_creates_a_verified_student_and_signup_credit(): void
    {
        $this->mockGoogleProviderUser([
            'id' => 'google-student-1',
            'name' => 'Google Student',
            'email' => 'GoogleStudent@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'googlestudent@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertSame('google-student-1', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $user->id,
            'entry_kind' => 'transaction',
            'amount' => 1,
            'type' => 'signup_bonus',
        ]);
    }

    public function test_google_sign_in_links_an_existing_account_by_verified_email(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com', 'google_id' => null]);
        $this->mockGoogleProviderUser([
            'id' => 'google-existing-1',
            'name' => $user->name,
            'email' => 'EXISTING@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-existing-1', $user->fresh()->google_id);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(User::ROLE_STUDENT, $user->fresh()->role);
    }

    public function test_google_sign_in_does_not_authenticate_admin_accounts(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com']);
        $this->mockGoogleProviderUser([
            'id' => 'google-admin-1',
            'name' => 'SkillBridge Admin',
            'email' => 'admin@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_sign_in_rejects_unverified_emails(): void
    {
        $this->mockGoogleProviderUser([
            'id' => 'google-unverified-1',
            'email' => 'unverified@example.com',
            'verified_email' => false,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_sign_in_rejects_conflicting_account_links(): void
    {
        $existing = User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-original-id',
        ]);
        $this->mockGoogleProviderUser([
            'id' => 'google-other-id',
            'email' => 'linked@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertSame('google-original-id', $existing->fresh()->google_id);
    }

    public function test_google_sign_up_obeys_the_registration_setting(): void
    {
        app(PlatformSettings::class)->update(['allow_registration' => false]);
        $this->mockGoogleProviderUser([
            'id' => 'google-closed-1',
            'name' => 'Closed Registration',
            'email' => 'closed-google@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'closed-google@example.com']);
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.com']);

        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_sign_in_through_regular_login(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_sign_in_and_sign_out_through_admin_routes(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('action="'.route('admin.login.store').'"', false);

        $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertForbidden();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_student_can_request_a_password_reset_and_set_a_new_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset-student@example.com']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account matches that email address, reset instructions will be sent.');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Reset password');

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your password has been reset. You can now sign in.');

        $this->assertTrue(Hash::check('UpdatedPass123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_admin_can_reset_password_and_is_returned_to_admin_sign_in(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create(['email' => 'reset-admin@example.com']);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee(route('password.request'), false);

        $this->post(route('password.email'), ['email' => $admin->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account matches that email address, reset instructions will be sent.');

        $token = null;
        Notification::assertSentTo($admin, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'email' => $admin->email,
            'token' => $token,
            'password' => 'AdminUpdated123',
            'password_confirmation' => 'AdminUpdated123',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('AdminUpdated123', $admin->fresh()->password));
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account matches that email address, reset instructions will be sent.');

        Notification::assertNothingSent();
    }

    public function test_invalid_password_reset_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create(['email' => 'invalid-reset@example.com']);
        $resetUrl = route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]);

        $this->from($resetUrl)->post(route('password.update'), [
            'email' => $user->email,
            'token' => 'invalid-token',
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])->assertRedirect($resetUrl)
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Password123', $user->fresh()->password));
    }

    public function test_students_cannot_sign_in_through_admin_login(): void
    {
        $student = User::factory()->create(['email' => 'student@example.com']);

        $this->post(route('admin.login.store'), ['email' => 'student@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => 'student@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_authenticated_users_are_redirected_to_their_own_dashboard_from_login_pages(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('admin.login'))->assertRedirect(route('dashboard'));
        auth()->logout();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_inactive_accounts_cannot_access_either_dashboard(): void
    {
        $student = User::factory()->suspended()->create();
        $this->actingAs($student)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $admin = User::factory()->admin()->suspended()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in_and_is_signed_out_when_suspended(): void
    {
        $user = User::factory()->suspended()->create(['email' => 'sus@example.com']);

        $this->post('/login', ['email' => 'sus@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Already signed in, then suspended: the "active" middleware signs them out.
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'rate@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'rate@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'rate@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['/dashboard', '/my-skills', '/messages', '/admin', '/notifications'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_user_can_change_password_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'wrong', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'Password123', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));

        $this->actingAs($user)->put('/settings/email', ['email' => 'changed@example.com', 'current_password' => 'NewPass123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('changed@example.com', $user->fresh()->email);
    }

    public function test_student_can_delete_own_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/settings', ['delete_password' => 'Password123'])->assertRedirect(route('home'));
        $this->assertModelMissing($user);
        $this->assertGuest();
    }

    public function test_student_with_payment_history_is_not_deleted(): void
    {
        $user = User::factory()->create();
        $partner = User::factory()->create();
        Payment::create([
            'payer_id' => $user->id,
            'receiver_id' => $partner->id,
            'amount' => '10.00',
            'currency' => 'USD',
        ]);

        $this->actingAs($user)
            ->from('/settings')
            ->delete('/settings', ['delete_password' => 'Password123'])
            ->assertRedirect('/settings')
            ->assertSessionHas('error', 'Your account has payment history and cannot be deleted. Contact support if you need help with your account.');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }
}
