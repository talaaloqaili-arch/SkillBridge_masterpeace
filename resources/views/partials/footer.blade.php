<footer>
  <div class="fg">
    <div>
      <div class="logo footer-logo">
        <img class="logo-image" src="{{ asset('images/logo-footer.png') }}" alt="{{ $platform['site_name'] }}">
      </div>
      <p style="margin-top:16px;max-width:340px;line-height:1.6">
        A student skill-exchange community. Built on curiosity, powered by sharing.
      </p>
      <p class="xs" style="margin-top:10px"><i class="fa-solid fa-envelope"></i> {{ $platform['contact_email'] }}</p>
    </div>
    <div>
      <h4>Explore</h4>
      <ul>
        <li><a href="{{ request()->routeIs('home') ? '#home' : route('home').'#home' }}">Home</a></li>
        <li><a href="{{ request()->routeIs('home') ? '#explore' : route('home').'#explore' }}">Explore Skills</a></li>
        <li><a href="{{ request()->routeIs('home') ? '#listings' : route('home').'#listings' }}">Browse Listings</a></li>
        <li><a href="{{ route('assistant') }}">AI Assistant</a></li>
        <li><a href="{{ request()->routeIs('home') ? '#about' : route('home').'#about' }}">About Us</a></li>
        @unless(request()->routeIs('admin.*'))
          <li><button class="cookie-footer-settings" type="button" data-cookie-settings aria-controls="cookie-consent">Cookie settings</button></li>
        @endunless
      </ul>
    </div>
    <div>
      <h4>Get Started</h4>
      <ul>
        @auth
          <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
          <li><a href="{{ route('settings.edit') }}">Account Settings</a></li>
        @else
          <li><a href="{{ route('login') }}">Login</a></li>
          <li><a href="{{ route('register') }}">Sign Up</a></li>
        @endauth
        <li><a href="{{ request()->routeIs('home') ? '#faq' : route('home').'#faq' }}">FAQ</a></li>
        <li><a href="{{ route('contact') }}">Contact Us</a></li>
      </ul>
    </div>
  </div>
  <div class="fb">
    <span>© {{ date('Y') }} {{ $platform['site_name'] }}. Grow together.</span>
    <span>{{ $platform['tagline'] }}</span>
  </div>
</footer>
