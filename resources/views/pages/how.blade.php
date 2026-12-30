@php
  $faqs = [
    [
      'question' => 'Do I need to be an expert to teach?',
      'answer' => 'Not at all. Share something you understand well enough to help a peer get started. Be clear about your proficiency level and learn together along the way.',
    ],
    [
      'question' => 'What kinds of skills can I exchange?',
      'answer' => 'Programming, UI/UX design, digital marketing, data analysis, languages, video editing and more. An administrator curates the skill catalog so listings stay organised.',
    ],
    [
      'question' => 'How does an exchange work?',
      'answer' => 'Find a listing, send a request with a short message and the skill you offer in return. When the owner accepts, the exchange becomes active and you can schedule sessions and message each other.',
    ],
    [
      'question' => 'Can we learn online or meet in person?',
      'answer' => 'Plan a format that works for both of you. Add a meeting link to online sessions. For in-person sessions, choose a public place and keep your boundaries clear.',
    ],
    [
      'question' => 'What happens after we finish?',
      'answer' => 'Either partner marks the exchange as completed. You can then review each other with a 1–5 star rating and a comment.',
    ],
    [
      'question' => 'How do I report a problem?',
      'answer' => 'Use the “Report” button on a profile, listing or message. Our administrators review every report.',
    ],
  ];
@endphp

  <section class="wrap feature-section" id="how-it-works" data-nav-section="how-it-works">
    <span class="tag" data-reveal="up">How It Works</span>
    <h2 data-reveal="up" data-reveal-delay="70">Three simple steps. A two-way win.</h2>
    <p class="mu" data-reveal="up" data-reveal-delay="140">No one-way lectures. Just students helping students move forward.</p>
    @include('pages._steps')
    <div class="row" style="margin-top:40px">
      <a class="b by lg sb-arrow-control sb-arrow-control--right" href="#explore" data-reveal="up">
        Start exploring <x-animated-arrow direction="right" size="compact" />
      </a>
    </div>
  </section>
  <section class="alt" id="faq" data-nav-section="how-it-works">
    <div class="wrap faq feature-section__inner">
      <div class="faq-intro">
        <span class="tag" data-reveal="up">A Few Things To Know</span>
        <h2 data-reveal="up" data-reveal-delay="70">Curious? You’re in good company.</h2>
        <p class="mu" data-reveal="up" data-reveal-delay="140">A little clarity before your first exchange.</p>
        <div class="faq-intro__illustration" aria-hidden="true" data-reveal="up" data-reveal-delay="190">
          <i class="fa-solid fa-circle-question"></i>
        </div>
        <aside class="faq-help" aria-labelledby="faqHelpTitle" data-reveal="up">
          <span class="faq-help__icon" aria-hidden="true"><i class="fa-solid fa-headset"></i></span>
          <div class="faq-help__content">
            <h3 id="faqHelpTitle">Need a little more help?</h3>
            <p class="mu">Our team is happy to help you get ready for your first exchange.</p>
            <a class="b sm" href="{{ route('contact') }}">Contact us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </div>
        </aside>
      </div>
      <div class="faq-accordion" id="faqList">
        @foreach($faqs as $index => $faq)
          <article class="fi{{ $index === 0 ? ' on' : '' }}" data-reveal="up" data-reveal-delay="{{ min($index * 55, 275) }}">
            <button id="faq-question-{{ $index }}" class="fq" type="button"
                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                    aria-controls="faq-answer-{{ $index }}">
              <span class="faq-question__text">{{ $faq['question'] }}</span>
              <span class="fx" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
            </button>
            <div class="faq-answer" id="faq-answer-{{ $index }}" aria-labelledby="faq-question-{{ $index }}">{{ $faq['answer'] }}</div>
          </article>
        @endforeach
      </div>
    </div>
  </section>
