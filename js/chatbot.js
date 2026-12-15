/**
 * js/chatbot.js — Widget de chat flottant.
 * Utilise CSRF_TOKEN déjà défini dans includes/header.php.
 */
(function () {
  'use strict';

  const root         = document.getElementById('chatbotRoot');
  if (!root) return; // widget non présent sur cette page

  const toggleBtn       = document.getElementById('chatbotToggle');
  const windowEl         = document.getElementById('chatbotWindow');
  const closeBtn          = document.getElementById('chatbotCloseBtn');
  const clearBtn            = document.getElementById('chatbotClearBtn');
  const messagesEl           = document.getElementById('chatbotMessages');
  const suggestionsEl         = document.getElementById('chatbotSuggestions');
  const scrollBtn               = document.getElementById('chatbotScrollBtn');
  const typingEl                 = document.getElementById('chatbotTyping');
  const formEl                    = document.getElementById('chatbotForm');
  const inputEl                    = document.getElementById('chatbotInput');
  const charCountEl                 = document.getElementById('chatbotCharCount');
  const sendBtn                      = document.getElementById('chatbotSendBtn');
  const statusDot                     = document.getElementById('chatbotStatusDot');
  const statusText                     = document.getElementById('chatbotStatusText');

  const MAX_LEN = parseInt(inputEl.getAttribute('maxlength'), 10) || 1000;
  const REQUEST_TIMEOUT_MS = 65000; // marge par rapport au timeout serveur (60s)
  const NEAR_BOTTOM_PX = 60;

  let historyLoaded = false;
  let sending = false;
  let lastFailedMessage = null;

  function isNearBottom() {
    return messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < NEAR_BOTTOM_PX;
  }

  function scrollToBottom(force) {
    if (force || isNearBottom()) {
      messagesEl.scrollTop = messagesEl.scrollHeight;
    }
  }

  function updateScrollBtn() {
    scrollBtn.classList.toggle('hidden', isNearBottom());
  }

  messagesEl.addEventListener('scroll', updateScrollBtn);
  scrollBtn.addEventListener('click', () => scrollToBottom(true));

  function hideSuggestions() {
    suggestionsEl.classList.add('hidden');
  }

  /** Ajoute une bulle de message à l'écran. role: 'user' | 'assistant' | 'error' */
  function appendMessage(role, text, opts) {
    opts = opts || {};
    const wrap = document.createElement('div');
    wrap.className = 'chatbot-msg chatbot-msg-' + (role === 'error' ? 'error' : role) +
                      (role === 'user' ? ' chatbot-msg-user' : ' chatbot-msg-assistant');
    const bubble = document.createElement('div');
    bubble.className = 'chatbot-bubble';
    bubble.textContent = text; // textContent : jamais d'injection HTML depuis une réponse IA
    wrap.appendChild(bubble);

    if (role === 'error' && opts.retryable) {
      const retryBtn = document.createElement('button');
      retryBtn.type = 'button';
      retryBtn.className = 'chatbot-retry-btn';
      retryBtn.textContent = 'Réessayer';
      retryBtn.addEventListener('click', () => {
        if (lastFailedMessage) sendMessage(lastFailedMessage, true);
      });
      bubble.appendChild(document.createElement('br'));
      bubble.appendChild(retryBtn);
    }

    messagesEl.appendChild(wrap);
    scrollToBottom(true);
    updateScrollBtn();
  }

  function setOnlineStatus(online) {
    statusDot.classList.toggle('offline', !online);
    statusText.textContent = online ? 'Assistant local (Ollama)' : 'Assistant indisponible';
  }

  function showTyping(show) {
    typingEl.classList.toggle('hidden', !show);
    if (show) scrollToBottom(true);
  }

  /** Vérifie rapidement si Ollama est joignable, sans envoyer de message. */
  async function pingStatus() {
    try {
      const res = await fetch('api/chat/status.php');
      const data = await res.json();
      if (data.ok) {
        setOnlineStatus(!!data.online);
        if (data.online && !data.model_ready) {
          statusText.textContent = 'Modèle non installé';
        }
      }
    } catch (e) {
      // Silencieux : le statut se réévaluera au prochain envoi de message.
    }
  }

  /** Charge l'historique de conversation depuis le serveur (une seule fois). */
  async function loadHistory() {
    if (historyLoaded) return;
    historyLoaded = true;
    try {
      const res = await fetch('api/chat/history.php');
      const data = await res.json();
      if (data.ok && Array.isArray(data.messages) && data.messages.length) {
        messagesEl.innerHTML = ''; // remplace le message d'accueil + suggestions
        data.messages.forEach(m => appendMessage(m.role, m.contenu));
      } else {
        scrollToBottom(true);
      }
    } catch (e) {
      // Silencieux : l'historique n'est qu'un confort, pas bloquant.
    }
  }

  function updateCharCount() {
    const len = inputEl.value.length;
    charCountEl.textContent = len + ' / ' + MAX_LEN;
    charCountEl.classList.toggle('chatbot-char-count-warn', len > MAX_LEN * 0.9);
  }

  function updateSendState() {
    sendBtn.disabled = sending || inputEl.value.trim() === '';
  }

  function openWindow() {
    windowEl.classList.remove('hidden');
    toggleBtn.setAttribute('aria-label', 'Fermer l\'assistant');
    loadHistory();
    pingStatus();
    setTimeout(() => inputEl.focus(), 50);
  }

  function closeWindow() {
    windowEl.classList.add('hidden');
    toggleBtn.setAttribute('aria-label', 'Ouvrir l\'assistant');
  }

  toggleBtn.addEventListener('click', () => {
    windowEl.classList.contains('hidden') ? openWindow() : closeWindow();
  });
  closeBtn.addEventListener('click', closeWindow);

  clearBtn.addEventListener('click', async () => {
    if (!confirm('Vider tout l\'historique de la conversation ?')) return;
    try {
      const data = await apiPost('api/chat/clear.php', {});
      if (data.ok) {
        messagesEl.innerHTML = '';
        appendMessage('assistant', 'Conversation réinitialisée. Comment puis-je vous aider ?');
      }
    } catch (e) {
      appendMessage('error', "Impossible de vider la conversation pour le moment.");
    }
  });

  // Suggestions rapides : un clic remplit le champ et envoie directement.
  suggestionsEl.addEventListener('click', (e) => {
    const chip = e.target.closest('.chatbot-chip');
    if (!chip) return;
    sendMessage(chip.textContent);
  });

  // Textarea qui grandit automatiquement avec le contenu (limité par CSS max-height).
  inputEl.addEventListener('input', () => {
    inputEl.style.height = 'auto';
    inputEl.style.height = inputEl.scrollHeight + 'px';
    updateCharCount();
    updateSendState();
  });

  // Entrée = envoyer, Maj+Entrée = nouvelle ligne.
  inputEl.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      if (!sendBtn.disabled) formEl.requestSubmit();
    }
  });

  formEl.addEventListener('submit', (e) => {
    e.preventDefault();
    const message = inputEl.value.trim();
    if (!message) return;
    sendMessage(message);
  });

  /**
   * Envoie un message au serveur. `isRetry` évite de réafficher la bulle
   * utilisateur quand on relance un message déjà affiché après une erreur.
   */
  async function sendMessage(message, isRetry) {
    if (sending) return;
    message = message.trim();
    if (!message) return;

    hideSuggestions();

    if (!isRetry) {
      appendMessage('user', message);
      inputEl.value = '';
      inputEl.style.height = 'auto';
      updateCharCount();
    }

    sending = true;
    updateSendState();
    showTyping(true);

    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

    try {
      const res = await fetch('api/chat/send.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message, csrf_token: CSRF_TOKEN }),
        signal: controller.signal,
      });

      let data;
      try {
        data = await res.json();
      } catch (parseErr) {
        data = { ok: false, message: 'Réponse invalide du serveur.' };
      }

      showTyping(false);

      if (data.ok) {
        lastFailedMessage = null;
        setOnlineStatus(true);
        appendMessage('assistant', data.reply);
      } else if (res.status === 429 || data.error === 'rate_limited') {
        appendMessage('error', data.message || 'Trop de messages envoyés, merci de patienter un instant.');
      } else {
        lastFailedMessage = message;
        const offline = data.error === 'ollama_down' || data.error === 'model_unavailable';
        setOnlineStatus(!offline);
        appendMessage('error', data.message || 'Une erreur est survenue. Veuillez réessayer.', { retryable: true });
      }
    } catch (err) {
      showTyping(false);
      lastFailedMessage = message;
      setOnlineStatus(false);
      const timedOut = err && err.name === 'AbortError';
      appendMessage(
        'error',
        timedOut
          ? "L'assistant met trop de temps à répondre. Réessayez dans un instant."
          : "Impossible de contacter le serveur. Vérifiez votre connexion et réessayez.",
        { retryable: true }
      );
    } finally {
      clearTimeout(timeoutId);
      sending = false;
      updateSendState();
      inputEl.focus();
    }
  }

  updateCharCount();
  updateSendState();
})();
