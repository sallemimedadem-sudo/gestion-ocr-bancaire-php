<?php
require_once __DIR__ . '/config/config.php';

$user = require_role('Administrateur');
$activePage = 'users';
$pageTitle = 'Gestion des utilisateurs — Gestion Bancaire OCR';
$pdo = db();

$stmt = $pdo->query(
    'SELECT u.*, r.nom_role AS role_nom FROM user u JOIN role r ON r.id_role = u.id_role ORDER BY u.date_inscription DESC'
);
$users = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Gestion des utilisateurs</h1><p style="color:var(--text-muted);">Ajoutez, modifiez ou désactivez des comptes utilisateurs.</p></div>
  </div>

  <div class="data-toolbar">
    <button class="btn btn-primary btn-sm" id="btnAdd"><i class="fa-solid fa-user-plus"></i> Ajouter un utilisateur</button>
    <button class="btn btn-outline btn-sm" id="btnImport"><i class="fa-solid fa-file-import"></i> Importer</button>
    <span id="exportMenuSlot"></span>
    <span class="selected-count" id="selCount" style="display:none;"></span>
    <div class="spacer"></div>
  </div>

  <div class="panel">
    <div class="filters-row">
      <div class="search-box" style="flex:1;"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="fSearch" placeholder="Rechercher un nom, un email..."></div>
      <select id="fRole"><option value="">Tous les rôles</option><option value="Administrateur">Administrateur</option><option value="Utilisateur">Utilisateur</option><option value="Client">Client</option></select>
      <select id="fStatut"><option value="">Tous les statuts</option><option value="actif">Actif</option><option value="inactif">Désactivé</option></select>
    </div>
  </div>
  <div class="panel">
    <div class="table-responsive"><table>
      <thead><tr>
        <th style="width:30px;"><input type="checkbox" class="row-checkbox" id="selectAll"></th>
        <th class="sortable" data-sort="nom">Nom <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="email">Email <i class="fa-solid fa-sort"></i></th>
        <th>Téléphone</th>
        <th class="sortable" data-sort="role_nom">Rôle <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="statut">Statut <i class="fa-solid fa-sort"></i></th>
        <th>Connexion</th>
        <th class="sortable" data-sort="date_inscription">Inscrit le <i class="fa-solid fa-sort"></i></th>
        <th style="text-align:right;">Actions</th>
      </tr></thead>
      <tbody id="tblBody"></tbody>
    </table></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
      <div style="color:var(--text-muted);font-size:13px;" id="resultCount"></div>
      <ul class="pagination" id="pagination"></ul>
    </div>
  </div>

  <!-- Modale Ajouter / Modifier -->
  <div class="modal-overlay" id="userModal">
    <div class="modal-box" style="max-width:560px;">
      <h5 id="userModalTitle">Ajouter un utilisateur</h5>
      <form id="userForm">
        <input type="hidden" id="u_id">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nom *</label><input class="form-control" id="u_nom" required></div>
          <div class="form-group"><label class="form-label">Prénom *</label><input class="form-control" id="u_prenom" required></div>
        </div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" class="form-control" id="u_email" required></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Téléphone</label><input class="form-control" id="u_telephone"></div>
          <div class="form-group"><label class="form-label">Adresse</label><input class="form-control" id="u_adresse"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Rôle</label>
            <select class="form-control" id="u_role">
              <option value="2">Utilisateur</option><option value="3">Client</option><option value="1">Administrateur</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Statut</label>
            <select class="form-control" id="u_statut"><option value="actif">Actif</option><option value="inactif">Désactivé</option></select>
          </div>
        </div>
        <div class="form-group" id="pwdGroup" style="background:var(--bg-soft,#f4f6f9);border-radius:8px;padding:10px 12px;font-size:12.5px;color:var(--text-muted);">
          <i class="fa-solid fa-circle-info"></i> Un mot de passe temporaire sécurisé sera généré automatiquement et envoyé par email au client. Il devra le changer dès sa première connexion.
        </div>
        <div id="userFormError"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeUserModal()">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modale Import -->
  <div class="modal-overlay" id="importModal">
    <div class="modal-box" style="max-width:600px;">
      <h5>Importer des utilisateurs</h5>
      <p style="color:var(--text-muted);font-size:13px;margin-bottom:12px;">Formats acceptés : Excel (.xlsx), CSV (.csv), JSON (.json). Colonnes attendues : <code>nom, prenom, email</code>.</p>
      <div class="import-drop" id="importDrop">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        Glissez-déposez un fichier ici, ou cliquez pour sélectionner
        <input type="file" id="importInput" accept=".xlsx,.xls,.csv,.json" style="display:none;">
      </div>
      <div id="importPreviewWrap" style="display:none;">
        <div class="import-preview"><table id="importPreviewTable"></table></div>
        <p style="font-size:12.5px;color:var(--text-muted);margin-top:8px;" id="importSummary"></p>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="closeImportModal()">Annuler</button>
        <button type="button" class="btn btn-primary" id="btnConfirmImport" disabled>Importer</button>
      </div>
    </div>
  </div>

<script>
document.getElementById('exportMenuSlot').outerHTML = buildExportMenu('exportMenu');

const EXPORT_COLUMNS = [
  { key: 'nom', label: 'Nom' }, { key: 'prenom', label: 'Prénom' }, { key: 'email', label: 'Email' },
  { key: 'telephone', label: 'Téléphone' }, { key: 'adresse', label: 'Adresse' }, { key: 'role_nom', label: 'Rôle' },
  { key: 'statut', label: 'Statut' }, { key: 'date_inscription', label: "Date d'inscription" }, { key: 'derniere_connexion', label: 'Dernière connexion' },
  { key: 'derniere_connexion_ip', label: 'Dernière IP' }, { key: 'derniere_connexion_navigateur', label: 'Navigateur' },
];

let users = <?= json_encode($users, JSON_UNESCAPED_UNICODE) ?>;
const CURRENT_ADMIN_ID = <?= (int)$user['id_user'] ?>;

let state = { search:'', role:'', statut:'', sort:'date_inscription', dir:'DESC', page:1 };
const perPage = 8;
let selected = new Set();
let lastFilteredItems = [];

async function reloadUsers() {
  const data = await apiGet('api/users/list.php');
  if (data.ok) users = data.users;
}

const ONLINE_THRESHOLD_MS = 3 * 60 * 1000;
function isOnline(u) {
  if (!u.derniere_activite) return false;
  return (Date.now() - new Date(u.derniere_activite.replace(' ', 'T')).getTime()) <= ONLINE_THRESHOLD_MS;
}
function connexionCell(u) {
  const online = isOnline(u);
  const dot = online ? '🟢 En ligne' : '🔴 Hors ligne';
  if (!u.derniere_connexion) {
    return `<div style="font-size:12.5px;">${dot}</div><div style="font-size:11px;color:var(--text-muted);">Jamais connecté</div>`;
  }
  const d = new Date(u.derniere_connexion.replace(' ', 'T'));
  const detail = `${d.toLocaleDateString('fr-FR')} à ${d.toLocaleTimeString('fr-FR', {hour:'2-digit',minute:'2-digit'})}`;
  const ip = u.derniere_connexion_ip || '—';
  const nav = u.derniere_connexion_navigateur || '—';
  return `<div style="font-size:12.5px;">${dot}</div>
    <div style="font-size:11px;color:var(--text-muted);" title="Adresse IP : ${ip} · Navigateur : ${nav}">
      ${detail} · ${ip} · ${nav}
    </div>`;
}

function render() {
  let items = users.slice();
  if (state.search) {
    const s = state.search.toLowerCase();
    items = items.filter(u => `${u.nom} ${u.prenom}`.toLowerCase().includes(s) || u.email.toLowerCase().includes(s));
  }
  if (state.role) items = items.filter(u => u.role_nom === state.role);
  if (state.statut) items = items.filter(u => u.statut === state.statut);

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
  tbody.innerHTML = pageItems.length ? pageItems.map(u => `<tr>
      <td><input type="checkbox" class="row-checkbox row-select" data-id="${u.id_user}" ${selected.has(u.id_user)?'checked':''}></td>
      <td>${u.prenom} ${u.nom}</td>
      <td>${u.email}</td>
      <td>${u.telephone||'—'}</td>
      <td><span class="badge-statut statut-traite">${u.role_nom}</span></td>
      <td><span class="badge-statut ${u.statut==='actif'?'statut-valide':'statut-rejete'}">${u.statut==='actif'?'Actif':'Désactivé'}</span></td>
      <td>${connexionCell(u)}</td>
      <td>${new Date(u.date_inscription).toLocaleDateString('fr-FR')}</td>
      <td style="text-align:right;">
        <button class="btn-icon-sm" title="Modifier" onclick="openEditModal(${u.id_user})"><i class="fa-solid fa-pen"></i></button>
        <button class="btn-icon-sm" title="${u.statut==='actif'?'Désactiver':'Activer'}" onclick="toggleStatut(${u.id_user})"><i class="fa-solid ${u.statut==='actif'?'fa-user-slash':'fa-user-check'}"></i></button>
        ${u.id_user !== CURRENT_ADMIN_ID ? `<button class="btn-icon-sm" style="color:#B23A2E;" title="Supprimer" onclick="askDelete(${u.id_user})"><i class="fa-solid fa-trash"></i></button>` : ''}
      </td></tr>`).join('') : `<tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:24px;">Aucun utilisateur ne correspond à votre recherche.</td></tr>`;

  document.getElementById('resultCount').textContent = `${total} utilisateur(s)`;
  const pag = document.getElementById('pagination');
  pag.innerHTML = totalPages > 1 ? Array.from({length: totalPages}, (_,i)=>i+1).map(p =>
    `<li class="${p===state.page?'active':''}"><a onclick="goPage(${p})">${p}</a></li>`).join('') : '';

  document.querySelectorAll('.row-select').forEach(cb => cb.addEventListener('change', () => {
    const id = Number(cb.dataset.id);
    if (cb.checked) selected.add(id); else selected.delete(id);
    updateSelCount();
  }));
  document.getElementById('selectAll').checked = pageItems.length > 0 && pageItems.every(u => selected.has(u.id_user));
  updateSelCount();
}
function updateSelCount() {
  const el = document.getElementById('selCount');
  if (selected.size > 0) { el.style.display = 'inline-block'; el.textContent = `${selected.size} sélectionné(s)`; }
  else el.style.display = 'none';
}
function goPage(p) { state.page = p; render(); }

document.getElementById('fSearch').addEventListener('input', e => { state.search = e.target.value; state.page = 1; render(); });
document.getElementById('fRole').addEventListener('change', e => { state.role = e.target.value; state.page = 1; render(); });
document.getElementById('fStatut').addEventListener('change', e => { state.statut = e.target.value; state.page = 1; render(); });
document.querySelectorAll('.sortable').forEach(th => th.addEventListener('click', () => {
  const col = th.dataset.sort;
  state.dir = (state.sort === col && state.dir === 'ASC') ? 'DESC' : 'ASC';
  state.sort = col; render();
}));
document.getElementById('selectAll').addEventListener('change', e => {
  const pageIds = Array.from(document.querySelectorAll('.row-select')).map(cb => Number(cb.dataset.id));
  if (e.target.checked) pageIds.forEach(id => selected.add(id));
  else pageIds.forEach(id => selected.delete(id));
  render();
});

function toggleStatut(id) {
  const u = users.find(x => x.id_user === id);
  if (!u) return;
  const next = u.statut === 'actif' ? 'inactif' : 'actif';
  confirmModal(`Confirmer ${next==='actif' ? 'l\u2019activation' : 'la désactivation'} du compte de ${u.prenom} ${u.nom} ?`, async () => {
    const res = await apiPost('api/users/toggle-status.php', { id });
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    await reloadUsers();
    showToast(`Compte ${res.statut==='actif'?'activé':'désactivé'} avec succès.`, 'success');
    render();
  });
}
function askDelete(id) {
  const u = users.find(x => x.id_user === id);
  confirmModal(`Voulez-vous vraiment supprimer le compte de ${u.prenom} ${u.nom} ? Ses relevés seront également supprimés.`, async () => {
    const res = await apiPost('api/users/delete.php', { id });
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    selected.delete(id);
    await reloadUsers();
    showToast('Utilisateur supprimé avec succès.', 'success');
    render();
  });
}

function openAddModal() {
  document.getElementById('userModalTitle').textContent = 'Ajouter un utilisateur';
  document.getElementById('userForm').reset();
  document.getElementById('u_id').value = '';
  document.getElementById('pwdGroup').style.display = 'block';
  document.getElementById('userFormError').innerHTML = '';
  document.getElementById('userModal').classList.add('open');
}
function openEditModal(id) {
  const u = users.find(x => x.id_user === id);
  if (!u) return;
  document.getElementById('userModalTitle').textContent = "Modifier l'utilisateur";
  document.getElementById('u_id').value = u.id_user;
  document.getElementById('u_nom').value = u.nom;
  document.getElementById('u_prenom').value = u.prenom;
  document.getElementById('u_email').value = u.email;
  document.getElementById('u_telephone').value = u.telephone || '';
  document.getElementById('u_adresse').value = u.adresse || '';
  document.getElementById('u_role').value = u.id_role;
  document.getElementById('u_statut').value = u.statut;
  document.getElementById('pwdGroup').style.display = 'none';
  document.getElementById('userFormError').innerHTML = '';
  document.getElementById('userModal').classList.add('open');
}
function closeUserModal() { document.getElementById('userModal').classList.remove('open'); }
document.getElementById('btnAdd').addEventListener('click', openAddModal);

document.getElementById('userForm').addEventListener('submit', async e => {
  e.preventDefault();
  const nom = document.getElementById('u_nom').value.trim();
  const prenom = document.getElementById('u_prenom').value.trim();
  const email = document.getElementById('u_email').value.trim();
  if (!nom || !prenom || !email || !email.includes('@')) {
    document.getElementById('userFormError').innerHTML = '<div class="alert alert-danger">Merci de renseigner un nom, un prénom et un email valide.</div>';
    return;
  }
  const id = document.getElementById('u_id').value;
  const data = {
    id, nom, prenom, email,
    telephone: document.getElementById('u_telephone').value.trim(),
    adresse: document.getElementById('u_adresse').value.trim(),
    id_role: document.getElementById('u_role').value,
    statut: document.getElementById('u_statut').value,
  };
  const res = await apiPost('api/users/save.php', data);
  if (!res.ok) { document.getElementById('userFormError').innerHTML = `<div class="alert alert-danger">${res.message}</div>`; return; }
  if (!id && res.temp_password_dev_only) {
    showToast(`Compte créé. Email non délivré (SMTP local) — mot de passe temporaire : ${res.temp_password_dev_only}`, 'success');
  } else {
    showToast(id ? 'Utilisateur modifié avec succès.' : 'Utilisateur créé avec succès, identifiants envoyés par email.', 'success');
  }
  closeUserModal();
  await reloadUsers();
  render();
});

wireExportMenu('exportMenu', async (format, scope) => {
  let rows;
  if (scope === 'all') rows = users;
  else if (scope === 'selected') rows = users.filter(u => selected.has(u.id_user));
  else rows = lastFilteredItems;

  if (!rows.length) { showToast('Aucune donnée à exporter pour cette sélection.', 'danger'); return; }

  showProcessing('Génération du fichier ' + format.toUpperCase() + '...');
  try {
    await DataTools.exportData({
      columns: EXPORT_COLUMNS, rows, format,
      filenameBase: 'utilisateurs', title: 'Liste des utilisateurs — GestionOCR',
      rootName: 'utilisateurs', itemName: 'utilisateur',
    });
    showToast(`Export ${format.toUpperCase()} généré (${rows.length} utilisateur(s)).`, 'success');
  } catch (err) {
    console.error(err);
    showToast("Erreur lors de l'export : " + err.message, 'danger');
  } finally {
    hideProcessing();
  }
});

let importedRows = null;
const importModal = document.getElementById('importModal');
const importDrop = document.getElementById('importDrop');
const importInput = document.getElementById('importInput');

document.getElementById('btnImport').addEventListener('click', () => {
  importedRows = null;
  document.getElementById('importPreviewWrap').style.display = 'none';
  document.getElementById('btnConfirmImport').disabled = true;
  importInput.value = '';
  importModal.classList.add('open');
});
function closeImportModal() { importModal.classList.remove('open'); }
importDrop.addEventListener('click', () => importInput.click());
importDrop.addEventListener('dragover', e => { e.preventDefault(); importDrop.classList.add('dragover'); });
importDrop.addEventListener('dragleave', () => importDrop.classList.remove('dragover'));
importDrop.addEventListener('drop', e => {
  e.preventDefault(); importDrop.classList.remove('dragover');
  if (e.dataTransfer.files.length) handleImportFile(e.dataTransfer.files[0]);
});
importInput.addEventListener('change', e => { if (e.target.files.length) handleImportFile(e.target.files[0]); });

async function handleImportFile(file) {
  showProcessing('Lecture du fichier...');
  try {
    const rows = await DataTools.importFile(file);
    if (!rows.length) throw new Error('Le fichier ne contient aucune ligne exploitable.');
    importedRows = rows;
    const cols = Object.keys(rows[0]);
    const table = document.getElementById('importPreviewTable');
    table.innerHTML = `<thead><tr>${cols.map(c=>`<th>${c}</th>`).join('')}</tr></thead>
      <tbody>${rows.slice(0,8).map(r => `<tr>${cols.map(c=>`<td>${r[c] ?? ''}</td>`).join('')}</tr>`).join('')}</tbody>`;
    document.getElementById('importSummary').textContent = `${rows.length} ligne(s) détectée(s)` + (rows.length > 8 ? ' (aperçu limité aux 8 premières)' : '');
    document.getElementById('importPreviewWrap').style.display = 'block';
    document.getElementById('btnConfirmImport').disabled = false;
  } catch (err) {
    console.error(err);
    showToast("Erreur lors de la lecture du fichier : " + err.message, 'danger');
  } finally {
    hideProcessing();
  }
}
document.getElementById('btnConfirmImport').addEventListener('click', async () => {
  if (!importedRows) return;
  showProcessing('Importation des données...');
  const res = await apiPost('api/users/bulk-import.php', { rows: importedRows });
  hideProcessing();
  closeImportModal();
  if (!res.ok) { showToast("Erreur lors de l'import.", 'danger'); return; }
  showToast(`${res.count} utilisateur(s) importé(s) avec succès.`, 'success');
  await reloadUsers();
  render();
});

render();

// Actualise le statut en ligne/hors ligne : re-rendu léger toutes les 20s
// (l'écoulement du temps peut à lui seul faire passer un utilisateur hors
// ligne) et rechargement complet toutes les 60s pour récupérer une
// éventuelle nouvelle connexion depuis un autre poste.
setInterval(render, 20000);
setInterval(async () => { await reloadUsers(); render(); }, 60000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
