@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Skill Listings')
@section('subtitle', 'Moderate offers and requests published by students.')

@section('content')
  <div id="listingManager"
       data-api-url="{{ url('/api/listings') }}"
       data-listing-url="{{ route('listings.show', '__LISTING__') }}"
       data-current-page="{{ $listings->currentPage() }}"
       data-initial-listings="{{ $listings->getCollection()->map(fn ($listing) => [
         'id' => $listing->id,
         'title' => $listing->title,
         'status' => $listing->status,
         'exchanges_count' => $listing->exchanges_count,
       ])->values()->toJson() }}">
    <div id="listingsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <form class="toolbar" id="listingFilters" method="GET" action="{{ route('admin.listings.index') }}" role="search" data-no-loading>
      <label class="sr-only" for="listingSearch">Search listings</label>
      <input id="listingSearch" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search title, skill or owner…">
      <label class="sr-only" for="listingTypeFilter">Type</label>
      <select id="listingTypeFilter" name="type" class="inp">
        <option value="">All types</option>
        <option value="offer" @selected(($filters['type'] ?? '') === 'offer')>Offers</option>
        <option value="request" @selected(($filters['type'] ?? '') === 'request')>Requests</option>
      </select>
      <label class="sr-only" for="listingStatusFilter">Status</label>
      <select id="listingStatusFilter" name="status" class="inp">
        <option value="">Any status</option>
        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
      </select>
      <button class="b by" type="submit">Filter</button>
    </form>

    <section class="panel" aria-labelledby="listingsHeading">
      <div class="panel-head">
        <h3 id="listingsHeading"><i class="fa-solid fa-bullhorn"></i> Student listings</h3>
        <span id="listingsCount" class="small mu">{{ $listings->total() }} listings</span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Listing</th><th>Owner</th><th>Type</th><th>Status</th><th>Exchanges</th><th>Actions</th></tr></thead>
          <tbody id="listingsTable">
            @forelse($listings as $listing)
              <tr>
                <td><a class="strong" href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a><br><span class="xs mu">{{ $listing->skill->name }} · {{ $listing->created_at->format('M j, Y') }}</span></td>
                <td>{{ $listing->user->name }}</td>
                <td>{{ ucfirst($listing->listing_type) }}</td>
                <td>{{ ucfirst($listing->status) }}</td>
                <td>{{ $listing->exchanges_count }}</td>
                <td><div class="actions listing-admin-actions">
                  <button class="b sm listing-action-icon listing-action-toggle {{ $listing->isActive() ? 'is-active' : 'is-inactive' }}" type="button" data-toggle-listing="{{ $listing->id }}" aria-label="{{ $listing->isActive() ? 'Deactivate' : 'Activate' }} {{ $listing->title }}" title="{{ $listing->isActive() ? 'Deactivate' : 'Activate' }}"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button>
                  <a class="b sm listing-action-icon" href="{{ route('listings.show', $listing) }}" aria-label="View listing {{ $listing->title }}" title="View listing"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                  <button class="b sm b-danger listing-action-icon" type="button" aria-label="Delete {{ $listing->title }}" title="Delete" data-delete-listing="{{ $listing->id }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div></td>
              </tr>
            @empty
              <tr><td colspan="6" class="mu">No listings found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <nav id="listingsPagination" class="cluster mt" aria-label="Listings pagination">{{ $listings->links() }}</nav>
    </section>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/listings.js') }}"></script>
  @endpush
@endsection
