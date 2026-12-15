<?php
require_once __DIR__ . '/config/config.php';

$user = require_role('Administrateur');
$activePage = 'notif-send';
$pageTitle = 'Envoyer une notification — Gestion Bancaire OCR';
$pdo = db();

$users = $pdo->query(
    "SELECT u.id_user, u.nom, u.prenom, u.email, r.nom_role AS role_nom
     FROM user u JOIN role r ON r.id_role = u.id_role
     WHERE u.statut = 'actif'
     ORDER BY u.prenom, u.nom"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Envoyer une notification</h1><p style="color:var(--text-muted);">Envoyez un message directement dans l'espace Notifications d'un utilisateur.</p></div>
    <a href="notifications-historique.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-clock-rotate-left"></i> Historique des envois</a>
  </div>

  <div class="panel" style="max-width:640px;">
    <div id="alertBox"></div>
    <form id="sendNotifForm">
      <div class="form-group">
        <label class="form-label">Destinataire</label>
        <select name="receiver_id" id="receiverId" class="form-control" required>
          <option value="">— Choisir un utilisateur —</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id_user'] ?>">
              <?= e($u['prenom'] . ' ' . $u['nom']) ?> — <?= e($u['email']) ?> (<?= e($u['role_nom']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Objet</label>
        <input type="text" name="objet" id="objet" class="form-control" maxlength="150" placeholder="Ex : Relevé validé" required>
      </div>

      <div class="form-group">
        <label class="form-label">Message</label>
        <textarea name="message" id="message" class="form-control" rows="5" maxlength="500" placeholder="Votre message..." required></textarea>
        <div style="text-align:right;color:var(--text-muted);font-size:12px;margin-top:4px;"><span id="msgCount">0</span>/500</div>
      </div>

      <div class="form-group">
        <label class="form-label">Priorité</label>
        <select name="priorite" id="priorite" class="form-control">
          <option value="normale">Normale</option>
          <option value="importante">Importante</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Date d'envoi</label>
        <input type="text" class="form-control" value="<?= e(date('d/m/Y H:i')) ?> (automatique)" disabled>
      </div>

      <button type="submit" class="btn btn-primary btn-block" id="sendBtn">
        <i class="fa-solid fa-paper-plane"></i> Envoyer
      </button>
    </form>
  </div>

<script>
const msgInput = document.getElementById('message');
const msgCount = document.getElementById('msgCount');
msgInput.addEventListener('input', () => { msgCount.textContent = msgInput.value.length; });

document.getElementById('sendNotifForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const alertBox = document.getElementById('alertBox');
  alertBox.innerHTML = '';

  const receiverId = document.getElementById('receiverId').value;
  const objet = document.getElementById('objet').value.trim();
  const message = msgInput.value.trim();
  const priorite = document.getElementById('priorite').value;

  if (!receiverId || !objet || !message) {
    alertBox.innerHTML = '<div class="alert alert-danger">Merci de remplir tous les champs.</div>';
    return;
  }

  const btn = document.getElementById('sendBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi...';

  const res = await apiPost('api/notifications/send.php', { receiver_id: Number(receiverId), objet, message, priorite });

  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Envoyer';

  if (res.ok) {
    showToast('Notification envoyée avec succès.', 'success');
    document.getElementById('sendNotifForm').reset();
    msgCount.textContent = '0';
  } else {
    alertBox.innerHTML = `<div class="alert alert-danger">${res.message || "Erreur lors de l'envoi."}</div>`;
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
