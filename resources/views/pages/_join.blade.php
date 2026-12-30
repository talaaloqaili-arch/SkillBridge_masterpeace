<div class="join" data-reveal="up">
  <div style="font-size:28px"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--y)"></i></div>
  <h2 style="margin-top:10px">Your next chapter starts with a skill.</h2>
  <p class="mu">Bring what you know. Discover what you can become. Find your people at {{ $platform['site_name'] }}.</p>
  @auth
    <a class="b by lg sb-arrow-control sb-arrow-control--right" href="#listings">Browse skills <x-animated-arrow direction="right" size="compact" /></a>
  @else
    <a class="b by lg sb-arrow-control sb-arrow-control--right" href="{{ route('register') }}">Join {{ $platform['site_name'] }} <x-animated-arrow direction="right" size="compact" /></a>
  @endauth
  <div class="mu" style="font-size:12px;margin-top:14px">Teach a little. Learn a lot. Grow together.</div>
</div>
