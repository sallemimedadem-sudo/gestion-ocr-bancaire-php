<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'messagerie';
$isAdmin = $user['role_nom'] === 'Administrateur';
$pageTitle = 'Messagerie — Gestion Bancaire OCR';
$openConvId = (int)($_GET['c'] ?? 0);

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Messagerie</h1><p style="color:var(--text-muted);">
      <?= $isAdmin ? "Conversations avec les utilisateurs." : "Échangez directement avec l'administration." ?>
    </p></div>
    <button class="btn btn-primary" id="newConvBtn"><i class="fa-solid fa-pen"></i> Nouveau message</button>
  </div>

  <div class="messagerie-grid">
    <div class="panel conv-panel">
      <div class="conv-search">
        <input type="text" id="convSearch" class="form-control" placeholder="Rechercher une conversation...">
      </div>
      <ul class="conv-list" id="convList"></ul>
    </div>

    <div class="panel thread-panel" id="threadPanel">
      <div class="thread-empty">
        <i class="fa-regular fa-comments"></i>
        <div>Sélectionnez une conversation pour l'afficher ici.</div>
      </div>
    </div>
  </div>

  <!-- Modale : nouvelle conversation -->
  <div class="modal-overlay" id="newConvModal">
    <div class="modal-box" style="max-width:460px;">
      <h5><i class="fa-solid fa-pen"></i> Nouveau message</h5>
      <?php if ($isAdmin): ?>
      <div class="form-group">
        <label class="form-label">Destinataire</label>
        <select class="form-control" id="newConvReceiver"></select>
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Objet</label>
        <input type="text" class="form-control" id="newConvObjet" maxlength="150" placeholder="Objet du message">
      </div>
      <div class="form-group">
        <label class="form-label">Message</label>
        <textarea class="form-control" id="newConvMessage" rows="4" maxlength="3000" placeholder="Votre message..."></textarea>
      </div>
      <div id="newConvError" class="alert alert-danger" style="display:none;"></div>
      <div class="modal-actions">
        <button class="btn btn-outline" id="newConvCancel">Annuler</button>
        <button class="btn btn-primary" id="newConvSend"><i class="fa-solid fa-paper-plane"></i> Envoyer</button>
      </div>
    </div>
  </div>

<script>
const IS_ADMIN = <?= json_encode($isAdmin) ?>;
const OPEN_CONV_ID = <?= json_encode($openConvId ?: null) ?>;
let conversations = [];
let currentConvId = null;
let threadPollTimer = null;
let pendingFile = null;

function escapeHtml(s) {
  const d = document.createElement('div');
  d.textContent = s ?? '';
  return d.innerHTML;
}
function initials(name) {
  return (name || '?').trim().split(/\s+/).map(p => p[0]).slice(0, 2).join('').toUpperCase();
}
function fmtDate(iso) {
  if (!iso) return '';
  return new Date(iso.replace(' ', 'T')).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
}

async function loadConversations(q = '') {
  const data = await apiGet('api/messages/list.php' + (q ? ('?q=' + encodeURIComponent(q)) : ''));
  if (!data.ok) return;
  conversations = data.conversations;
  renderConvList();
}

function renderConvList() {
  const list = document.getElementById('convList');
  if (!conversations.length) {
    list.innerHTML = '<li style="text-align:center;color:var(--text-muted);padding:24px 8px;">Aucune conversation.</li>';
    return;
  }
  list.innerHTML = conversations.map(c => {
    const active = c.id_conversation == currentConvId ? 'active' : '';
    const label = IS_ADMIN ? c.user_nom : 'Administration';
    return `<li class="conv-item ${active}" data-id="${c.id_conversation}" onclick="openConversation(${c.id_conversation})">
      <div class="conv-avatar">${escapeHtml(initials(label))}</div>
      <div class="conv-body">
        <div class="conv-top"><span class="conv-name">${escapeHtml(label)}</span><span class="conv-date">${fmtDate(c.dernier_message_date || c.created_at)}</span></div>
        <div class="conv-subject">${escapeHtml(c.objet)}</div>
        <div class="conv-top"><span class="conv-preview">${escapeHtml(c.dernier_message || 'Aucun message')}</span>${c.non_lus > 0 ? `<span class="conv-unread-dot">${c.non_lus}</span>` : ''}</div>
      </div>
    </li>`;
  }).join('');
}

async function openConversation(id) {
  currentConvId = id;
  document.querySelectorAll('.conv-item').forEach(el => el.classList.toggle('active', el.dataset.id == id));
  const data = await apiGet('api/messages/thread.php?id=' + id);
  if (!data.ok) { showToast(data.message || 'Erreur.', 'danger'); return; }
  renderThread(data.conversation, data.messages);
  await loadConversations(document.getElementById('convSearch').value.trim()); // rafraîchit les compteurs non-lus

  if (threadPollTimer) clearInterval(threadPollTimer);
  threadPollTimer = setInterval(async () => {
    if (!currentConvId) return;
    const d = await apiGet('api/messages/thread.php?id=' + currentConvId);
    if (d.ok) renderThread(d.conversation, d.messages, true);
  }, 5000);
}

function renderThread(conversation, messages, silent = false) {
  const panel = document.getElementById('threadPanel');
  const label = IS_ADMIN ? conversation.user_nom : 'Administration';
  panel.innerHTML = `
    <div class="thread-header">
      <div><h4>${escapeHtml(conversation.objet)}</h4><div class="thread-sub">${escapeHtml(label)}${IS_ADMIN ? ' · ' + escapeHtml(conversation.user_email) : ''}</div></div>
    </div>
    <div class="thread-messages" id="threadMessages"></div>
    <div class="attach-preview" id="attachPreview" style="display:none;"></div>
    <div class="thread-composer">
      <label class="btn-icon" style="cursor:pointer;" title="Joindre un fichier">
        <i class="fa-solid fa-paperclip"></i>
        <input type="file" id="fileInput" style="display:none;">
      </label>
      <textarea id="msgInput" rows="1" placeholder="Écrivez votre message..."></textarea>
      <button class="btn btn-primary" id="sendMsgBtn"><i class="fa-solid fa-paper-plane"></i></button>
    </div>`;

  const wrap = document.getElementById('threadMessages');
  wrap.innerHTML = messages.map(m => {
    const mine = m.sender_id == <?= (int)$user['id_user'] ?>;
    const attach = m.fichier_joint
      ? `<a class="msg-attachment" href="${escapeHtml(m.fichier_joint)}" target="_blank"><i class="fa-solid fa-paperclip"></i> ${escapeHtml(m.fichier_nom_original || 'Pièce jointe')}</a>`
      : '';
    const delBtn = mine ? `<button class="msg-delete" onclick="deleteMessage(${m.id_message})"><i class="fa-solid fa-trash"></i></button>` : '';
    return `<div class="msg-row ${mine ? 'mine' : ''}">
      <div>
        <div class="msg-bubble">${escapeHtml(m.contenu)}${attach}</div>
        <div class="msg-meta">${!mine ? escapeHtml(m.sender_nom) + ' · ' : ''}${fmtDate(m.created_at)}${delBtn}</div>
      </div>
    </div>`;
  }).join('') || '<div style="text-align:center;color:var(--text-muted);padding:20px;">Aucun message pour le moment.</div>';
  wrap.scrollTop = wrap.scrollHeight;

  document.getElementById('fileInput').addEventListener('change', e => {
    pendingFile = e.target.files[0] || null;
    const prev = document.getElementById('attachPreview');
    if (pendingFile) {
      prev.style.display = 'flex';
      prev.innerHTML = `<i class="fa-solid fa-paperclip"></i> ${escapeHtml(pendingFile.name)} <button class="btn-icon-sm" onclick="clearAttachment()"><i class="fa-solid fa-xmark"></i></button>`;
    } else {
      prev.style.display = 'none';
    }
  });
  document.getElementById('sendMsgBtn').addEventListener('click', () => sendMessage(conversation.id_conversation));
  document.getElementById('msgInput').addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(conversation.id_conversation); }
  });
}

function clearAttachment() {
  pendingFile = null;
  document.getElementById('fileInput').value = '';
  document.getElementById('attachPreview').style.display = 'none';
}

async function sendMessage(conversationId) {
  const input = document.getElementById('msgInput');
  const contenu = input.value.trim();
  if (!contenu && !pendingFile) return;

  const btn = document.getElementById('sendMsgBtn');
  btn.disabled = true;
  try {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('conversation_id', conversationId);
    fd.append('contenu', contenu);
    if (pendingFile) fd.append('fichier', pendingFile);

    const res = await fetch('api/messages/send.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.ok) { showToast(data.message || "Erreur lors de l'envoi.", 'danger'); return; }

    input.value = '';
    clearAttachment();
    await openConversation(conversationId);
  } finally {
    btn.disabled = false;
  }
}

async function deleteMessage(id) {
  confirmModal('Supprimer ce message ?', async () => {
    const res = await apiPost('api/messages/delete.php', { id });
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    showToast('Message supprimé.', 'success');
    await openConversation(currentConvId);
  });
}

// --- Nouvelle conversation ------------------------------------------------
const modal = document.getElementById('newConvModal');
document.getElementById('newConvBtn').addEventListener('click', async () => {
  document.getElementById('newConvObjet').value = '';
  document.getElementById('newConvMessage').value = '';
  document.getElementById('newConvError').style.display = 'none';
  if (IS_ADMIN) {
    const sel = document.getElementById('newConvReceiver');
    if (!sel.dataset.loaded) {
      const data = await apiGet('api/users/list.php');
      if (data.ok) {
        sel.innerHTML = data.users.filter(u => u.role_nom !== 'Administrateur')
          .map(u => `<option value="${u.id_user}">${escapeHtml(u.prenom + ' ' + u.nom)} (${escapeHtml(u.email)})</option>`).join('');
        sel.dataset.loaded = '1';
      }
    }
  }
  modal.classList.add('open');
});
document.getElementById('newConvCancel').addEventListener('click', () => modal.classList.remove('open'));

document.getElementById('newConvSend').addEventListener('click', async () => {
  const objet = document.getElementById('newConvObjet').value.trim();
  const message = document.getElementById('newConvMessage').value.trim();
  const errBox = document.getElementById('newConvError');
  errBox.style.display = 'none';
  if (!objet || !message) {
    errBox.textContent = "Merci de renseigner l'objet et le message.";
    errBox.style.display = 'block';
    return;
  }

  const fd = new FormData();
  fd.append('csrf_token', CSRF_TOKEN);
  fd.append('objet', objet);
  fd.append('contenu', message);
  if (IS_ADMIN) fd.append('receiver_id', document.getElementById('newConvReceiver').value);

  const res = await fetch('api/messages/send.php', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) { errBox.textContent = data.message || 'Erreur.'; errBox.style.display = 'block'; return; }

  modal.classList.remove('open');
  showToast('Message envoyé.', 'success');
  await loadConversations();
  await openConversation(data.conversation_id);
});

// --- Recherche -------------------------------------------------------------
let searchTimer = null;
document.getElementById('convSearch').addEventListener('input', e => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadConversations(e.target.value.trim()), 300);
});

// --- Initialisation ----------------------------------------------------------
(async function init() {
  await loadConversations();
  if (OPEN_CONV_ID) await openConversation(OPEN_CONV_ID);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
