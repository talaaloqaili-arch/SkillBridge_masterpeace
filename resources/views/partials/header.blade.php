@php($me = auth()->user())
@php($isLandingPage = request()->routeIs('home'))
@if($platform['announcement'])
  <div class="announcement" role="note"><i class="fa-solid fa-bullhorn"></i> {{ $platform['announcement'] }}</div>
@endif
<header>
  <div class="cluster" style="gap:12px">
    @isset($withSidebar)
      <button class="b sm side-toggle" type="button" data-side-toggle aria-controls="dashboard-sidebar" aria-expanded="false" aria-label="Open dashboard menu"><i class="fa-solid fa-bars-staggered"></i></button>
    @endisset
    <a class="logo" href="{{ $isLandingPage ? '#home' : route('home').'#home' }}">
      <span class="logo-mark" aria-hidden="true">
        <img class="logo-image" src="{{ asset('images/logo-footer.png') }}" alt="">
      </span>
      <span class="logo-copy">
        <b>{{ $platform['site_name'] }}</b>
        <small>Teach. Learn. <span class="accent-yellow">Grow.</span></small>
      </span>
    </a>
  </div>
  @if(request()->routeIs('login', 'register', 'admin.login'))
    <a class="b by auth-home-link" href="{{ route('home') }}" aria-label="Return to the home page">
      <i class="fa-solid fa-house" aria-hidden="true"></i><span>Home</span>
    </a>
  @endif
  <nav id="nav" aria-label="Main" @if($isLandingPage) data-landing-nav @endif>
    <ul>
      <li><a href="{{ $isLandingPage ? '#home' : route('home').'#home' }}" data-nav-section-link="home" @class(['on' => $isLandingPage]) @if($isLandingPage) aria-current="location" @endif>Home</a></li>
      <li><a href="{{ $isLandingPage ? '#explore' : route('home').'#explore' }}" data-nav-section-link="explore">Explore Skills</a></li>
      <li><a href="{{ $isLandingPage ? '#listings' : route('home').'#listings' }}" data-nav-section-link="listings">Browse Listings</a></li>
      <li><a href="{{ $isLandingPage ? '#how-it-works' : route('home').'#how-it-works' }}" data-nav-section-link="how-it-works">How It Works</a></li>
      <li><a href="{{ $isLandingPage ? '#about' : route('home').'#about' }}" data-nav-section-link="about">About Us</a></li>
      @auth
        <li class="nav-auth"><a href="{{ $me->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">My dashboard</a></li>
      @else
        <li class="nav-auth"><a href="{{ route('login') }}">Sign in</a></li>
        <li class="nav-auth"><a href="{{ route('register') }}">Create an account</a></li>
      @endauth
    </ul>
  </nav>
  <div class="nb" id="nb">
    <button class="b theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode"><i class="fa-solid fa-moon"></i></button>
    @auth
      @php($unread = $unreadNotificationsCount ?? $me->unreadNotifications()->count())
      <a class="b theme-toggle bell" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unread ? " ($unread unread)" : '' }}" title="Notifications">
        <i class="fa-solid fa-bell"></i>
        @if($unread)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
      </a>
      <a class="b" href="{{ $me->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">
        <i class="fa-solid {{ $me->isAdmin() ? 'fa-user-shield' : 'fa-user' }}"></i>{{ $me->isAdmin() ? 'Admin Panel' : \Illuminate\Support\Str::of($me->name)->before(' ') }}
      </a>
    @else
      <a class="b" href="{{ route('login') }}">Sign in</a>
      @unless(request()->routeIs('register'))
        <a class="b by" href="{{ route('register') }}">Sign Up</a>
      @endunless
    @endauth
    @auth
      <form method="POST" action="{{ $me->isAdmin() ? route('admin.logout') : route('logout') }}" data-no-loading>
        @csrf
        <button class="b by" type="submit">Logout</button>
      </form>
    @endauth
  </div>
  <button id="mm" type="button" aria-label="Menu" aria-controls="nav" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
</header>
