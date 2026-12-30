@php
  $me = auth()->user();
  $pendingReports = \App\Models\Report::where('status', 'pending')->count();
  $pendingCredits = \App\Models\CreditRequest::where('status', \App\Models\CreditRequest::PENDING)->count();
  $pendingSessions = \App\Models\ExchangeSession::where('status', \App\Models\ExchangeSession::PENDING)->count();
  $links = [
      ['admin.dashboard', 'fa-chart-simple', 'Statistics'],
      ['admin.users.index', 'fa-users-gear', 'Manage Users'],
      ['admin.categories.index', 'fa-layer-group', 'Categories'],
      ['admin.skills.index', 'fa-toolbox', 'Skills'],
      ['admin.listings.index', 'fa-bullhorn', 'Skill Listings'],
      ['admin.exchanges.index', 'fa-right-left', 'Exchanges', 'admin.exchanges.show'],
      ['admin.payments.index', 'fa-credit-card', 'Payments', 'admin.payments.show'],
      ['admin.sessions.index', 'fa-calendar-check', 'Sessions', 'admin.sessions.show', $pendingSessions],
      ['admin.reports.index', 'fa-flag', 'Reports', null, $pendingReports],
      ['admin.credits.index', 'fa-coins', 'Credit Requests', null, $pendingCredits],
      ['admin.settings.edit', 'fa-sliders', 'Platform Settings'],
  ];
@endphp
<nav class="side" id="dashboard-sidebar" aria-label="Admin navigation">
  <div class="side-user">
    <x-avatar :user="$me" />
    <div class="truncate"><b class="truncate">{{ $me->name }}</b><span class="xs mu">Administrator</span></div>
  </div>
  <p class="side-group-label">Administration</p>
  @foreach($links as $link)
    @php($active = request()->routeIs($link[0], $link[3] ?? '__none__'))
    <a href="{{ route($link[0]) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
      <i class="fa-solid {{ $link[1] }}"></i>{{ $link[2] }}
      @if(! empty($link[4]))<span class="count">{{ $link[4] }}</span>@endif
    </a>
  @endforeach
  <p class="side-group-label">Account</p>
  <a href="{{ route('notifications.index') }}" @class(['on' => request()->routeIs('notifications.*')])><i class="fa-solid fa-bell"></i>Notifications</a>
  <a href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square"></i>View public site</a>
  <a href="{{ route('settings.edit') }}" class="side-profile-link @if(request()->routeIs('settings.*')) on @endif" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
    <i class="fa-solid fa-id-card" aria-hidden="true"></i>My Profile
  </a>
  <form method="POST" action="{{ route('admin.logout') }}" class="side-logout" data-no-loading>
    @csrf
    <button type="submit">
      <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Logout
    </button>
  </form>
</nav>
