@extends('layouts.app')
@section('title', 'Student Skill-Exchange Community')

@section('content')
  <section class="wrap hero" id="home" data-nav-section="home">
    <div>
      <div class="tag" data-reveal="up">Made for curious students</div>
      <h1 data-reveal="up" data-reveal-delay="80">Share Your <span class="hero-accent">Skills.</span><br>Learn Something New.</h1>
      <p class="mu" data-reveal="up" data-reveal-delay="160">
        Meet university students who want to learn what you know. Swap practical skills,
        build your confidence, and grow together—one exchange at a time.
      </p>
      <div class="row" data-reveal="up" data-reveal-delay="240">
        <a class="b by lg" href="#listings">Browse skill listings <i class="fa-solid fa-arrow-right"></i></a>
        <a class="b lg" href="#how-it-works">How it works</a>
      </div>
      <div class="stat-strip" aria-label="Community statistics" data-reveal="up" data-reveal-delay="320">
        <div><b data-count-up="{{ $stats['students'] }}">{{ $stats['students'] }}</b><span>Active students</span></div>
        <div><b data-count-up="{{ $stats['listings'] }}">{{ $stats['listings'] }}</b><span>Open listings</span></div>
        <div><b data-count-up="{{ $stats['exchanges'] }}">{{ $stats['exchanges'] }}</b><span>Skill exchanges</span></div>
      </div>
    </div>
    <figure class="hv" data-reveal="right" data-reveal-delay="140">
      <span class="chip c1"><i class="fa-solid fa-code"></i>Python</span>
      <span class="chip c2"><i class="fa-solid fa-pen-ruler"></i>Figma</span>
      <span class="sw"><i class="fa-solid fa-right-left"></i></span>
      <img src="{{ asset('images/skillbridge-hero-illustration.jpg') }}" alt="Two students sharing skills across a glowing bridge" fetchpriority="high">
      <figcaption>Different strengths. A shared way forward.</figcaption>
    </figure>
    <div class="hero-benefits" aria-label="SkillBridge benefits" data-reveal="up" data-reveal-delay="220">
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-chalkboard-user"></i></span>
        <div><b>Peer instruction</b><small>Learn from fellow students</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-coins"></i></span>
        <div><b>Fair skill credits</b><small>Teach to earn, learn to spend</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-clock"></i></span>
        <div><b>Learn at your pace</b><small>Sessions that fit your schedule</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-people-group"></i></span>
        <div><b>Community support</b><small>Grow together, skill by skill</small></div>
      </div>
    </div>
  </section>

  @include('explore.skills')

  <section class="wrap quick-search" id="quick-search" data-nav-section="explore">
    <span class="tag" data-reveal="up">Discover the community</span>
    <h2 data-reveal="up" data-reveal-delay="70">What would you like to learn?</h2>
    <form class="quick-search-form" method="GET" action="{{ route('home') }}#listings" role="search" data-no-loading data-reveal="up" data-reveal-delay="140">
      <label class="sr-only" for="homeSkillSearch">Search skills and topics</label>
      <input id="homeSkillSearch" name="q" class="inp" placeholder="Try Python programming..." maxlength="100" data-rotating-placeholder>
      <button class="b by" type="submit" aria-label="Search skills"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
    </form>
    @if($categories->isNotEmpty())
      <div class="category-carousel" data-category-carousel data-reveal="up" data-reveal-delay="220" role="group" aria-label="Popular categories">
        <button class="b sm category-carousel__arrow" type="button" data-category-step="-1" aria-label="Show previous categories" aria-controls="popularCategoryTrack" hidden>
          <span aria-hidden="true">&larr;</span>
        </button>
        <div class="tabs category-carousel__track" id="popularCategoryTrack" data-category-track>
          @foreach($categories as $category)
            <a class="tab" href="{{ route('home', ['category' => $category->slug]) }}#listings" data-reveal="up" data-reveal-delay="{{ min($loop->index * 45, 270) }}">
              <span class="quick-search__pill-icon" aria-hidden="true"><i class="fa-solid {{ $category->icon() }}"></i></span>
              <span>{{ $category->name }}</span>
            </a>
          @endforeach
        </div>
        <button class="b sm category-carousel__arrow" type="button" data-category-step="1" aria-label="Show more categories" aria-controls="popularCategoryTrack" hidden>
          <span aria-hidden="true">&rarr;</span>
        </button>
      </div>
    @endif
  </section>

  @include('explore.listings')

  @include('pages.how')

  @include('pages.about')

  <section class="concept community-section" id="community" data-nav-section="about">
    <div class="community-section__inner">
      <div class="community-section__copy" data-reveal="left">
        <span class="tag">A little give. A lot of growth.</span>
        <h2>I teach what I know,<br>and I learn what I need.</h2>
      </div>
      <div class="cbox" data-reveal="right" data-reveal-delay="100">
        <p class="mu">
          You don’t have to be an expert to have something worth sharing. Bring a skill,
          a little curiosity, and a willingness to help someone else.
        </p>
        <div class="pills">
          <div class="pill">Your Python</div>
          <span aria-hidden="true"><i class="fa-solid fa-right-left"></i></span>
          <div class="pill">Their Figma</div>
        </div>
      </div>
    </div>
  </section>

  <section class="alt ai-promo" id="ai-learning" data-nav-section="about">
    <div class="wrap ai-promo__inner">
      <span class="tag" data-reveal="up">Learn with AI</span>
      <h2 data-reveal="up" data-reveal-delay="70">A learning partner for your next step.</h2>
      <p class="mu" data-reveal="up" data-reveal-delay="140">Generate a step-by-step learning roadmap for any skill, saved to your dashboard — or ask the local AI assistant a question.</p>
      <div class="row ai-promo__actions" data-reveal="up" data-reveal-delay="210">
        <a class="b by lg" href="{{ auth()->check() ? route('roadmaps.index') : route('register') }}">Create a roadmap <i class="fa-solid fa-arrow-right"></i></a>
        <a class="b lg" href="{{ route('assistant') }}">Open AI Assistant</a>
      </div>
    </div>
  </section>

  @include('pages._join')
@endsection
