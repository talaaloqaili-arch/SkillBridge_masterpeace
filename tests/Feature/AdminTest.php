<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_students_cannot_access_admin_routes(): void
    {
        $student = User::factory()->create();
        foreach (['/admin', '/admin/users', '/admin/categories', '/admin/skills', '/admin/listings', '/admin/exchanges', '/admin/reports', '/admin/settings'] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
        $this->actingAs($student)->post('/admin/categories', ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($student)->put('/admin/users/'.$student->id, ['role' => 'admin', 'is_active' => 1])->assertForbidden();
        $this->assertSame('student', $student->fresh()->role);
    }

    public function test_admins_cannot_use_student_only_features(): void
    {
        $listing = SkillListing::factory()->create();
        $this->actingAs($this->admin)->get('/my-skills')->assertForbidden();
        $this->actingAs($this->admin)->post(route('exchanges.store', $listing), ['message' => 'Admin requesting a listing'])->assertForbidden();
    }

    public function test_category_crud_and_restricted_delete(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Music', 'description' => 'Instruments'])->assertSessionHasNoErrors();
        $category = Category::where('name', 'Music')->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Music'])->assertSessionHasErrors('name');
        $this->actingAs($this->admin)->put('/admin/categories/'.$category->id, ['name' => 'Music & Audio'])->assertSessionHasNoErrors();
        $this->assertSame('music-audio', $category->fresh()->slug);

        Skill::factory()->for($category)->create();
        $this->actingAs($this->admin)->delete('/admin/categories/'.$category->id)->assertSessionHas('error');
        $this->assertModelExists($category);
    }

    public function test_categories_page_renders_paginated_data_without_a_second_initial_load(): void
    {
        foreach (range(1, 51) as $number) {
            Category::factory()->create(['name' => sprintf('Category %03d', $number)]);
        }

        $this->actingAs($this->admin)->get('/admin/categories')
            ->assertOk()
            ->assertSee('aria-label="Search categories"', false)
            ->assertSee('<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>', false)
            ->assertSee('id="categoryForm"', false)
            ->assertSee('data-no-loading', false)
            ->assertSee('51 categories')
            ->assertSee('data-current-page="1"', false)
            ->assertSee('data-page="2"', false)
            ->assertSee('Page 1 of 2')
            ->assertSee('Category 001')
            ->assertDontSee('Category 051');
    }

    public function test_skill_crud_and_restricted_delete(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->admin)->post('/admin/skills', ['category_id' => $category->id, 'name' => 'Guitar'])->assertSessionHasNoErrors();
        $skill = Skill::where('name', 'Guitar')->firstOrFail();

        SkillListing::factory()->create(['skill_id' => $skill->id]);
        $this->actingAs($this->admin)->delete('/admin/skills/'.$skill->id)->assertSessionHas('error');
        $this->assertModelExists($skill);

        $unused = Skill::factory()->create();
        $this->actingAs($this->admin)->delete('/admin/skills/'.$unused->id)->assertSessionHas('success');
        $this->assertModelMissing($unused);
    }

    public function test_admin_catalog_pages_render_filtered_rows_and_client_bootstrap_data(): void
    {
        $category = Category::factory()->create(['name' => 'Jazz Arts']);
        $skill = Skill::factory()->for($category)->create(['name' => 'Saxophone']);
        $listing = SkillListing::factory()->create(['title' => 'Bossa Lessons', 'skill_id' => $skill->id]);
        $exchange = Exchange::factory()->create(['listing_id' => $listing->id]);

        $this->actingAs($this->admin)->get('/admin/skills?q=Jazz')
            ->assertOk()
            ->assertSee('Saxophone')
            ->assertSee('data-current-page="1"', false)
            ->assertSee('data-initial-skills=', false);

        $this->get('/admin/listings?q=Saxophone')
            ->assertOk()
            ->assertSee('Bossa Lessons')
            ->assertSee('data-initial-listings=', false);

        $this->get('/admin/exchanges?q=Bossa')
            ->assertOk()
            ->assertSee('Bossa Lessons')
            ->assertSee('data-current-page="1"', false);

        $this->get(route('admin.exchanges.show', $exchange))
            ->assertOk()
            ->assertSee('id="exchangeEditor"', false)
            ->assertSee('name="status"', false);
    }

    public function test_manage_users_listings_exchanges_and_reports(): void
    {
        $student = User::factory()->create();

        $this->actingAs($this->admin)->put('/admin/users/'.$student->id, ['role' => 'student', 'is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($student->fresh()->is_active);

        // Admin cannot suspend themselves.
        $this->actingAs($this->admin)->put('/admin/users/'.$this->admin->id, ['role' => 'admin', 'is_active' => 0])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);

        $listing = SkillListing::factory()->create();
        $this->actingAs($this->admin)->patch('/admin/listings/'.$listing->id.'/toggle')->assertRedirect();
        $this->assertSame('inactive', $listing->fresh()->status);

        $exchange = Exchange::factory()->create(['listing_id' => $listing->id]);
        $this->actingAs($this->admin)->put('/admin/exchanges/'.$exchange->id, ['status' => 'completed'])->assertRedirect();
        $this->assertSame('completed', $exchange->fresh()->status);
        $this->assertNotNull($exchange->fresh()->completed_at);

        $report = Report::create(['reporter_id' => $student->id, 'reportable_type' => 'listing', 'reportable_id' => $listing->id, 'reason' => 'spam', 'status' => 'pending']);
        $this->actingAs($this->admin)->put('/admin/reports/'.$report->id, ['status' => 'resolved', 'suspend' => 1])->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertFalse($listing->user->fresh()->is_active);

        $this->actingAs($this->admin)->delete('/admin/listings/'.$listing->id)->assertRedirect();
        $this->assertModelMissing($listing);
        $this->assertModelMissing($exchange); // cascades

        $this->actingAs($this->admin)->delete('/admin/users/'.$student->id)->assertRedirect();
        $this->assertModelMissing($student);
    }

    public function test_users_page_renders_server_loaded_results_and_current_page(): void
    {
        User::factory()->create(['name' => 'Server Rendered User']);

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('data-current-page="1"', false)
            ->assertSee('Server Rendered User');
    }

    public function test_admin_user_api_supports_search_filter_and_pagination(): void
    {
        User::factory()->create(['name' => 'SkillBridge Member', 'is_active' => true]);
        User::factory()->create(['name' => 'Another Member', 'is_active' => false]);

        $this->actingAs($this->admin)->getJson('/api/users?q=SkillBridge&role=student&status=active&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'SkillBridge Member')
            ->assertJsonPath('data.0.exchanges_count', 0)
            ->assertJsonPath('data.0.is_self', false);
    }

    public function test_admin_user_api_supports_crud_and_protects_the_current_admin(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/users', [
            'name' => 'API Member',
            'email' => 'api-member@example.com',
            'password' => 'SecurePassword123',
            'role' => 'student',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'API Member')
            ->assertJsonPath('data.is_active', true);

        $userId = $response->json('data.id');
        $this->assertDatabaseHas('users', ['id' => $userId, 'email' => 'api-member@example.com']);

        $this->putJson('/api/users/'.$userId, [
            'name' => 'Updated Member',
            'role' => 'admin',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Member')
            ->assertJsonPath('data.role', 'admin');

        $this->getJson('/api/users/'.$userId)->assertOk()->assertJsonPath('data.email', 'api-member@example.com');
        $this->deleteJson('/api/users/'.$userId)->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $userId]);

        $this->putJson('/api/users/'.$this->admin->id, ['is_active' => false])->assertForbidden();
        $this->deleteJson('/api/users/'.$this->admin->id)->assertForbidden();
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_users_with_payment_history_cannot_be_deleted_through_admin_endpoints(): void
    {
        $student = User::factory()->create();
        $payment = Payment::create([
            'payer_id' => $student->id,
            'receiver_id' => $this->admin->id,
            'amount' => '10.00',
            'currency' => 'USD',
        ]);

        $this->actingAs($this->admin)
            ->delete('/admin/users/'.$student->id)
            ->assertRedirect()
            ->assertSessionHas('error', 'This user has payment history and cannot be deleted. Suspend the account to preserve financial records.');
        $this->assertModelExists($student);

        $this->deleteJson('/api/users/'.$student->id)
            ->assertConflict()
            ->assertJsonPath('message', 'This user has payment history and cannot be deleted. Suspend the account to preserve financial records.');
        $this->assertModelExists($student);
        $this->assertModelExists($payment);
    }

    public function test_user_api_is_restricted_to_authenticated_admins_and_validates_input(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();

        $student = User::factory()->create();
        $this->actingAs($student)->getJson('/api/users')->assertForbidden();

        $suspendedAdmin = User::factory()->admin()->suspended()->create();
        $this->actingAs($suspendedAdmin)->getJson('/api/users')->assertForbidden();

        $this->actingAs($this->admin)->postJson('/api/users', [
            'name' => 'Invalid User',
            'email' => 'not-an-email',
            'password' => 'short',
            'role' => 'superuser',
            'is_active' => true,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'role']);
    }

    public function test_platform_settings_update(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', [
            'site_name' => 'SkillBridge Campus', 'tagline' => 'Learn together', 'contact_email' => 'hi@example.com',
            'allow_registration' => '0', 'max_active_listings' => 5, 'announcement' => 'Welcome week!',
        ])->assertSessionHasNoErrors();

        $settings = app(PlatformSettings::class);
        $this->assertFalse($settings->get('allow_registration'));
        $this->assertSame(5, $settings->get('max_active_listings'));
        $this->get('/')->assertSee('Welcome week!')->assertSee('SkillBridge Campus');
        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Public site snapshot')
            ->assertSee('SkillBridge Campus')
            ->assertSee('Learn together')
            ->assertSee('Paused')
            ->assertSee('Visible')
            ->assertSee('5');
    }
}
