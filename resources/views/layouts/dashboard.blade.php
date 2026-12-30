<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body
    @if(request()->routeIs('listings.mine')) class="my-listings-page"
    @elseif(request()->routeIs('admin.exchanges.index')) class="admin-exchanges-page"
    @elseif(request()->routeIs('admin.sessions.index')) class="admin-sessions-page"
    @elseif(request()->routeIs('messages.index')) class="messages-page"
    @else class="dashboard-page" @endif
    data-dashboard-page
  >
    @php($unreadNotificationsCount = auth()->user()->unreadNotifications()->count())
    <a class="skip-link" href="#app">Skip to main content</a>
    @include('partials.dashboard-header', ['unreadNotificationsCount' => $unreadNotificationsCount])

    <div class="shell">
      @if(auth()->user()->isAdmin())
        @include('partials.sidebar-admin')
      @else
        @include('partials.sidebar-student', ['unreadNotificationsCount' => $unreadNotificationsCount])
      @endif

      <main class="content" id="app" tabindex="-1">
        @include('partials.flash')
        <div class="page-head">
          <div>
            @hasSection('eyebrow')<span class="tag">@yield('eyebrow')</span>@endif
            <h1>@yield('title')</h1>
            @hasSection('subtitle')<p class="mu">@yield('subtitle')</p>@endif
          </div>
          @hasSection('actions')<div class="cluster">@yield('actions')</div>@endif
        </div>

        @yield('content')
      </main>
    </div>

    @include('chatbot.widget')
    @include('partials.cookie-consent')
    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}?v={{ filemtime(public_path('js/skillbridge.js')) }}" onerror="document.documentElement.classList.remove('js')"></script>
    <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}"></script>
    <script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}"></script>
    @if(auth()->user()->isAdmin())
      <script src="{{ asset('js/admin/api.js') }}"></script>
    @endif
    @stack('scripts')
  </body>
</html>
