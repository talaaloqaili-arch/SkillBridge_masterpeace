  <section class="wrap" id="listings" data-nav-section="listings">
    <span class="tag" data-reveal="up">Find Your Next Exchange</span>
    <h2 data-reveal="up" data-reveal-delay="70">{{ $currentSkill ? $currentSkill->name.' listings' : 'Your next skill starts with a peer.' }}</h2>
    <p class="mu" data-reveal="up" data-reveal-delay="140">Explore what students can share — and what they are looking for. Find something you want to learn, and something you can give in return.</p>

    <form class="toolbar mt" method="GET" action="{{ route('home') }}#listings" role="search" data-no-loading data-reveal="up">
      @if(! empty($filters['skill']))<input type="hidden" name="skill" value="{{ $filters['skill'] }}">@endif
      <label class="sr-only" for="listingSearch">Search listings</label>
      <input id="listingSearch" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search skills, topics, students..." maxlength="100">
      <label class="sr-only" for="listingCategory">Category</label>
      <select id="listingCategory" name="category" class="inp" data-autosubmit>
        <option value="">All categories</option>
        @foreach($listingCategories as $category)
          <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
        @endforeach
      </select>
      <label class="sr-only" for="listingType">Listing type</label>
      <select id="listingType" name="type" class="inp" data-autosubmit>
        <option value="">Offers &amp; requests</option>
        <option value="offer" @selected(($filters['type'] ?? '') === 'offer')>Offering to teach</option>
        <option value="request" @selected(($filters['type'] ?? '') === 'request')>Looking to learn</option>
      </select>
      <button class="b by" type="submit" aria-label="Search listings"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
      @if(array_filter($filters))<a class="b" href="{{ route('home') }}#listings">Clear filters</a>@endif
      @auth
        @unless(auth()->user()->isAdmin())
          <a class="b" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>Share a skill</a>
        @endunless
      @endauth
    </form>

    <div class="tabs" aria-label="Filter by category" data-reveal="up">
      <a href="{{ route('home', array_filter(['q' => $filters['q'] ?? null, 'type' => $filters['type'] ?? null])) }}#listings" @class(['tab', 'on' => empty($filters['category'])])>All skills</a>
      @foreach($listingCategories as $category)
        <a href="{{ route('home', array_filter(['q' => $filters['q'] ?? null, 'type' => $filters['type'] ?? null, 'category' => $category->slug])) }}#listings"
           @class(['tab', 'on' => ($filters['category'] ?? '') === $category->slug])>{{ $category->name }}</a>
      @endforeach
    </div>

    @if($listings->isEmpty())
      <x-empty icon="fa-magnifying-glass" title="No listings match your search">
        Try another keyword or category — or share your own skill!
        <x-slot:action>
          <a class="b by" href="{{ auth()->check() ? route('listings.create') : route('register') }}"><i class="fa-solid fa-plus"></i>Share a skill</a>
        </x-slot:action>
      </x-empty>
    @else
      <div class="mu small" data-reveal="up">{{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }} found</div>
      <div class="grid">
        @foreach($listings as $listing)
          <x-listing-card :listing="$listing" :show-review="true" data-reveal="up" data-reveal-delay="{{ min($loop->index * 70, 280) }}" />
        @endforeach
      </div>
      {{ $listings->links() }}
    @endif
  </section>
