<section class="wrap skill-explore" id="explore" data-nav-section="explore">
  <div class="skill-explore__inner">
    <div class="skill-explore-heading">
      <span class="tag" data-reveal="up">Skill catalog</span>
      <h2 data-reveal="up" data-reveal-delay="70">Explore Skills</h2>
      <p class="mu" data-reveal="up" data-reveal-delay="140">Choose a category to explore skills and connect with peers.</p>
    </div>

    @if($categories->isNotEmpty())
      <ul class="skill-category-grid" aria-label="Skill categories">
        @foreach($categories as $category)
          <li>
            <a class="skill-category-card" href="{{ route('skills.categories.show', ['categorySlug' => $category->slug]) }}" data-reveal="up" data-reveal-delay="{{ min($loop->index * 45, 225) }}">
              <span class="skill-category-card__icon" aria-hidden="true"><i class="fa-solid {{ $category->icon() }}"></i></span>
              <span class="skill-category-card__body">
                <strong>{{ $category->name }}</strong>
                <small>{{ $category->skills_count }} {{ \Illuminate\Support\Str::plural('skill', $category->skills_count) }}</small>
              </span>
              <i class="fa-solid fa-arrow-up-right-from-square skill-category-card__arrow" aria-hidden="true"></i>
            </a>
          </li>
        @endforeach
      </ul>
    @else
      <x-empty icon="fa-layer-group" title="No skill categories available">
        New categories will appear here as soon as skills are added.
      </x-empty>
    @endif
  </div>
</section>
