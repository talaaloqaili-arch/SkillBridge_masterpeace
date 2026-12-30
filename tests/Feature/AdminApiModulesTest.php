<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CreditRequest;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Setting;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\CreditService;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminApiModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_api_resource_names_do_not_replace_web_routes_and_exchange_payload_is_limited(): void
    {
        $listing = SkillListing::factory()->create();
        $exchange = Exchange::factory()->for($listing, 'listing')->create([
            'message' => 'Private exchange request text',
        ]);
        $exchange->messages()->create([
            'sender_id' => $exchange->requester_id,
            'message' => 'Private participant message',
        ]);

        $this->assertSame('/exchanges/'.$exchange->id, parse_url(route('exchanges.show', $exchange), PHP_URL_PATH));
        $this->actingAs($exchange->requester)->get(route('exchanges.show', $exchange))->assertOk();

        $this->actingAs($this->admin)->getJson('/api/exchanges/'.$exchange->id)
            ->assertOk()
            ->assertJsonPath('data.status', $exchange->status)
            ->assertJsonPath('data.messages_count', 1)
            ->assertJsonMissingPath('data.message')
            ->assertDontSee('Private exchange request text')
            ->assertDontSee('Private participant message');

        $this->patchJson('/api/exchanges/'.$exchange->id, ['status' => Exchange::ACTIVE])
            ->assertOk()
            ->assertJsonPath('data.status', Exchange::ACTIVE);
        $this->assertNotNull($exchange->fresh()->started_at);
    }

    public function test_admin_cannot_activate_an_exchange_with_an_unverified_payment(): void
    {
        $listing = SkillListing::factory()->create();
        $exchange = Exchange::factory()->for($listing, 'listing')->create();
        Payment::create([
            'payer_id' => $exchange->requester_id,
            'receiver_id' => $exchange->recipient_id,
            'exchange_id' => $exchange->id,
            'amount' => '10.00',
            'currency' => 'USD',
        ]);

        $this->actingAs($this->admin)
            ->put('/admin/exchanges/'.$exchange->id, ['status' => Exchange::ACTIVE])
            ->assertSessionHasErrors('status');
        $this->assertSame(Exchange::PENDING, $exchange->fresh()->status);

        $this->patchJson('/api/exchanges/'.$exchange->id, ['status' => Exchange::ACTIVE])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame(Exchange::PENDING, $exchange->fresh()->status);
    }

    public function test_category_listing_settings_and_dashboard_apis_work(): void
    {
        $categoryResponse = $this->actingAs($this->admin)->postJson('/api/categories', [
            'name' => 'API Category',
            'description' => 'Created through the admin API',
        ])->assertCreated();
        $categoryId = $categoryResponse->json('data.id');

        $this->patchJson('/api/categories/'.$categoryId, ['name' => 'Updated API Category'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated API Category');
        $this->getJson('/api/categories?q=Updated')->assertOk()->assertJsonPath('meta.total', 1);
        $this->deleteJson('/api/categories/'.$categoryId)->assertNoContent();

        $listing = SkillListing::factory()->create();
        $this->patchJson('/api/listings/'.$listing->id, ['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
        $this->getJson('/api/listings?q='.urlencode($listing->title))
            ->assertOk()
            ->assertJsonPath('data.0.id', $listing->id);
        $this->deleteJson('/api/listings/'.$listing->id)->assertNoContent();

        $settings = $this->getJson('/api/settings')->assertOk()->json('data');
        $this->putJson('/api/settings', [
            'site_name' => 'SkillBridge API',
            'tagline' => $settings['tagline'],
            'contact_email' => $settings['contact_email'],
            'allow_registration' => false,
            'max_active_listings' => 7,
            'announcement' => 'API update',
        ])->assertOk()->assertJsonPath('data.site_name', 'SkillBridge API');
        $this->assertSame('SkillBridge API', app(PlatformSettings::class)->get('site_name'));
        $this->assertSame('SkillBridge API', Setting::query()->where('key', 'site_name')->firstOrFail()->value);
        $this->assertFalse(Setting::query()->where('key', 'allow_registration')->firstOrFail()->value);
        $this->assertSame(7, Setting::query()->where('key', 'max_active_listings')->firstOrFail()->value);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.categories', Category::count())
            ->assertJsonPath('data.stats.listings', SkillListing::count());
    }

    public function test_report_and_credit_request_apis_run_review_workflows(): void
    {
        $teacher = User::factory()->create();
        $learner = User::factory()->create();
        $listing = SkillListing::factory()->for($teacher)->create();
        $exchange = Exchange::factory()->completed()->create([
            'listing_id' => $listing->id,
            'requester_id' => $learner->id,
            'recipient_id' => $teacher->id,
        ]);
        $session = ExchangeSession::create([
            'exchange_id' => $exchange->id,
            'skill_id' => $listing->skill_id,
            'teacher_id' => $teacher->id,
            'learner_id' => $learner->id,
            'scheduled_at' => now()->subDay(),
            'duration_minutes' => 60,
            'status' => ExchangeSession::COMPLETED,
        ]);
        $creditRequest = app(CreditService::class)->requestTeachingCredit($teacher, $session);

        $this->actingAs($this->admin)->getJson('/api/credit-requests?status=pending')
            ->assertOk()
            ->assertJsonPath('data.0.id', $creditRequest->id)
            ->assertJsonPath('data.0.session.skill', $listing->skill->name);
        $this->patchJson('/api/credit-requests/'.$creditRequest->id, [
            'decision' => CreditRequest::APPROVED,
            'review_note' => 'Verified',
        ])->assertOk()->assertJsonPath('data.status', CreditRequest::APPROVED);
        $this->assertDatabaseHas('credit_system', [
            'id' => $creditRequest->id,
            'reviewed_by' => $this->admin->id,
            'review_note' => 'Verified',
        ]);

        $reportListing = SkillListing::factory()->create();
        $report = Report::create([
            'reporter_id' => $learner->id,
            'reportable_type' => 'listing',
            'reportable_id' => $reportListing->id,
            'reason' => 'spam',
            'description' => 'Repeated content',
        ]);
        $this->actingAs($this->admin)->get('/admin/reports')
            ->assertOk()
            ->assertSee('data-current-page="1"', false)
            ->assertSee('data-report-id="'.$report->id.'"', false)
            ->assertSee('Suspend the content owner');
        $this->getJson('/api/reports?status=pending')
            ->assertOk()
            ->assertJsonPath('data.0.target.type', 'listing');
        $this->patchJson('/api/reports/'.$report->id, [
            'status' => 'resolved',
            'suspend' => true,
        ])->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->assertFalse($reportListing->user->fresh()->is_active);
    }
}
