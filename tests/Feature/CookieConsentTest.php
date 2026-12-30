<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cookie_consent_widget_is_available_on_public_student_and_admin_pages(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-cookie-consent', false)
            ->assertSee('More Options')
            ->assertSee('data-cookie-settings', false)
            ->assertSee(route('privacy'), false);

        $student = User::factory()->create();
        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-cookie-consent', false)
            ->assertDontSee('data-cookie-settings', false)
            ->assertDontSee('side-cookie-settings', false);

        auth()->logout();
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSee('data-cookie-consent', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-cookie-consent', false)
            ->assertDontSee('data-cookie-settings', false)
            ->assertSee('My Profile', false);
    }

    public function test_privacy_policy_explains_the_cookie_choices(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Necessary cookies')
            ->assertSee('Optional analytics cookies')
            ->assertSee('180 days');
    }
}
