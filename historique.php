<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'historique';
$pageTitle = 'Historique — Gestion Bancaire OCR';
$pdo = db();

// Jointure sur user pour associer le nom/prénom de l'utilisateur connecté à chaque relevé
// de son historique (§5/§6 cahier des charges).
$stmt = $pdo->prepare(
    'SELECT r.*, u.nom AS user_nom, u.prenom AS user_prenom,
            (SELECT COUNT(*) FROM mouvement_releve_ocr m WHERE m.id_relev = r.id_relev) AS nb_mouvements
     FROM releve_compte_ocr r JOIN user u ON u.id_user = r.id_user
     WHERE r.id_user = ? ORDER BY r.date_creation DESC'
);
$stmt->execute([$user['id_user']]);
$releves = $stmt->fetchAll();

$banques = array_values(array_unique(array_filter(array_column($releves, 'banque'))));
sort($banques);

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Historique des relevés</h1><p style="color:var(--text-muted);">Tous vos relevés importés, recherche et filtres inclus.</p></div>
  </div>

  <div class="data-toolbar">
    <a href="importer.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-file-import"></i> Importer un relevé (OCR)</a>
    <button class="btn btn-outline btn-sm" id="btnAdd"><i class="fa-solid fa-plus"></i> Ajouter manuellement</button>
    <button class="btn btn-outline btn-sm" id="btnImport"><i class="fa-solid fa-file-excel"></i> Import groupé (Excel/CSV/JSON)</button>
    <span id="exportMenuSlot"></span>
    <span class="selected-count" id="selCount" style="display:none;"></span>
    <div class="spacer"></div>
  </div>

  <div class="panel">
    <div class="filters-row">
      <div class="search-box" style="flex:1;"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="fSearch" placeholder="Rechercher un fichier, une banque, un numéro..."></div>
      <select id="fBanque"><option value="">Toutes les banques</option><?php foreach ($banques as $b): ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach; ?></select>
      <select id="fStatut"><option value="">Tous les statuts</option><option value="importe">En attente</option><option value="traite">Terminé</option><option value="valide">Terminé (validé)</option><option value="rejete">Erreur</option></select>
      <input type="date" id="fDateDebut" title="À partir du">
      <input type="date" id="fDateFin" title="Jusqu'au">
    </div>
  </div>
  <div class="panel">
    <div class="table-responsive"><table>
      <thead><tr>
        <th style="width:30px;"><input type="checkbox" class="row-checkbox" id="selectAll"></th>
        <th class="sortable" data-sort="nom_fichier">Fichier <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="banque">Banque <i class="fa-solid fa-sort"></i></th>
        <th>Compte</th>
        <th>Utilisateur</th>
        <th class="sortable" data-sort="date_debut">Date relevé <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="date_creation">Importé le <i class="fa-solid fa-sort"></i></th>
        <th class="sortable" data-sort="statut">Statut OCR <i class="fa-solid fa-sort"></i></th>
        <th>Mvts</th><th>Taille</th><th style="text-align:right;">Actions</th>
      </tr></thead>
      <tbody id="tblBody"></tbody>
    </table></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
      <div style="color:var(--text-muted);font-size:13px;" id="resultCount"></div>
      <ul class="pagination" id="pagination"></ul>
    </div>
  </div>

  <!-- Modale Ajouter / Modifier -->
  <div class="modal-overlay" id="releveModal">
    <div class="modal-box" style="max-width:640px;">
      <h5 id="releveModalTitle">Ajouter un relevé</h5>
      <form id="releveForm">
        <input type="hidden" id="rv_id">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nom du fichier *</label><input class="form-control" id="rv_nom_fichier" required></div>
          <div class="form-group"><label class="form-label">Type de fichier</label>
            <select class="form-control" id="rv_type_fichier"><option>PDF</option><option>JPG</option><option>PNG</option></select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Banque</label><input class="form-control" id="rv_banque"></div>
          <div class="form-group"><label class="form-label">Numéro de relevé</label><input class="form-control" id="rv_numero_releve"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Titulaire du compte</label><input class="form-control" id="rv_titulaire_compte"></div>
          <div class="form-group"><label class="form-label">Numéro de compte</label><input class="form-control" id="rv_numero_compte"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">IBAN / RIB</label><input class="form-control" id="rv_rib_iban"></div>
          <div class="form-group"><label class="form-label">Date d'édition</label><input type="date" class="form-control" id="rv_date_edition"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Date début</label><input type="date" class="form-control" id="rv_date_debut"></div>
          <div class="form-group"><label class="form-label">Date fin</label><input type="date" class="form-control" id="rv_date_fin"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Solde initial</label><input type="number" step="0.01" class="form-control" id="rv_solde_initial" value="0"></div>
          <div class="form-group"><label class="form-label">Solde final</label><input type="number" step="0.01" class="form-control" id="rv_solde_final" value="0"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Total débit</label><input type="number" step="0.01" class="form-control" id="rv_total_debit" value="0"></div>
          <div class="form-group"><label class="form-label">Total crédit</label><input type="number" step="0.01" class="form-control" id="rv_total_credit" value="0"></div>
        </div>
        <div class="form-group"><label class="form-label">Statut OCR</label>
          <select class="form-control" id="rv_statut">
            <option value="importe">En attente</option><option value="traite">Terminé</option>
            <option value="valide">Terminé (validé)</option><option value="rejete">Erreur</option>
          </select>
        </div>
        <div id="releveFormError"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="closeReleveModal()">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modale Import -->
  <div class="modal-overlay" id="importModal">
    <div class="modal-box" style="max-width:600px;">
      <h5>Importer des relevés</h5>
      <p style="color:var(--text-muted);font-size:13px;margin-bottom:12px;">Formats acceptés : Excel (.xlsx), CSV (.csv), JSON (.json). Colonne requise : <code>nom_fichier</code>.</p>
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

<script src="js/ocr-engine.js"></script>
<script>
document.getElementById('exportMenuSlot').outerHTML = buildExportMenu('exportMenu');

const EXPORT_COLUMNS = [
  { key: 'nom_fichier', label: 'Fichier' }, { key: 'banque', label: 'Banque' },
  { key: 'numero_releve', label: 'Numéro de relevé' }, { key: 'titulaire_compte', label: 'Titulaire' },
  { key: 'numero_compte', label: 'Numéro de compte' }, { key: 'rib_iban', label: 'IBAN' },
  { key: 'devise', label: 'Devise' }, { key: 'date_debut', label: 'Date début' }, { key: 'date_fin', label: 'Date fin' },
  { key: 'solde_initial', label: 'Solde initial' }, { key: 'total_debit', label: 'Total débit' },
  { key: 'total_credit', label: 'Total crédit' }, { key: 'solde_final', label: 'Solde final' },
  { key: 'nb_mouvements', label: 'Nombre de mouvements' },
  { key: 'statut', label: 'Statut' }, { key: 'date_creation', label: 'Importé le' },
  { key: 'user_prenom', label: 'Prénom utilisateur' }, { key: 'user_nom', label: 'Nom utilisateur' },
];

// Données injectées par le serveur (remplace Store.relevesForUser côté client) :
let releves = <?= json_encode($releves, JSON_UNESCAPED_UNICODE) ?>;

function statutOcr(statut) {
  return { importe: ['En attente','attente'], traite: ['Terminé','termine'], valide: ['Terminé','termine'], rejete: ['Erreur','erreur'] }[statut] || ['En cours','encours'];
}
function maskCompte(rib) {
  if (!rib) return '—';
  const clean = rib.replace(/\s/g,'');
  return clean.length <= 4 ? clean : '•'.repeat(clean.length-4) + clean.slice(-4);
}
function formatBytes(b) {
  if (!b) return '—';
  const u = ['o','Ko','Mo','Go']; const i = Math.min(u.length-1, Math.floor(Math.log(b)/Math.log(1024)));
  return (b/(1024**i)).toFixed(1) + ' ' + u[i];
}
function matchesQuery(r, q) {
  q = q.toLowerCase();
  return [r.nom_fichier, r.banque, r.numero_releve, r.titulaire_compte, r.numero_compte, r.user_nom, r.user_prenom].some(v => (v||'').toLowerCase().includes(q));
}

let state = { search:'', banque:'', statut:'', dateDebut:'', dateFin:'', sort:'date_creation', dir:'DESC', page:1 };
const perPage = 6;
let selected = new Set();
let lastFilteredItems = [];

async function reloadReleves() {
  const data = await apiGet('api/releves/list.php');
  if (data.ok) releves = data.releves;
}

function render() {
  let items = releves.slice();
  if (state.search) items = items.filter(r => matchesQuery(r, state.search));
  if (state.banque) items = items.filter(r => r.banque === state.banque);
  if (state.statut) items = items.filter(r => r.statut === state.statut);
  if (state.dateDebut) items = items.filter(r => r.date_creation >= state.dateDebut);
  if (state.dateFin) items = items.filter(r => r.date_creation <= state.dateFin + 'T23:59:59');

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
  tbody.innerHTML = pageItems.length ? pageItems.map(r => {
    const [label, cls] = statutOcr(r.statut);
    return `<tr>
      <td><input type="checkbox" class="row-checkbox row-select" data-id="${r.id_relev}" ${selected.has(r.id_relev)?'checked':''}></td>
      <td><i class="fa-solid fa-file-lines" style="color:var(--text-muted);margin-right:4px;"></i>${r.nom_fichier}</td>
      <td>${r.banque||'—'}</td><td class="mono">${maskCompte(r.rib_iban)}</td>
      <td>${(r.user_prenom||r.user_nom) ? `${r.user_prenom||''} ${r.user_nom||''}`.trim() : '—'}</td>
      <td>${r.date_debut ? new Date(r.date_debut).toLocaleDateString('fr-FR') : '—'}</td>
      <td>${new Date(r.date_creation).toLocaleString('fr-FR', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})}</td>
      <td><span class="badge-statut statut-ocr-${cls}">${label}</span></td>
      <td>${r.nb_mouvements}</td><td>${formatBytes(r.taille_octets)}</td>
      <td style="text-align:right;">
        <a href="releve-detail.php?id=${r.id_relev}" class="btn-icon-sm" title="Voir"><i class="fa-solid fa-eye"></i></a>
        <button class="btn-icon-sm" title="Modifier" onclick="openEditModal(${r.id_relev})"><i class="fa-solid fa-pen"></i></button>
        <button class="btn-icon-sm" style="color:#B23A2E;" title="Supprimer" onclick="askDelete(${r.id_relev})"><i class="fa-solid fa-trash"></i></button>
      </td></tr>`;
  }).join('') : `<tr><td colspan="11" style="text-align:center;color:var(--text-muted);padding:24px;">Aucun relevé ne correspond à votre recherche.</td></tr>`;

  document.getElementById('resultCount').textContent = `${total} relevé(s)`;
  const pag = document.getElementById('pagination');
  pag.innerHTML = totalPages > 1 ? Array.from({length: totalPages}, (_,i)=>i+1).map(p =>
    `<li class="${p===state.page?'active':''}"><a onclick="goPage(${p})">${p}</a></li>`).join('') : '';

  document.querySelectorAll('.row-select').forEach(cb => cb.addEventListener('change', () => {
    const id = Number(cb.dataset.id);
    if (cb.checked) selected.add(id); else selected.delete(id);
    updateSelCount();
  }));
  document.getElementById('selectAll').checked = pageItems.length > 0 && pageItems.every(r => selected.has(r.id_relev));
  updateSelCount();
}
function updateSelCount() {
  const el = document.getElementById('selCount');
  if (selected.size > 0) { el.style.display = 'inline-block'; el.textContent = `${selected.size} sélectionné(s)`; }
  else el.style.display = 'none';
}
function goPage(p) { state.page = p; render(); }
function askDelete(id) {
  confirmModal('Voulez-vous vraiment supprimer ce relevé ? Cette action est irréversible.', async () => {
    const res = await apiPost('api/releves/delete.php', { id });
    if (!res.ok) { showToast(res.message || 'Erreur lors de la suppression.', 'danger'); return; }
    selected.delete(id);
    await reloadReleves();
    showToast('Relevé supprimé avec succès.', 'success');
    render();
  });
}

document.getElementById('fSearch').addEventListener('input', e => { state.search = e.target.value; state.page = 1; render(); });
document.getElementById('fBanque').addEventListener('change', e => { state.banque = e.target.value; state.page = 1; render(); });
document.getElementById('fStatut').addEventListener('change', e => { state.statut = e.target.value; state.page = 1; render(); });
document.getElementById('fDateDebut').addEventListener('change', e => { state.dateDebut = e.target.value; state.page = 1; render(); });
document.getElementById('fDateFin').addEventListener('change', e => { state.dateFin = e.target.value; state.page = 1; render(); });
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

/* ===== Ajouter / Modifier ===== */
function openAddModal() {
  document.getElementById('releveModalTitle').textContent = 'Ajouter un relevé';
  document.getElementById('releveForm').reset();
  document.getElementById('rv_id').value = '';
  document.getElementById('releveFormError').innerHTML = '';
  document.getElementById('releveModal').classList.add('open');
}
function openEditModal(id) {
  const r = releves.find(x => x.id_relev === id);
  if (!r) return;
  document.getElementById('releveModalTitle').textContent = 'Modifier le relevé';
  document.getElementById('rv_id').value = r.id_relev;
  document.getElementById('rv_nom_fichier').value = r.nom_fichier || '';
  document.getElementById('rv_type_fichier').value = r.type_fichier || 'PDF';
  document.getElementById('rv_banque').value = r.banque || '';
  document.getElementById('rv_numero_releve').value = r.numero_releve || '';
  document.getElementById('rv_titulaire_compte').value = r.titulaire_compte || '';
  document.getElementById('rv_numero_compte').value = r.numero_compte || '';
  document.getElementById('rv_rib_iban').value = r.rib_iban || '';
  document.getElementById('rv_date_edition').value = r.date_edition || '';
  document.getElementById('rv_date_debut').value = r.date_debut || '';
  document.getElementById('rv_date_fin').value = r.date_fin || '';
  document.getElementById('rv_solde_initial').value = r.solde_initial ?? 0;
  document.getElementById('rv_solde_final').value = r.solde_final ?? 0;
  document.getElementById('rv_total_debit').value = r.total_debit ?? 0;
  document.getElementById('rv_total_credit').value = r.total_credit ?? 0;
  document.getElementById('rv_statut').value = r.statut || 'importe';
  document.getElementById('releveFormError').innerHTML = '';
  document.getElementById('releveModal').classList.add('open');
}
function closeReleveModal() { document.getElementById('releveModal').classList.remove('open'); }
document.getElementById('btnAdd').addEventListener('click', openAddModal);

document.getElementById('releveForm').addEventListener('submit', async e => {
  e.preventDefault();
  const nomFichier = document.getElementById('rv_nom_fichier').value.trim();
  if (!nomFichier) {
    document.getElementById('releveFormError').innerHTML = '<div class="alert alert-danger">Le nom du fichier est obligatoire.</div>';
    return;
  }
  const data = {
    id: document.getElementById('rv_id').value,
    nom_fichier: nomFichier,
    type_fichier: document.getElementById('rv_type_fichier').value,
    banque: document.getElementById('rv_banque').value.trim(),
    numero_releve: document.getElementById('rv_numero_releve').value.trim(),
    titulaire_compte: document.getElementById('rv_titulaire_compte').value.trim(),
    numero_compte: document.getElementById('rv_numero_compte').value.trim(),
    rib_iban: document.getElementById('rv_rib_iban').value.trim(),
    date_edition: document.getElementById('rv_date_edition').value || null,
    date_debut: document.getElementById('rv_date_debut').value || null,
    date_fin: document.getElementById('rv_date_fin').value || null,
    solde_initial: parseFloat(document.getElementById('rv_solde_initial').value) || 0,
    solde_final: parseFloat(document.getElementById('rv_solde_final').value) || 0,
    total_debit: parseFloat(document.getElementById('rv_total_debit').value) || 0,
    total_credit: parseFloat(document.getElementById('rv_total_credit').value) || 0,
    statut: document.getElementById('rv_statut').value,
  };
  const res = await apiPost('api/releves/save.php', data);
  if (!res.ok) { document.getElementById('releveFormError').innerHTML = `<div class="alert alert-danger">${res.message||'Erreur.'}</div>`; return; }
  showToast(data.id ? 'Relevé modifié avec succès.' : 'Relevé ajouté avec succès.', 'success');
  closeReleveModal();
  await reloadReleves();
  render();
});

/* ===== Export ===== */
function fmtDateFrHist(v) {
  if (!v) return null;
  const d = new Date(v);
  return isNaN(d) ? null : d.toLocaleDateString('fr-FR');
}
/* Résumé affiché en tête de l'export Word de l'Historique (HISTORIQUE DES RELEVÉS), à la manière
 * du Header « RELEVÉ DE COMPTE » du relevé individuel : Banque/Numéro de compte/Devise n'ont de
 * sens que si tous les relevés exportés partagent la même valeur (sinon "—", l'Historique pouvant
 * mélanger plusieurs comptes/banques) ; la période couvre la plus ancienne date de début à la plus
 * récente date de fin parmi les relevés exportés. */
function historiqueSummaryLines(rows) {
  const uniq = (vals) => Array.from(new Set(vals.filter(Boolean)));
  const banques = uniq(rows.map(r => r.banque));
  const comptes = uniq(rows.map(r => r.numero_compte));
  const devises = uniq(rows.map(r => r.devise));
  const debuts = rows.map(r => r.date_debut).filter(Boolean).sort();
  const fins = rows.map(r => r.date_fin).filter(Boolean).sort();
  const periode = (debuts.length && fins.length)
    ? `${fmtDateFrHist(debuts[0])} au ${fmtDateFrHist(fins[fins.length - 1])}`
    : '—';
  return [
    ['Nom et prénom', '<?= e($user['prenom'] . ' ' . $user['nom']) ?>'],
    ['Banque', banques.length === 1 ? banques[0] : '—'],
    ['Numéro de compte', comptes.length === 1 ? comptes[0] : '—'],
    ['Devise', devises.length === 1 ? devises[0] : '—'],
    ['Période couverte', periode],
    ['Nombre de relevés', String(rows.length)],
  ];
}
wireExportMenu('exportMenu', async (format, scope) => {
  let rows;
  if (scope === 'all') rows = releves;
  else if (scope === 'selected') rows = releves.filter(r => selected.has(r.id_relev));
  else rows = lastFilteredItems;

  if (!rows.length) { showToast('Aucune donnée à exporter pour cette sélection.', 'danger'); return; }

  showProcessing('Génération du fichier ' + format.toUpperCase() + '...');
  try {
    await DataTools.exportData({
      columns: EXPORT_COLUMNS, rows, format,
      filenameBase: 'historique_releves', title: 'Historique des relevés',
      summaryLines: historiqueSummaryLines(rows),
      rootName: 'releves', itemName: 'releve',
    });
    showToast(`Export ${format.toUpperCase()} généré (${rows.length} relevé(s)).`, 'success');
  } catch (err) {
    console.error(err);
    showToast("Erreur lors de l'export : " + err.message, 'danger');
  } finally {
    hideProcessing();
  }
});

/* ===== Import groupé =====
 * Un même fichier Excel/CSV/JSON peut contenir PLUSIEURS relevés : les lignes brutes sont
 * regroupées par relevé (OcrEngine.parseExcelReleves), chaque relevé conservant STRICTEMENT ses
 * propres mouvements, avant d'être envoyées à l'API sous la forme attendue par bulk-import.php
 * ({ rows: [{ header, mouvements }, ...] }). Corrigé pour reproduire la logique de référence
 * Spring Boot (historique.html) : auparavant les lignes brutes du fichier étaient postées telles
 * quelles (sans header/mouvements), ce que bulk-import.php ignorait silencieusement — aucun
 * relevé n'était donc jamais enregistré ni visible dans l'historique après un import groupé. */
let importedRows = null;
let importedReleves = null; // [{header, mouvements}, ...] regroupés depuis importedRows
const importModal = document.getElementById('importModal');
const importDrop = document.getElementById('importDrop');
const importInput = document.getElementById('importInput');

document.getElementById('btnImport').addEventListener('click', () => {
  importedRows = null;
  importedReleves = null;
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
    importedReleves = OcrEngine.parseExcelReleves(rows);

    const cols = Object.keys(rows[0]);
    const table = document.getElementById('importPreviewTable');
    table.innerHTML = `<thead><tr>${cols.map(c=>`<th>${c}</th>`).join('')}</tr></thead>
      <tbody>${rows.slice(0,8).map(r => `<tr>${cols.map(c=>`<td>${r[c] ?? ''}</td>`).join('')}</tr>`).join('')}</tbody>`;

    const nbReleves = importedReleves.length;
    const totalMvt = importedReleves.reduce((acc, r) => acc + r.mouvements.length, 0);
    document.getElementById('importSummary').textContent =
      `${rows.length} ligne(s) lue(s) → ${nbReleves} relevé(s) détecté(s), ${totalMvt} mouvement(s) au total`
      + (rows.length > 8 ? ' (aperçu limité aux 8 premières lignes brutes)' : '');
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
  if (!importedReleves || !importedReleves.length) return;
  showProcessing('Importation des données...');
  const res = await apiPost('api/releves/bulk-import.php', {
    rows: importedReleves.map(r => ({ header: r.header, mouvements: r.mouvements }))
  });
  hideProcessing();
  closeImportModal();
  if (!res.ok) { showToast("Erreur lors de l'import : " + (res.message || ''), 'danger'); return; }
  showToast(`${res.count} relevé(s) importé(s) avec succès (${res.total_mouvements || 0} mouvement(s) au total).`, 'success');
  await reloadReleves();
  render();
});

render();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
