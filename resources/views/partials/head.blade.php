<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@hasSection('title')@yield('title') · @endif{{ $platform['site_name'] }}</title>
<meta name="description" content="{{ $platform['site_name'] }} — a student skill-exchange community. {{ $platform['tagline'] }}">
<link rel="icon" type="image/jpeg" sizes="64x64" href="{{ asset('images/favicon-black.jpg') }}?v={{ filemtime(public_path('images/favicon-black.jpg')) }}">
<script>
  document.documentElement.classList.add('js');
  /* Apply the saved theme before paint to avoid a flash. */
  try {
    var t = (localStorage.getItem('skillswap_theme') || '').replace(/"/g, '');
    if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
  } catch (e) {}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" onload="this.onload=null;this.rel='stylesheet'">
<noscript>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</noscript>
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<link rel="stylesheet" href="{{ asset('css/skillbridge.css') }}?v={{ filemtime(public_path('css/skillbridge.css')) }}">
@unless(request()->routeIs('login', 'admin.login', 'register'))
  <link rel="stylesheet" href="{{ asset('css/chatbot-widget.css') }}?v={{ filemtime(public_path('css/chatbot-widget.css')) }}">
@endunless
@unless(request()->routeIs('admin.*'))
  <link rel="stylesheet" href="{{ asset('css/cookie-consent.css') }}?v={{ filemtime(public_path('css/cookie-consent.css')) }}">
@endunless
