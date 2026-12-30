@extends('layouts.app')
@section('title', 'Forgot password')

@section('content')
  <section class="auth-wrap auth-split">
    <div class="auth-card">
      <span class="tag">Account recovery</span>
      <h1>Forgot password?</h1>
      <p class="mu mb">Enter your e-mail address and we’ll send a password reset link if an account matches it.</p>

      @if(session('status'))
        <div class="flash flash-info" role="status" aria-live="polite">{{ session('status') }}</div>
      @endif

      <form method="POST" action="{{ route('password.email') }}" class="form" novalidate>
        @csrf
        <div class="field">
          <label for="email">E-mail address</label>
          <input id="email" name="email" type="email" autocomplete="email" required autofocus
                 value="{{ old('email') }}" @class(['inp', 'is-invalid' => $errors->has('email')])
                 @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
          <x-error name="email" />
        </div>
        <button class="b by lg" type="submit" data-loading-text="Sending…">Send reset link</button>
        <p class="mu"><a class="link" href="{{ route('login') }}">Back to student sign in</a></p>
        <p class="mu">Administrator? <a class="link" href="{{ route('admin.login') }}">Admin sign in</a></p>
      </form>
    </div>
    @include('partials.auth-video')
  </section>
@endsection
