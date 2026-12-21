<?php

namespace Tests\Feature;

use App\Exceptions\StripeConfigurationException;
use App\Models\Exchange;
use App\Models\Payment;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\StripePaymentService;
use App\Support\CurrencyAmount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Stripe\ApiRequestor;
use Stripe\Exception\InvalidRequestException;
use Stripe\HttpClient\ClientInterface;
use Stripe\Refund;
use Tests\TestCase;

class StripePaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_amount_uses_jod_fils_precision(): void
    {
        $this->assertSame(10000, StripePaymentService::amountInMinorUnits('10.000', 'JOD'));
        $this->assertSame(1000, StripePaymentService::amountInMinorUnits('10.00', 'USD'));
        $this->assertSame('10.125', CurrencyAmount::format('10.125', 'JOD'));
    }

    public function test_amount_conversion_rejects_values_beyond_currency_precision(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StripePaymentService::amountInMinorUnits('10.005', 'USD');
    }

    public function test_checkout_sends_exact_usd_amount_and_return_urls_to_stripe_client(): void
    {
        config(['services.stripe.secret' => 'sk_test_local_only']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['amount' => '10.00', 'currency' => 'USD']);

        $httpClient = new class implements ClientInterface
        {
            public array $requests = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
            {
                $this->requests[] = ['method' => $method, 'url' => $absUrl, 'params' => $params];

                return [
                    json_encode([
                        'id' => 'cs_test_checkout',
                        'object' => 'checkout.session',
                        'url' => 'https://checkout.stripe.com/c/pay/cs_test_checkout',
                    ], JSON_THROW_ON_ERROR),
                    200,
                    ['Request-Id' => 'req_test_checkout'],
                ];
            }
        };

        ApiRequestor::setHttpClient($httpClient);
        try {
            $session = app(StripePaymentService::class)->createCheckoutSession($payment);
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $params = $httpClient->requests[0]['params'];
        $this->assertSame('post', $httpClient->requests[0]['method']);
        $this->assertSame('usd', $params['line_items'][0]['price_data']['currency']);
        $this->assertSame(1000, $params['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame(
            (string) $payment->id,
            $params['payment_intent_data']['metadata']['payment_id'],
        );
        $this->assertStringEndsWith('/payments/success?session_id={CHECKOUT_SESSION_ID}', $params['success_url']);
        $this->assertStringEndsWith('/payments/cancel?session_id={CHECKOUT_SESSION_ID}', $params['cancel_url']);
        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_checkout', $session->url);
        $this->assertSame(Payment::PROCESSING, $payment->fresh()->status);
        $this->assertSame('cs_test_checkout', $payment->fresh()->stripe_checkout_session_id);
    }

    public function test_checkout_shows_configuration_message_when_stripe_secret_is_missing(): void
    {
        config(['services.stripe.secret' => '']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'Payments are not configured yet. Add a valid Stripe test secret key to the server environment.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_checkout_handles_stripe_rejecting_the_configured_key(): void
    {
        config(['services.stripe.secret' => 'sk_test_invalid']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $stripe = \Mockery::mock(StripePaymentService::class);
        $stripe->shouldReceive('createCheckoutSession')
            ->once()
            ->andThrow(new StripeConfigurationException('Stripe rejected the configured API key.'));
        $this->app->instance(StripePaymentService::class, $stripe);

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'Stripe configuration was rejected. Verify that the key belongs to this account and matches the current environment.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_checkout_refuses_live_keys_in_the_testing_environment(): void
    {
        config(['services.stripe.secret' => 'sk_live_local_only']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'Stripe configuration was rejected. Verify that the key belongs to this account and matches the current environment.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_checkout_rejects_fractional_cents_without_creating_a_stripe_session(): void
    {
        config(['services.stripe.secret' => 'sk_test_local_only']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['amount' => '10.005', 'currency' => 'USD']);

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'The payment amount or currency is invalid. Check STRIPE_CURRENCY and STRIPE_EXCHANGE_FEE_AMOUNT.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_checkout_reports_an_unsupported_currency_without_returning_a_server_error(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['currency' => 'JOD']);

        $stripe = \Mockery::mock(StripePaymentService::class);
        $stripe->shouldReceive('createCheckoutSession')
            ->once()
            ->andThrow(InvalidRequestException::factory(
                'Invalid currency: jod.',
                400,
                null,
                null,
                null,
                'currency_not_supported',
                'line_items[0][price_data][currency]',
            ));
        $this->app->instance(StripePaymentService::class, $stripe);

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'This Stripe account does not accept JOD in its current mode. Configure a currency supported by this account; no payment was made.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    private function createPaidExchange(): array
    {
        $owner = User::factory()->create();
        $payer = User::factory()->create();
        $listing = SkillListing::factory()->for($owner)->create();
        $exchange = Exchange::factory()->create([
            'listing_id' => $listing->id,
            'requester_id' => $payer->id,
            'recipient_id' => $owner->id,
        ]);
        $payment = Payment::create([
            'payer_id' => $payer->id,
            'receiver_id' => $owner->id,
            'exchange_id' => $exchange->id,
            'amount' => 10,
            'currency' => 'USD',
            'payment_provider' => 'stripe',
            'status' => Payment::PENDING,
            'admin_review_status' => Payment::ADMIN_PENDING,
            'refund_status' => Payment::REFUND_NOT_REQUESTED,
            'stripe_checkout_session_id' => 'cs_test_'.$exchange->id,
        ]);

        return [$owner, $payer, $exchange, $payment];
    }

    private function postSignedWebhook(string $eventId, string $eventType, array $object)
    {
        $payload = json_encode([
            'id' => $eventId,
            'type' => $eventType,
            'data' => ['object' => $object],
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
        ], $payload);
    }

    public function test_rejects_invalid_webhook_signature(): void
    {
        $this->postJson('/api/stripe/webhook', [])
            ->assertStatus(400);
    }

    public function test_webhook_requires_a_configured_signing_secret(): void
    {
        config(['services.stripe.webhook_secret' => '']);

        $this->postJson('/api/stripe/webhook', [])
            ->assertStatus(503)
            ->assertJson(['error' => 'Webhook is not configured']);
    }

    public function test_completed_webhook_marks_paid_and_admin_review_once(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payload = json_encode([
            'id' => 'evt_completed_'.$exchange->id,
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => $payment->stripe_checkout_session_id,
                'payment_intent' => 'pi_test_'.$exchange->id,
                'payment_status' => 'paid',
                'amount_total' => 1000,
                'currency' => 'usd',
                'metadata' => [
                    'payment_id' => (string) $payment->id,
                    'exchange_id' => (string) $exchange->id,
                    'user_id' => (string) $payer->id,
                ],
            ]],
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');
        $header = 't='.$timestamp.',v1='.$signature;

        $this->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $header], $payload)
            ->assertOk();
        $this->withHeader('Stripe-Signature', $header)
            ->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $header], $payload)
            ->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame('pending_admin_review', $exchange->fresh()->status);
        $this->assertDatabaseCount('stripe_webhook_events', 1);
    }

    public function test_unpaid_checkout_completion_waits_for_async_success_event(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['status' => Payment::PROCESSING]);

        $this->postSignedWebhook('evt_unpaid_'.$exchange->id, 'checkout.session.completed', [
            'id' => $payment->stripe_checkout_session_id,
            'payment_intent' => 'pi_async_'.$exchange->id,
            'payment_status' => 'unpaid',
            'amount_total' => 1000,
            'currency' => 'usd',
            'metadata' => ['payment_id' => (string) $payment->id],
        ])->assertOk();
        $this->assertSame(Payment::PROCESSING, $payment->fresh()->status);

        $this->postSignedWebhook('evt_async_paid_'.$exchange->id, 'checkout.session.async_payment_succeeded', [
            'id' => $payment->stripe_checkout_session_id,
            'payment_intent' => 'pi_async_'.$exchange->id,
            'payment_status' => 'paid',
            'amount_total' => 1000,
            'currency' => 'usd',
            'metadata' => ['payment_id' => (string) $payment->id],
        ])->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }

    public function test_completed_webhook_does_not_mark_a_mismatched_amount_paid(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['status' => Payment::PROCESSING]);

        $this->postSignedWebhook('evt_mismatch_'.$exchange->id, 'checkout.session.completed', [
            'id' => $payment->stripe_checkout_session_id,
            'payment_intent' => 'pi_mismatch_'.$exchange->id,
            'payment_status' => 'paid',
            'amount_total' => 999,
            'currency' => 'usd',
            'metadata' => ['payment_id' => (string) $payment->id],
        ])->assertOk();

        $this->assertSame(Payment::PROCESSING, $payment->fresh()->status);
    }

    public function test_expired_checkout_webhook_marks_only_an_unpaid_payment_expired(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['status' => Payment::PROCESSING]);

        $this->postSignedWebhook('evt_expired_'.$exchange->id, 'checkout.session.expired', [
            'id' => $payment->stripe_checkout_session_id,
        ])->assertOk();

        $this->assertSame(Payment::EXPIRED, $payment->fresh()->status);
    }

    public function test_failed_payment_intent_webhook_finds_payment_using_intent_metadata(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update(['status' => Payment::PROCESSING]);

        $this->postSignedWebhook('evt_failed_'.$exchange->id, 'payment_intent.payment_failed', [
            'id' => 'pi_failed_'.$exchange->id,
            'metadata' => ['payment_id' => (string) $payment->id],
        ])->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
    }

    public function test_checkout_cancel_return_does_not_mark_payment_as_paid(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();

        $this->actingAs($payer)
            ->get(route('payments.cancel'))
            ->assertOk()
            ->assertSee('Payment cancelled');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_admin_approve_and_reject_require_paid_payment(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.payments.approve', $payment))
            ->assertSessionHasErrors('payment');

        $payment->update(['status' => Payment::PAID, 'paid_at' => now()]);
        $this->actingAs($admin)
            ->patch(route('admin.payments.approve', $payment))
            ->assertRedirect();
        $this->assertSame(Payment::ADMIN_APPROVED, $payment->fresh()->admin_review_status);
        $this->assertSame(Exchange::PENDING, $exchange->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('exchanges.accept', $exchange))
            ->assertRedirect();
        $this->assertSame(Exchange::ACTIVE, $exchange->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('exchanges.complete', $exchange))
            ->assertRedirect();
        $this->assertSame(Exchange::COMPLETED, $exchange->fresh()->status);
        $this->actingAs($payer)
            ->get(route('exchanges.show', $exchange))
            ->assertOk()
            ->assertSee('class="skillbridge-rating"', false);
    }

    public function test_unpaid_admin_payment_page_explains_webhook_wait_and_hides_actions(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('Waiting for Stripe confirmation')
            ->assertDontSee('Approve</button>', false)
            ->assertDontSee('Reject and refund');
    }

    public function test_admin_refund_totals_are_reported_separately_per_currency(): void
    {
        [$owner, $payer, $exchange, $usdPayment] = $this->createPaidExchange();
        $usdPayment->update([
            'amount' => '10.00',
            'currency' => 'USD',
            'refund_status' => Payment::REFUND_SUCCEEDED,
        ]);
        [$jodOwner, $jodPayer, $jodExchange, $jodPayment] = $this->createPaidExchange();
        $jodPayment->update([
            'amount' => '10.125',
            'currency' => 'JOD',
            'refund_status' => Payment::REFUND_SUCCEEDED,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('10.00 USD')
            ->assertSee('10.125 JOD');
    }

    public function test_admin_reject_initiates_only_one_refund(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update([
            'status' => Payment::PAID,
            'paid_at' => now(),
            'stripe_payment_intent_id' => 'pi_test',
        ]);
        $admin = User::factory()->admin()->create();
        $refund = new Refund('re_test');
        $refund->status = 'pending';

        $stripe = \Mockery::mock(StripePaymentService::class);
        $stripe->shouldReceive('refund')->once()->andReturn($refund);
        $this->app->instance(StripePaymentService::class, $stripe);

        $this->actingAs($admin)
            ->patch(route('admin.payments.reject', $payment), ['rejection_reason' => 'The exchange does not meet the review criteria.'])
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame(Payment::ADMIN_REJECTED, $payment->admin_review_status);
        $this->assertSame(Payment::REFUND_PENDING, $payment->refund_status);
        $this->assertSame('re_test', $payment->stripe_refund_id);
    }
}
