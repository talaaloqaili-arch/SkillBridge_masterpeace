@if ($paginator->hasPages())
  @php($landingListings = $landingListings ?? false)
  <nav class="pager{{ $landingListings ? ' pager--landing' : '' }}" role="navigation" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span class="off{{ $landingListings ? ' pager-arrow' : '' }}" aria-disabled="true" @if($landingListings) aria-label="Previous page" @endif>
        @if($landingListings)<span aria-hidden="true">&larr;</span>@else<i class="fa-solid fa-chevron-left"></i>@endif
      </span>
    @else
      <a @if($landingListings) class="pager-arrow" @endif href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">
        @if($landingListings)<span aria-hidden="true">&larr;</span>@else<i class="fa-solid fa-chevron-left"></i>@endif
      </a>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <span class="off">{{ $element }}</span>
      @endif
      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <span class="on" aria-current="page">{{ $page }}</span>
          @else
            <a href="{{ $url }}">{{ $page }}</a>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a @if($landingListings) class="pager-arrow" @endif href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">
        @if($landingListings)<span aria-hidden="true">&rarr;</span>@else<i class="fa-solid fa-chevron-right"></i>@endif
      </a>
    @else
      <span class="off{{ $landingListings ? ' pager-arrow' : '' }}" aria-disabled="true" @if($landingListings) aria-label="Next page" @endif>
        @if($landingListings)<span aria-hidden="true">&rarr;</span>@else<i class="fa-solid fa-chevron-right"></i>@endif
      </span>
    @endif
  </nav>
@endif
