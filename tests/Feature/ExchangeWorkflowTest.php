<?php

namespace Tests\Feature;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $requester;

    private SkillListing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->requester = User::factory()->create();
        $this->listing = SkillListing::factory()->for($this->owner)->create();
    }

    private function requestExchange(): Exchange
    {
        $offered = $this->addOfferedSkill();
        $this->actingAs($this->requester)->post(route('exchanges.store', $this->listing), [
            'offered_skill_id' => $offered->id,
            'message' => 'Hi! I would love to learn this skill from you.',
        ])->assertSessionHasNoErrors();

        return Exchange::latest('id')->firstOrFail();
    }

    private function addOfferedSkill(?Skill $skill = null): Skill
    {
        $skill ??= Skill::factory()->create();
        $this->requester->listings()->create([
            'skill_id' => $skill->id,
            'proficiency_level' => 'intermediate',
            'title' => 'I can teach '.$skill->name,
            'listing_type' => UserSkillListing::TYPE_OFFER,
            'status' => UserSkillListing::STATUS_ACTIVE,
            'day_of_week' => 1,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ]);

        return $skill;
    }

    public function test_exchange_form_searches_only_skills_and_categories_the_student_offers(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $ownedSkill = Skill::factory()->create(['category_id' => $category->id, 'name' => 'StudentOwnedSkill']);
        $this->addOfferedSkill($ownedSkill);
        Skill::factory()->create(['name' => 'ForeignSecretSkill']);

        $this->actingAs($this->requester)
            ->get(route('listings.show', $this->listing))
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('Programming')
            ->assertSee('StudentOwnedSkill (intermediate)')
            ->assertDontSee('ForeignSecretSkill');
    }

    public function test_exchange_request_rejects_a_skill_not_offered_by_the_requester(): void
    {
        $unownedSkill = Skill::factory()->create();

        $this->actingAs($this->requester)
            ->post(route('exchanges.store', $this->listing), [
                'offered_skill_id' => $unownedSkill->id,
                'message' => 'I would love to learn this skill.',
            ])
            ->assertSessionHasErrors('offered_skill_id');

        $this->assertSame(0, Exchange::count());
    }

    public function test_full_exchange_workflow(): void
    {
        app(CreditService::class)->grantSignupBonus($this->requester);

        // 1–3. Request → pending exchange + notification for the owner.
        $exchange = $this->requestExchange();
        $this->assertSame(Exchange::PENDING, $exchange->status);
        $this->assertSame($this->owner->id, $exchange->recipient_id);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->owner->id, 'type' => 'ExchangeRequested']);

        // Requester cannot accept their own request.
        $this->actingAs($this->requester)->patch(route('exchanges.accept', $exchange))->assertForbidden();

        // The recipient cannot accept a request until its payment is confirmed and approved.
        $this->actingAs($this->owner)
            ->patch(route('exchanges.accept', $exchange))
            ->assertSessionHasErrors('payment');
        $this->assertSame(Exchange::PENDING, $exchange->fresh()->status);
        $this->actingAs($this->owner)
            ->get(route('exchanges.show', $exchange))
            ->assertOk()
            ->assertSee('Waiting for payment confirmation and administrator approval.')
            ->assertDontSee('Accept request');

        $payment = Payment::query()->where('exchange_id', $exchange->id)->firstOrFail();
        $payment->update(['status' => Payment::PAID, 'paid_at' => now()]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->patch(route('admin.payments.approve', $payment))
            ->assertRedirect();
        $this->assertSame(Payment::ADMIN_APPROVED, $payment->fresh()->admin_review_status);

        // 4–5. Owner accepts → active + notification for requester.
        $this->actingAs($this->owner)->patch(route('exchanges.accept', $exchange))->assertRedirect();
        $exchange->refresh();
        $this->assertSame(Exchange::ACTIVE, $exchange->status);
        $this->assertNotNull($exchange->started_at);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->requester->id, 'type' => 'ExchangeResponded']);

        // 6. Schedule a session.
        $this->actingAs($this->requester)->post(route('sessions.store', $exchange), [
            'skill_id' => $this->listing->skill_id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'duration_minutes' => 60,
            'meeting_link' => 'https://meet.example.com/abc',
            'notes' => 'First session',
        ])->assertSessionHasNoErrors();
        $session = $exchange->sessions()->firstOrFail();
        $this->assertSame(ExchangeSession::PENDING, $session->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->owner->id, 'type' => 'SessionScheduled']);
        $this->actingAs($this->requester)->get(route('exchanges.show', $exchange))
            ->assertOk()->assertSee('You are learning');

        // The learner can update the proposal before the provider decides.
        $this->actingAs($this->requester)->put(route('sessions.update', $session), [
            'skill_id' => $this->listing->skill_id,
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
            'duration_minutes' => 90,
        ])->assertSessionHasNoErrors();
        $this->assertSame(90, $session->fresh()->duration_minutes);
        $this->actingAs($this->owner)->patch(route('sessions.accept', $session))->assertRedirect();
        $this->assertSame(ExchangeSession::ACCEPTED, $session->fresh()->status);

        // Either participant can cancel an accepted session before its start.
        $this->actingAs($this->owner)->patch(route('sessions.cancel', $session))->assertRedirect();
        $this->assertSame(ExchangeSession::CANCELLED, $session->fresh()->status);

        // 7. Messaging between participants.
        $this->actingAs($this->requester)->post(route('messages.store', $exchange), ['message' => 'See you soon!'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['exchange_id' => $exchange->id, 'sender_id' => $this->requester->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->owner->id, 'type' => 'NewMessage']);
        $this->actingAs($this->owner)->get(route('messages.index', ['exchange' => $exchange->id]))->assertOk()->assertSee('See you soon!');
        $this->assertNotNull($exchange->messages()->first()->read_at);

        // Reviews are not allowed before completion.
        $this->actingAs($this->owner)->post(route('reviews.store', $exchange), ['rating' => 5])->assertForbidden();

        // 8. Complete → reviews.
        $this->actingAs($this->owner)->patch(route('exchanges.complete', $exchange))->assertRedirect();
        $this->assertSame(Exchange::COMPLETED, $exchange->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->requester->id, 'type' => 'ExchangeStatusChanged']);

        $this->actingAs($this->requester)->get(route('exchanges.show', $exchange))
            ->assertOk()
            ->assertSee('class="skillbridge-rating"', false)
            ->assertSee('name="rating" value="5"', false);
        $this->actingAs($this->requester)->post(route('reviews.store', $exchange), ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($this->requester)->post(route('reviews.store', $exchange), ['rating' => 0])->assertSessionHasErrors('rating');
        $this->actingAs($this->requester)->post(route('reviews.store', $exchange), ['rating' => 5, 'comment' => 'Great teacher'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', ['exchange_id' => $exchange->id, 'reviewer_id' => $this->requester->id, 'reviewee_id' => $this->owner->id, 'rating' => 5]);

        // Duplicate review is rejected.
        $this->actingAs($this->requester)->post(route('reviews.store', $exchange), ['rating' => 4])->assertSessionHasErrors('rating');
        $this->assertSame(1, $exchange->reviews()->count());
    }

    public function test_reviews_page_links_to_first_completed_exchange_waiting_for_a_review(): void
    {
        $exchange = Exchange::factory()->completed()->create([
            'listing_id' => $this->listing->id,
            'requester_id' => $this->requester->id,
        ]);

        $this->actingAs($this->requester)
            ->get(route('reviews.index'))
            ->assertOk()
            ->assertSee('Write your first review')
            ->assertSee(route('exchanges.show', $exchange).'#reviews', false);
    }

    public function test_reviews_page_explains_when_no_exchange_is_ready_for_review(): void
    {
        $this->actingAs($this->requester)
            ->get(route('reviews.index'))
            ->assertOk()
            ->assertSee('You can write a review after you complete an exchange.')
            ->assertSee(route('exchanges.active'), false);
    }

    public function test_new_exchange_payment_uses_the_configured_jod_amount_and_currency(): void
    {
        config([
            'services.stripe.currency' => 'jod',
            'services.stripe.exchange_fee' => '10.000',
        ]);

        $exchange = $this->requestExchange();
        $payment = Payment::query()->where('exchange_id', $exchange->id)->firstOrFail();

        $this->assertSame('10.000', (string) $payment->amount);
        $this->assertSame('JOD', $payment->currency);
    }

    public function test_user_cannot_request_own_listing(): void
    {
        $this->actingAs($this->owner)->post(route('exchanges.store', $this->listing), ['message' => 'Requesting myself, which is wrong.'])
            ->assertForbidden();
        $this->assertSame(0, Exchange::count());
    }

    public function test_cannot_request_inactive_listing_or_duplicate_open_request(): void
    {
        $this->requestExchange();
        $this->actingAs($this->requester)->post(route('exchanges.store', $this->listing), [
            'offered_skill_id' => $this->addOfferedSkill()->id,
            'message' => 'Second request for the same listing.',
        ])
            ->assertSessionHasErrors('listing');
        $this->assertSame(1, Exchange::count());

        $inactive = SkillListing::factory()->for($this->owner)->inactive()->create();
        $this->actingAs($this->requester)->post(route('exchanges.store', $inactive), ['message' => 'Requesting an inactive listing.'])
            ->assertForbidden();
    }

    public function test_owner_can_reject_and_requester_can_withdraw(): void
    {
        $exchange = $this->requestExchange();
        $this->actingAs($this->owner)->patch(route('exchanges.reject', $exchange))->assertRedirect(route('exchanges.requests'));
        $this->assertSame(Exchange::REJECTED, $exchange->fresh()->status);

        // Rejected exchange cannot be accepted any more.
        $this->actingAs($this->owner)->patch(route('exchanges.accept', $exchange))->assertForbidden();

        $second = Exchange::factory()->create(['listing_id' => $this->listing->id, 'requester_id' => $this->requester->id]);
        $this->actingAs($this->requester)->patch(route('exchanges.cancel', $second))->assertRedirect();
        $this->assertSame(Exchange::CANCELLED, $second->fresh()->status);
    }

    public function test_outsiders_cannot_access_an_exchange_or_its_messages(): void
    {
        $exchange = Exchange::factory()->active()->create(['listing_id' => $this->listing->id, 'requester_id' => $this->requester->id]);
        $exchange->messages()->create(['sender_id' => $this->requester->id, 'message' => 'Private text']);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('exchanges.show', $exchange))->assertForbidden();
        $this->actingAs($outsider)->get(route('messages.index', ['exchange' => $exchange->id]))->assertForbidden();
        $this->actingAs($outsider)->post(route('messages.store', $exchange), ['message' => 'hi'])->assertForbidden();
        $this->actingAs($outsider)->post(route('sessions.store', $exchange), [
            'skill_id' => $this->listing->skill_id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
            'duration_minutes' => 30,
        ])->assertForbidden();
        $this->actingAs($outsider)->patch(route('exchanges.complete', $exchange))->assertForbidden();
        $this->actingAs($outsider)->patch(route('exchanges.cancel', $exchange))->assertForbidden();

        // Admins see a moderation view without message contents.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('exchanges.show', $exchange))->assertRedirect(route('admin.exchanges.show', $exchange));
        $this->actingAs($admin)->get(route('admin.exchanges.show', $exchange))->assertOk()->assertDontSee('Private text');
    }

    public function test_message_threads_load_only_one_page_of_messages_at_a_time(): void
    {
        $exchange = Exchange::factory()->active()->create([
            'listing_id' => $this->listing->id,
            'requester_id' => $this->requester->id,
        ]);

        for ($number = 1; $number <= 55; $number++) {
            $exchange->messages()->create([
                'sender_id' => $number % 2 ? $this->requester->id : $this->owner->id,
                'message' => 'Thread message '.$number,
            ]);
        }

        $firstPage = $this->actingAs($this->owner)
            ->get(route('messages.index', ['exchange' => $exchange->id]))
            ->assertOk()
            ->assertSee('class="messages-page"', false)
            ->assertSee('class="inbox has-thread"', false)
            ->assertSee('class="thread-body"', false)
            ->assertSee('class="thread-form"', false)
            ->assertSee('Thread message 6')
            ->assertSee('Thread message 55');
        $this->assertSame(50, substr_count($firstPage->getContent(), '<div class="txt">Thread message '));

        $secondPage = $this->get(route('messages.index', ['exchange' => $exchange->id, 'message_page' => 2]))
            ->assertOk()
            ->assertSee('Thread message 1')
            ->assertSee('Thread message 5');
        $this->assertSame(5, substr_count($secondPage->getContent(), '<div class="txt">Thread message '));
    }

    public function test_invalid_message_exchange_redirects_to_inbox_with_a_friendly_error(): void
    {
        $this->actingAs($this->owner)
            ->get(route('messages.index', ['exchange' => 999999]))
            ->assertRedirect(route('messages.index'))
            ->assertSessionHas('error', 'That conversation could not be found.');
    }

    public function test_message_store_supports_json_and_rejects_blank_messages(): void
    {
        $exchange = Exchange::factory()->active()->create([
            'listing_id' => $this->listing->id,
            'requester_id' => $this->requester->id,
        ]);

        $this->actingAs($this->requester)
            ->postJson(route('messages.store', $exchange), ['message' => 'JSON message'])
            ->assertCreated()
            ->assertJsonPath('message.text', 'JSON message')
            ->assertJsonPath('message.sender_id', $this->requester->id);

        $this->assertDatabaseHas('messages', [
            'exchange_id' => $exchange->id,
            'sender_id' => $this->requester->id,
            'message' => 'JSON message',
        ]);

        $this->actingAs($this->requester)
            ->postJson(route('messages.store', $exchange), ['message' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_messages_page_does_not_use_mutation_observer_or_latest_hash_in_frontend(): void
    {
        $exchange = Exchange::factory()->active()->create([
            'listing_id' => $this->listing->id,
            'requester_id' => $this->requester->id,
        ]);

        $this->actingAs($this->owner)
            ->get(route('messages.index', ['exchange' => $exchange->id]))
            ->assertOk()
            ->assertSee('class="thread-body"', false)
            ->assertSee('data-message-form', false)
            ->assertSee('id="message"', false);

        $js = file_get_contents(public_path('js/skillbridge.js'));
        $this->assertStringNotContainsString("messageObserver.observe", $js);
        $this->assertStringNotContainsString("window.location.hash === '#latest'", $js);
        $this->assertStringContainsString("15000", $js);

        $css = file_get_contents(public_path('css/skillbridge.css'));
        $this->assertStringNotContainsString("html:has(body.messages-page)", $css);
    }

    public function test_sessions_require_an_active_exchange_and_valid_data(): void
    {
        $pending = $this->requestExchange();
        $this->actingAs($this->owner)->post(route('sessions.store', $pending), [
            'skill_id' => $this->listing->skill_id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
            'duration_minutes' => 30,
        ])->assertForbidden();

        $pending->update(['status' => Exchange::ACTIVE]);
        $this->actingAs($this->owner)->post(route('sessions.store', $pending), [
            'skill_id' => $this->listing->skill_id,
            'scheduled_at' => now()->subDay()->format('Y-m-d H:i'),
            'duration_minutes' => 5,
            'meeting_link' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['scheduled_at', 'duration_minutes', 'meeting_link']);
    }

    public function test_notifications_can_be_opened_only_by_their_owner(): void
    {
        $this->requestExchange();
        $notification = Notification::where('user_id', $this->owner->id)->firstOrFail();

        $this->actingAs($this->requester)->get(route('notifications.open', $notification))->assertForbidden();
        $this->actingAs($this->owner)->get(route('notifications.open', $notification))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->owner)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $this->owner->unreadNotifications()->count());
    }
}
