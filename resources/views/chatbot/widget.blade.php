@php
  $chatbotStorageScope = auth()->check()
      ? 'user-'.auth()->id()
      : 'guest-'.hash('sha256', session()->getId());
@endphp

<div
  class="sb-chatbot"
  data-chatbot-widget
  data-storage-key="skillbridge.chatbot.{{ $chatbotStorageScope }}"
  data-history-url="{{ route('chatbot.history', ['conversation' => '__CONVERSATION__']) }}"
  data-message-url="{{ route('chatbot.message') }}"
  data-auto-open="{{ request()->query('chat') === 'open' ? '1' : '0' }}"
  data-requested-conversation-id="{{ request()->query('conversation_id', '') }}"
  data-start-new="{{ request()->boolean('new') ? '1' : '0' }}"
>
  <section id="sb-chatbot-panel" class="sb-chatbot__panel" data-chatbot-panel role="dialog" aria-modal="false" aria-labelledby="sb-chatbot-title" hidden>
    <header class="sb-chatbot__header">
      <div>
        <h2 id="sb-chatbot-title">SkillBridge Assistant</h2>
        <p>Ask about active offers. History is saved to your account or session.</p>
      </div>
      <div class="sb-chatbot__header-actions">
        <button class="sb-chatbot__icon-button" type="button" data-chatbot-new aria-label="Start a new chat" title="New chat">
          <i class="fa-solid fa-plus" aria-hidden="true"></i>
        </button>
        <button class="sb-chatbot__icon-button" type="button" data-chatbot-close aria-label="Close chat">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
      </div>
    </header>

    <div class="sb-chatbot__messages" data-chatbot-messages role="log" aria-live="polite" aria-relevant="additions text" aria-label="Chat messages">
      <div class="sb-chatbot__message sb-chatbot__message--assistant" data-chatbot-greeting>Hello! How can I help you?</div>
    </div>

    <p class="sb-chatbot__status" data-chatbot-status role="status" aria-live="polite" aria-atomic="true"></p>

    <form class="sb-chatbot__form" data-chatbot-form data-no-loading>
      <label class="sr-only" for="sb-chatbot-input">Your message</label>
      <textarea id="sb-chatbot-input" class="inp" data-chatbot-input rows="2" maxlength="2000" placeholder="Type your message…" required></textarea>
      <button class="b by sb-chatbot__send" type="submit" data-chatbot-send aria-label="Send message">
        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
      </button>
    </form>
  </section>

  <button class="sb-chatbot__launcher" type="button" data-chatbot-launcher aria-expanded="false" aria-controls="sb-chatbot-panel" aria-label="Open SkillBridge chat">
    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
    <span>Chat</span>
  </button>
</div>
