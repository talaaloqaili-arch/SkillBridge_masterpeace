@extends('layouts.app')
@section('title', 'Contact Us')

@section('content')
  <section class="contact-page" aria-labelledby="contact-title">
    <div class="contact-page__hero">
      <span class="tag">Get in touch</span>
      <h1 id="contact-title">Contact Us</h1>
      <p class="mu">Have a question about your account, a skill listing, or an exchange? Find the right way to reach us below.</p>
    </div>

    <div class="contact-page__grid">
      <form class="contact-page__card contact-page__form" action="{{ route('contact.send') }}" method="POST">
        @csrf
        <div class="contact-page__form-heading">
          <span class="contact-page__icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
          <div>
            <h2>Send us a message</h2>
            <p class="mu">Tell us how we can help and our team will get back to you.</p>
          </div>
        </div>

        @if($errors->has('contact'))
          <p class="contact-page__error-summary" role="alert">{{ $errors->first('contact') }}</p>
        @endif

        <div class="contact-page__fields">
          <div class="contact-page__field">
            <label for="contactName">Your name</label>
            <input id="contactName" class="inp" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" aria-describedby="contactNameError" @enderror>
            @error('name')<span class="contact-page__field-error" id="contactNameError">{{ $message }}</span>@enderror
          </div>

          <div class="contact-page__field">
            <label for="contactEmail">Email address</label>
            <input id="contactEmail" class="inp" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="contactEmailError" @enderror>
            @error('email')<span class="contact-page__field-error" id="contactEmailError">{{ $message }}</span>@enderror
          </div>

          <div class="contact-page__field contact-page__field--full">
            <label for="contactSubject">Subject <span class="contact-page__optional">(optional)</span></label>
            <input id="contactSubject" class="inp" type="text" name="subject" value="{{ old('subject') }}" maxlength="150" @error('subject') aria-invalid="true" aria-describedby="contactSubjectError" @enderror>
            @error('subject')<span class="contact-page__field-error" id="contactSubjectError">{{ $message }}</span>@enderror
          </div>

          <div class="contact-page__field contact-page__field--full">
            <label for="contactMessage">Message</label>
            <textarea id="contactMessage" class="inp" name="message" rows="6" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="contactMessageError" @enderror>{{ old('message') }}</textarea>
            @error('message')<span class="contact-page__field-error" id="contactMessageError">{{ $message }}</span>@enderror
          </div>
        </div>

        <button class="b by" type="submit">
          Send message
          <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
        </button>
      </form>

      <aside class="contact-page__aside" aria-label="Other ways to get help">
        <article class="contact-page__card">
          <span class="contact-page__icon" aria-hidden="true"><i class="fa-solid fa-at"></i></span>
          <h2>Email the SkillBridge team</h2>
          <p class="mu">Prefer email? Contact us directly and include any details that will help us understand your question.</p>
          <a class="b" href="mailto:{{ $platform['contact_email'] }}">
            {{ $platform['contact_email'] }}
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
          </a>
        </article>

        <article class="contact-page__card">
          <span class="contact-page__icon" aria-hidden="true"><i class="fa-solid fa-circle-question"></i></span>
          <h2>Looking for a quick answer?</h2>
          <p class="mu">Browse common questions about finding a learning partner and managing a skill exchange.</p>
          <a class="b sb-arrow-control sb-arrow-control--right" href="{{ route('home') }}#faq">
            Visit the FAQ
            <x-animated-arrow direction="right" size="compact" />
          </a>
        </article>
      </aside>
    </div>
  </section>
@endsection
