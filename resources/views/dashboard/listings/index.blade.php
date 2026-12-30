@extends('layouts.dashboard')
@section('eyebrow', 'My skills')
@section('title', 'My Skill Listings')
@section('subtitle', 'Publish offers (skills you teach) and requests (skills you are looking for).')
@section('actions')
  <a class="b by" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>New listing</a>
@endsection

@section('content')
  @if($listings->isEmpty())
    <x-empty icon="fa-bullhorn" title="You have no listings yet">
      Create an offer to teach a skill, or a request to find someone who can teach you.
      <x-slot:action><a class="b by" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>Create your first listing</a></x-slot:action>
    </x-empty>
  @else
    <div class="table-wrap my-listings-table-wrap">
      <table class="table my-listings-table" role="table" aria-label="My skill listings">
        <colgroup>
          <col class="my-listings-column-title">
          <col class="my-listings-column-type">
          <col class="my-listings-column-status">
          <col class="my-listings-column-exchanges">
          <col class="my-listings-column-updated">
          <col class="my-listings-column-actions">
        </colgroup>
        <thead role="rowgroup">
          <tr role="row">
            <th scope="col" role="columnheader">Listing</th>
            <th scope="col" role="columnheader">Type</th>
            <th scope="col" role="columnheader">Status</th>
            <th scope="col" role="columnheader">Exchanges</th>
            <th scope="col" role="columnheader">Updated</th>
            <th scope="col" role="columnheader">Actions</th>
          </tr>
        </thead>
        <tbody role="rowgroup">
          @foreach($listings as $listing)
            <tr role="row">
              <td class="my-listings-title-cell" role="cell" data-label="Listing">
                <a class="strong my-listings-title" href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a>
                <span class="xs mu my-listings-skill">{{ $listing->skill->name }} · {{ $listing->skill->category->name }}</span>
              </td>
              <td class="my-listings-type" role="cell" data-label="Type"><x-badge :status="$listing->listing_type" /></td>
              <td class="my-listings-status" role="cell" data-label="Status"><x-badge :status="$listing->status" /></td>
              <td class="my-listings-exchanges" role="cell" data-label="Exchanges">
                {{ $listing->exchanges_count }}
                @if($listing->pending_count)<a class="badge badge-yellow" href="{{ route('exchanges.requests') }}">{{ $listing->pending_count }} pending</a>@endif
              </td>
              <td class="xs mu my-listings-updated" role="cell" data-label="Updated">{{ $listing->updated_at->diffForHumans() }}</td>
              <td role="cell" data-label="Actions">
                <div class="my-listings-actions">
                  <form class="my-listings-toggle" method="POST" action="{{ route('listings.toggle', $listing) }}" data-no-loading>
                    @csrf @method('PATCH')
                    <button class="b sm listing-action-icon listing-action-toggle {{ $listing->isActive() ? 'is-active' : 'is-inactive' }}" type="submit" aria-label="{{ $listing->isActive() ? 'Deactivate' : 'Activate' }} {{ $listing->title }}" title="{{ $listing->isActive() ? 'Deactivate' : 'Activate' }}">
                      <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    </button>
                  </form>
                  <a class="b sm listing-action-icon my-listings-icon-action" href="{{ route('listings.edit', $listing) }}" aria-label="Edit {{ $listing->title }}" title="Edit listing"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                  <form class="my-listings-delete" method="POST" action="{{ route('listings.destroy', $listing) }}" data-confirm="Delete “{{ $listing->title }}”? Listings with any exchange history cannot be deleted." data-confirm-title="Delete listing" data-confirm-label="Delete" data-danger>
                    @csrf @method('DELETE')
                    <button class="b sm b-danger listing-action-icon my-listings-icon-action" type="submit" aria-label="Delete {{ $listing->title }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($listings->hasPages()){{ $listings->links() }}@endif
  @endif
@endsection
