<?php

namespace Tests\Feature;

use App\Models\AiRoadmap;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Notifications\ExchangeRequested;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_schema_tables_exist_with_schema_columns(): void
    {
        $expected = [
            'users' => ['id', 'name', 'email', 'password', 'role', 'profile_photo', 'bio', 'is_active', 'last_active_at', 'email_verified_at', 'google_id', 'created_at', 'updated_at'],
            'password_reset_tokens' => ['email', 'token', 'created_at'],
            'categories' => ['id', 'name', 'description', 'created_at', 'updated_at'],
            'skills' => ['id', 'category_id', 'name', 'description', 'created_at', 'updated_at'],
            'user_skill_listings' => ['id', 'user_id', 'skill_id', 'proficiency_level', 'title', 'description', 'listing_type', 'status', 'day_of_week', 'start_time', 'end_time', 'timezone', 'created_at', 'updated_at'],
            'exchanges' => ['id', 'listing_id', 'requester_id', 'recipient_id', 'offered_skill_id', 'message', 'status', 'started_at', 'completed_at', 'created_at', 'updated_at'],
            'exchange_sessions' => ['id', 'exchange_id', 'skill_id', 'teacher_id', 'learner_id', 'requested_by_id', 'scheduled_at', 'duration_minutes', 'status', 'meeting_link', 'notes', 'created_at', 'updated_at'],
            'credit_system' => ['id', 'user_id', 'exchange_session_id', 'entry_kind', 'amount', 'type', 'description', 'status', 'reviewed_by', 'review_note', 'reviewed_at', 'created_at', 'updated_at'],
            'messages' => ['id', 'exchange_id', 'sender_id', 'message', 'read_at', 'created_at', 'updated_at'],
            'reviews' => ['id', 'exchange_id', 'reviewer_id', 'reviewee_id', 'rating', 'comment', 'created_at', 'updated_at'],
            'reports' => ['id', 'reporter_id', 'reportable_type', 'reportable_id', 'reason', 'description', 'status', 'created_at', 'updated_at'],
            'ai_roadmaps' => ['id', 'user_id', 'skill_id', 'title', 'description', 'steps', 'current_level', 'target_level', 'hours_per_week', 'duration_weeks', 'goal', 'created_at', 'updated_at'],
            'notifications' => ['id', 'user_id', 'type', 'data', 'read_at', 'created_at', 'updated_at'],
            'payments' => ['id', 'payer_id', 'receiver_id', 'exchange_id', 'exchange_session_id', 'amount', 'currency', 'payment_method', 'payment_provider', 'transaction_id', 'stripe_checkout_session_id', 'stripe_payment_intent_id', 'stripe_refund_id', 'status', 'admin_review_status', 'refund_status', 'admin_id', 'paid_at', 'approved_at', 'rejected_at', 'refunded_at', 'rejection_reason', 'description', 'metadata', 'created_at', 'updated_at'],
            'stripe_webhook_events' => ['id', 'event_id', 'event_type', 'processed_at', 'created_at', 'updated_at'],
            'settings' => ['id', 'key', 'value', 'created_at', 'updated_at'],
        ];

        foreach ($expected as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table $table");
            $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table), "Columns differ for $table");
        }

        foreach (['user_skills', 'user_availabilities', 'skill_listings', 'credit_requests', 'credit_transactions', 'platform_settings'] as $legacyTable) {
            $this->assertFalse(Schema::hasTable($legacyTable), "Unexpected legacy table $legacyTable");
        }

        $this->assertSame('SkillBridge', Setting::query()->where('key', 'site_name')->value('value'));
        $this->assertSame(10, Setting::query()->where('key', 'max_active_listings')->value('value'));
    }

    public function test_legacy_platform_settings_are_moved_without_overwriting_current_values(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 60);
            $table->string('tagline', 150);
            $table->string('contact_email');
            $table->boolean('allow_registration')->default(true);
            $table->unsignedSmallInteger('max_active_listings')->default(10);
            $table->string('announcement', 300)->default('');
            $table->timestamps();
        });

        DB::table('platform_settings')->insert([
            'site_name' => 'Legacy name',
            'tagline' => 'Legacy tagline',
            'contact_email' => 'legacy@example.test',
            'allow_registration' => false,
            'max_active_listings' => 7,
            'announcement' => 'Legacy announcement',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Setting::query()->updateOrCreate(['key' => 'site_name'], ['value' => 'Current name']);
        Setting::query()->whereIn('key', ['tagline', 'allow_registration', 'max_active_listings'])->delete();

        $migration = require database_path('migrations/2026_12_21_000001_remove_legacy_platform_settings_table.php');
        $migration->up();
        app(SettingsSeeder::class)->run();

        $this->assertFalse(Schema::hasTable('platform_settings'));
        $this->assertSame('Current name', Setting::query()->where('key', 'site_name')->value('value'));
        $this->assertSame('Legacy tagline', Setting::query()->where('key', 'tagline')->value('value'));
        $this->assertFalse(Setting::query()->where('key', 'allow_registration')->firstOrFail()->value);
        $this->assertSame(7, Setting::query()->where('key', 'max_active_listings')->firstOrFail()->value);

        $migration->down();

        $this->assertDatabaseHas('platform_settings', [
            'site_name' => 'Current name',
            'tagline' => 'Legacy tagline',
        ]);
    }

    public function test_relationships_resolve(): void
    {
        $exchange = Exchange::factory()->completed()->create();
        $listing = $exchange->listing;
        $owner = $listing->user;
        $requester = $exchange->requester;
        $review = Review::create(['exchange_id' => $exchange->id, 'reviewer_id' => $requester->id, 'reviewee_id' => $owner->id, 'rating' => 4]);
        $roadmap = AiRoadmap::create(['user_id' => $owner->id, 'skill_id' => $listing->skill_id, 'title' => 'T', 'steps' => [['order' => 1, 'title' => 'a']]]);

        $this->assertTrue($exchange->recipient->is($owner));
        $this->assertTrue($owner->listings->first()->is($listing));
        $this->assertTrue($owner->receivedExchanges->first()->is($exchange));
        $this->assertTrue($requester->sentExchanges->first()->is($exchange));
        $this->assertTrue($listing->exchanges->first()->is($exchange));
        $this->assertTrue($listing->skill->category->skills->first()->is($listing->skill));
        $this->assertTrue($listing->skill->listings->first()->is($listing));
        $this->assertTrue($review->reviewer->is($requester) && $review->reviewee->is($owner));
        $this->assertTrue($exchange->reviews->first()->is($review));
        $this->assertTrue($roadmap->skill->is($listing->skill));
        $this->assertSame([['order' => 1, 'title' => 'a']], $owner->roadmaps->first()->steps);

        $profileListing = UserSkillListing::factory()->for($owner)->create([
            'skill_id' => $listing->skill_id,
            'proficiency_level' => 'expert',
        ]);
        $this->assertTrue($owner->userSkillListings->contains($profileListing));
        $this->assertSame('expert', $owner->skills()->wherePivot('id', $profileListing->id)->first()->pivot->proficiency_level);
        $this->assertTrue($listing->skill->users->first()->is($owner));
    }

    public function test_payment_relationships_resolve(): void
    {
        $exchange = Exchange::factory()->create();
        $session = $exchange->sessions()->create([
            'skill_id' => $exchange->listing->skill_id,
            'scheduled_at' => now()->addDay(),
        ]);
        $payment = Payment::create([
            'payer_id' => $exchange->requester_id,
            'receiver_id' => $exchange->recipient_id,
            'exchange_session_id' => $session->id,
            'amount' => '12.50',
            'metadata' => ['source' => 'test'],
        ]);

        $this->assertTrue($payment->payer->is($exchange->requester));
        $this->assertTrue($payment->receiver->is($exchange->recipient));
        $this->assertTrue($payment->exchangeSession->is($session));
        $this->assertTrue($exchange->requester->paymentsAsPayer->first()->is($payment));
        $this->assertTrue($exchange->recipient->paymentsAsReceiver->first()->is($payment));
        $this->assertSame('12.500', $payment->fresh()->amount);
        $this->assertSame(['source' => 'test'], $payment->fresh()->metadata);
    }

    public function test_payment_model_rejects_unknown_statuses(): void
    {
        $this->expectException(ValidationException::class);

        new Payment(['status' => 'cancelled']);
    }

    public function test_unique_review_per_exchange_reviewer_reviewee(): void
    {
        $exchange = Exchange::factory()->completed()->create();
        $data = ['exchange_id' => $exchange->id, 'reviewer_id' => $exchange->requester_id, 'reviewee_id' => $exchange->recipient_id, 'rating' => 5];
        Review::create($data);

        $this->expectException(UniqueConstraintViolationException::class);
        Review::create($data);
    }

    public function test_cascade_and_restrict_rules(): void
    {
        $exchange = Exchange::factory()->active()->create();
        $exchange->messages()->create(['sender_id' => $exchange->requester_id, 'message' => 'hi']);
        $requester = $exchange->requester;
        $requester->notifications()->create(['type' => 'Test', 'data' => ['title' => 'x']]);

        // Deleting a user cascades to their exchanges, messages and notifications.
        $requester->delete();
        $this->assertModelMissing($exchange);
        $this->assertSame(0, Notification::count());
        $this->assertDatabaseCount('messages', 0);

        // A category that still has skills cannot be deleted at the database level.
        $category = Category::factory()->has(Skill::factory())->create();
        $this->expectException(QueryException::class);
        $category->delete();
    }

    public function test_notification_channel_writes_to_custom_table(): void
    {
        $exchange = Exchange::factory()->create();
        $exchange->recipient->notify(new ExchangeRequested($exchange));

        $n = Notification::firstOrFail();
        $this->assertSame($exchange->recipient_id, $n->user_id);
        $this->assertSame('ExchangeRequested', $n->type);
        $this->assertArrayHasKey('url', $n->data);
        $this->assertNull($n->read_at);
    }

    public function test_listing_factory_users_are_students(): void
    {
        $this->assertSame('student', SkillListing::factory()->create()->user->role);
        $this->assertFalse(User::factory()->create()->isAdmin());
    }
}
