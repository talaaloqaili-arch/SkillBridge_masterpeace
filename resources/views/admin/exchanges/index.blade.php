@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Exchanges')
@section('subtitle', 'Every skill exchange on the platform.')

@section('content')
  <div id="exchangeManager"
       data-api-url="{{ url('/api/exchanges') }}"
       data-show-url="{{ route('admin.exchanges.show', '__EXCHANGE__') }}"
       data-current-page="{{ $exchanges->currentPage() }}">
    <div id="exchangesMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <form class="toolbar" id="exchangeFilters" method="GET" action="{{ route('admin.exchanges.index') }}" role="search" data-no-loading>
      <label class="sr-only" for="exchangeSearch">Search exchanges</label>
      <input id="exchangeSearch" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search listing or participants…">
      <label class="sr-only" for="exchangeStatusFilter">Status</label>
      <select id="exchangeStatusFilter" class="inp" name="status">
        <option value="">All statuses</option>
        @foreach(\App\Models\Exchange::STATUSES as $status)
          <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
        @endforeach
      </select>
      <button class="b by" type="submit">Filter</button>
    </form>

    <section class="panel" aria-labelledby="exchangesHeading">
      <div class="panel-head">
        <h3 id="exchangesHeading"><i class="fa-solid fa-right-left"></i> Skill exchanges</h3>
        <span id="exchangesCount" class="small mu">{{ $exchanges->total() }} exchanges</span>
      </div>
      <div class="table-wrap admin-exchanges-table-wrap" role="region" aria-label="Skill exchanges table">
        <table class="table admin-exchanges-table">
          <colgroup>
            <col class="admin-exchanges-column-id">
            <col class="admin-exchanges-column-listing">
            <col class="admin-exchanges-column-participants">
            <col class="admin-exchanges-column-status">
            <col class="admin-exchanges-column-sessions">
            <col class="admin-exchanges-column-messages">
            <col class="admin-exchanges-column-created">
            <col class="admin-exchanges-column-actions">
          </colgroup>
          <thead>
            <tr>
              <th scope="col">ID</th>
              <th scope="col">Listing</th>
              <th scope="col">Requester → Owner</th>
              <th scope="col">Status</th>
              <th scope="col">Sessions</th>
              <th scope="col">Messages</th>
              <th scope="col">Created</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody id="exchangesTable">
            @forelse($exchanges as $exchange)
              <tr>
                <td class="xs mu admin-exchanges-id" data-label="ID">{{ $exchange->id }}</td>
                <td class="admin-exchanges-listing" data-label="Listing">{{ $exchange->listing->title }}</td>
                <td data-label="Requester → Owner">
                  <div class="admin-exchanges-participants">
                    <span>{{ $exchange->requester->name }}</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    <span>{{ $exchange->recipient->name }}</span>
                  </div>
                </td>
                <td data-label="Status"><x-badge :status="$exchange->status">{{ \Illuminate\Support\Str::headline($exchange->status) }}</x-badge></td>
                <td class="admin-exchanges-count" data-label="Sessions">{{ $exchange->sessions_count }}</td>
                <td class="admin-exchanges-count" data-label="Messages">{{ $exchange->messages_count }}</td>
                <td class="admin-exchanges-created" data-label="Created">{{ $exchange->created_at->format('M j, Y') }}</td>
                <td class="admin-exchanges-action-cell" data-label="Actions"><a class="b sm admin-exchanges-view" href="{{ route('admin.exchanges.show', $exchange) }}">View</a></td>
              </tr>
            @empty
              <tr><td colspan="8" class="mu">No exchanges found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <nav id="exchangesPagination" class="cluster mt" aria-label="Exchanges pagination">{{ $exchanges->links() }}</nav>
    </section>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/exchanges.js') }}"></script>
  @endpush
@endsection
