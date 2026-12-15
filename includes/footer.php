    </main>
    <footer class="app-footer">&copy; <?= date('Y') ?> Gestion Bancaire OCR — projet académique</footer>
  </div>
</div>
<?php require __DIR__ . '/chatbot_widget.php'; ?>
<script src="js/chatbot.js"></script>
<script>
  // Bouton de déconnexion : simple lien vers logout.php (voir sidebar), rien à faire ici.
  // Sidebar responsive (repris de layout.js) :
  (function () {
    const mq = window.matchMedia('(max-width: 991px)');
    const toggleBtn = document.getElementById('sidebarToggle');
    const applyResp = () => { if (toggleBtn) toggleBtn.style.display = mq.matches ? 'inline-flex' : 'none'; };
    applyResp();
    mq.addEventListener('change', applyResp);
  })();

  // Actualisation automatique des notifications (toutes les 30s), sans recharger
  // la page : met à jour le badge de la cloche et affiche un toast + un son
  // discret dès qu'une nouvelle notification arrive.
  (function () {
    let lastSeenId = null; // initialisé au premier sondage (pas de toast au chargement)

    function playNotifSound() {
      try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.001, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.15, ctx.currentTime + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
        osc.connect(gain).connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.35);
      } catch (e) { /* audio non disponible : on ignore silencieusement */ }
    }

    function updateBadge(id, count) {
      const badge = document.getElementById(id);
      if (!badge) return;
      badge.textContent = count;
      badge.style.display = count > 0 ? 'flex' : 'none';
    }

    async function pollNotifications() {
      try {
        const data = await apiGet('api/notifications/poll.php');
        if (!data.ok) return;
        updateBadge('bellBadge', data.unread);
        updateBadge('messagesBadge', data.unread_messages || 0);

        if (lastSeenId === null) {
          lastSeenId = data.last_id; // première réponse : on établit juste la référence
          return;
        }
        if (data.last_id && data.last_id !== lastSeenId) {
          lastSeenId = data.last_id;
          const isMessage = !!data.last_conversation_id;
          const isImportant = data.last_priorite === 'importante';
          const link = isMessage ? `messagerie.php?c=${data.last_conversation_id}` : 'notifications.php';
          const label = isMessage
            ? '📩 Vous avez un nouveau message : ' + (data.last_titre || '')
            : (isImportant ? '🔴 ' : '🔔 ') + 'Nouvelle notification : ' + (data.last_titre || '');
          showToast(label, isMessage ? 'success' : (isImportant ? 'danger' : 'success'), link);
          playNotifSound();
        }
      } catch (e) { /* réseau indisponible : on retentera au prochain cycle */ }
    }

    // Actualisation toutes les 20 secondes (badge messagerie + notifications).
    pollNotifications();
    setInterval(pollNotifications, 20000);
  })();

  // Vérification "nouveaux messages" juste après la connexion (une seule
  // fois, grâce au flag posé côté serveur dans attempt_login puis consommé
  // immédiatement) : toast dédié, différent du sondage périodique ci-dessus.
  <?php if (!empty($_SESSION['check_new_messages_on_next_page'])):
      unset($_SESSION['check_new_messages_on_next_page']);
      $newMsgCount = unread_messages_count((int)$user['id_user']);
  ?>
  (function () {
    const count = <?= (int)$newMsgCount ?>;
    if (count > 0) {
      showToast(`📩 Vous avez ${count} nouveau(x) message(s) de l'administrateur.`, 'success', 'messagerie.php');
    } else {
      showToast('Aucun nouveau message.', 'success');
    }
  })();
  <?php endif; ?>
</script>
</body>
</html>
