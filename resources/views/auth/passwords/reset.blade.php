@extends('layouts.app')
@section('title', 'Reset password')

@section('content')
  <section class="auth-wrap auth-split">
    <div class="auth-card">
      <span class="tag">Account recovery</span>
      <h1>Reset password</h1>
      <p class="mu mb">Choose a new password for your SkillBridge account.</p>

      <form method="POST" action="{{ route('password.update') }}" class="form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
          <label for="email">E-mail address</label>
          <input id="email" name="email" type="email" autocomplete="email" required
                 value="{{ old('email', $email) }}" @class(['inp', 'is-invalid' => $errors->has('email')])
                 @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
          <x-error name="email" />
        </div>
        <div class="field">
          <label for="password">New password</label>
          <input id="password" name="password" type="password" autocomplete="new-password" required
                 @class(['inp', 'is-invalid' => $errors->has('password')])>
          <x-error name="password" />
        </div>
        <div class="field">
          <label for="password_confirmation">Confirm new password</label>
          <input id="password_confirmation" name="password_confirmation" type="password"
                 autocomplete="new-password" required @class(['inp', 'is-invalid' => $errors->has('password')])>
        </div>
        <button class="b by lg" type="submit" data-loading-text="Resetting…">Reset password</button>
        <p class="mu"><a class="link" href="{{ route('login') }}">Back to sign in</a></p>
      </form>
    </div>
    @include('partials.auth-video')
  </section>
@endsection
