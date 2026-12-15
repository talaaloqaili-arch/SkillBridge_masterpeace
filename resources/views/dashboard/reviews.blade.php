@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Reviews')
@section('subtitle', 'Feedback from completed exchanges.')

@section('content')
  <div class="stats">
    <x-stat icon="fa-star" label="Average rating" :value="$average ? $average.' / 5' : '—'" />
    <x-stat icon="fa-comment" label="Reviews received" :value="$received->total()" />
    <x-stat icon="fa-pen" label="Reviews written" :value="$written->total()" />
    <x-stat icon="fa-hourglass-half" label="Waiting for your review" :value="$toReview->total()" />
  </div>

  @if($toReview->count())
    <div class="panel mb">
      <div class="panel-head"><h3><i class="fa-solid fa-hourglass-half"></i> Waiting for your review</h3></div>
      @foreach($toReview as $exchange)
        <div class="list-item">
          <div class="grow"><b class="truncate">{{ $exchange->listing->title }}</b><small>with {{ $exchange->otherParticipant(auth()->user())->name }}</small></div>
          <a class="b by sm" href="{{ route('exchanges.show', $exchange) }}#reviews">Write review</a>
        </div>
      @endforeach
      @if($toReview->hasPages()){{ $toReview->links() }}@endif
    </div>
  @endif

  <div class="cols">
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-inbox"></i> Received</h3></div>
      @forelse($received as $review)
        <div class="list-item" style="align-items:flex-start">
          <x-avatar :user="$review->reviewer" />
          <div class="grow">
            <b>{{ $review->reviewer->name }}</b> <x-stars :rating="$review->rating" />
            <p class="small mu break">{{ $review->comment ?: 'No comment.' }}</p>
            <small>{{ $review->exchange->listing->title }} · {{ $review->created_at->diffForHumans() }}</small>
          </div>
        </div>
      @empty
        <x-empty icon="fa-star" title="No reviews yet">Complete an exchange and your partner can review you.</x-empty>
      @endforelse
      @if($received->hasPages()){{ $received->links() }}@endif
    </div>
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-pen"></i> Written by you</h3></div>
      @forelse($written as $review)
        <div class="list-item" style="align-items:flex-start">
          <x-avatar :user="$review->reviewee" />
          <div class="grow">
            <b>{{ $review->reviewee->name }}</b> <x-stars :rating="$review->rating" />
            <p class="small mu break">{{ $review->comment ?: 'No comment.' }}</p>
            <small>{{ $review->exchange->listing->title }} · {{ $review->created_at->diffForHumans() }}</small>
          </div>
        </div>
      @empty
        <p class="mu small">You haven't written any reviews yet.</p>
        @if($toReview->count())
          <a class="b by sm" href="{{ route('exchanges.show', $toReview->first()) }}#reviews">Write your first review</a>
        @elseif($toReview->total())
          <a class="b by sm" href="{{ route('reviews.index', ['to_review_page' => 1]) }}">Find an exchange to review</a>
        @else
          <p class="mu small">You can write a review after you complete an exchange.</p>
          <a class="b by sm" href="{{ route('exchanges.active') }}">View your exchanges</a>
        @endif
      @endforelse
      @if($written->hasPages()){{ $written->links() }}@endif
    </div>
  </div>
@endsection
