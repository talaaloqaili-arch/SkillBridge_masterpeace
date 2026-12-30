@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Messages')
@section('subtitle', 'Private conversations with your exchange partners.')

@section('content')
  @php($me = auth()->user())
  @if($conversations->isEmpty())
    <x-empty icon="fa-comments" title="No conversations yet">
      Each exchange gets its own private conversation. Send or accept an exchange request to start chatting.
      <x-slot:action><a class="b by" href="{{ route('listings.browse') }}">Browse listings</a></x-slot:action>
    </x-empty>
  @else
    <div @class(['inbox', 'has-thread' => $current])>
      <div class="inbox-sidebar">
        <nav class="inbox-list" aria-label="Conversations">
          @foreach($conversations as $c)
            @php($p = $c->otherParticipant($me))
            <a href="{{ route('messages.index', ['exchange' => $c->id]) }}" @class(['on' => $current?->id === $c->id])>
              <x-avatar :user="$p" />
              <span class="grow">
                <b class="truncate">{{ $p->name }}</b>
                <small class="truncate">{{ $c->listing->title }}</small>
              </span>
              @if($c->unread_count)<span class="badge badge-yellow">{{ $c->unread_count }}</span>@endif
            </a>
          @endforeach
        </nav>
        @if($conversations->hasPages()){{ $conversations->links() }}@endif
      </div>

      <section class="thread" aria-label="Conversation">
        @if(! $current)
          <div class="empty" style="margin:auto;border:0">
            <div class="ic"><i class="fa-solid fa-comment-dots"></i></div>
            <h3>Select a conversation</h3>
            <p>Choose an exchange on the left to read and send messages.</p>
          </div>
        @else
          @php($partner = $current->otherParticipant($me))
          <div class="thread-head">
            <div class="um">
              <a class="b sm side-toggle sb-arrow-control sb-arrow-control--left" href="{{ route('messages.index') }}" aria-label="Back to conversations"><x-animated-arrow direction="left" /></a>
              <x-avatar :user="$partner" />
              <div><b>{{ $partner->name }}</b><br><span class="xs mu">{{ $current->listing->title }}</span></div>
            </div>
            <div class="cluster">
              <x-badge :status="$current->status" />
              <a class="b sm" href="{{ route('exchanges.show', $current) }}">Exchange details</a>
            </div>
          </div>
          <div class="thread-body" aria-live="polite">
            @forelse($thread as $message)
              @php($mine = $message->sender_id === $me->id)
              <div @class(['bubble', 'me' => $mine, 'them' => ! $mine]) @if($loop->last) id="latest" @endif>
                <div class="txt">{{ $message->message }}</div>
                <time datetime="{{ $message->created_at->toIso8601String() }}">
                  {{ $mine ? 'You' : $message->sender->name }} · {{ $message->created_at->format('M j, H:i') }}
                  @if($mine && $message->read_at) · <i class="fa-solid fa-check-double" title="Read"></i>@endif
                </time>
                @unless($mine)
                  <details class="xs" style="margin-top:4px">
                    <summary style="cursor:pointer;opacity:.6">Report</summary>
                    @include('partials.report-form', ['type' => 'message', 'id' => $message->id])
                  </details>
                @endunless
              </div>
            @empty
              <div class="empty" style="margin:auto;border:0"><h3>No messages yet</h3><p>Say hello and agree on your first session.</p></div>
            @endforelse
          </div>
          @if($thread->hasPages())<div class="thread-pagination">{{ $thread->links() }}</div>@endif
          @if(in_array($current->status, ['rejected', 'cancelled']))
            <p class="mu small center" style="padding:14px">This exchange is closed for new messages.</p>
          @else
            <form method="POST" action="{{ route('messages.store', $current) }}" class="thread-form" data-message-form data-no-loading>
              @csrf
              <label class="sr-only" for="message">Message</label>
              <textarea id="message" name="message" class="inp @error('message') is-invalid @enderror" required maxlength="2000" placeholder="Write a message… (Enter to send, Shift+Enter for a new line)" data-message-input>{{ old('message') }}</textarea>
              <button class="b by" type="submit" aria-label="Send"><i class="fa-solid fa-paper-plane"></i><span class="sr-only">Send</span></button>
            </form>
          @endif
        @endif
      </section>
    </div>
  @endif
@endsection
