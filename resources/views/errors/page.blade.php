@php
  $status = $exception->getStatusCode();
  $messages = $status >= 500 ? [
      500 => ['Something went wrong', 'An unexpected error occurred on our end. Please try again in a moment.'],
      501 => ['Feature unavailable', 'This feature is not available right now.'],
      502 => ['Connection interrupted', 'A temporary connection issue occurred. Please try again shortly.'],
      503 => ['Temporarily unavailable', 'SkillBridge is temporarily unavailable. Please try again shortly.'],
      504 => ['Request timed out', 'The request took too long to complete. Please try again.'],
  ] : [
      400 => ['Invalid request', 'We could not understand that request. Check the address and try again.'],
      401 => ['Sign in required', 'Please sign in to continue.'],
      403 => ['Access restricted', 'You do not have permission to access this page.'],
      404 => ['Page not found', 'We could not find the page you are looking for. It may have moved or the link may be incorrect.'],
      405 => ['Action not available', 'That action is not available at this address.'],
      408 => ['Request timed out', 'The request took too long to complete. Please try again.'],
      409 => ['Request conflict', 'This request conflicts with the current state. Refresh the page and try again.'],
      410 => ['Page no longer available', 'This page is no longer available.'],
      419 => ['Session expired', 'Your session expired. Return to the site and try again.'],
      422 => ['Could not process request', 'Check the information you entered and try again.'],
      423 => ['Temporarily locked', 'This resource is temporarily locked. Please try again later.'],
      429 => ['Slow down a little', 'Too many requests were made. Please wait a moment before trying again.'],
      431 => ['Request too large', 'The request headers are too large. Refresh the page and try again.'],
      451 => ['Unavailable', 'This content is not available.'],
  ];
  [$title, $message] = $messages[$status] ?? (
      $status >= 500
          ? ['Service error', 'Something went wrong on our end. Please try again in a moment.']
          : ['Request could not be completed', 'We could not complete that request. Check the address and try again.']
  );
@endphp
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#001830">
    <title>{{ $title }} · SkillBridge</title>
    <link rel="icon" type="image/jpeg" sizes="64x64" href="{{ asset('images/favicon-black.jpg') }}">
    <script>
      try {
        var theme = localStorage.getItem('skillswap_theme');
        if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
      } catch (error) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/skillbridge.css') }}">
    <style>
      .error-body { min-height: 100vh; display: flex; flex-direction: column; }
      .error-nav { position: static; padding: 14px 5%; }
      .error-nav .logo { white-space: nowrap; }
      .error-main { width: 100%; flex: 1; display: grid; place-items: center; padding-top: 48px; padding-bottom: 48px; }
      .error-card { width: min(100%, 760px); padding: clamp(30px, 7vw, 64px); border: 1px solid var(--bd); border-radius: 24px; background: var(--bg); box-shadow: 0 24px 80px rgb(0 24 48 / 9%); text-align: center; }
      .error-number { margin: 18px 0 12px; color: var(--y); font-size: clamp(76px, 16vw, 144px); font-weight: 800; letter-spacing: -.08em; line-height: .9; }
      .error-card h1 { margin-bottom: 12px; font-size: clamp(27px, 5vw, 40px); }
      .error-card .error-message { max-width: 520px; margin: 0 auto; line-height: 1.7; }
      .error-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 28px; }
      .error-footer { padding: 20px 5%; border-top: 1px solid var(--bd); color: var(--mu); text-align: center; font-size: 13px; }
      @media (max-width: 520px) {
        .error-nav { padding-inline: 5%; }
        .error-nav > .b { display: none; }
        .error-main { padding-top: 28px; padding-bottom: 28px; }
        .error-card { padding: 32px 22px; }
        .error-actions > .b { width: 100%; justify-content: center; }
      }
    </style>
  </head>
  <body class="error-body">
    <header class="error-nav">
      <a class="logo" href="{{ url('/') }}" aria-label="SkillBridge home">
        <span class="lm"><i class="fa-solid fa-bridge"></i></span>
        <span>SkillBridge</span>
      </a>
      <a class="b" href="{{ url('/listings') }}">Explore skills</a>
    </header>

    <main class="error-main wrap">
      <section class="error-card" aria-labelledby="error-title">
        <span class="tag">Something went wrong</span>
        <p class="error-number" aria-label="Error {{ $status }}">{{ $status }}</p>
        <h1 id="error-title">{{ $title }}</h1>
        <p class="error-message mu">{{ $message }}</p>
        <div class="error-actions">
          <a class="b by" href="{{ url('/') }}"><i class="fa-solid fa-house"></i>Go to home</a>
          <a class="b" href="{{ url('/listings') }}"><i class="fa-solid fa-magnifying-glass"></i>Browse skills</a>
        </div>
      </section>
    </main>

    <footer class="error-footer">SkillBridge · Learn together, grow together.</footer>
  </body>
</html>
