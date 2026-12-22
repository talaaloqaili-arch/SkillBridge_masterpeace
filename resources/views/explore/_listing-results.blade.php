@if($listings->isEmpty())
  <x-empty icon="fa-magnifying-glass" title="No listings match your search">
    Try another keyword or category — or share your own skill!
    <x-slot:action>
      <a class="b by" href="{{ auth()->check() ? route('listings.create') : route('register') }}"><i class="fa-solid fa-plus"></i>Share a skill</a>
    </x-slot:action>
  </x-empty>
@else
  <div class="mu small" data-reveal="up">{{ $listings->total() }} {{ \Illuminate\Support\Str::plural('listing', $listings->total()) }} found</div>
  <x-listing-carousel label="Listing results" track-id="listingResultsTrack">
    @foreach($listings as $listing)
      <x-listing-card :listing="$listing" :show-review="true" data-reveal="up" data-reveal-delay="{{ min($loop->index * 70, 280) }}" />
    @endforeach
  </x-listing-carousel>
@endif
