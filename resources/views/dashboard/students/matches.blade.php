@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'AI Smart Matches')
@section('subtitle', 'Find students who complement your skills and learning goals.')
@section('actions')
  <a class="b sm" href="{{ route('students.matches') }}"><i class="fa-solid fa-rotate"></i>Refresh</a>
  <a class="b sm" href="{{ route('students.index') }}"><i class="fa-solid fa-users"></i>All students</a>
@endsection

@section('content')
  <form class="smart-match-filters" method="GET" action="{{ route('students.matches') }}" role="search">
    <div class="smart-match-filters__grid">
    <div class="field smart-match-filter-field">
      <label for="match-category">Category</label>
      <select id="match-category" name="category_id" class="inp">
        <option value="">All categories</option>
        @foreach($categories as $category)
          <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field smart-match-filter-field">
      <label for="match-skill">Specific skill</label>
      <select id="match-skill" name="skill_id" class="inp">
        <option value="">All skills</option>
        @foreach($skills as $skill)
          <option value="{{ $skill->id }}" @selected((string) ($filters['skill_id'] ?? '') === (string) $skill->id)>{{ $skill->name }} · {{ $skill->category->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field smart-match-filter-field">
      <label for="match-score">Minimum compatibility</label>
      <select id="match-score" name="min_score" class="inp">
        <option value="">Any score</option>
        @foreach([40, 60, 80] as $score)
          <option value="{{ $score }}" @selected((string) ($filters['min_score'] ?? '') === (string) $score)>{{ $score }}% or higher</option>
        @endforeach
      </select>
    </div>
    <div class="field smart-match-filter-field">
      <label for="match-level">Teaching level</label>
      <select id="match-level" name="proficiency_level" class="inp">
        <option value="">Any level</option>
        @foreach(['beginner', 'intermediate', 'advanced', 'expert'] as $level)
          <option value="{{ $level }}" @selected(($filters['proficiency_level'] ?? '') === $level)>{{ ucfirst($level) }}</option>
        @endforeach
      </select>
    </div>
    <div class="field smart-match-filter-field">
      <label for="match-sort">Sort by</label>
      <select id="match-sort" name="sort" class="inp">
        <option value="best" @selected(($filters['sort'] ?? 'best') === 'best')>Best matches</option>
        <option value="compatibility" @selected(($filters['sort'] ?? '') === 'compatibility')>Highest compatibility</option>
        <option value="recent" @selected(($filters['sort'] ?? '') === 'recent')>Recently active</option>
      </select>
    </div>
    </div>
    <div class="smart-match-filters__actions">
      <label class="check small"><input type="checkbox" name="mutual_only" value="1" @checked(request()->boolean('mutual_only'))> Two-way matches only</label>
      <div class="smart-match-filters__buttons">
        @if($filters)<a class="b sm" href="{{ route('students.matches') }}">Clear</a>@endif
        <button class="b by sm" type="submit" data-loading-text="Finding matches…"><i class="fa-solid fa-filter"></i>Apply filters</button>
      </div>
    </div>
  </form>

  @if($matches->isEmpty())
    <x-empty icon="fa-wand-magic-sparkles" title="No compatible matches found">
      Add active skills you teach and want to learn, or change your filters to discover more students.
      <a class="link" href="{{ route('my-skills.index') }}">Update my skills</a>
    </x-empty>
  @else
    <div class="grid smart-match-grid">
      @foreach($matches as $match)
        @include('dashboard.students._match-card', ['match' => $match, 'myOfferings' => $myOfferings])
      @endforeach
    </div>
  @endif
@endsection
