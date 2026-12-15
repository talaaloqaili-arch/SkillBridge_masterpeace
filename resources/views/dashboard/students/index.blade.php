@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Explore Students')
@section('subtitle', 'Find peers whose strengths match your learning goals.')
@section('actions')
  <a class="b by" href="{{ route('students.matches') }}"><i class="fa-solid fa-wand-magic-sparkles"></i>AI Smart Matches</a>
@endsection

@section('content')
  <form class="toolbar" method="GET" action="{{ route('students.index') }}" role="search" data-no-loading>
    <label class="sr-only" for="q">Search students</label>
    <input id="q" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search by name or skill…" maxlength="100">
    <label class="sr-only" for="category">Category</label>
    <select id="category" name="category" class="inp" data-autosubmit>
      <option value="">All categories</option>
      @foreach($categories as $c)<option value="{{ $c->slug }}" @selected(($filters['category'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach
    </select>
    <label class="check small"><input type="checkbox" name="matches" value="1" @checked(request()->boolean('matches')) data-autosubmit> Two-way matches only</label>
    <button class="b by" type="submit" aria-label="Search students"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
    @if(array_filter($filters))<a class="b" href="{{ route('students.index') }}">Clear</a>@endif
  </form>

  @if($students->isEmpty())
    <x-empty icon="fa-users" title="No students found">
      @if(request()->boolean('matches'))
        No two-way matches yet. Make sure you've added skills you <a class="link" href="{{ route('my-skills.index') }}">teach</a> and <a class="link" href="{{ route('my-skills.learning') }}">want to learn</a>.
      @else
        Try a different search.
      @endif
    </x-empty>
  @else
    <div class="grid">
      @foreach($students as $student)
        <article class="card">
          <div class="um">
            <x-avatar :user="$student" size="lg" />
            <div>
              <h3 style="font-size:17px"><a href="{{ route('students.show', $student) }}">{{ $student->name }}</a></h3>
              @if($student->reviews_received_avg_rating)
                <x-stars :rating="$student->reviews_received_avg_rating" /> <span class="xs mu">{{ number_format($student->reviews_received_avg_rating, 1) }}</span>
              @else
                <span class="xs mu">New member</span>
              @endif
            </div>
          </div>
          @if($complementary->contains($student->id))
            <div class="match-flag"><i class="fa-solid fa-circle-check"></i> Two-way match with you</div>
          @endif
          <div>
            <div class="label xs mu mb" style="margin-bottom:6px">TEACHES</div>
            <div class="chips">
              @forelse($student->knownSkills->take(4) as $s)<span class="chipx teach">{{ $s->name }}</span>@empty<span class="xs mu">—</span>@endforelse
            </div>
          </div>
          <div>
            <div class="label xs mu" style="margin-bottom:6px">WANTS TO LEARN</div>
            <div class="chips">
              @forelse($student->wantedSkills->take(4) as $s)<span class="chipx">{{ $s->name }}</span>@empty<span class="xs mu">—</span>@endforelse
            </div>
          </div>
          <div class="cf"><span>Joined {{ $student->created_at->format('M Y') }}</span><a class="b by sm" href="{{ route('students.show', $student) }}">View profile</a></div>
        </article>
      @endforeach
    </div>
    {{ $students->links() }}
  @endif
@endsection
