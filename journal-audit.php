<?php
require_once __DIR__ . '/config/config.php';

$user = require_role('Administrateur');
$activePage = 'audit';
$pageTitle = "Journal d'audit — Gestion Bancaire OCR";
$pdo = db();

$logs = $pdo->query(
    "SELECT l.id_log, l.id_user, l.action, l.description, l.date_action, l.adresse_ip, l.type_utilisateur,
            COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Utilisateur supprimé') AS user_nom,
            COALESCE(u.email, '—') AS user_email
     FROM audit_log l
     LEFT JOIN user u ON u.id_user = l.id_user
     ORDER BY l.date_action DESC"
)->fetchAll();

// Liste des utilisateurs distincts apparaissant dans le journal (pour le filtre).
$auditUsers = $pdo->query(
    "SELECT DISTINCT u.id_user, u.nom, u.prenom
     FROM audit_log l JOIN user u ON u.id_user = l.id_user
     ORDER BY u.prenom, u.nom"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Journal d'audit</h1><p style="color:var(--text-muted);">Historique des actions importantes réalisées sur la plateforme.</p></div>
  </div>

  <div class="data-toolbar">
    <span id="exportMenuSlot"></span>
    <div class="spacer"></div>
  </div>

  <div class="panel">
    <div class="filters-row">
      <div class="search-box" style="flex:1;"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="fSearch" placeholder="Rechercher un utilisateur, une description..."></div>
      <select id="fAction">
        <option value="">Toutes les actions</option>
        <option value="LOGIN">Connexion</option><option value="LOGOUT">Déconnexion</option>
        <option value="LOGIN_FAILED">Échec de connexion</option><option value="LOGIN_BLOCKED">Compte verrouillé</option>
        <option value="LOGIN_REFUSED_ROLE">Accès refusé (mauvais espace)</option>
        <option value="CREATE">Création</option><option value="UPDATE">Modification</option>
        <option value="DELETE">Suppression</option><option value="IMPORT">Import</option>
        <option value="EXPORT">Export</option><option value="RESET_REQUEST">Réinitialisation MDP</option>
        <option value="NOTIFICATION_SEND">Envoi de notification</option>
        <option value="MESSAGE_SEND">Envoi de message</option>
        <option value="MESSAGE_READ">Lecture d'un message</option>
        <option value="MESSAGE_DELETE">Suppression d'un message</option>
      </select>
      <select id="fUser">
        <option value="">Tous les utilisateurs</option>
        <?php foreach ($auditUsers as $au): ?>
          <option value="<?= (int)$au['id_user'] ?>"><?= e($au['prenom'] . ' ' . $au['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" id="fDateFrom" title="Depuis le">
      <input type="date" id="fDateTo" title="Jusqu'au">
    </div>
  </div>
  <div class="panel">
    <div class="table-responsive"><table>
      <thead><tr>
        <th class="sortable" data-sort="date_action">Date <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="user_nom">Utilisateur <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="action">Action <i class="fa-solid fa-sort"></i></th>
        <th>Description</th>
        <th>Adresse IP</th>
        <th>Type</th>
      </tr></thead>
      <tbody id="tblBody"></tbody>
    </table></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
      <div style="color:var(--text-muted);font-size:13px;" id="resultCount"></div>
      <ul class="pagination" id="pagination"></ul>
    </div>
  </div>

<script>
document.getElementById('exportMenuSlot').outerHTML = buildExportMenu('exportMenu', ['filtered','all']);

const EXPORT_COLUMNS = [
  { key: 'date_action', label: 'Date' }, { key: 'user_nom', label: 'Utilisateur' }, { key: 'user_email', label: 'Email' },
  { key: 'action', label: 'Action' }, { key: 'description', label: 'Description' },
  { key: 'adresse_ip', label: 'Adresse IP' }, { key: 'type_utilisateur', label: 'Type' },
];

function actionMeta(action) {
  return {
    LOGIN: ['fa-right-to-bracket', 'blue'], LOGOUT: ['fa-right-from-bracket', 'gray'],
    LOGIN_FAILED: ['fa-triangle-exclamation', 'red'], LOGIN_BLOCKED: ['fa-lock', 'red'],
    CREATE: ['fa-plus', 'green'], UPDATE: ['fa-pen', 'amber'], DELETE: ['fa-trash', 'red'],
    IMPORT: ['fa-file-import', 'blue'], EXPORT: ['fa-file-export', 'purple'],
    RESET_REQUEST: ['fa-key', 'amber'],
    NOTIFICATION_SEND: ['fa-bell', 'purple'],
    MESSAGE_SEND: ['fa-paper-plane', 'blue'], MESSAGE_READ: ['fa-envelope-open', 'green'],
    MESSAGE_DELETE: ['fa-trash', 'red'],
  }[action] || ['fa-circle-info', 'gray'];
}

const logs = <?= json_encode($logs, JSON_UNESCAPED_UNICODE) ?>;
let state = { search:'', action:'', userId:'', dateFrom:'', dateTo:'', sort:'date_action', dir:'DESC', page:1 };
const perPage = 10;
let lastFilteredItems = [];

function render() {
  let items = logs.slice();
  if (state.search) {
    const s = state.search.toLowerCase();
    items = items.filter(l => l.user_nom.toLowerCase().includes(s) || l.user_email.toLowerCase().includes(s) || (l.description||'').toLowerCase().includes(s) || (l.adresse_ip||'').includes(s));
  }
  if (state.action) items = items.filter(l => l.action === state.action);
  if (state.userId) items = items.filter(l => String(l.id_user) === state.userId);
  if (state.dateFrom) items = items.filter(l => l.date_action.slice(0,10) >= state.dateFrom);
  if (state.dateTo) items = items.filter(l => l.date_action.slice(0,10) <= state.dateTo);

  items.sort((a,b) => {
    let va = a[state.sort] ?? '', vb = b[state.sort] ?? '';
    if (va < vb) return state.dir === 'ASC' ? -1 : 1;
    if (va > vb) return state.dir === 'ASC' ? 1 : -1;
    return 0;
  });
  lastFilteredItems = items;

  const total = items.length;
  const totalPages = Math.max(1, Math.ceil(total / perPage));
  state.page = Math.min(state.page, totalPages);
  const pageItems = items.slice((state.page-1)*perPage, state.page*perPage);

  const tbody = document.getElementById('tblBody');
  tbody.innerHTML = pageItems.length ? pageItems.map(l => {
    const [icon, cls] = actionMeta(l.action);
    return `<tr>
      <td style="white-space:nowrap;">${new Date(l.date_action).toLocaleString('fr-FR')}</td>
      <td>${l.user_nom}<br><span style="color:var(--text-muted);font-size:12px;">${l.user_email}</span></td>
      <td><span class="stat-icon bg-${cls}" style="width:26px;height:26px;font-size:11px;display:inline-flex;margin-right:6px;vertical-align:middle;"><i class="fa-solid ${icon}"></i></span>${l.action}</td>
      <td>${l.description||''}</td>
      <td style="white-space:nowrap;color:var(--text-muted);font-size:12.5px;">${l.adresse_ip||'—'}</td>
      <td>${l.type_utilisateur ? `<span class="badge-statut statut-${l.type_utilisateur==='admin'?'valide':'importe'}">${l.type_utilisateur}</span>` : '—'}</td>
    </tr>`;
  }).join('') : `<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Aucune action ne correspond à votre recherche.</td></tr>`;

  document.getElementById('resultCount').textContent = `${total} action(s)`;
  const pag = document.getElementById('pagination');
  pag.innerHTML = totalPages > 1 ? Array.from({length: totalPages}, (_,i)=>i+1).map(p =>
    `<li class="${p===state.page?'active':''}"><a onclick="goPage(${p})">${p}</a></li>`).join('') : '';
}
function goPage(p) { state.page = p; render(); }

document.getElementById('fSearch').addEventListener('input', e => { state.search = e.target.value; state.page = 1; render(); });
document.getElementById('fAction').addEventListener('change', e => { state.action = e.target.value; state.page = 1; render(); });
document.getElementById('fUser').addEventListener('change', e => { state.userId = e.target.value; state.page = 1; render(); });
document.getElementById('fDateFrom').addEventListener('change', e => { state.dateFrom = e.target.value; state.page = 1; render(); });
document.getElementById('fDateTo').addEventListener('change', e => { state.dateTo = e.target.value; state.page = 1; render(); });
document.querySelectorAll('.sortable').forEach(th => th.addEventListener('click', () => {
  const col = th.dataset.sort;
  state.dir = (state.sort === col && state.dir === 'ASC') ? 'DESC' : 'ASC';
  state.sort = col; render();
}));

wireExportMenu('exportMenu', async (format, scope) => {
  const rows = scope === 'all' ? logs : lastFilteredItems;
  if (!rows.length) { showToast('Aucune donnée à exporter pour cette sélection.', 'danger'); return; }

  showProcessing('Génération du fichier ' + format.toUpperCase() + '...');
  try {
    await DataTools.exportData({
      columns: EXPORT_COLUMNS, rows, format,
      filenameBase: 'journal_audit', title: "Journal d'audit — GestionOCR",
      rootName: 'journal', itemName: 'action',
    });
    showToast(`Export ${format.toUpperCase()} généré (${rows.length} action(s)).`, 'success');
  } catch (err) {
    console.error(err);
    showToast("Erreur lors de l'export : " + err.message, 'danger');
  } finally {
    hideProcessing();
  }
});

render();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
