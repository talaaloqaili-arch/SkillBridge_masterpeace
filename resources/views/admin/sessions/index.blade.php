@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Sessions')
@section('subtitle', 'Review session requests and track accepted, completed or cancelled sessions.')

@section('content')
  <form class="toolbar" method="GET" action="{{ route('admin.sessions.index') }}" role="search">
    <label class="sr-only" for="sessionStatus">Session status</label>
    <select id="sessionStatus" name="status" class="inp">
      <option value="">All statuses</option>
      @foreach(\App\Models\ExchangeSession::STATUSES as $status)
        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
      @endforeach
    </select>
    <button class="b by" type="submit">Filter</button>
  </form>

  <section class="panel" aria-labelledby="sessionsHeading">
    <div class="panel-head">
      <h3 id="sessionsHeading"><i class="fa-solid fa-calendar-check"></i> Skill sessions</h3>
      <span class="small mu">{{ $sessions->total() }} sessions</span>
    </div>
    <div class="table-wrap admin-sessions-table-wrap" role="region" aria-label="Sessions table">
      <table class="table admin-sessions-table">
        <colgroup>
          <col class="admin-sessions-column-when">
          <col class="admin-sessions-column-skill">
          <col class="admin-sessions-column-participants">
          <col class="admin-sessions-column-exchange">
          <col class="admin-sessions-column-status">
          <col class="admin-sessions-column-actions">
        </colgroup>
        <thead>
          <tr>
            <th scope="col">When</th>
            <th scope="col">Skill</th>
            <th scope="col">Learner → Provider</th>
            <th scope="col">Exchange</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($sessions as $session)
            <tr>
              <td class="admin-sessions-when" data-label="When">
                <time class="admin-sessions-date" datetime="{{ $session->scheduled_at->toIso8601String() }}">{{ $session->scheduled_at->format('M j, Y') }}</time>
                <span class="admin-sessions-time">{{ $session->scheduled_at->format('g:i A') }}</span>
                <span class="admin-sessions-duration">Duration: {{ $session->duration_minutes }} min</span>
              </td>
              <td class="admin-sessions-skill" data-label="Skill">{{ $session->skill?->name ?? '—' }}</td>
              <td data-label="Learner → Provider">
                <div class="admin-sessions-participants">
                  <span>{{ $session->learner?->name ?? 'Deleted user' }}</span>
                  <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                  <span>{{ $session->teacher?->name ?? 'Deleted user' }}</span>
                </div>
              </td>
              <td class="admin-sessions-exchange" data-label="Exchange">{{ $session->exchange?->listing?->title ?? '—' }}</td>
              <td data-label="Status"><x-badge :status="$session->status" /></td>
              <td class="admin-sessions-action-cell" data-label="Actions"><a class="b sm admin-sessions-review" href="{{ route('admin.sessions.show', $session) }}">Review</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="mu">No sessions found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <nav class="cluster mt" aria-label="Session pagination">{{ $sessions->links() }}</nav>
  </section>
@endsection
