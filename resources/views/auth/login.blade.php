@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
  <section class="auth-wrap auth-split">
    <div class="auth-card">
      <span class="tag">Welcome back</span>
      <h1>Sign in</h1>
      <p class="mu mb">Continue your skill exchanges where you left off.</p>
      <div class="wants mb">
        <b><i class="fa-solid fa-coins"></i> How credits work</b>
        <p class="small mt">Earn 1 credit when an admin approves your completed teaching session. Scheduling a learning session costs 1 credit; cancelling before it happens refunds it. Credits never expire. You can always sign in, even with a zero balance.</p>
      </div>

      <div class="auth-google-group">
        <a class="auth-google-button" href="{{ route('auth.google.redirect') }}"><i class="fa-brands fa-google" aria-hidden="true"></i>Continue with Google</a>
        <x-error name="google" />
        <div class="auth-google-divider"><span>or sign in with e-mail</span></div>
      </div>

      <form method="POST" action="{{ route('login') }}" class="form" novalidate>
        @csrf
        <input type="hidden" name="redirect_to" data-auth-return-url>
        <div class="field">
          <label for="email">E-mail address</label>
          <input id="email" name="email" type="email" autocomplete="email" required autofocus
                 value="{{ old('email') }}" @class(['inp', 'is-invalid' => $errors->has('email')])
                 @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
          <x-error name="email" />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   @class(['inp', 'is-invalid' => $errors->has('password')])>
            <button class="pw-toggle" type="button" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
          </div>
          <x-error name="password" />
        </div>
        <p class="mu"><a class="link" href="{{ route('password.request') }}">Forgot password?</a></p>
        <button class="b by lg" type="submit" data-loading-text="Signing in…">Sign in</button>
        <p class="mu">New here? <a class="link" href="{{ route('register') }}">Create a student account</a></p>
      </form>
    </div>
    @include('partials.auth-video')
  </section>
@endsection
