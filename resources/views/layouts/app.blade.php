<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body @class([
    'landing-page' => request()->routeIs('home'),
    'info-page' => request()->routeIs('contact', 'privacy'),
    'auth-page' => request()->routeIs('login', 'admin.login', 'register', 'password.request', 'password.reset'),
    'registration-page' => request()->routeIs('register'),
  ])>
    <a class="skip-link" href="#app">Skip to main content</a>
    @include('partials.header')
    @include('partials.flash', ['hideErrorSummary' => true])

    <main id="app" tabindex="-1">
      @yield('content')
    </main>

    @include('partials.footer')
    @unless(request()->routeIs('login', 'admin.login', 'register', 'password.request', 'password.reset'))
      @include('chatbot.widget')
    @endunless
    @unless(request()->routeIs('admin.*'))
      @include('partials.cookie-consent')
    @endunless

    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}?v={{ filemtime(public_path('js/skillbridge.js')) }}" onerror="document.documentElement.classList.remove('js')"></script>
    @unless(request()->routeIs('login', 'admin.login', 'register', 'password.request', 'password.reset'))
      <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}"></script>
    @endunless
    @unless(request()->routeIs('admin.*'))
      <script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}"></script>
    @endunless
    @stack('scripts')
  </body>
</html>
