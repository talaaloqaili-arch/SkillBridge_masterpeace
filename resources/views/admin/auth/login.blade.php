@extends('layouts.app')
@section('title', 'Admin sign in')

@section('content')
  <section class="auth-wrap auth-split">
    <div class="auth-card">
      <span class="tag accent-yellow">Administrator access</span>
      <h1><span class="accent-yellow">Admin</span> sign in</h1>
      <p class="mu mb">Sign in to manage the SkillBridge community.</p>

      <form method="POST" action="{{ route('admin.login.store') }}" class="form" novalidate>
        @csrf
        <input type="hidden" name="redirect_to" data-auth-return-url>
        <div class="field">
          <label for="email">E-mail address</label>
          <input id="email" name="email" type="email" autocomplete="username" required autofocus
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
        <p class="mu">Not an administrator? <a class="link" href="{{ route('login') }}">Go to user sign in</a></p>
      </form>
    </div>
    @include('partials.auth-video')
  </section>
@endsection
