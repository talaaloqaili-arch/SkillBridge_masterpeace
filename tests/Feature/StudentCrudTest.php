<?php

namespace Tests\Feature;

use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    public function test_user_skill_listings_add_edit_remove_and_validation(): void
    {
        $skill = Skill::factory()->create();

        $payload = [
            'skill_id' => $skill->id,
            'proficiency_level' => 'beginner',
            'title' => 'Beginner Python lessons',
            'day_of_week' => 1,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ];
        $this->actingAs($this->user)->post('/my-skills', $payload)->assertSessionHasNoErrors();
        $userSkill = UserSkill::firstOrFail();

        $this->actingAs($this->user)->post('/my-skills', [
            ...$payload,
            'proficiency_level' => 'learning',
            'title' => 'Looking to learn Python',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('user_skill_listings', 2);

        $this->actingAs($this->user)->post('/my-skills', [
            ...$payload,
            'skill_id' => Skill::factory()->create()->id,
            'proficiency_level' => 'guru',
        ])->assertSessionHasErrors('proficiency_level');

        $this->actingAs($this->user)->put('/my-skills/'.$userSkill->id, ['proficiency_level' => 'expert'])->assertSessionHasNoErrors();
        $this->assertSame('expert', $userSkill->fresh()->proficiency_level);

        // Another user cannot edit or delete it.
        $other = User::factory()->create();
        $this->actingAs($other)->put('/my-skills/'.$userSkill->id, ['proficiency_level' => 'beginner'])->assertForbidden();
        $this->actingAs($other)->delete('/my-skills/'.$userSkill->id)->assertForbidden();

        $this->actingAs($this->user)->delete('/my-skills/'.$userSkill->id)->assertRedirect();
        $this->assertModelMissing($userSkill);
    }

    public function test_user_can_have_multiple_listings_for_the_same_skill(): void
    {
        $skill = Skill::factory()->create();
        $base = [
            'skill_id' => $skill->id,
            'title' => 'A useful skill listing',
            'description' => null,
            'day_of_week' => 1,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ];
        $this->user->listings()->create($base + ['listing_type' => 'offer', 'proficiency_level' => 'beginner']);
        $this->user->listings()->create($base + ['listing_type' => 'request', 'proficiency_level' => 'learning']);

        $this->assertDatabaseCount('user_skill_listings', 2);
    }

    public function test_my_skills_page_paginates_listing_history(): void
    {
        $skill = Skill::factory()->create();

        for ($number = 1; $number <= 11; $number++) {
            $this->user->listings()->create([
                'skill_id' => $skill->getKey(),
                'title' => 'Listing '.$number,
                'listing_type' => 'offer',
                'status' => 'active',
                'proficiency_level' => 'beginner',
                'day_of_week' => 1,
                'start_time' => '18:00',
                'end_time' => '20:00',
                'timezone' => 'Asia/Amman',
            ]);
        }

        $firstPage = $this->actingAs($this->user)->get('/my-skills')->assertOk();
        $firstPage->assertSee('Skills I teach (11)');
        $this->assertSame(10, substr_count($firstPage->getContent(), '<div class="list-item">'));

        $this->get('/my-skills?page=2')
            ->assertOk()
            ->assertSee('Listing 1')
            ->assertDontSee('Listing 2');
    }

    public function test_availability_is_shown_from_skill_listings(): void
    {
        $listing = SkillListing::factory()->for($this->user)->create([
            'title' => 'Available for guitar lessons',
            'day_of_week' => 1,
            'start_time' => '18:00',
            'end_time' => '20:00',
        ]);

        $this->actingAs($this->user)->get('/availability')
            ->assertOk()
            ->assertSee($listing->title)
            ->assertSee('availability-slot', false)
            ->assertSee('availability-slot__time', false)
            ->assertSee('availability-slot__edit', false)
            ->assertSee('Times shown in each listing’s timezone', false)
            ->assertDontSee(' · '.$listing->timezone, false)
            ->assertSee('18:00')
            ->assertSee(route('listings.edit', $listing));
        $this->assertFalse(Schema::hasTable('user_availabilities'));
    }

    public function test_listing_crud_toggle_and_ownership(): void
    {
        $skill = Skill::factory()->create();
        $payload = [
            'skill_id' => $skill->id, 'title' => 'Learn Python with me',
            'description' => 'A friendly introduction to Python for complete beginners.',
            'listing_type' => 'offer', 'status' => 'active',
            'proficiency_level' => 'intermediate',
            'day_of_week' => 1, 'start_time' => '18:00', 'end_time' => '20:00', 'timezone' => 'Asia/Amman',
        ];
        $this->actingAs($this->user)->post('/my-listings', $payload)->assertRedirect(route('listings.mine'));
        $listing = SkillListing::firstOrFail();
        $this->assertSame($this->user->id, $listing->user_id);

        $this->actingAs($this->user)->get(route('listings.mine'))
            ->assertOk()
            ->assertSee('class="my-listings-page"', false)
            ->assertSee('class="table my-listings-table"', false)
            ->assertSee('role="table" aria-label="My skill listings"', false)
            ->assertSee('role="columnheader">Actions</th>', false)
            ->assertSee('data-label="Exchanges"', false)
            ->assertSee('aria-label="Deactivate Learn Python with me"', false)
            ->assertDontSee('Deactivate</button>', false)
            ->assertSee('Listings with any exchange history cannot be deleted.', false);
        $this->get('/dashboard')->assertOk()->assertDontSee('my-listings-page');

        $this->actingAs($this->user)->post('/my-listings', ['title' => 'x', 'listing_type' => 'swap'] + $payload)
            ->assertSessionHasErrors(['title', 'listing_type']);
        $this->actingAs($this->user)->post('/my-listings', ['day_of_week' => 7] + $payload)
            ->assertSessionHasErrors('day_of_week');

        $this->actingAs($this->user)->put('/my-listings/'.$listing->id, ['title' => 'Learn Python fast', 'listing_type' => 'request'] + $payload)
            ->assertRedirect();
        $this->assertSame('request', $listing->fresh()->listing_type);

        $this->actingAs($this->user)->patch('/my-listings/'.$listing->id.'/toggle')->assertRedirect();
        $this->assertSame('inactive', $listing->fresh()->status);
        $this->get('/listings/'.$listing->id); // owner can still see it
        $this->actingAs(User::factory()->create())->get('/listings/'.$listing->id)->assertNotFound();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->get('/my-listings/'.$listing->id.'/edit')->assertForbidden();
        $this->actingAs($intruder)->put('/my-listings/'.$listing->id, $payload)->assertForbidden();
        $this->actingAs($intruder)->delete('/my-listings/'.$listing->id)->assertForbidden();

        $this->actingAs($this->user)->delete('/my-listings/'.$listing->id)->assertRedirect();
        $this->assertModelMissing($listing);
    }

    public function test_listing_with_open_exchange_cannot_be_deleted(): void
    {
        $listing = SkillListing::factory()->for($this->user)->create();
        Exchange::factory()->active()->create(['listing_id' => $listing->id]);

        $this->actingAs($this->user)->delete('/my-listings/'.$listing->id)->assertSessionHas('error');
        $this->assertModelExists($listing);
    }

    public function test_active_listing_limit_from_platform_settings(): void
    {
        app(PlatformSettings::class)->update(['max_active_listings' => 1]);
        SkillListing::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post('/my-listings', [
            'skill_id' => Skill::factory()->create()->id, 'title' => 'Another listing',
            'description' => 'This listing should exceed the configured limit.', 'listing_type' => 'offer', 'status' => 'active',
            'day_of_week' => 1, 'start_time' => '18:00', 'end_time' => '20:00', 'timezone' => 'Asia/Amman',
        ])->assertSessionHasErrors('status');
        $this->assertSame(1, SkillListing::count());
    }

    public function test_profile_update_with_photo_upload(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)->put('/profile', [
            'name' => 'Updated Name', 'bio' => 'I love teaching.',
            // A real 1×1 PNG (built from bytes so the test does not need the GD extension).
            'profile_photo' => UploadedFile::fake()->createWithContent('me.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
            )),
        ])->assertSessionHasNoErrors();

        $user = $this->user->fresh();
        $this->assertSame('Updated Name', $user->name);
        Storage::disk('public')->assertExists($user->profile_photo);

        // Non-images are rejected.
        $this->actingAs($this->user)->put('/profile', [
            'name' => 'Updated Name', 'profile_photo' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('profile_photo');
    }

    public function test_profile_form_offers_photo_selection_and_preview(): void
    {
        $this->actingAs($this->user)->get('/profile')
            ->assertOk()
            ->assertSee('Choose photo')
            ->assertSee('data-photo-preview="profile-photo-preview"', false)
            ->assertSee('id="profile-photo-preview"', false);
    }

    public function test_profile_photo_url_uses_the_current_request_host(): void
    {
        $this->user->update(['profile_photo' => 'avatars/profile.png']);
        config(['app.url' => 'http://127.0.0.1:8000']);

        $this->actingAs($this->user)->get('http://127.0.0.1:8020/profile')
            ->assertOk()
            ->assertSee('src="http://127.0.0.1:8020/storage/avatars/profile.png"', false)
            ->assertDontSee('src="http://127.0.0.1:8000/storage/avatars/profile.png"', false);
    }

    public function test_roadmap_generation_stores_ordered_json_steps(): void
    {
        $skill = Skill::factory()->create(['name' => 'Figma']);

        $this->actingAs($this->user)->post('/roadmaps', ['skill_id' => $skill->id, 'level' => 'beginner', 'weeks' => 5])->assertRedirect();
        $roadmap = $this->user->roadmaps()->firstOrFail();

        $this->assertIsArray($roadmap->steps);
        $this->assertGreaterThanOrEqual(4, count($roadmap->steps));
        $this->assertSame(range(1, count($roadmap->steps)), array_column($roadmap->orderedSteps(), 'order'));
        $this->assertStringContainsString('Figma', $roadmap->title);

        $this->actingAs(User::factory()->create())->get('/roadmaps/'.$roadmap->id)->assertForbidden();
        $this->actingAs($this->user)->delete('/roadmaps/'.$roadmap->id)->assertRedirect();
        $this->assertModelMissing($roadmap);
    }

    public function test_reports_are_stored_polymorphically(): void
    {
        $listing = SkillListing::factory()->create();

        $this->actingAs($this->user)->post('/reports', [
            'reportable_type' => 'listing', 'reportable_id' => $listing->id, 'reason' => 'spam',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('reports', ['reporter_id' => $this->user->id, 'reportable_type' => 'listing', 'reportable_id' => $listing->id]);
        $this->assertTrue($listing->reports()->first()->reportable->is($listing));

        // Messages from exchanges the user is not part of cannot be reported.
        $exchange = Exchange::factory()->active()->create();
        $message = $exchange->messages()->create(['sender_id' => $exchange->requester_id, 'message' => 'x']);
        $this->actingAs($this->user)->post('/reports', [
            'reportable_type' => 'message', 'reportable_id' => $message->id, 'reason' => 'spam',
        ])->assertForbidden();
    }

    public function test_report_ajax_submission_returns_json_without_a_redirect(): void
    {
        $listing = SkillListing::factory()->create();

        $this->actingAs($this->user)->postJson('/reports', [
            'reportable_type' => 'listing',
            'reportable_id' => $listing->id,
            'reason' => 'spam',
        ])->assertOk()
            ->assertJsonPath('message', 'Thanks for letting us know. Our team will review this report.');

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $this->user->id,
            'reportable_type' => 'listing',
            'reportable_id' => $listing->id,
        ]);
    }

    public function test_report_ajax_submission_returns_json_for_self_report_attempts(): void
    {
        $this->actingAs($this->user)->postJson('/reports', [
            'reportable_type' => 'user',
            'reportable_id' => $this->user->id,
            'reason' => 'spam',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'You cannot report yourself.');
    }
}
