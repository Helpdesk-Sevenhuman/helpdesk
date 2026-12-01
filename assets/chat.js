(() => {
  const panel = document.querySelector('#helpdesk-chat');
  const launch = document.querySelector('.chat-launch');
  if (!panel || !launch || !('showPopover' in panel)) return;

  const form = panel.querySelector('.chat-form');
  const input = form.elements.message;
  const messages = panel.querySelector('.chat-messages');
  const prompts = panel.querySelector('.chat-prompts');
  const scroll = panel.querySelector('.chat-scroll');
  const send = panel.querySelector('.chat-send');
  const mic = panel.querySelector('.chat-mic');
  const close = panel.querySelector('.chat-close');
  const stage = panel.querySelector('[data-chat-stage]');
  const feedback = panel.querySelector('.chat-feedback');
  const voiceNotice = panel.querySelector('.chat-voice-notice');
  const startVoice = panel.querySelector('[data-voice-start]');
  const sound = panel.querySelector('#chat-sound-icon');
  const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  const mobile = window.matchMedia('(max-width: 520px)');
  const idleText = stage.textContent;
  let previous = '';
  let pending = false;
  let recognition;
  let speaking;

  function updateState() {
    const state = recognition ? 'listening' : pending ? 'thinking' : speaking ? 'speaking' : 'idle';
    panel.dataset.state = state;
    stage.textContent = {
      listening: 'Đang nghe…',
      thinking: 'Đang chuẩn bị câu trả lời…',
      speaking: 'Đang đọc câu trả lời…',
      idle: idleText,
    }[state];
    mic.setAttribute('aria-pressed', String(Boolean(recognition)));
    mic.disabled = pending;
    send.disabled = pending || Boolean(recognition);
  }

  function setFeedback(text = '') {
    feedback.textContent = text;
    feedback.hidden = !text;
  }

  function scrollToBottom() {
    scroll.scrollTop = scroll.scrollHeight;
  }

  function stopSpeech() {
    if (!speaking) return;
    speaking.control.setAttribute('aria-pressed', 'false');
    speaking = undefined;
    window.speechSynthesis.cancel();
    updateState();
  }

  function readReply(text, control) {
    const wasSpeaking = speaking?.control === control;
    stopSpeech();
    if (wasSpeaking) return;
    const voice = window.speechSynthesis.getVoices().find(item => item.localService && /^vi(?:[-_]|$)/i.test(item.lang));
    if (!voice) {
      setFeedback('Thiết bị chưa có giọng đọc tiếng Việt. Bạn vẫn có thể đọc câu trả lời trong chat.');
      return;
    }
    setFeedback();
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'vi-VN';
    utterance.voice = voice;
    speaking = { utterance, control };
    control.setAttribute('aria-pressed', 'true');
    utterance.onend = utterance.onerror = () => {
      if (speaking?.utterance !== utterance) return;
      speaking = undefined;
      control.setAttribute('aria-pressed', 'false');
      updateState();
    };
    window.speechSynthesis.speak(utterance);
    updateState();
  }

  function appendReply(text, source, action) {
    const paragraph = document.createElement('p');
    paragraph.className = 'chat-message ' + (source === 'customer' ? 'chat-customer' : 'chat-answer');
    paragraph.textContent = text;
    if (source === 'customer') {
      messages.append(paragraph);
      scrollToBottom();
      return;
    }
    const row = document.createElement('div');
    row.className = 'chat-answer-row';
    const actions = document.createElement('div');
    actions.className = 'chat-answer-actions';
    if (action && typeof action.url === 'string' && typeof action.label === 'string') {
      const target = new URL(action.url, location.href);
      if (target.origin === location.origin && target.pathname === new URL(form.action).pathname) {
        const link = document.createElement('a');
        link.href = target.href;
        link.textContent = action.label;
        actions.append(link);
      }
    }
    if ('speechSynthesis' in window) {
      const audio = document.createElement('button');
      audio.className = 'chat-icon-button';
      audio.type = 'button';
      audio.setAttribute('aria-label', 'Đọc câu trả lời');
      audio.setAttribute('aria-pressed', 'false');
      audio.title = 'Đọc câu trả lời';
      audio.append(sound.content.cloneNode(true));
      audio.addEventListener('click', () => readReply(text, audio));
      actions.append(audio);
    }
    row.append(paragraph, actions);
    messages.append(row);
    scrollToBottom();
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const question = input.value.trim();
    if (!question || pending || recognition) return;
    stopSpeech();
    setFeedback();
    const data = new URLSearchParams({ csrf: form.elements.csrf.value, message: question, previous });
    input.value = '';
    prompts.hidden = true;
    pending = true;
    updateState();
    appendReply(question, 'customer');
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 37000);
    try {
      const response = await fetch(form.action, {
        method: 'POST', body: data, signal: controller.signal, headers: { Accept: 'application/json' },
      });
      const result = await response.json();
      if (!response.ok || typeof result.reply !== 'string') {
        throw new Error(result.error || 'Không nhận được câu trả lời.');
      }
      previous = result.retain_context === false ? '' : question;
      appendReply(result.reply, result.mode, result.action);
      if (panel.dataset.model === 'enabled' && result.mode === 'fallback') {
        setFeedback('Đang dùng hướng dẫn có sẵn của Helpdesk.');
      }
    } catch (error) {
      if (!input.value) input.value = question;
      setFeedback(error.name === 'AbortError' || error instanceof TypeError || error instanceof SyntaxError
        ? 'Chưa kết nối được với trợ lý. Bạn thử gửi lại nhé.' : error.message);
    } finally {
      clearTimeout(timeout);
      pending = false;
      updateState();
    }
  });

  input.addEventListener('keydown', event => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
    event.preventDefault();
    if (!pending && !recognition && input.value.trim()) form.requestSubmit();
  });

  prompts.addEventListener('click', event => {
    const prompt = event.target.closest('[data-question]');
    if (!prompt || pending) return;
    input.value = prompt.dataset.question;
    form.requestSubmit();
  });

  function stopRecognition() {
    if (!recognition) return;
    const active = recognition;
    recognition = undefined;
    active.abort();
    updateState();
  }

  if (Recognition && window.isSecureContext) {
    mic.hidden = false;
    mic.addEventListener('click', () => {
      if (recognition) {
        stopRecognition();
        return;
      }
      voiceNotice.hidden = false;
      startVoice.focus();
    });
    panel.querySelector('[data-voice-cancel]').addEventListener('click', () => {
      voiceNotice.hidden = true;
      mic.focus();
    });
    startVoice.addEventListener('click', () => {
      if (pending || recognition) return;
      voiceNotice.hidden = true;
      mic.focus();
      stopSpeech();
      setFeedback();
      const active = new Recognition();
      recognition = active;
      active.lang = 'vi-VN';
      active.onresult = event => {
        if (recognition !== active || !event.results[0]?.[0]) return;
        input.value = [input.value.trim(), event.results[0][0].transcript.trim()].filter(Boolean).join(' ').slice(0, input.maxLength);
        input.focus();
      };
      active.onerror = () => {
        if (recognition === active) setFeedback('Chưa nhận được giọng nói. Bạn kiểm tra quyền micro hoặc nhập bằng bàn phím nhé.');
      };
      active.onend = () => {
        if (recognition !== active) return;
        recognition = undefined;
        updateState();
      };
      try {
        active.start();
      } catch {
        recognition = undefined;
        setFeedback('Không mở được micro. Bạn có thể nhập bằng bàn phím.');
      }
      updateState();
    });
  }

  function resizeForKeyboard() {
    if (!window.visualViewport) return;
    const viewport = window.visualViewport;
    panel.style.setProperty('--chat-view-height', `${viewport.height}px`);
    panel.style.setProperty('--chat-keyboard', `${Math.max(0, innerHeight - viewport.height - viewport.offsetTop)}px`);
  }
  window.visualViewport?.addEventListener('resize', resizeForKeyboard);
  window.visualViewport?.addEventListener('scroll', resizeForKeyboard);
  panel.addEventListener('toggle', event => {
    launch.setAttribute('aria-expanded', String(event.newState === 'open'));
    if (event.newState === 'open') {
      resizeForKeyboard();
      (mobile.matches ? close : input).focus({ preventScroll: true });
      scrollToBottom();
    } else {
      stopRecognition();
      stopSpeech();
      voiceNotice.hidden = true;
      if (panel.contains(document.activeElement) || document.activeElement === document.body) launch.focus();
    }
  });
  launch.setAttribute('aria-expanded', 'false');
  launch.hidden = false;
})();
