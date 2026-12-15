<?php
/**
 * includes/chatbot_widget.php — Icône flottante + fenêtre de chat.
 * À inclure une fois par page (voir includes/footer.php), après que
 * $user, $csrf, CSRF_TOKEN soient disponibles (déjà le cas via header.php).
 */
?>
<div id="chatbotRoot">
  <button id="chatbotToggle" type="button" aria-label="Ouvrir l'assistant" title="Assistant GestionOCR">
    <i class="fa-solid fa-comment-dots" id="chatbotToggleIcon"></i>
  </button>

  <div id="chatbotWindow" class="hidden" role="dialog" aria-label="Assistant GestionOCR">
    <header class="chatbot-header">
      <div class="chatbot-header-title">
        <i class="fa-solid fa-robot"></i>
        <div>
          <div class="chatbot-title">Assistant GestionOCR</div>
          <div class="chatbot-subtitle"><span id="chatbotStatusDot" class="chatbot-status-dot"></span><span id="chatbotStatusText">Assistant local (Ollama)</span></div>
        </div>
      </div>
      <div class="chatbot-header-actions">
        <button type="button" id="chatbotClearBtn" title="Vider la conversation" aria-label="Vider la conversation">
          <i class="fa-solid fa-trash-can"></i>
        </button>
        <button type="button" id="chatbotCloseBtn" title="Fermer" aria-label="Fermer">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
    </header>

    <div id="chatbotMessagesWrap" class="chatbot-messages-wrap">
      <div id="chatbotMessages" class="chatbot-messages">
        <div class="chatbot-msg chatbot-msg-assistant">
          <div class="chatbot-bubble">
            Bonjour <?= e($user['prenom'] ?? '') ?> ! Je suis l'assistant de GestionOCR.
            Je peux vous guider pour importer un relevé, consulter votre historique,
            comprendre un menu ou répondre à vos questions sur la plateforme. Que puis-je faire pour vous ?
          </div>
        </div>
        <div id="chatbotSuggestions" class="chatbot-suggestions">
          <button type="button" class="chatbot-chip">Comment importer un relevé ?</button>
          <button type="button" class="chatbot-chip">Comment consulter mon historique ?</button>
          <button type="button" class="chatbot-chip">J'ai oublié mon mot de passe</button>
          <button type="button" class="chatbot-chip">Le mode sombre, c'est où ?</button>
        </div>
      </div>
      <button type="button" id="chatbotScrollBtn" class="chatbot-scroll-btn hidden" aria-label="Aller en bas">
        <i class="fa-solid fa-arrow-down"></i>
      </button>
    </div>

    <div id="chatbotTyping" class="chatbot-typing hidden">
      <div class="chatbot-bubble chatbot-bubble-assistant">
        <span class="chatbot-dot"></span><span class="chatbot-dot"></span><span class="chatbot-dot"></span>
      </div>
    </div>

    <form id="chatbotForm" class="chatbot-input-row" autocomplete="off">
      <div class="chatbot-input-col">
        <textarea id="chatbotInput" rows="1" maxlength="1000" placeholder="Posez votre question..." aria-label="Votre message"></textarea>
        <span id="chatbotCharCount" class="chatbot-char-count">0 / 1000</span>
      </div>
      <button type="submit" id="chatbotSendBtn" title="Envoyer" aria-label="Envoyer" disabled>
        <i class="fa-solid fa-paper-plane"></i>
      </button>
    </form>
  </div>
</div>
