@extends('layouts.dashboard')
@section('eyebrow', 'Payment #'.$payment->id)
@section('title', 'Payment review')
@section('subtitle', 'Verify the Stripe payment before approving or rejecting.')
@section('actions')
  <a class="b sb-arrow-control sb-arrow-control--left" href="{{ route('admin.payments.index') }}"><x-animated-arrow direction="left" size="compact" />All payments</a>
@endsection

@section('content')
  <div class="cols-wide">
    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-credit-card"></i> Payment details</h3></div>
        <dl class="kv">
          <dt>Payment ID</dt><dd>#{{ $payment->id }}</dd>
          <dt>Stripe Checkout Session</dt><dd class="break">{{ $payment->stripe_checkout_session_id ?? '—' }}</dd>
          <dt>Stripe Payment Intent</dt><dd class="break">{{ $payment->stripe_payment_intent_id ?? '—' }}</dd>
          <dt>Amount</dt><dd>{{ \App\Support\CurrencyAmount::format($payment->amount, $payment->currency) }} {{ $payment->currency }}</dd>
          <dt>Payment date</dt><dd>{{ $payment->paid_at?->format('M j, Y H:i') ?? 'Awaiting webhook verification' }}</dd>
          <dt>Payment status</dt><dd><x-badge :status="$payment->status" /></dd>
          <dt>Admin review</dt><dd><x-badge :status="$payment->admin_review_status" /></dd>
          <dt>Refund status</dt><dd><x-badge :status="$payment->refund_status" /></dd>
          <dt>Refund ID</dt><dd class="break">{{ $payment->stripe_refund_id ?? '—' }}</dd>
        </dl>
      </div>
      @if($payment->exchange)
        <div class="panel">
          <div class="panel-head"><h3><i class="fa-solid fa-right-left"></i> Exchange details</h3></div>
          <dl class="kv">
            <dt>Requester</dt><dd>{{ $payment->payer->name }} · {{ $payment->payer->email }}</dd>
            <dt>Target user</dt><dd>{{ $payment->receiver->name }} · {{ $payment->receiver->email }}</dd>
            <dt>Listing</dt><dd>{{ $payment->exchange->listing->title }}</dd>
            <dt>Requested skill</dt><dd>{{ $payment->exchange->listing->skill->name }}</dd>
            <dt>Offered skill</dt><dd>{{ $payment->exchange->offeredSkill?->name ?? '—' }}</dd>
            <dt>Message</dt><dd class="break">{{ $payment->exchange->message ?: '—' }}</dd>
          </dl>
        </div>
      @endif
    </div>

    <div class="panel stack">
      <div class="panel-head"><h3><i class="fa-solid fa-gavel"></i> Admin action</h3></div>
      @if($payment->admin_review_status === \App\Models\Payment::ADMIN_PENDING)
        @if(in_array($payment->status, [\App\Models\Payment::PAID, \App\Models\Payment::COMPLETED], true))
          <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" data-confirm="Approve this paid exchange request?" data-confirm-label="Approve">
            @csrf @method('PATCH')
            <button class="b by b-block" type="submit"><i class="fa-solid fa-check"></i>Approve</button>
          </form>
          <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="stack" data-confirm="Reject this payment and initiate a refund?" data-confirm-label="Reject" data-danger>
            @csrf @method('PATCH')
            <div class="field">
              <label for="rejection_reason">Rejection reason</label>
              <textarea id="rejection_reason" name="rejection_reason" class="inp" rows="4" required minlength="5" maxlength="1000">{{ old('rejection_reason') }}</textarea>
              <x-error name="rejection_reason" />
            </div>
            <button class="b b-danger b-block" type="submit"><i class="fa-solid fa-xmark"></i>Reject and refund</button>
          </form>
        @else
          <div class="flash flash-info" role="status">
            <i class="fa-solid fa-clock"></i>
            <span>Waiting for Stripe confirmation. Current payment status: <b>{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</b>. Admin actions unlock after a verified webhook.</span>
          </div>
        @endif
      @else
        <p class="mu small">This payment was {{ $payment->admin_review_status }}.</p>
        @if($payment->rejection_reason)<p class="small"><b>Reason:</b> {{ $payment->rejection_reason }}</p>@endif
      @endif
    </div>
  </div>
@endsection
