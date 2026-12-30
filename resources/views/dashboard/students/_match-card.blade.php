@php
  $student = $match['user'];
  $offeringOptions = $match['can_learn_from_you']->isNotEmpty()
      ? $match['can_learn_from_you']
      : $myOfferings;
  $firstOffering = $offeringOptions->first();
@endphp
<article class="card smart-match-card">
  <div class="smart-match-card__identity">
    <x-avatar :user="$student" size="lg" />
    <div class="smart-match-card__identity-copy">
      <h3><a href="{{ route('students.show', $student) }}">{{ $student->name }}</a></h3>
      <span class="xs mu">{{ $match['is_mutual'] ? 'Two-way exchange match' : 'Learning match' }}</span>
    </div>
    <div class="smart-match-card__score">{{ $match['score'] }}<span>%</span></div>
  </div>

  <div class="smart-match-score">
    <strong>{{ $match['score'] }}% compatible</strong>
    <progress max="100" value="{{ $match['score'] }}" aria-label="{{ $match['score'] }} percent compatibility"></progress>
  </div>

  <div class="smart-match-skills">
    <div>
      <span class="label xs mu">CAN TEACH YOU</span>
      <div class="chips">
        @forelse($match['can_teach_you'] as $listing)
          <span class="chipx teach">{{ $listing->skill->name }} <small>{{ ucfirst($listing->proficiency_level ?? 'unspecified') }}</small></span>
        @empty
          <span class="xs mu">No direct teaching match</span>
        @endforelse
      </div>
    </div>
    <div>
      <span class="label xs mu">YOU CAN TEACH</span>
      <div class="chips">
        @forelse($match['can_learn_from_you'] as $listing)
          <span class="chipx">{{ $listing->skill->name }}</span>
        @empty
          <span class="xs mu">No direct learning match</span>
        @endforelse
      </div>
    </div>
  </div>

  <p class="small smart-match-explanation">{{ $match['explanation'] }}</p>

  @if($match['shared_categories']->isNotEmpty())
    <p class="xs mu smart-match-card__shared">Shared interests: {{ $match['shared_categories']->join(', ') }}</p>
  @endif

  <div class="smart-match-card__actions">
    <a class="b sm" href="{{ route('students.show', $student) }}">View profile</a>
    @if($match['offer_listing'] && $offeringOptions->isNotEmpty())
      <details class="smart-match-request">
        <summary class="b by sm">Send exchange request</summary>
        <form method="POST" action="{{ route('exchanges.store', $match['offer_listing']) }}" class="stack mt">
          @csrf
          <div class="field">
            <label for="offered-skill-{{ $student->id }}">Skill you can teach</label>
            <select id="offered-skill-{{ $student->id }}" name="offered_skill_id" class="inp" required>
              @foreach($offeringOptions as $offering)
                <option value="{{ $offering->skill_id }}">{{ $offering->skill->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="match-message-{{ $student->id }}">Message</label>
            <textarea id="match-message-{{ $student->id }}" name="message" class="inp" minlength="10" maxlength="1000" required>I would like to learn {{ $match['offer_listing']->skill->name }} and can teach {{ $firstOffering->skill->name }} in return.</textarea>
          </div>
          <button class="b by sm" type="submit">Send request</button>
        </form>
      </details>
    @else
      <a class="b by sm" href="{{ route('my-skills.index') }}">Add a skill to exchange</a>
    @endif
  </div>
</article>
