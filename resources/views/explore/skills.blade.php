  <section class="wrap" id="explore" data-nav-section="explore">
    <span class="tag" data-reveal="up">Explore Skills</span>
    <h2 data-reveal="up" data-reveal-delay="70">Every skill our community shares.</h2>
    <p class="mu" data-reveal="up" data-reveal-delay="140">Browse the skill catalog by category. Pick a skill to see who is offering or looking for it.</p>

    <form class="toolbar mt" method="GET" action="{{ route('home') }}#explore" role="search" data-no-loading data-reveal="up">
      <label class="sr-only" for="exploreSkillSearch">Search skills</label>
      <input id="exploreSkillSearch" name="q" class="inp" value="{{ $search }}" placeholder="Search skills, e.g. Python, Figma, Spanish…" maxlength="100">
      <button class="b by" type="submit" aria-label="Search skills"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
      @if($search)<a class="b" href="{{ route('home') }}#explore">Clear</a>@endif
    </form>

    @forelse($exploreCategories as $category)
      <div class="skill-cat" data-reveal="up">
        <h3><span class="ic" style="margin:0;width:40px;height:40px"><i class="fa-solid {{ $category->icon() }}"></i></span>{{ $category->name }}</h3>
        @if($category->description)<p class="mu small mb">{{ $category->description }}</p>@endif
        <div class="skill-tiles">
          @foreach($category->skills as $skill)
            <a class="skill-tile" href="{{ route('home', ['skill' => $skill->slug]) }}#listings" data-reveal="up" data-reveal-delay="{{ min($loop->index * 45, 225) }}">
              <span><b>{{ $skill->name }}</b>@if($skill->description)<br><small class="mu">{{ \Illuminate\Support\Str::limit($skill->description, 60) }}</small>@endif</span>
              <span class="badge {{ $skill->listings_count ? 'badge-yellow' : '' }}">{{ $skill->listings_count }}</span>
            </a>
          @endforeach
        </div>
      </div>
    @empty
      <x-empty icon="fa-magnifying-glass" title="No skills found">
        @if($search) Nothing matches “{{ $search }}”. Try a different keyword. @else The skill catalog is empty. @endif
      </x-empty>
    @endforelse
  </section>
