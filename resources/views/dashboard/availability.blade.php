@extends('layouts.dashboard')
@section('eyebrow', 'My skill listings')
@section('title', 'Listing availability')
@section('subtitle', 'A compact weekly view of your listing schedules.')

@section('content')
  @php($days = \App\Models\UserSkillListing::DAYS)
  <div class="panel availability-panel mb">
    <div class="panel-head">
      <h3><i class="fa-solid fa-calendar-week"></i> Weekly listing schedules</h3>
      <a class="b by sm" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>Add listing</a>
    </div>
    @unless($slots->isEmpty())
      <div class="availability-timezone"><i class="fa-solid fa-globe" aria-hidden="true"></i> Times shown in each listing’s timezone</div>
    @endunless
    @if($slots->isEmpty())
      <x-empty icon="fa-clock" title="No listing schedules yet">Create a skill listing to choose when you are available for an exchange.</x-empty>
    @else
      <div class="week">
        @foreach($days as $i => $day)
          <div class="day availability-day">
            <h4>{{ $day }}</h4>
            @forelse($slots->get($i, collect()) as $slot)
              <div class="slot availability-slot">
                <div class="availability-slot__copy">
                  <b title="{{ $slot->title }}">{{ $slot->title }}</b>
                  <span class="availability-slot__time">{{ $slot->timeRange() }}</span>
                </div>
                <a class="availability-slot__edit" href="{{ route('listings.edit', $slot) }}" aria-label="Edit schedule for {{ $slot->title }}" title="Edit schedule">
                  <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>
              </div>
            @empty
              <span class="availability-empty">No listings</span>
            @endforelse
          </div>
        @endforeach
      </div>
    @endif
    @if($availability->hasPages()){{ $availability->links() }}@endif
  </div>
@endsection
