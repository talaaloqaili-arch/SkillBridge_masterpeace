@php
  $me = auth()->user();
  $pendingCount = $me->receivedExchanges()->where('status', 'pending')->count();
  $unreadMessages = \App\Models\Message::whereIn('exchange_id', $me->exchanges()->select('id'))
      ->where('sender_id', '!=', $me->id)->whereNull('read_at')->count();
  $links = [
      'Overview' => [
          ['dashboard', 'fa-gauge-high', 'Dashboard'],
      ],
      'My skills' => [
          ['my-skills.index', 'fa-toolbox', 'My Skills'],
          ['my-skills.learning', 'fa-graduation-cap', 'Want to Learn'],
          ['availability.index', 'fa-clock', 'My Availability'],
          ['listings.mine', 'fa-bullhorn', 'My Skill Listings', 'listings.create|listings.edit'],
      ],
      'Community' => [
          ['students.index', 'fa-users', 'Explore Students', 'students.show'],
          ['students.matches', 'fa-wand-magic-sparkles', 'AI Smart Matches'],
          ['exchanges.requests', 'fa-inbox', 'Exchange Requests', null, $pendingCount],
          ['exchanges.active', 'fa-right-left', 'Active Exchanges', 'exchanges.show'],
          ['sessions.index', 'fa-calendar-days', 'Exchange Sessions'],
          ['messages.index', 'fa-comments', 'Messages', null, $unreadMessages],
          ['reviews.index', 'fa-star', 'Reviews'],
      ],
      'More' => [
          ['notifications.index', 'fa-bell', 'Notifications', null, $unreadNotificationsCount],
          ['roadmaps.index', 'fa-route', 'AI Learning Roadmaps', 'roadmaps.show'],
          ['settings.edit', 'fa-gear', 'Account Settings'],
      ],
  ];
@endphp
<nav class="side" id="dashboard-sidebar" aria-label="Dashboard navigation">
  <div class="side-user">
    <x-avatar :user="$me" />
    <div class="truncate"><b class="truncate">{{ $me->name }}</b><span class="xs mu">Student</span></div>
  </div>
  @foreach($links as $group => $items)
    <p class="side-group-label">{{ $group }}</p>
    @foreach($items as $link)
      @php($active = request()->routeIs($link[0], ...explode('|', $link[3] ?? '')))
      <a href="{{ route($link[0]) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
        <i class="fa-solid {{ $link[1] }}"></i>{{ $link[2] }}
        @if(! empty($link[4]))<span class="count">{{ $link[4] }}</span>@endif
      </a>
    @endforeach
  @endforeach
  <a href="{{ route('profile.edit') }}" class="side-profile-link @if(request()->routeIs('profile.*')) on @endif" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
    <i class="fa-solid fa-id-card" aria-hidden="true"></i>My Profile
  </a>
  <form method="POST" action="{{ route('logout') }}" class="side-logout" data-no-loading>
    @csrf
    <button type="submit">
      <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Logout
    </button>
  </form>
</nav>
