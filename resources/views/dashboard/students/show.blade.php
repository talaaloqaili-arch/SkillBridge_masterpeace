@extends('layouts.dashboard')
@section('eyebrow', 'Student profile')
@section('title', $student->name)
@section('actions')
  <a class="b sb-arrow-control sb-arrow-control--left" href="{{ route('students.index') }}"><x-animated-arrow direction="left" size="compact" />Back</a>
@endsection

@section('content')
  @php($isMe = $student->is(auth()->user()))
  <div class="panel mb">
    <div class="detail-hero" style="margin:0">
      <x-avatar :user="$student" size="xl" />
      <div style="flex:1;min-width:220px">
        <h2 style="margin-bottom:4px">{{ $student->name }}</h2>
        @if($student->reviews_received_count)
          <x-stars :rating="$student->reviews_received_avg_rating" />
          <span class="small mu">{{ number_format($student->reviews_received_avg_rating, 1) }} · {{ $student->reviews_received_count }} {{ \Illuminate\Support\Str::plural('review', $student->reviews_received_count) }}</span>
        @else
          <span class="small mu">No reviews yet</span>
        @endif
        <p class="mu mt break" style="white-space:pre-line">{{ $student->bio ?: 'This student has not written a bio yet.' }}</p>
        <p class="xs mu mt">Member since {{ $student->created_at->format('F Y') }}</p>
      </div>
      @if($isMe)
        <a class="b by" href="{{ route('profile.edit') }}"><i class="fa-solid fa-pen"></i>Edit profile</a>
      @endif
    </div>
  </div>

  <div class="cols-3 mb">
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-toolbox"></i> Teaches</h3></div>
      <div class="chips">
        @forelse($known as $us)<span class="chipx teach">{{ $us->skill->name }} <small>{{ $us->proficiency_level }}</small></span>@empty<span class="mu small">—</span>@endforelse
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-graduation-cap"></i> Wants to learn</h3></div>
      <div class="chips">
        @forelse($wanted as $us)<span class="chipx">{{ $us->skill->name }}</span>@empty<span class="mu small">—</span>@endforelse
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-clock"></i> Availability</h3></div>
      @forelse($availability as $slot)
        <div class="small" style="margin-bottom:6px"><b>{{ $slot->dayName() }}</b> {{ $slot->timeRange() }} <span class="xs mu">{{ $slot->timezone }}</span></div>
      @empty
        <span class="mu small">Not shared yet.</span>
      @endforelse
    </div>
  </div>

  <div class="panel mb">
    <div class="panel-head"><h3><i class="fa-solid fa-bullhorn"></i> Active listings ({{ $listings->count() }})</h3></div>
    @if($listings->isEmpty())
      <p class="mu small">No active listings right now.</p>
    @else
      <div class="list">
        @foreach($listings as $listing)
          <div class="list-item">
            <x-badge :status="$listing->listing_type" />
            <div class="grow"><b class="truncate">{{ $listing->title }}</b><small>{{ $listing->skill->name }} · {{ $listing->skill->category->name }}</small></div>
            <a class="b by sm" href="{{ route('listings.show', $listing) }}">{{ $isMe ? 'View' : 'Request' }}</a>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="panel mb">
    <div class="panel-head"><h3><i class="fa-solid fa-star"></i> Reviews</h3></div>
    @forelse($reviews as $review)
      <div class="list-item" style="align-items:flex-start">
        <x-avatar :user="$review->reviewer" />
        <div class="grow">
          <b>{{ $review->reviewer->name }}</b> <x-stars :rating="$review->rating" />
          <p class="small mu break">{{ $review->comment ?: 'No comment.' }}</p>
          <small>{{ $review->created_at->diffForHumans() }}</small>
        </div>
      </div>
    @empty
      <p class="mu small">No reviews yet.</p>
    @endforelse
  </div>

  @unless($isMe)
    <details class="panel">
      <summary class="mu small" style="cursor:pointer"><i class="fa-solid fa-flag"></i> Report this student</summary>
      @include('partials.report-form', ['type' => 'user', 'id' => $student->id])
    </details>
  @endunless
@endsection
