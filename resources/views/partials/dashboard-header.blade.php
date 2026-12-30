@php($me = auth()->user())
<!-- From Uiverse.io by Galahhad - https://uiverse.io/Galahhad/strong-squid-82 -->
<header class="dashboard-header">
  <div class="dashboard-header__start">
    <button class="dashboard-header__menu" type="button" data-side-toggle aria-controls="dashboard-sidebar" aria-expanded="false" aria-label="Open dashboard menu">
      <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>
    <nav class="dashboard-header__breadcrumb" aria-label="Breadcrumb">
      <ol>
        <li><a href="{{ $me->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">{{ $platform['site_name'] }}</a></li>
        <li aria-hidden="true">/</li>
        <li><strong>@yield('title', $me->isAdmin() ? 'Admin Dashboard' : 'Dashboard')</strong></li>
      </ol>
    </nav>
  </div>

  <div class="dashboard-header__actions">
    <label class="theme-switch theme-toggle" title="Switch to dark mode">
      <input type="checkbox" class="theme-switch__checkbox" data-theme-toggle role="switch" aria-label="Dark mode">
      <span class="theme-switch__container" aria-hidden="true">
        <span class="theme-switch__clouds"></span>
        <span class="theme-switch__stars-container"></span>
        <span class="theme-switch__circle-container">
          <span class="theme-switch__sun-moon-container">
            <span class="theme-switch__moon">
              <span class="theme-switch__spot"></span>
              <span class="theme-switch__spot"></span>
              <span class="theme-switch__spot"></span>
            </span>
          </span>
        </span>
      </span>
    </label>

    @php($unread = $unreadNotificationsCount ?? $me->unreadNotifications()->count())
    <a class="dashboard-header__icon bell" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unread ? " ($unread unread)" : '' }}" title="Notifications">
      <i class="fa-solid fa-bell" aria-hidden="true"></i>
      @if($unread)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
    </a>

    <details class="dashboard-header__account">
      <summary aria-label="Open account menu">
        <x-avatar :user="$me" size="sm" />
        <span class="dashboard-header__account-name">{{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</span>
        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
      </summary>
      <div class="dashboard-header__menu-panel">
        <span class="dashboard-header__account-caption">
          <strong>{{ $me->name }}</strong>
          <small>{{ $me->isAdmin() ? 'Administrator' : 'Student' }}</small>
        </span>
        <a href="{{ $me->isAdmin() ? route('settings.edit') : route('profile.edit') }}">
          <i class="fa-solid fa-id-card" aria-hidden="true"></i>My Profile
        </a>
        <a href="{{ route('settings.edit') }}">
          <i class="fa-solid fa-gear" aria-hidden="true"></i>Account Settings
        </a>
        <form method="POST" action="{{ $me->isAdmin() ? route('admin.logout') : route('logout') }}" data-no-loading>
          @csrf
          <button type="submit">
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Logout
          </button>
        </form>
      </div>
    </details>
  </div>
</header>
