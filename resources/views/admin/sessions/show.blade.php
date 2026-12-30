@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Session #'.$session->id)
@section('subtitle', 'Review the session details and document every administrative status change.')
@section('actions')
  <a class="b sb-arrow-control sb-arrow-control--left" href="{{ route('admin.sessions.index') }}"><x-animated-arrow direction="left" size="compact" />All sessions</a>
@endsection

@section('content')
  <div class="cols-wide">
    <div class="stack">
      <section class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-circle-info"></i> Session details</h3><x-badge :status="$session->status" /></div>
        <dl class="kv">
          <dt>Skill</dt><dd>{{ $session->skill?->name ?? '—' }}</dd>
          <dt>Date &amp; time</dt><dd>{{ $session->scheduled_at->format('M j, Y H:i') }}</dd>
          <dt>Duration</dt><dd>{{ $session->duration_minutes }} minutes</dd>
          <dt>Learner</dt><dd>{{ $session->learner?->name ?? 'Deleted user' }}</dd>
          <dt>Provider</dt><dd>{{ $session->teacher?->name ?? 'Deleted user' }}</dd>
          <dt>Requested by</dt><dd>{{ $session->requestedBy?->name ?? 'Legacy session' }}</dd>
          <dt>Exchange</dt>
          <dd>
            @if($session->exchange)
              <a class="link" href="{{ route('admin.exchanges.show', $session->exchange) }}">#{{ $session->exchange_id }} · {{ $session->exchange->listing?->title }}</a>
            @else
              —
            @endif
          </dd>
        </dl>
        @if($session->notes)
          <div class="wants mt break" style="white-space:pre-line">{{ $session->notes }}</div>
        @endif
      </section>

      <section class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-clipboard-list"></i> Administrative history</h3></div>
        @forelse($session->adminActions as $action)
          <div class="list-item">
            <div class="grow">
              <b>{{ $action->admin?->name ?? 'Deleted administrator' }} · {{ ucfirst($action->from_status) }} → {{ ucfirst($action->to_status) }}</b>
              <small>{{ $action->created_at->format('M j, Y H:i') }}</small>
              <p class="small break">{{ $action->reason }}</p>
            </div>
          </div>
        @empty
          <p class="mu small">No administrative actions have been recorded.</p>
        @endforelse
      </section>
    </div>

    <section class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-sliders"></i> Manage session</h3></div>
      @php
        $nextStatuses = match ($session->status) {
            \App\Models\ExchangeSession::PENDING => [
                \App\Models\ExchangeSession::ACCEPTED,
                \App\Models\ExchangeSession::REJECTED,
                \App\Models\ExchangeSession::CANCELLED,
            ],
            \App\Models\ExchangeSession::ACCEPTED => [
                \App\Models\ExchangeSession::CANCELLED,
                \App\Models\ExchangeSession::COMPLETED,
            ],
            default => [],
        };
      @endphp
      @if($nextStatuses)
        <form method="POST" action="{{ route('admin.sessions.update', $session) }}" class="stack">
          @csrf @method('PATCH')
          <div class="field">
            <label for="session-status">New status <span class="req">*</span></label>
            <select id="session-status" name="status" class="inp" required>
              @foreach($nextStatuses as $status)
                <option value="{{ $status }}" @selected(old('status') === $status)>{{ ucfirst($status) }}</option>
              @endforeach
            </select>
            <x-error name="status" />
          </div>
          <div class="field">
            <label for="session-reason">Reason (required) <span class="req">*</span></label>
            <textarea id="session-reason" name="reason" class="inp" rows="4" minlength="5" maxlength="2000" required>{{ old('reason') }}</textarea>
            <x-error name="reason" />
          </div>
          <button class="b by" type="submit">Save administrative action</button>
        </form>
      @else
        <p class="mu small">This session is closed; no further status changes are available.</p>
      @endif
    </section>
  </div>
@endsection
