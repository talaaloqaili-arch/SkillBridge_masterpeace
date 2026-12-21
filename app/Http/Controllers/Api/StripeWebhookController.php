<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Models\Payment;
use App\Models\StripeWebhookEvent;
use App\Notifications\PaymentStatusChanged;
use App\Support\CurrencyAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = (string) config('services.stripe.webhook_secret');
        $signature = (string) $request->header('Stripe-Signature');
        if ($secret === '') {
            Log::error('Stripe webhook secret is not configured.');

            return response()->json(['error' => 'Webhook is not configured'], 503);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), $signature, $secret);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid webhook signature'], 400);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid webhook payload'], 400);
        }

        $eventRow = null;
        DB::transaction(function () use ($event, &$eventRow) {
            $eventRow = StripeWebhookEvent::query()->where('event_id', $event->id)->lockForUpdate()->first();
            if ($eventRow) {
                return;
            }

            $eventRow = StripeWebhookEvent::create([
                'event_id' => $event->id,
                'event_type' => $event->type,
                'processed_at' => now(),
            ]);

            match ($event->type) {
                'checkout.session.completed' => $this->checkoutCompleted($event->data->object),
                'checkout.session.expired' => $this->checkoutExpired($event->data->object),
                'checkout.session.async_payment_succeeded' => $this->checkoutCompleted($event->data->object),
                'checkout.session.async_payment_failed' => $this->checkoutFailed($event->data->object),
                'payment_intent.payment_failed' => $this->paymentFailed($event->data->object),
                'charge.refunded' => $this->chargeRefunded($event->data->object),
                default => null,
            };
        });

        return response()->json(['received' => true]);
    }

    private function checkoutCompleted(object $session): void
    {
        if (($session->payment_status ?? null) !== 'paid') {
            return;
        }

        $payment = Payment::query()
            ->when(isset($session->metadata->payment_id), fn ($q) => $q->whereKey((int) $session->metadata->payment_id))
            ->when(! isset($session->metadata->payment_id), fn ($q) => $q->where('stripe_checkout_session_id', $session->id))
            ->lockForUpdate()
            ->first();
        if (! $payment) {
            Log::warning('Stripe checkout completed but payment was not found.', ['session_id' => $session->id]);
            return;
        }

        $expectedAmount = CurrencyAmount::toMinorUnits((string) $payment->amount, strtolower($payment->currency));
        if (strtolower((string) ($session->currency ?? '')) !== strtolower($payment->currency)
            || (int) ($session->amount_total ?? -1) !== $expectedAmount) {
            Log::warning('Stripe checkout amount or currency did not match the payment record.', [
                'payment_id' => $payment->id,
                'session_id' => $session->id,
            ]);

            return;
        }

        $payment->update([
            'status' => Payment::PAID,
            'paid_at' => now(),
            'stripe_checkout_session_id' => $session->id,
            'stripe_payment_intent_id' => $session->payment_intent ?? null,
        ]);

        if ($payment->exchange_id) {
            Exchange::query()->whereKey($payment->exchange_id)->update(['status' => Exchange::PENDING_ADMIN_REVIEW]);
        }

        $payment->payer->notify(new PaymentStatusChanged(
            $payment,
            'Payment confirmed',
            'Your exchange payment was confirmed by Stripe and is awaiting admin review.',
            'fa-circle-check',
        ));
    }

    private function checkoutExpired(object $session): void
    {
        $payment = Payment::query()->where('stripe_checkout_session_id', $session->id)->lockForUpdate()->first();
        if ($payment && \in_array($payment->status, [Payment::PENDING, Payment::PROCESSING], true)) {
            $payment->update(['status' => Payment::EXPIRED]);
            $payment->payer->notify(new PaymentStatusChanged($payment, 'Payment expired', 'Your Stripe checkout session expired.', 'fa-clock'));
        }
    }

    private function checkoutFailed(object $session): void
    {
        $payment = Payment::query()->where('stripe_checkout_session_id', $session->id)->lockForUpdate()->first();
        if ($payment && \in_array($payment->status, [Payment::PENDING, Payment::PROCESSING], true)) {
            $payment->update(['status' => Payment::FAILED]);
            $payment->payer->notify(new PaymentStatusChanged($payment, 'Payment failed', 'Stripe could not complete your payment.', 'fa-circle-xmark'));
        }
    }

    private function paymentFailed(object $intent): void
    {
        $paymentId = $intent->metadata->payment_id ?? null;
        $payment = $paymentId
            ? Payment::query()->lockForUpdate()->find((int) $paymentId)
            : null;
        if (! $payment) {
            $payment = Payment::query()->where('stripe_payment_intent_id', $intent->id)->lockForUpdate()->first();
        }
        if (! $payment) {
            $sessionId = $intent->metadata->checkout_session_id ?? null;
            $payment = $sessionId
                ? Payment::query()->where('stripe_checkout_session_id', $sessionId)->lockForUpdate()->first()
                : null;
        }
        if ($payment && \in_array($payment->status, [Payment::PENDING, Payment::PROCESSING], true)) {
            $payment->update(['status' => Payment::FAILED]);
            $payment->payer->notify(new PaymentStatusChanged($payment, 'Payment failed', 'Stripe could not complete your payment.', 'fa-circle-xmark'));
        }
    }

    private function chargeRefunded(object $charge): void
    {
        $payment = Payment::query()->where('stripe_payment_intent_id', $charge->payment_intent)->lockForUpdate()->first();
        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => $charge->amount_refunded >= $charge->amount ? Payment::REFUNDED : Payment::PARTIALLY_REFUNDED,
            'refund_status' => Payment::REFUND_SUCCEEDED,
            'refunded_at' => now(),
        ]);

        $payment->payer->notify(new PaymentStatusChanged(
            $payment,
            'Refund completed',
            'Stripe confirmed the refund for your rejected exchange.',
            'fa-money-bill-transfer',
        ));
    }
}
