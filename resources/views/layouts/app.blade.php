<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body @class([
    'landing-page' => request()->routeIs('home'),
    'info-page' => request()->routeIs('contact', 'privacy'),
    'auth-page' => request()->routeIs('login', 'admin.login', 'register'),
    'registration-page' => request()->routeIs('register'),
  ])>
    <a class="skip-link" href="#app">Skip to main content</a>
    @include('partials.header')

    <main id="app" tabindex="-1">
      @if(session('success') || session('error'))
        <div class="wrap" style="padding-bottom:0;padding-top:24px">@include('partials.flash', ['hideErrorSummary' => true])</div>
      @endif
      @yield('content')
    </main>

    @include('partials.footer')
    @unless(request()->routeIs('login', 'admin.login', 'register'))
      @include('chatbot.widget')
    @endunless
    @unless(request()->routeIs('admin.*'))
      @include('partials.cookie-consent')
    @endunless

    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}?v={{ filemtime(public_path('js/skillbridge.js')) }}" onerror="document.documentElement.classList.remove('js')"></script>
    @unless(request()->routeIs('login', 'admin.login', 'register'))
      <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}"></script>
    @endunless
    @unless(request()->routeIs('admin.*'))
      <script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}"></script>
    @endunless
    @stack('scripts')
  </body>
</html>
