<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exceptions\StripeConfigurationException;
use App\Models\Exchange;
use App\Models\Payment;
use App\Notifications\PaymentStatusChanged;
use App\Services\StripePaymentService;
use App\Support\CurrencyAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\Exception\ApiErrorException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'admin_review_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'status' => ['nullable', Rule::in(Payment::STATUSES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $payments = Payment::query()
            ->with(['payer', 'receiver', 'exchange.offeredSkill', 'exchange.listing'])
            ->when($filters['q'] ?? null, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->whereKey((int) $search)
                        ->orWhere('stripe_checkout_session_id', 'like', '%'.$search.'%')
                        ->orWhereHas('payer', fn ($u) => $u->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['admin_review_status'] ?? null, fn ($q, $status) => $q->where('admin_review_status', $status))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $refundedAmounts = Payment::query()
            ->where('refund_status', Payment::REFUND_SUCCEEDED)
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row) => CurrencyAmount::format((string) $row->total, $row->currency).' '.strtoupper($row->currency));

        $stats = [
            'total' => Payment::count(),
            'paid' => Payment::whereIn('status', [Payment::PAID, Payment::COMPLETED])->count(),
            'pending_review' => Payment::where('admin_review_status', Payment::ADMIN_PENDING)->count(),
            'approved' => Payment::where('admin_review_status', Payment::ADMIN_APPROVED)->count(),
            'rejected' => Payment::where('admin_review_status', Payment::ADMIN_REJECTED)->count(),
            'refunded_amount' => $refundedAmounts->isEmpty()
                ? CurrencyAmount::format('0', (string) config('services.stripe.currency', 'usd')).' '.strtoupper((string) config('services.stripe.currency', 'usd'))
                : $refundedAmounts->implode(' / '),
        ];

        return view('admin.payments.index', compact('payments', 'filters', 'stats'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['payer', 'receiver', 'exchange.requester', 'exchange.recipient', 'exchange.offeredSkill', 'exchange.listing.skill', 'admin']);
        return view('admin.payments.show', compact('payment'));
    }

    public function approve(Request $request, Payment $payment)
    {
        if (! in_array($payment->status, [Payment::PAID, Payment::COMPLETED], true)) {
            return back()->withErrors(['payment' => 'Stripe has not confirmed this payment yet. Complete checkout and wait for webhook verification.']);
        }

        DB::transaction(function () use ($request, $payment) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->admin_review_status !== Payment::ADMIN_PENDING) {
                return;
            }
            $locked->update([
                'admin_review_status' => Payment::ADMIN_APPROVED,
                'admin_id' => $request->user()->id,
                'approved_at' => now(),
            ]);
            if ($locked->exchange_id) {
                Exchange::query()->whereKey($locked->exchange_id)->update(['status' => Exchange::PENDING]);
            }
            $locked->payer->notify(new PaymentStatusChanged($locked, 'Payment approved', 'Your payment was verified. Your exchange request is waiting for your partner to accept.', 'fa-circle-check'));
            $locked->receiver->notify(new PaymentStatusChanged($locked, 'Payment approved', 'A paid exchange request is ready for you to review and accept.', 'fa-circle-check'));
        });

        return back()->with('success', 'Payment approved. The exchange request is waiting for the recipient to accept.');
    }

    public function reject(Request $request, Payment $payment, StripePaymentService $stripe)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:1000']]);
        if (! in_array($payment->status, [Payment::PAID, Payment::COMPLETED], true)) {
            return back()->withErrors(['payment' => 'Stripe has not confirmed this payment yet. Complete checkout and wait for webhook verification.']);
        }
        if ($payment->admin_review_status === Payment::ADMIN_REJECTED || $payment->stripe_refund_id) {
            return back()->withErrors(['payment' => 'This payment has already been rejected or refunded.']);
        }

        DB::transaction(function () use ($payment) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->stripe_refund_id || $locked->admin_review_status === Payment::ADMIN_REJECTED) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment' => 'This payment has already been rejected or refunded.',
                ]);
            }
            $locked->update(['refund_status' => Payment::REFUND_PENDING]);
        });

        try {
            $refund = $stripe->refund($payment);
        } catch (StripeConfigurationException $exception) {
            $payment->update(['refund_status' => Payment::REFUND_FAILED]);
            Log::error('Stripe refund could not start because the API key was rejected.', [
                'payment_id' => $payment->id,
            ]);

            return back()->with('error', 'Stripe rejected the configured API key. No refund was started; verify STRIPE_SECRET.');
        } catch (ApiErrorException $exception) {
            $payment->update(['refund_status' => Payment::REFUND_FAILED]);
            Log::error('Stripe refund request failed.', ['payment_id' => $payment->id]);

            return back()->with('error', 'Stripe could not start the refund. Check the Stripe payment details and try again.');
        }

        DB::transaction(function () use ($request, $payment, $data, $refund) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->stripe_refund_id) {
                return;
            }
            $locked->update([
                'admin_review_status' => Payment::ADMIN_REJECTED,
                'refund_status' => Payment::REFUND_PENDING,
                'stripe_refund_id' => $refund->id,
                'admin_id' => $request->user()->id,
                'rejection_reason' => $data['rejection_reason'],
                'rejected_at' => now(),
            ]);
            if ($locked->exchange_id) {
                Exchange::query()->whereKey($locked->exchange_id)->update(['status' => Exchange::CANCELLED]);
            }
            $locked->payer->notify(new PaymentStatusChanged($locked, 'Exchange rejected', 'The exchange was rejected. A refund has been initiated and is awaiting Stripe confirmation.', 'fa-ban'));
            $locked->receiver->notify(new PaymentStatusChanged($locked, 'Exchange rejected', 'The paid exchange was rejected by an administrator.', 'fa-ban'));
        });

        return back()->with('success', 'Payment rejected and refund initiated.');
    }
}
