@extends('layouts.dashboard')
@section('eyebrow', 'Exchange #'.$exchange->id)
@section('title', $exchange->listing->title)
@section('subtitle', $exchange->requester->name.' → '.$exchange->recipient->name)
@section('actions')
  <a class="b sb-arrow-control sb-arrow-control--left" href="{{ route('admin.exchanges.index') }}"><x-animated-arrow direction="left" size="compact" />All exchanges</a>
@endsection

@section('content')
  <div id="exchangeEditor" data-api-url="{{ url('/api/exchanges/'.$exchange->id) }}">
    <div id="exchangeMessage" class="flash" role="status" aria-live="polite" hidden></div>
  <div class="cols-wide">
    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-circle-info"></i> Details</h3><span id="exchangeStatusBadge"><x-badge :status="$exchange->status" /></span></div>
        <dl class="kv">
          <dt>Listing</dt><dd><a class="link" href="{{ route('listings.show', $exchange->listing) }}">{{ $exchange->listing->title }}</a> ({{ $exchange->listing->skill->name }})</dd>
          <dt>Requester</dt><dd>{{ $exchange->requester->name }} · {{ $exchange->requester->email }}</dd>
          <dt>Owner</dt><dd>{{ $exchange->recipient->name }} · {{ $exchange->recipient->email }}</dd>
          <dt>Offered skill</dt><dd>{{ $exchange->offeredSkill?->name ?? '—' }}</dd>
          <dt>Created</dt><dd>{{ $exchange->created_at->format('M j, Y H:i') }}</dd>
          <dt>Started</dt><dd>{{ $exchange->started_at?->format('M j, Y H:i') ?? '—' }}</dd>
          <dt>Completed</dt><dd>{{ $exchange->completed_at?->format('M j, Y H:i') ?? '—' }}</dd>
          <dt>Messages</dt><dd>{{ $exchange->messages_count }} <span class="xs mu">(content is private to participants)</span></dd>
        </dl>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-calendar-days"></i> Sessions</h3></div>
        @forelse($exchange->sessions as $session)
          <div class="list-item"><div class="grow"><b>{{ $session->scheduled_at->format('M j, Y H:i') }}</b><small>{{ $session->duration_minutes }} min</small></div><x-badge :status="$session->status" /></div>
        @empty
          <p class="mu small">No sessions.</p>
        @endforelse
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-star"></i> Reviews</h3></div>
        @forelse($exchange->reviews as $review)
          <div class="list-item"><div class="grow"><b>{{ $review->reviewer->name }}</b> <x-stars :rating="$review->rating" /><small class="break">{{ $review->comment }}</small></div></div>
        @empty
          <p class="mu small">No reviews.</p>
        @endforelse
      </div>
    </div>

    <form method="POST" action="{{ route('admin.exchanges.update', $exchange) }}" id="exchangeStatusForm" class="panel stack">
      @csrf @method('PUT')
      <div class="panel-head"><h3><i class="fa-solid fa-sliders"></i> Override status</h3></div>
      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status" class="inp">
          @foreach(\App\Models\Exchange::STATUSES as $status)<option value="{{ $status }}" @selected($exchange->status === $status)>{{ ucfirst($status) }}</option>@endforeach
        </select>
      </div>
      <button class="b by" type="submit">Update status</button>
    </form>
  </div>
  </div>
  @push('scripts')
    <script src="{{ asset('js/admin/exchange-show.js') }}"></script>
  @endpush
@endsection
