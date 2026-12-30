@props(['listing', 'match' => null, 'showReview' => false])
@php
  $coverImages = [
    'Laravel & React' => '01_laravel_react.png',
    'Python essentials — from first lines to a small project' => '02_python_essentials.png',
    'Design with Figma: wireframe to clickable prototype' => '03_figma_uiux.png',
    'Content that connects: plan a social campaign' => '04_digital_marketing.png',
    'Make sense of data with Excel' => '05_excel_data_analysis.png',
    'Conversational English practice' => '06_english_conversation.png',
    'Build your first Laravel app' => '07_laravel_app.png',
    'Looking for a Figma mentor' => '08_figma_mentor.png',
    'Need help with SEO for my side project' => '09_seo_marketing.png',
    'Want to learn PHP basics' => '10_php_basics.png',
    'Teach me Power BI dashboards' => '11_power_bi.png',
  ];
  $categoryCoverImages = [
    'programming' => '01_laravel_react.png',
    'react' => '01_laravel_react.png',
    'web-development' => '07_laravel_app.png',
    'uiux' => '03_figma_uiux.png',
    'uiux-design' => '03_figma_uiux.png',
    'digital-marketing' => '04_digital_marketing.png',
    'data-analysis' => '05_excel_data_analysis.png',
    'languages' => '06_english_conversation.png',
  ];
  $coverImage = $coverImages[$listing->title] ?? $categoryCoverImages[$listing->skill->category->slug] ?? null;
@endphp
<article {{ $attributes->merge(['class' => 'card listing-card']) }}>
  <div class="listing-cover" aria-hidden="true">
    @if($coverImage)
      <img src="{{ asset('images/cards/'.$coverImage) }}" alt="" loading="lazy" decoding="async">
    @else
      <i class="fa-solid {{ $listing->skill->category->icon() }}"></i>
    @endif
    <span>{{ $listing->skill->category->name }}</span>
    <b>SkillBridge</b>
  </div>
  <div class="cat">
    <span><i class="fa-solid {{ $listing->skill->category->icon() }}"></i> {{ $listing->skill->category->name }}</span>
    <x-badge :status="$listing->listing_type">{{ $listing->isOffer() ? 'Offering' : 'Looking for' }}</x-badge>
  </div>
  <h3><a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a></h3>
  @if($showReview)
    <div class="listing-card-review">
      @if($listing->user->reviews_received_count > 0)
        <div class="listing-card-review__rating">
          <x-stars :rating="$listing->user->reviews_received_avg_rating" />
          <span>{{ number_format((float) $listing->user->reviews_received_avg_rating, 1) }} / 5 · {{ $listing->user->reviews_received_count }} {{ \Illuminate\Support\Str::plural('review', $listing->user->reviews_received_count) }}</span>
        </div>
        @php($review = $listing->user->latestReviewReceived)
        <p class="listing-card-review__comment">{{ $review?->comment ?: 'No comment.' }}</p>
        @if($review?->reviewer)
          <small class="listing-card-review__reviewer">— {{ $review->reviewer->name }}</small>
        @endif
      @else
        <p class="listing-card-review__empty">No reviews yet.</p>
      @endif
    </div>
  @endif
  <p class="mu desc">{{ $listing->description }}</p>
  <div class="wants"><i class="fa-solid fa-tag"></i> {{ $listing->isOffer() ? 'TEACHES' : 'WANTS TO LEARN' }}: {{ $listing->skill->name }}</div>
  @if($match === 2)
    <div class="match-flag"><i class="fa-solid fa-circle-check"></i> Two-way match — they want a skill you know</div>
  @endif
  <div class="cf">
    <div class="um">
      <x-avatar :user="$listing->user" />
      <span>{{ $listing->user->name }}<br>{{ $listing->created_at->diffForHumans() }}</span>
    </div>
    <a class="b by sm" href="{{ route('listings.show', $listing) }}">View</a>
  </div>
</article>
