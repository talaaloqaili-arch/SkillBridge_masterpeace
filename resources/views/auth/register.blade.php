@extends('layouts.app')
@section('title', 'Join SkillBridge')

@section('content')
  <section class="auth-wrap auth-split registration-wrap">
    <div class="auth-card register-card">
      <span class="tag">Join the community</span>
      <h2 class="accent-yellow">Create your student account</h2>
      <p class="mu register-intro">Create your account with the essentials. You can add skills and availability from your dashboard later.</p>
      <div class="wants mb small register-credit-note"><i class="fa-solid fa-coins"></i> Your new account starts with 1 credit. Teach to earn more, or spend credits to learn.</div>
      <div class="auth-google-group">
        <a class="auth-google-button" href="{{ route('auth.google.redirect') }}"><i class="fa-brands fa-google" aria-hidden="true"></i>Continue with Google</a>
        <x-error name="google" />
        <div class="auth-google-divider"><span>or register with e-mail</span></div>
      </div>

      @unless($open)
        <div class="flash flash-warn"><i class="fa-solid fa-lock"></i><span>Registration is temporarily closed. Please check back soon.</span></div>
      @else
        <form method="POST" action="{{ route('register') }}" class="form register-form" novalidate>
          @csrf
          <div class="form-grid register-personal-grid">
            <div class="field">
              <label for="name">Full name <span class="req">*</span></label>
              <input id="name" name="name" class="@error('name') is-invalid @enderror inp" value="{{ old('name') }}" required maxlength="100" autocomplete="name" autofocus>
              <x-error name="name" />
            </div>
            <div class="field">
              <label for="email">E-mail address <span class="req">*</span></label>
              <input id="email" name="email" type="email" class="@error('email') is-invalid @enderror inp" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
              <x-error name="email" />
            </div>
          </div>
          <div class="form-grid register-password-grid">
            <div class="field">
              <label for="password">Password <span class="req">*</span></label>
              <div class="pw-wrap">
                <input id="password" name="password" type="password" class="@error('password') is-invalid @enderror inp" required minlength="8" autocomplete="new-password">
                <button class="pw-toggle" type="button" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
              </div>
              <span class="help">8+ characters; use letters and numbers.</span>
              <x-error name="password" />
            </div>
            <div class="field">
              <label for="password_confirmation">Confirm password <span class="req">*</span></label>
              <input id="password_confirmation" name="password_confirmation" type="password" class="inp" required autocomplete="new-password">
            </div>
          </div>
          <button class="b by lg" type="submit" data-loading-text="Creating account…">Create student account</button>
          <p class="mu register-sign-in">Already registered? <a class="link" href="{{ route('login') }}">Sign in</a></p>
          <p class="xs mu register-security-note">Passwords are stored as secure one-way hashes. Never reuse a password from another site.</p>
        </form>
      @endunless
    </div>
    @include('partials.auth-video')
  </section>
@endsection
