@extends('layouts.app')
@section('title', 'AI Assistant')

@section('content')
  <section class="wrap">
    <span class="tag">Local Ollama AI</span>
    <h1 class="assistant-title">Your learning assistant.</h1>
    <p class="mu">Ask about programming, design, or learning strategies. This learning chat uses the configured Ollama server and is not saved. The floating support chatbot keeps its own conversation history.</p>

    <div class="panel ai-settings">
      <div class="field">
        <label for="aiModel">Smart Assistant</label>
        <input id="aiModel" class="inp" autocomplete="off">
      </div>
      <button class="b" type="button" id="saveModel">Save model</button>
      <button class="b" type="button" id="checkAi">Test connection</button>
      <span class="mu" id="aiStatus" role="status">Connection not checked</span>
    </div>

    <section class="panel">
      <h3>Ask about learning a skill</h3>
      <div class="chat-messages" id="chatMessages" aria-live="polite"></div>
      <form class="ai-form" id="chatForm" data-no-loading>
        <label class="sr-only" for="chatInput">Your question</label>
        <textarea id="chatInput" class="inp" rows="3" maxlength="2000" placeholder="Ask about programming, design, or learning strategies..."></textarea>
        <button class="b by mt" type="submit" id="chatSubmit">Send</button>
      </form>
      <p class="mu small">Want a saved, step-by-step plan? <a class="link" href="{{ route('roadmaps.index') }}">Create an AI learning roadmap</a>.</p>
    </section>
  </section>
@endsection

@push('scripts')
  <script src="{{ asset('js/ollamaService.js') }}"></script>
  <script>
    (() => {
      const svc = window.OllamaService;
      const box = document.getElementById('chatMessages');
      const status = document.getElementById('aiStatus');
      const input = document.getElementById('chatInput');
      const submit = document.getElementById('chatSubmit');
      const model = document.getElementById('aiModel');
      const history = [];
      const add = (role, text, extra = '') => {
        const el = document.createElement('div');
        el.className = ('chat-message ' + (role === 'user' ? 'chat-user' : 'chat-assistant') + ' ' + extra).trim();
        el.textContent = text;
        box.append(el);
        box.scrollTop = box.scrollHeight;
        return el;
      };
      const setStatus = (msg, err) => { status.textContent = msg; status.classList.toggle('ai-error', !!err); };
      model.value = svc.getSettings().model;
      add('assistant', 'Hi! Ask me about learning a skill.');

      document.getElementById('saveModel').addEventListener('click', () => {
        try { setStatus('Model saved: ' + svc.saveSettings({ model: model.value }).model); } catch (e) { setStatus(e.message, true); }
      });
      document.getElementById('checkAi').addEventListener('click', async (e) => {
        e.target.disabled = true; setStatus('Checking local Ollama…');
        try { const r = await svc.checkConnection(); setStatus('Ollama is ready. Model: ' + r.model); }
        catch (err) { setStatus(err.message, true); }
        finally { e.target.disabled = false; }
      });
      document.getElementById('chatForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const content = input.value.trim();
        if (!content) { input.focus(); return; }
        input.value = '';
        add('user', content);
        history.push({ role: 'user', content });
        const pending = add('assistant', 'Ollama is thinking…', 'chat-pending');
        submit.disabled = input.disabled = true;
        try {
          const answer = await svc.chat(history);
          pending.textContent = answer; pending.classList.remove('chat-pending');
          history.push({ role: 'assistant', content: answer });
        } catch (err) {
          pending.textContent = err.message; pending.classList.remove('chat-pending'); pending.classList.add('ai-error');
          history.pop(); setStatus(err.message, true);
        } finally { submit.disabled = input.disabled = false; input.focus(); }
      });
    })();
  </script>
@endpush
