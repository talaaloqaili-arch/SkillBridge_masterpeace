<?php

namespace App\Http\Controllers\User;

use App\Exceptions\StripeConfigurationException;
use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Models\Payment;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;

class StripePaymentController extends Controller
{
    public function checkout(Request $request, Exchange $exchange, StripePaymentService $stripe)
    {
        if ($exchange->requester_id !== $request->user()->id) {
            abort(403);
        }

        $payment = Payment::query()->where('exchange_id', $exchange->id)->firstOrFail();
        if ($payment->status === Payment::PAID) {
            throw ValidationException::withMessages(['payment' => 'This exchange has already been paid.']);
        }

        if (trim((string) config('services.stripe.secret')) === '') {
            return back()->with('error', 'Payments are not configured yet. Add a valid Stripe test secret key to the server environment.');
        }

        try {
            $session = $stripe->createCheckoutSession($payment);
        } catch (StripeConfigurationException $exception) {
            Log::error('Stripe Checkout configuration was rejected.', [
                'payment_id' => $payment->id,
            ]);

            return back()->with('error', 'Stripe configuration was rejected. Verify that the key belongs to this account and matches the current environment.');
        } catch (InvalidArgumentException $exception) {
            Log::error('Stripe Checkout received an invalid amount or currency.', [
                'payment_id' => $payment->id,
                'currency' => $payment->currency,
            ]);

            return back()->with('error', 'The payment amount or currency is invalid. Check STRIPE_CURRENCY and STRIPE_EXCHANGE_FEE_AMOUNT.');
        } catch (InvalidRequestException $exception) {
            $currency = strtoupper($payment->currency);
            Log::error('Stripe rejected the checkout request.', [
                'payment_id' => $payment->id,
                'currency' => $payment->currency,
                'stripe_code' => $exception->getStripeCode(),
                'stripe_param' => $exception->getStripeParam(),
                'stripe_request_id' => $exception->getRequestId(),
            ]);

            $message = $exception->getStripeParam() === 'line_items[0][price_data][currency]'
                ? "This Stripe account does not accept {$currency} in its current mode. Configure a currency supported by this account; no payment was made."
                : 'Stripe rejected the checkout settings. Verify the payment configuration and try again.';

            return back()->with('error', $message);
        } catch (ApiErrorException $exception) {
            Log::error('Stripe Checkout session creation failed.', [
                'payment_id' => $payment->id,
                'currency' => $payment->currency,
                'stripe_code' => $exception->getStripeCode(),
                'stripe_request_id' => $exception->getRequestId(),
            ]);

            return back()->with('error', 'Stripe could not start checkout. Verify the Stripe configuration and try again.');
        }

        if (! $session->url) {
            Log::error('Stripe Checkout returned a session without a URL.', ['payment_id' => $payment->id]);

            return back()->with('error', 'Stripe did not return a checkout link. Please try again.');
        }

        return redirect()->away($session->url);
    }

    public function success(Request $request)
    {
        return view('dashboard.payments.status', [
            'title' => 'Payment submitted',
            'message' => 'Your payment is awaiting Stripe verification. It will not be approved until Stripe confirms it.',
            'type' => 'pending',
        ]);
    }

    public function cancel(Request $request)
    {
        return view('dashboard.payments.status', [
            'title' => 'Payment cancelled',
            'message' => 'Checkout was cancelled. No payment has been marked as successful.',
            'type' => 'cancelled',
        ]);
    }
}
