@extends('layouts.dashboard')
@section('eyebrow', 'Dashboard')
@section('title')Hi {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }} 👋@endsection
@section('subtitle', 'Here is what is happening with your skill exchanges.')
@section('actions')
  <a class="b" href="{{ route('listings.browse') }}"><i class="fa-solid fa-magnifying-glass"></i>Browse listings</a>
  <a class="b by" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>New listing</a>
@endsection

@section('content')
  @if($profileIncomplete)
    <div class="flash flash-info">
      <i class="fa-solid fa-circle-info"></i>
      <span>Complete your profile so others can find you: add a short bio, <a class="link" href="{{ route('my-skills.index') }}">skills you know</a> and <a class="link" href="{{ route('my-skills.learning') }}">skills you want to learn</a>.</span>
    </div>
  @endif

  <div class="stats">
    <x-stat icon="fa-toolbox" label="Skills I teach" :value="$stats['known']" :href="route('my-skills.index')" />
    <x-stat icon="fa-graduation-cap" label="Skills I'm learning" :value="$stats['wanted']" :href="route('my-skills.learning')" />
    <x-stat icon="fa-bullhorn" label="Active listings" :value="$stats['listings']" :href="route('listings.mine')" />
    <x-stat icon="fa-inbox" label="Pending requests" :value="$stats['pending']" :href="route('exchanges.requests')" />
    <x-stat icon="fa-right-left" label="Active exchanges" :value="$stats['active']" :href="route('exchanges.active')" />
    <x-stat icon="fa-star" label="Average rating" :value="$stats['rating'] ? $stats['rating'].' / 5' : '—'" :href="route('reviews.index')" />
    <x-stat icon="fa-coins" label="Credit balance" :value="$stats['credits']" :href="route('sessions.index')" :aria-label="'Credit balance: '.$stats['credits']" />
  </div>

  <div class="panel mt">
    <div class="panel-head">
      <h3><i class="fa-solid fa-wand-magic-sparkles"></i> AI Smart Matches</h3>
      <a class="small link" href="{{ route('students.matches') }}">Explore all matches</a>
    </div>
    @if($smartMatches->isEmpty())
      <x-empty icon="fa-user-group" title="No compatible matches yet">
        Add active skills you teach and want to learn to receive personalized partner suggestions.
        <a class="link" href="{{ route('my-skills.index') }}">Update my skills</a>
      </x-empty>
    @else
      <div class="grid smart-match-grid">
        @foreach($smartMatches as $match)
          @include('dashboard.students._match-card', ['match' => $match, 'myOfferings' => $myOfferings])
        @endforeach
      </div>
    @endif
  </div>

  <div class="cols">
    <div class="panel">
      <div class="panel-head">
        <h3><i class="fa-solid fa-calendar-days"></i> Upcoming sessions</h3>
        <a class="small link" href="{{ route('sessions.index') }}">All sessions</a>
      </div>
      @forelse($upcoming as $session)
        @php($partner = $session->exchange->otherParticipant(auth()->user()))
        <div class="list-item">
          <div class="ic" style="margin:0;width:44px;height:44px;font-size:13px;font-weight:800;flex-direction:column;line-height:1">
            {{ $session->scheduled_at->format('M') }}<br>{{ $session->scheduled_at->format('d') }}
          </div>
          <div class="grow">
            <b class="truncate">{{ $session->skill?->name ?? $session->exchange->listing->title }}</b>
            <small>with {{ $partner->name }} · {{ $session->scheduled_at->format('D H:i') }} · {{ $session->duration_minutes }} min</small>
          </div>
          @if($session->meeting_link)
            <a class="b sm" href="{{ $session->meeting_link }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-video"></i>Join</a>
          @endif
        </div>
      @empty
        <x-empty icon="fa-calendar-plus" title="No upcoming sessions">Accept an exchange and schedule your first session.</x-empty>
      @endforelse
    </div>

    <div class="panel">
      <div class="panel-head">
        <h3><i class="fa-solid fa-inbox"></i> New exchange requests</h3>
        <a class="small link" href="{{ route('exchanges.requests') }}">All requests</a>
      </div>
      @forelse($requests as $exchange)
        <div class="list-item">
          <x-avatar :user="$exchange->requester" />
          <div class="grow">
            <b class="truncate">{{ $exchange->requester->name }}</b>
            <small class="truncate">for “{{ $exchange->listing->title }}”@if($exchange->offeredSkill) · offers {{ $exchange->offeredSkill->name }}@endif</small>
          </div>
          <a class="b by sm" href="{{ route('exchanges.show', $exchange) }}">Review</a>
        </div>
      @empty
        <x-empty icon="fa-envelope-open" title="No pending requests">When someone requests one of your listings, it will appear here.</x-empty>
      @endforelse
    </div>
  </div>

  <div class="panel mt">
    <div class="panel-head">
      <h3><i class="fa-solid fa-wand-magic-sparkles"></i> Recommended for you</h3>
      <a class="small link" href="{{ route('students.matches') }}">Find matching students</a>
    </div>
    @if($recommended->isEmpty())
      <x-empty icon="fa-lightbulb" title="No recommendations yet">
        Add skills you <a class="link" href="{{ route('my-skills.learning') }}">want to learn</a> and we will suggest students who teach them.
      </x-empty>
    @else
      <x-listing-carousel label="Recommended listings" track-id="recommendedListingsTrack" class="listing-carousel--compact">
        @foreach($recommended as $listing)
          <x-listing-card :listing="$listing" :match="$listing->match_score" />
        @endforeach
      </x-listing-carousel>
    @endif
  </div>

  <div class="cols mt">
    <div class="panel">
      <div class="panel-head">
        <h3><i class="fa-solid fa-bell"></i> Unread notifications</h3>
        <a class="small link" href="{{ route('notifications.index') }}">View all</a>
      </div>
      @forelse($notifications as $n)
        <a class="list-item" href="{{ route('notifications.open', $n) }}">
          <div class="ic" style="margin:0;width:38px;height:38px;font-size:15px"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }}"></i></div>
          <div class="grow"><b class="truncate">{{ $n->data['title'] ?? 'Notification' }}</b><small>{{ $n->created_at->diffForHumans() }}</small></div>
        </a>
      @empty
        <p class="mu small">You're all caught up.</p>
      @endforelse
    </div>
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-route"></i> AI learning roadmap</h3></div>
      <p class="mu small mb">Turn a skill you want to learn into an ordered, week-by-week plan you can follow with your exchange partner.</p>
      <a class="b by" href="{{ route('roadmaps.index') }}"><i class="fa-solid fa-wand-magic-sparkles"></i>Create a roadmap</a>
    </div>
  </div>
@endsection
