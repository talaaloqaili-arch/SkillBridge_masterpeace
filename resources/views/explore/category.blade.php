@extends('layouts.app')
@section('title', $category->name.' Skills')

@section('content')
  @php
    $skillIcons = [
      'python' => 'fa-brands fa-python',
      'javascript' => 'fa-brands fa-js',
      'php' => 'fa-brands fa-php',
      'java' => 'fa-brands fa-java',
      'figma' => 'fa-brands fa-figma',
      'excel' => 'fa-solid fa-table-cells-large',
      'power-bi' => 'fa-solid fa-chart-column',
      'statistics' => 'fa-solid fa-chart-line',
      'user-research' => 'fa-solid fa-users',
      'brand-identity' => 'fa-solid fa-palette',
      'social-media-marketing' => 'fa-solid fa-hashtag',
      'seo' => 'fa-solid fa-magnifying-glass',
      'copywriting' => 'fa-solid fa-pen-nib',
      'english-conversation' => 'fa-solid fa-comments',
      'arabic' => 'fa-solid fa-language',
      'french' => 'fa-solid fa-language',
      'premiere-pro' => 'fa-solid fa-film',
      'capcut' => 'fa-solid fa-scissors',
      'motion-graphics' => 'fa-solid fa-wand-magic-sparkles',
    ];
  @endphp

  <section class="category-page">
    <nav class="category-breadcrumb" aria-label="Breadcrumb" data-reveal="up">
      <ol>
        <li><a href="{{ route('home') }}#home">Home</a></li>
        <li><a href="{{ route('home') }}#explore">Skills</a></li>
        <li aria-current="page">{{ $category->name }}</li>
      </ol>
    </nav>

    <div class="category-page__header" data-reveal="up" data-reveal-delay="60">
      <span class="category-page__icon" aria-hidden="true"><i class="fa-solid {{ $category->icon() }}"></i></span>
      <div class="category-page__intro">
        <span class="tag">Skill category</span>
        <h1>{{ $category->name }}</h1>
        <p class="mu">{{ $category->description ?: 'Choose a skill to find students who can teach it or are looking to learn.' }}</p>
        <span class="category-page__count">{{ $category->skills->count() }} {{ \Illuminate\Support\Str::plural('skill', $category->skills->count()) }}</span>
      </div>
      <a class="b category-page__back sb-arrow-control sb-arrow-control--left" href="{{ route('home') }}#explore"><x-animated-arrow direction="left" size="compact" />Back to Categories</a>
    </div>

    <form class="category-skill-search" method="GET" action="{{ route('skills.categories.show', ['categorySlug' => $category->slug]) }}" role="search" data-reveal="up" data-reveal-delay="100">
      <label class="sr-only" for="categorySkillSearch">Search skills in {{ $category->name }}</label>
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input id="categorySkillSearch" name="q" type="search" value="{{ $search }}" class="inp" placeholder="Search skills in {{ $category->name }}..." maxlength="100">
      <button class="b by sb-arrow-control sb-arrow-control--right" type="submit" aria-label="Search skills"><x-animated-arrow direction="right" /></button>
      @if($search)
        <a class="b" href="{{ route('skills.categories.show', ['categorySlug' => $category->slug]) }}">Clear</a>
      @endif
    </form>

    <div class="category-page__section-heading" data-reveal="up" data-reveal-delay="140">
      <h2>Skills</h2>
      <span class="mu small">{{ $category->skills->count() }} {{ \Illuminate\Support\Str::plural('result', $category->skills->count()) }}</span>
    </div>

    @if($category->skills->isEmpty())
      <x-empty icon="fa-magnifying-glass" title="No skills found">
        @if($search)
          No skills in {{ $category->name }} match “{{ $search }}”. Try another search.
        @else
          This category does not have any skills yet.
        @endif
        <x-slot:action>
          <div class="row center mt">
            @if($search)
              <a class="b" href="{{ route('skills.categories.show', ['categorySlug' => $category->slug]) }}">Clear search</a>
            @endif
            <a class="b by" href="{{ route('home') }}#explore">Back to Categories</a>
          </div>
        </x-slot:action>
      </x-empty>
    @else
      <ul class="category-skill-grid" aria-label="{{ $category->name }} skills">
        @foreach($category->skills as $skill)
          @php($icon = $skillIcons[$skill->slug] ?? 'fa-solid '.$category->icon())
          <li>
            <a class="category-skill-card sb-arrow-control sb-arrow-control--right" href="{{ route('home', ['skill' => $skill->slug]) }}#listings" data-reveal="up" data-reveal-delay="{{ min($loop->index * 45, 225) }}">
              <span class="category-skill-card__icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
              <span class="category-skill-card__body">
                <strong>{{ $skill->name }}</strong>
                @if($skill->description)<small>{{ $skill->description }}</small>@endif
                <span class="category-skill-card__learners">{{ $skill->learners_count }} {{ \Illuminate\Support\Str::plural('available learner', $skill->learners_count) }}</span>
              </span>
              <x-animated-arrow direction="right" size="compact" class="category-skill-card__arrow" />
            </a>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endsection
