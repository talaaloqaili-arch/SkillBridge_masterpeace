@if ($paginator->hasPages())
  @php($landingListings = $landingListings ?? false)
  <nav class="pager{{ $landingListings ? ' pager--landing' : '' }}" role="navigation" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span class="off sb-arrow-control sb-arrow-control--left{{ $landingListings ? ' pager-arrow' : '' }}" aria-disabled="true" @if($landingListings) aria-label="Previous page" @endif>
        <x-animated-arrow direction="left" />
      </span>
    @else
      <a class="sb-arrow-control sb-arrow-control--left{{ $landingListings ? ' pager-arrow' : '' }}" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">
        <x-animated-arrow direction="left" />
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
      <a class="sb-arrow-control sb-arrow-control--right{{ $landingListings ? ' pager-arrow' : '' }}" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">
        <x-animated-arrow direction="right" />
      </a>
    @else
      <span class="off sb-arrow-control sb-arrow-control--right{{ $landingListings ? ' pager-arrow' : '' }}" aria-disabled="true" @if($landingListings) aria-label="Next page" @endif>
        <x-animated-arrow direction="right" />
      </span>
    @endif
  </nav>
@endif
