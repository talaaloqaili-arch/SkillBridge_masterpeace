@extends('layouts.dashboard')
@section('eyebrow', 'AI learning roadmap')
@section('title', $roadmap->title)
@section('subtitle', $roadmap->description)
@section('actions')
  <a class="b sb-arrow-control sb-arrow-control--left" href="{{ route('roadmaps.index') }}"><x-animated-arrow direction="left" size="compact" />All roadmaps</a>
  <a class="b" href="{{ route('listings.browse', ['skill' => $roadmap->skill->slug]) }}"><i class="fa-solid fa-user-group"></i>Find a {{ $roadmap->skill->name }} partner</a>
  <form method="POST" action="{{ route('roadmaps.destroy', $roadmap) }}" data-confirm="Delete this roadmap?" data-confirm-label="Delete" data-danger>
    @csrf @method('DELETE')
    <button class="b b-danger" type="submit"><i class="fa-solid fa-trash"></i>Delete</button>
  </form>
@endsection

@section('content')
  <div class="cluster mb">
    <span class="badge"><i class="fa-solid {{ $roadmap->skill->category->icon() }}"></i> {{ $roadmap->skill->category->name }}</span>
    <span class="badge badge-yellow">{{ $roadmap->skill->name }}</span>
    @if($roadmap->current_level && $roadmap->target_level)
      <span class="badge">{{ ucfirst($roadmap->current_level) }} to {{ ucfirst($roadmap->target_level) }}</span>
    @endif
    @if($roadmap->duration_weeks)
      <span class="badge">{{ $roadmap->duration_weeks }} weeks · {{ $roadmap->hours_per_week }} hours/week</span>
    @endif
    <span class="xs mu">Created {{ $roadmap->created_at->format('M j, Y') }}</span>
  </div>

  @if($roadmap->goal)
    <div class="panel mb"><b>Learning goal:</b> {{ $roadmap->goal }}</div>
  @endif

  <ol class="timeline" style="max-width:820px">
    @foreach($roadmap->orderedSteps() as $step)
      <li class="tl-step">
        <span class="n">{{ $step['order'] ?? $loop->iteration }}</span>
        <div class="between">
          <h3>{{ $step['title'] ?? 'Step '.$loop->iteration }}</h3>
          @if(! empty($step['duration']))<span class="badge">{{ $step['duration'] }}</span>@endif
        </div>
        <p class="mu small break">{{ $step['description'] ?? '' }}</p>
        @if(! empty($step['resources']))
          <div class="chips mt">
            @foreach($step['resources'] as $resource)<span class="chipx"><i class="fa-solid fa-book"></i> {{ $resource }}</span>@endforeach
          </div>
        @endif
      </li>
    @endforeach
  </ol>
@endsection
