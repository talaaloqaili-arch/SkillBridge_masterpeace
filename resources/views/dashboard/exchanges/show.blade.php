@extends('layouts.dashboard')
@section('eyebrow', 'Exchange #'.$exchange->id)
@section('title', $exchange->listing->title)
@section('subtitle')
  With <a class="link" href="{{ route('students.show', $partner) }}">{{ $partner->name }}</a> · started {{ $exchange->created_at->format('M j, Y') }}
@endsection
@section('actions')
  <a class="b" href="{{ route('messages.index', ['exchange' => $exchange->id]) }}">
    <i class="fa-solid fa-comments"></i>Messages @if($unread)<span class="badge badge-yellow">{{ $unread }} new</span>@endif
  </a>
@endsection

@section('content')
  @php
    $me = auth()->user();
    $s = $exchange->status;
    $steps = [
        ['Requested', true],
        [$s === 'rejected' ? 'Declined' : 'Accepted', in_array($s, ['active', 'completed']) || $s === 'rejected'],
        ['Sessions', in_array($s, ['active', 'completed'])],
        [$s === 'cancelled' ? 'Cancelled' : 'Completed', in_array($s, ['completed', 'cancelled'])],
    ];
  @endphp

  <div class="progress" aria-label="Exchange progress">
    @foreach($steps as [$label, $done])
      <span @class(['done' => $done && ! in_array($label, ['Declined', 'Cancelled']), 'bad' => in_array($label, ['Declined', 'Cancelled']) && $done])>{{ $label }}</span>
    @endforeach
  </div>

  <div class="cols-wide">
    <div class="stack">
      @php($payment = $exchange->payment)
      @if($payment)
        <div class="panel">
          <div class="panel-head"><h3><i class="fa-solid fa-credit-card"></i> Exchange payment</h3><x-badge :status="$payment->status" /></div>
          <dl class="kv">
            <dt>Amount</dt><dd>{{ \App\Support\CurrencyAmount::format($payment->amount, $payment->currency) }} {{ $payment->currency }}</dd>
            <dt>Payment status</dt><dd>{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</dd>
            <dt>Admin review</dt><dd>{{ ucfirst($payment->admin_review_status) }}</dd>
          </dl>
          @if($payment->status !== \App\Models\Payment::PAID && $exchange->requester_id === $me->id)
            <form method="POST" action="{{ route('payments.checkout', $exchange) }}" class="mt" data-confirm="Proceed to secure Stripe Checkout for {{ \App\Support\CurrencyAmount::format($payment->amount, $payment->currency) }} {{ $payment->currency }}?" data-confirm-label="Proceed to payment">
              @csrf
              <button class="b by b-block" type="submit"><i class="fa-solid fa-lock"></i>Proceed to Stripe payment</button>
            </form>
          @elseif($payment->status === \App\Models\Payment::PAID)
            <p class="small mu mt">Stripe confirmed this payment. It is awaiting admin review.</p>
          @endif
        </div>
      @endif
      {{-- Overview --}}
      <div class="panel">
        <div class="panel-head">
          <h3><i class="fa-solid fa-circle-info"></i> Exchange details</h3>
          <x-badge :status="$s" />
        </div>
        <dl class="kv">
          <dt>Listing</dt><dd><a class="link" href="{{ route('listings.show', $exchange->listing) }}">{{ $exchange->listing->title }}</a></dd>
          <dt>{{ $exchange->listing->isOffer() ? 'Taught by owner' : 'Wanted by owner' }}</dt><dd>{{ $exchange->listing->skill->name }}</dd>
          <dt>Offered in return</dt><dd>{{ $exchange->offeredSkill?->name ?? 'Not specified' }}</dd>
          <dt>Requester</dt><dd>{{ $exchange->requester->name }}{{ $exchange->requester_id === $me->id ? ' (you)' : '' }}</dd>
          <dt>Listing owner</dt><dd>{{ $exchange->recipient->name }}{{ $exchange->recipient_id === $me->id ? ' (you)' : '' }}</dd>
          @if($exchange->started_at)<dt>Started</dt><dd>{{ $exchange->started_at->format('M j, Y H:i') }}</dd>@endif
          @if($exchange->completed_at)<dt>Completed</dt><dd>{{ $exchange->completed_at->format('M j, Y H:i') }}</dd>@endif
        </dl>
        @if($exchange->message)
          <div class="wants mt break" style="white-space:pre-line"><i class="fa-solid fa-quote-left"></i> {{ $exchange->message }}</div>
        @endif

        <div class="cluster mt">
          @can('respond', $exchange)
            @if($exchange->paymentAllowsAcceptance())
              <form method="POST" action="{{ route('exchanges.accept', $exchange) }}" data-confirm="Accept this request? The exchange becomes active and you can schedule sessions." data-confirm-label="Accept">
                @csrf @method('PATCH')
                <button class="b by" type="submit"><i class="fa-solid fa-check"></i>Accept request</button>
              </form>
            @else
              <p class="small mu" role="status">Waiting for payment confirmation and administrator approval.</p>
            @endif
            <form method="POST" action="{{ route('exchanges.reject', $exchange) }}" data-confirm="Decline this request?" data-confirm-label="Decline" data-danger>
              @csrf @method('PATCH')
              <button class="b b-danger" type="submit"><i class="fa-solid fa-xmark"></i>Decline</button>
            </form>
          @endcan
          @can('complete', $exchange)
            <form method="POST" action="{{ route('exchanges.complete', $exchange) }}" data-confirm="Mark this exchange as completed? You'll both be able to leave reviews." data-confirm-label="Complete">
              @csrf @method('PATCH')
              <button class="b by" type="submit"><i class="fa-solid fa-trophy"></i>Mark as completed</button>
            </form>
          @endcan
          @can('cancel', $exchange)
            <form method="POST" action="{{ route('exchanges.cancel', $exchange) }}" data-confirm="Cancel this exchange? Scheduled sessions will be cancelled too." data-confirm-title="Cancel exchange" data-confirm-label="Cancel exchange" data-danger>
              @csrf @method('PATCH')
              <button class="b b-danger" type="submit"><i class="fa-solid fa-ban"></i>{{ $s === 'pending' && $exchange->requester_id === $me->id ? 'Withdraw request' : 'Cancel exchange' }}</button>
            </form>
          @endcan
        </div>
      </div>

      {{-- Sessions --}}
      <div class="panel" id="sessions">
        <div class="panel-head"><h3><i class="fa-solid fa-calendar-days"></i> Sessions ({{ $exchange->sessions->count() }})</h3></div>
        @forelse($exchange->sessions as $session)
          <div class="list-item" style="align-items:flex-start;flex-wrap:wrap">
            <div class="grow">
              <b>{{ $session->scheduled_at->format('D, M j Y · H:i') }}</b>
              <small>{{ $session->duration_minutes }} min · {{ $session->skill?->name ?? 'General' }}</small>
              @if($session->teacher_id)
                <small>{{ $session->teacher_id === $me->id ? 'You are teaching' : 'You are learning' }}
                  · {{ $session->teacher_id === $me->id ? 'Provider' : 'Requester' }}
                  · {{ $session->status === \App\Models\ExchangeSession::PENDING ? 'Awaiting provider decision' : ucfirst($session->status) }}
                </small>
              @endif
              @if($session->notes)<p class="small mu break" style="white-space:pre-line;margin-top:4px">{{ $session->notes }}</p>@endif
              @if($session->meeting_link)
                <a class="small link break" href="{{ $session->meeting_link }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-video"></i> {{ \Illuminate\Support\Str::limit($session->meeting_link, 50) }}</a>
              @endif
            </div>
            <div class="cluster">
              <x-badge :status="$session->status" />
              @if($session->status === \App\Models\ExchangeSession::COMPLETED && $session->teacher_id === $me->id)
                @if(!$session->creditRequest)
                  <form method="POST" action="{{ route('sessions.credits.store', $session) }}">
                    @csrf
                    <button class="b by sm" type="submit"><i class="fa-solid fa-coins"></i>Request credit</button>
                  </form>
                @else
                  <span class="badge badge-yellow">Credit {{ $session->creditRequest->status }}</span>
                @endif
              @endif
              @can('respond', $session)
                <form method="POST" action="{{ route('sessions.accept', $session) }}" data-confirm="Accept this session request?" data-confirm-label="Accept">
                  @csrf @method('PATCH')
                  <button class="b by sm" type="submit"><i class="fa-solid fa-check"></i>Accept</button>
                </form>
                <form method="POST" action="{{ route('sessions.reject', $session) }}" data-confirm="Decline this session request?" data-confirm-label="Decline" data-danger>
                  @csrf @method('PATCH')
                  <button class="b sm b-danger" type="submit">Decline</button>
                </form>
              @endcan
              @can('complete', $session)
                <form method="POST" action="{{ route('sessions.complete', $session) }}" data-no-loading>
                  @csrf @method('PATCH')
                  <button class="b sm" type="submit" title="Mark session as done"><i class="fa-solid fa-check"></i>Done</button>
                </form>
              @endcan
              @can('cancel', $session)
                <form method="POST" action="{{ route('sessions.cancel', $session) }}" data-confirm="Cancel or withdraw this session?" data-confirm-label="Cancel session" data-danger>
                  @csrf @method('PATCH')
                  <button class="b sm b-danger" type="submit">{{ $session->status === \App\Models\ExchangeSession::PENDING ? 'Withdraw' : 'Cancel' }}</button>
                </form>
              @endcan
            </div>
            @can('edit', $session)
              <details class="inline-edit" style="flex-basis:100%">
                <summary class="small link"><i class="fa-solid fa-pen"></i> Edit request</summary>
                @include('dashboard.exchanges._session-form', ['session' => $session, 'action' => route('sessions.update', $session), 'method' => 'PUT'])
              </details>
            @endcan
          </div>
        @empty
          <p class="mu small">No sessions yet.</p>
        @endforelse

        @can('schedule', $exchange)
          @if($skills->isNotEmpty())
            <details class="inline-edit mt" @if($errors->any() && old('_form') === 'new-session') open @endif>
              <summary class="b by sm"><i class="fa-solid fa-calendar-plus"></i>Request a session</summary>
              <p class="small mu mt">Your partner will review the request. One credit is charged now and returned if the request is declined or cancelled.</p>
              @include('dashboard.exchanges._session-form', ['session' => null, 'action' => route('sessions.store', $exchange), 'method' => 'POST'])
            </details>
          @else
            <p class="mu small mt">Your partner has no active teaching skills available for session requests.</p>
          @endif
        @else
          @if($s === 'pending')<p class="xs mu mt">Sessions can be scheduled after the request is accepted.</p>@endif
        @endcan
      </div>
    </div>

    {{-- Reviews --}}
    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-user"></i> Your partner</h3></div>
        <div class="um">
          <x-avatar :user="$partner" size="lg" />
          <div><b>{{ $partner->name }}</b><br><a class="small link" href="{{ route('students.show', $partner) }}">View profile</a></div>
        </div>
      </div>

      <div class="panel" id="reviews">
        <div class="panel-head"><h3><i class="fa-solid fa-star"></i> Reviews</h3></div>
        @if($s !== 'completed')
          <p class="mu small">Reviews open once the exchange is completed.</p>
        @else
          @if($myReview)
            <p class="small"><b>Your review of {{ $partner->name }}</b></p>
            <x-stars :rating="$myReview->rating" />
            <p class="small mu break mb">{{ $myReview->comment ?: 'No comment.' }}</p>
          @else
            <form method="POST" action="{{ route('reviews.store', $exchange) }}" class="stack mb" novalidate>
              @csrf
              <fieldset class="field" style="border:0">
                <legend class="label">Rate {{ $partner->name }} <span class="req">*</span></legend>
                <div class="skillbridge-rating" role="radiogroup" aria-label="Rate {{ $partner->name }}">
                  @for($i = 5; $i >= 1; $i--)
                    <input type="radio" id="review-{{ $exchange->id }}-star{{ $i }}" name="rating" value="{{ $i }}" aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}" @checked((int) old('rating') === $i) required>
                    <label for="review-{{ $exchange->id }}-star{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}"><span class="sr-only">{{ $i }} stars</span></label>
                  @endfor
                </div>
                <x-error name="rating" />
              </fieldset>
              <div class="field">
                <label for="comment">Comment</label>
                <textarea id="comment" name="comment" rows="3" maxlength="1000" class="inp" placeholder="How was learning with {{ $partner->name }}?">{{ old('comment') }}</textarea>
                <x-error name="comment" />
              </div>
              <button class="b by" type="submit"><i class="fa-solid fa-paper-plane"></i>Publish review</button>
            </form>
          @endif
          <hr style="border:0;border-top:1px solid var(--bd);margin:10px 0">
          @if($theirReview)
            <p class="small"><b>{{ $partner->name }}'s review of you</b></p>
            <x-stars :rating="$theirReview->rating" />
            <p class="small mu break">{{ $theirReview->comment ?: 'No comment.' }}</p>
          @else
            <p class="small mu">{{ $partner->name }} hasn't reviewed you yet.</p>
          @endif
        @endif
      </div>
    </div>
  </div>
@endsection
