<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body>
    @php($unreadNotificationsCount = auth()->user()->unreadNotifications()->count())
    <a class="skip-link" href="#app">Skip to main content</a>
    @include('partials.header', ['withSidebar' => true, 'unreadNotificationsCount' => $unreadNotificationsCount])

    <div class="shell">
      @if(auth()->user()->isAdmin())
        @include('partials.sidebar-admin')
      @else
        @include('partials.sidebar-student', ['unreadNotificationsCount' => $unreadNotificationsCount])
      @endif

      <main class="content" id="app" tabindex="-1">
        <div class="page-head">
          <div>
            @hasSection('eyebrow')<span class="tag">@yield('eyebrow')</span>@endif
            <h1>@yield('title')</h1>
            @hasSection('subtitle')<p class="mu">@yield('subtitle')</p>@endif
          </div>
          @hasSection('actions')<div class="cluster">@yield('actions')</div>@endif
        </div>

        @include('partials.flash')
        @yield('content')
      </main>
    </div>

    @include('chatbot.widget')
    @if(!auth()->user()->isAdmin())
      @include('partials.cookie-consent')
    @endif
    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}?v={{ filemtime(public_path('js/skillbridge.js')) }}" onerror="document.documentElement.classList.remove('js')"></script>
    <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}"></script>
    @if(!auth()->user()->isAdmin())
      <script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}"></script>
    @endif
    @if(auth()->user()->isAdmin())
      <script src="{{ asset('js/admin/api.js') }}"></script>
    @endif
    @stack('scripts')
  </body>
</html>
