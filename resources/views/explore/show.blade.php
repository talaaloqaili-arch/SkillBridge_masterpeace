@extends('layouts.app')
@section('title', $listing->title)

@section('content')
  @php($me = auth()->user())
  <section class="wrap">
    <a class="mu small sb-arrow-control sb-arrow-control--left" href="{{ route('listings.browse') }}"><x-animated-arrow direction="left" size="compact" /> Back to listings</a>

    <div class="cols-wide mt">
      <div class="stack">
        <div class="panel">
          <div class="cluster mb">
            <x-badge :status="$listing->listing_type">{{ $listing->isOffer() ? 'Offering to teach' : 'Looking to learn' }}</x-badge>
            <span class="badge"><i class="fa-solid {{ $listing->skill->category->icon() }}"></i> {{ $listing->skill->category->name }}</span>
            @unless($listing->isActive())<x-badge status="inactive" />@endunless
          </div>
          <h2>{{ $listing->title }}</h2>
          <div class="wants mb"><i class="fa-solid fa-tag"></i> SKILL: {{ $listing->skill->name }}</div>
          <p class="mu break" style="white-space:pre-line">{{ $listing->description }}</p>
          <p class="xs mu mt">Posted {{ $listing->created_at->diffForHumans() }} · updated {{ $listing->updated_at->diffForHumans() }}</p>
        </div>

        @auth
          @if($me->id !== $listing->user_id && ! $me->isAdmin())
            <div class="panel">
              <details>
                <summary class="mu small" style="cursor:pointer"><i class="fa-solid fa-flag"></i> Report this listing</summary>
                @include('partials.report-form', ['type' => 'listing', 'id' => $listing->id])
              </details>
            </div>
          @endif
        @endauth
      </div>

      <aside class="stack">
        <div class="panel">
          <div class="detail-hero" style="margin-bottom:12px">
            <x-avatar :user="$listing->user" size="lg" />
            <div>
              <b style="font-size:18px">{{ $listing->user->name }}</b><br>
              @if($listing->user->reviews_received_count)
                <x-stars :rating="$listing->user->reviews_received_avg_rating" />
                <span class="xs mu">{{ number_format($listing->user->reviews_received_avg_rating, 1) }} · {{ $listing->user->reviews_received_count }} {{ \Illuminate\Support\Str::plural('review', $listing->user->reviews_received_count) }}</span>
              @else
                <span class="xs mu">No reviews yet</span>
              @endif
            </div>
          </div>
          @if($listing->user->bio)<p class="mu small">{{ \Illuminate\Support\Str::limit($listing->user->bio, 180) }}</p>@endif
          @auth
            @unless($me->isAdmin())
              <a class="b mt b-block" href="{{ route('students.show', $listing->user) }}">View full profile</a>
            @endunless
          @endauth
        </div>

        <div class="panel" id="request">
          <h3><i class="fa-solid fa-right-left"></i> Request an exchange</h3>
          @guest
            <p class="mu small mb">Sign in to send {{ $listing->user->name }} an exchange request.</p>
            <a class="b by b-block" href="{{ route('login') }}">Sign in to request</a>
            <p class="xs mu center mt">New here? <a class="link" href="{{ route('register') }}">Create a free account</a></p>
          @else
            @if($me->id === $listing->user_id)
              <p class="mu small mb">This is your listing.</p>
              <a class="b b-block" href="{{ route('listings.edit', $listing) }}"><i class="fa-solid fa-pen"></i>Edit listing</a>
            @elseif($me->isAdmin())
              <p class="mu small">Administrators cannot request exchanges.</p>
            @elseif($openExchange)
              <div class="flash flash-info"><i class="fa-solid fa-circle-info"></i><span>You already have a <b>{{ $openExchange->status }}</b> exchange for this listing.</span></div>
              <a class="b by b-block" href="{{ route('exchanges.show', $openExchange) }}">Open exchange</a>
            @elseif(! $listing->isActive())
              <p class="mu small">This listing is not accepting requests right now.</p>
            @else
              @php($selectedOfferedSkill = $mySkills->firstWhere('id', (int) old('offered_skill_id')))
              <form method="POST" action="{{ route('exchanges.store', $listing) }}" class="stack" novalidate>
                @csrf
                <x-error name="listing" />
                <div class="field">
                  <label for="offered_skill_search">Skill you offer in return</label>
                  <div class="sb-skill-picker" data-sb-skill-picker>
                    <input id="offered_skill_search" type="search" class="inp{{ $errors->has('offered_skill_id') ? ' is-invalid' : '' }}"
                           value="{{ $selectedOfferedSkill ? $selectedOfferedSkill->name.' ('.$selectedOfferedSkill->pivot->proficiency_level.')' : '' }}"
                           placeholder="Type a skill or category to search"
                           autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"
                           aria-controls="offered_skill_suggestions" aria-required="true"
                           @if($errors->has('offered_skill_id')) aria-invalid="true" aria-describedby="offered_skill_id-error" @endif>
                    <input id="offered_skill_id" type="hidden" name="offered_skill_id" value="{{ $selectedOfferedSkill?->id }}">
                    <div id="offered_skill_suggestions" class="sb-skill-picker__suggestions" role="listbox" hidden>
                    @foreach($mySkills as $skill)
                        @php($categoryName = $skill->category?->name ?? 'Other')
                        <button type="button" class="sb-skill-picker__option" role="option" aria-selected="false"
                                data-skill-id="{{ $skill->id }}"
                                data-label="{{ $skill->name }} ({{ $skill->pivot->proficiency_level }})"
                                data-search="{{ \Illuminate\Support\Str::lower($skill->name.' '.$categoryName.' '.$skill->pivot->proficiency_level) }}">
                          <span>{{ $skill->name }} <small>({{ $skill->pivot->proficiency_level }})</small></span>
                          <small>{{ $categoryName }}</small>
                        </button>
                    @endforeach
                    </div>
                    <p class="sb-skill-picker__empty" role="status" aria-live="polite" hidden>No skills match that search.</p>
                  </div>
                  @if($mySkills->isEmpty())
                    <span class="help">Add skills on <a class="link" href="{{ route('my-skills.index') }}">My Skills</a> to offer one in return.</span>
                  @endif
                  <x-error name="offered_skill_id" />
                </div>
                <div class="field">
                  <label for="message">Message <span class="req">*</span></label>
                  <textarea id="message" name="message" rows="4" required minlength="10" maxlength="1000" data-count="1000"
                            @class(['inp', 'is-invalid' => $errors->has('message')])
                            placeholder="Hi {{ $listing->user->name }}! I'd love to learn {{ $listing->skill->name }}…">{{ old('message') }}</textarea>
                  <x-error name="message" />
                </div>
                <div class="flash flash-info"><i class="fa-solid fa-credit-card"></i><span>Platform payment: <b>{{ \App\Support\CurrencyAmount::format((string) config('services.stripe.exchange_fee'), (string) config('services.stripe.currency')) }} {{ strtoupper(config('services.stripe.currency')) }}</b>. The exchange is unpaid until Stripe confirms payment.</span></div>
                <button class="b by" type="submit" data-loading-text="Sending…"><i class="fa-solid fa-paper-plane"></i>Send request &amp; continue to payment</button>
              </form>
            @endif
          @endguest
        </div>
      </aside>
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    (() => {
      const picker = document.querySelector('[data-sb-skill-picker]');
      if (!picker) return;

      const input = picker.querySelector('[role="combobox"]');
      const hidden = picker.querySelector('#offered_skill_id');
      const list = picker.querySelector('[role="listbox"]');
      const empty = picker.querySelector('.sb-skill-picker__empty');
      const options = [...list.querySelectorAll('[role="option"]')];
      let activeIndex = -1;

      const visibleOptions = () => options.filter((option) => !option.hidden);
      const close = () => {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
        options.forEach((option) => {
          option.classList.remove('is-active');
          option.setAttribute('aria-selected', 'false');
        });
      };
      const filter = (value) => {
        const query = value.trim().toLocaleLowerCase();
        let matches = 0;
        options.forEach((option) => {
          option.hidden = !option.dataset.search.includes(query);
          if (!option.hidden) matches++;
        });
        empty.hidden = matches > 0;
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
        options.forEach((option) => {
          option.classList.remove('is-active');
          option.setAttribute('aria-selected', 'false');
        });
      };
      const highlight = (index) => {
        const matches = visibleOptions();
        if (!matches.length) return;
        activeIndex = (index + matches.length) % matches.length;
        matches.forEach((option, position) => {
          const active = position === activeIndex;
          option.classList.toggle('is-active', active);
          option.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        input.setAttribute('aria-activedescendant', matches[activeIndex].id);
      };
      const choose = (option) => {
        input.value = option.dataset.label;
        hidden.value = option.dataset.skillId;
        input.setCustomValidity('');
        close();
      };

      options.forEach((option, index) => {
        option.id = `offered-skill-option-${index}`;
        option.addEventListener('click', () => choose(option));
      });

      input.addEventListener('focus', () => filter(input.value));
      input.addEventListener('input', () => {
        hidden.value = '';
        input.setCustomValidity('');
        filter(input.value);
      });
      input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
          event.preventDefault();
          if (list.hidden) filter(input.value);
          highlight(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
          event.preventDefault();
          if (list.hidden) filter(input.value);
          highlight(activeIndex < 0 ? visibleOptions().length - 1 : activeIndex - 1);
        } else if (event.key === 'Enter' && !list.hidden) {
          const matches = visibleOptions();
          if (matches.length) {
            event.preventDefault();
            choose(matches[activeIndex >= 0 ? activeIndex : 0]);
          }
        } else if (event.key === 'Escape') {
          close();
        }
      });
      document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) close();
      });
      picker.closest('form').addEventListener('submit', (event) => {
        if (!hidden.value) {
          input.setCustomValidity('Choose a skill from the suggestions.');
          input.reportValidity();
          event.preventDefault();
        }
      });
    })();
  </script>
@endpush
