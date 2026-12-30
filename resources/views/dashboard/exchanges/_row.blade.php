{{-- One exchange row. Needs $exchange; optional $actions (bool). --}}
@php($me = auth()->user())
@php($partner = $exchange->otherParticipant($me))
<div class="list-item" style="align-items:flex-start">
  <x-avatar :user="$partner" />
  <div class="grow">
    <b class="truncate">{{ $exchange->listing->title }}</b>
    <small>
      {{ $exchange->requester_id === $me->id ? 'You → '.$partner->name : $partner->name.' → you' }}
      · {{ $exchange->listing->skill->name }}@if($exchange->offeredSkill) ⇄ {{ $exchange->offeredSkill->name }}@endif
      · {{ $exchange->created_at->diffForHumans() }}
    </small>
    @if(($showMessage ?? false) && $exchange->message)
      <p class="small mu break" style="margin-top:6px">“{{ \Illuminate\Support\Str::limit($exchange->message, 200) }}”</p>
    @endif
  </div>
  <div class="cluster" style="justify-content:flex-end">
    <x-badge :status="$exchange->status" />
    @if(($actions ?? false) && $exchange->recipient_id === $me->id && $exchange->status === 'pending')
      @if($exchange->paymentAllowsAcceptance())
        <form method="POST" action="{{ route('exchanges.accept', $exchange) }}" data-confirm="Accept {{ $partner->name }}'s request? The exchange will become active." data-confirm-label="Accept">
          @csrf @method('PATCH')
          <button class="b by sm" type="submit"><i class="fa-solid fa-check"></i>Accept</button>
        </form>
      @else
        <span class="small mu">Waiting for payment confirmation and administrator approval.</span>
      @endif
      <form method="POST" action="{{ route('exchanges.reject', $exchange) }}" data-confirm="Decline {{ $partner->name }}'s request?" data-confirm-label="Decline" data-danger>
        @csrf @method('PATCH')
        <button class="b sm b-danger" type="submit"><i class="fa-solid fa-xmark"></i>Decline</button>
      </form>
    @endif
    <a class="b sm" href="{{ route('exchanges.show', $exchange) }}">Open</a>
  </div>
</div>
