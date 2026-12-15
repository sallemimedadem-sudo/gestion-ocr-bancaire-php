<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'notifications';
$pageTitle = 'Notifications — Gestion Bancaire OCR';

$stmt = db()->prepare(
    "SELECT n.*, CONCAT(s.prenom, ' ', s.nom) AS sender_nom
     FROM notification n
     LEFT JOIN user s ON s.id_user = n.sender_id
     WHERE n.id_user = ? AND n.is_deleted = 0
     ORDER BY n.date_notification DESC"
);
$stmt->execute([$user['id_user']]);
$notifications = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Centre de notifications</h1><p style="color:var(--text-muted);">Toutes vos alertes liées à vos relevés et à votre compte.</p></div>
    <div style="display:flex;gap:14px;align-items:center;">
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
        <span class="switch"><input type="checkbox" id="unreadOnly"><span class="slider"></span></span> Non lues uniquement
      </label>
      <button class="btn btn-outline-primary btn-sm" id="markAllBtn"><i class="fa-solid fa-check-double"></i> Tout marquer comme lu</button>
    </div>
  </div>
  <div class="panel">
    <ul class="notif-list-full" id="notifList"></ul>
    <div style="color:var(--text-muted);font-size:13px;margin-top:10px;" id="notifCount"></div>
  </div>

<script>
function metaFor(type) {
  return {
    import: ['fa-cloud-arrow-up','blue'], ocr: ['fa-magnifying-glass-chart','green'],
    analyse: ['fa-chart-line','amber'], admin: ['fa-user-shield','purple'], erreur: ['fa-triangle-exclamation','red'],
  }[type] || ['fa-bell','gray'];
}

let notifications = <?= json_encode($notifications, JSON_UNESCAPED_UNICODE) ?>;
let unreadOnly = false;

function render() {
  let items = notifications.slice();
  if (unreadOnly) items = items.filter(n => n.etat === 'non_lue');
  const list = document.getElementById('notifList');
  list.innerHTML = items.length ? items.map(n => {
    const [icon, cls] = metaFor(n.type);
    const important = n.priorite === 'importante';
    return `<li class="notif-full ${n.etat==='non_lue'?'unread':''}">
      <div class="notif-icon bg-${important ? 'red' : cls}"><i class="fa-solid ${important ? 'fa-triangle-exclamation' : icon}"></i></div>
      <div style="flex:1;">
        <div class="notif-title">${n.titre} ${important ? '<span style="color:#B23A2E;font-size:11px;font-weight:700;">· IMPORTANTE</span>' : ''}</div>
        ${n.sender_nom ? `<div style="color:var(--text-muted);font-size:12px;">De : ${n.sender_nom}</div>` : ''}
        <div class="notif-msg">${n.message}</div>
        <div class="notif-date">${new Date(n.date_notification).toLocaleString('fr-FR')}</div>
      </div>
      <div class="notif-actions">
        ${n.etat==='non_lue' ? `<button class="btn-icon-sm" title="Marquer comme lu" onclick="markRead(${n.id_notification})"><i class="fa-solid fa-check"></i></button>` : ''}
        <button class="btn-icon-sm" style="color:#B23A2E;" title="Supprimer" onclick="removeNotif(${n.id_notification})"><i class="fa-solid fa-trash"></i></button>
      </div></li>`;
  }).join('') : '<li style="text-align:center;color:var(--text-muted);padding:24px;">Aucune notification.</li>';
  document.getElementById('notifCount').textContent = `${items.length} notification(s)`;
  refreshBellBadge();
}
function refreshBellBadge() {
  const badge = document.getElementById('bellBadge');
  const count = notifications.filter(n => n.etat === 'non_lue').length;
  if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'flex' : 'none'; }
}
async function reloadNotifs() {
  const data = await apiGet('api/notifications/list.php');
  if (data.ok) notifications = data.notifications;
}
async function markRead(id) {
  const res = await apiPost('api/notifications/mark-read.php', { id });
  if (!res.ok) { showToast('Erreur.', 'danger'); return; }
  showToast('Marquée comme lue.', 'success');
  await reloadNotifs(); render();
}
async function removeNotif(id) {
  const res = await apiPost('api/notifications/delete.php', { id });
  if (!res.ok) { showToast('Erreur.', 'danger'); return; }
  showToast('Notification supprimée.', 'success');
  await reloadNotifs(); render();
}
document.getElementById('markAllBtn').addEventListener('click', async () => {
  const res = await apiPost('api/notifications/mark-all-read.php');
  if (!res.ok) { showToast('Erreur.', 'danger'); return; }
  showToast('Toutes les notifications sont marquées comme lues.', 'success');
  await reloadNotifs(); render();
});
document.getElementById('unreadOnly').addEventListener('change', e => { unreadOnly = e.target.checked; render(); });

render();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
