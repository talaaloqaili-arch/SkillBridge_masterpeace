@props([
  'label' => 'Listings',
  'trackId' => 'listingCarouselTrack',
])

<div {{ $attributes->merge(['class' => 'listing-carousel']) }}
     data-listing-carousel
     data-overflow="false"
     role="region"
     aria-roledescription="carousel"
     aria-label="{{ $label }}">
  <button class="b sm listing-carousel__arrow listing-carousel__arrow--previous"
          type="button"
          data-listing-step="-1"
          aria-label="Previous {{ strtolower($label) }}"
          aria-controls="{{ $trackId }}"
          hidden>
    <span aria-hidden="true">&larr;</span>
  </button>
  <div class="listing-carousel__track"
       id="{{ $trackId }}"
       data-listing-track
       role="group"
       aria-label="{{ $label }}"
       tabindex="0">
    {{ $slot }}
  </div>
  <button class="b sm listing-carousel__arrow listing-carousel__arrow--next"
          type="button"
          data-listing-step="1"
          aria-label="Next {{ strtolower($label) }}"
          aria-controls="{{ $trackId }}"
          hidden>
    <span aria-hidden="true">&rarr;</span>
  </button>
</div>
