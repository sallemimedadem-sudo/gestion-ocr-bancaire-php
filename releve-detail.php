<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'historique';
$pageTitle = 'Détail du relevé — Gestion Bancaire OCR';
$pdo = db();

$releveId = (int)($_GET['id'] ?? 0);
// Jointure sur user pour afficher le nom/prénom de l'utilisateur propriétaire du relevé
// (§6/§7 cahier des charges).
$stmt = $pdo->prepare(
    'SELECT r.*, u.nom AS user_nom, u.prenom AS user_prenom
     FROM releve_compte_ocr r JOIN user u ON u.id_user = r.id_user
     WHERE r.id_relev = ?'
);
$stmt->execute([$releveId]);
$releve = $stmt->fetch();

$isAdmin = $user['role_nom'] === 'Administrateur';
$isOwner = $releve && (int)$releve['id_user'] === (int)$user['id_user'];
$notFound = !$releve || !($isOwner || $isAdmin);

if (!$notFound) {
    $mvtStmt = $pdo->prepare('SELECT * FROM mouvement_releve_ocr WHERE id_relev = ? ORDER BY numero_ligne ASC');
    $mvtStmt->execute([$releveId]);
    $mouvements = $mvtStmt->fetchAll();
}

require __DIR__ . '/includes/header.php';

if ($notFound) {
    echo '<div class="panel">Relevé introuvable.</div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
?>
<script>
const MODES = ['Virement', 'Prélèvement', 'Carte', 'Chèque', 'Espèces', 'Retrait', 'Autre'];
const CATEGORIES = ['Revenu', 'Charges', 'Divers', 'Abonnement', 'Alimentation', 'Transport', 'Santé', 'Loisirs'];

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
function statutOcr(statut) {
  return { importe: ['En attente','attente'], traite: ['Terminé','termine'], valide: ['Validé','termine'], rejete: ['Erreur','erreur'] }[statut] || ['En cours','encours'];
}
function esc(v) { return v === null || v === undefined ? '' : String(v).replace(/"/g,'&quot;'); }
function fmtMontant(v) {
  const n = parseFloat(v);
  return isNaN(n) ? '0.00' : n.toFixed(2);
}
function fmtDateFr(v) {
  if (!v) return '—';
  const d = new Date(v);
  return isNaN(d) ? String(v) : d.toLocaleDateString('fr-FR');
}
/* Mêmes lignes que le HEADER du relevé de référence (RELEVÉ DE COMPTE) utilisé pour l'export
 * PDF/Word (voir js/data-tools.js releveHeaderLines) : affichées ici aussi, directement dans la
 * page, pour que le relevé ouvert depuis l'Historique montre le même Header que la référence. */
function releveHeaderLines(releve) {
  const nomUtilisateur = (releve.user_prenom || releve.user_nom)
    ? `${releve.user_prenom || ''} ${releve.user_nom || ''}`.trim()
    : '—';
  return [
    ['Nom et prénom', nomUtilisateur],
    ['Banque', releve.banque || '—'],
    ['Titulaire', releve.titulaire_compte || '—'],
    ['Numéro de compte', releve.numero_compte || '—'],
    ['Numéro de relevé', releve.numero_releve || '—'],
    ['Période', `${fmtDateFr(releve.date_debut)} au ${fmtDateFr(releve.date_fin)}`],
    ['Devise', releve.devise || 'TND'],
  ];
}

const releveId = <?= (int)$releveId ?>;
const isOwner = <?= $isOwner ? 'true' : 'false' ?>;
let releve = <?= json_encode($releve, JSON_UNESCAPED_UNICODE) ?>;
let mouvements = <?= json_encode($mouvements, JSON_UNESCAPED_UNICODE) ?>;

function render() {
  const [label, cls] = statutOcr(releve.statut);
  const isPdf = releve.type_fichier === 'PDF';
  const locked = releve.statut === 'valide';

  document.getElementById('pageContent').innerHTML = `
    <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
      <div>
        <a href="historique.php" style="font-size:13px;color:var(--text-muted);"><i class="fa-solid fa-arrow-left"></i> Retour à l'historique</a>
        <h1 style="margin-top:4px;">${releve.nom_fichier}</h1>
        <p style="color:var(--text-muted);margin:0;">Importé le ${new Date(releve.date_creation).toLocaleString('fr-FR')}</p>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <span class="badge-statut statut-ocr-${cls}" style="font-size:14px;">${label}</span>
        <button class="btn btn-outline-primary btn-sm" id="btnDownload"><i class="fa-solid fa-download"></i> Télécharger l'original</button>
        <div class="dropdown" id="exportReleveMenu">
          <button type="button" class="btn btn-outline btn-sm dropdown-toggle"><i class="fa-solid fa-file-export"></i> Exporter le relevé <i class="fa-solid fa-chevron-down" style="font-size:10px;"></i></button>
          <div class="dropdown-menu">
            <button type="button" data-format="pdf"><i class="fa-solid fa-file-pdf"></i> PDF (.pdf)</button>
            <button type="button" data-format="docx"><i class="fa-solid fa-file-word"></i> Word (.docx)</button>
          </div>
        </div>
        ${isOwner ? `<button class="btn btn-outline btn-sm" id="btnEditHeader"><i class="fa-solid fa-pen"></i> Modifier</button>` : ''}
        ${isOwner && !locked ? `<button class="btn btn-primary btn-sm" id="btnValidate"><i class="fa-solid fa-check-double"></i> Valider le relevé</button>` : ''}
        ${isOwner && locked ? `<button class="btn btn-outline btn-sm" id="btnReopen"><i class="fa-solid fa-lock-open"></i> Réouvrir pour modification</button>` : ''}
      </div>
    </div>

    <div class="panel statement-header" style="border-top:3px solid #2B5C8A;">
      <h3 style="letter-spacing:.02em;color:#22303F;">RELEVÉ DE COMPTE</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:4px 24px;">
        ${releveHeaderLines(releve).map(([label, value]) => `
          <p style="margin:2px 0;font-size:13.5px;color:var(--text);"><span style="color:var(--text-muted);">${label} :</span> ${value}</p>
        `).join('')}
      </div>
    </div>

    <div class="detail-grid">
      <div class="panel"><h3>Aperçu du document</h3>
        <div class="doc-preview">
          ${releve.contenu_fichier
            ? (isPdf ? `<iframe src="${releve.contenu_fichier}"></iframe>` : `<img src="${releve.contenu_fichier}" alt="Aperçu">`)
            : '<span><i class="fa-solid fa-file-lines fa-2x"></i><br>Aperçu non disponible (fichier non conservé pour ce relevé)</span>'}
        </div>
        ${releve.texte_ocr ? `<details style="margin-top:12px;"><summary style="cursor:pointer;font-size:13px;color:var(--blue);">Voir le texte brut extrait par OCR</summary>
          <div class="ocr-text-box" style="margin-top:8px;">${releve.texte_ocr.replace(/</g,'&lt;')}</div></details>` : ''}
      </div>
      <div class="panel"><h3>Informations générales</h3>
        <table class="info-table">
          <tr><th>Nom et prénom</th><td>${(releve.user_prenom||releve.user_nom) ? `${releve.user_prenom||''} ${releve.user_nom||''}`.trim() : '—'}</td></tr>
          <tr><th>Banque</th><td>${releve.banque||'—'}</td></tr>
          <tr><th>Agence</th><td>${releve.agence||'—'}</td></tr>
          <tr><th>Titulaire</th><td>${releve.titulaire_compte||'—'}</td></tr>
          <tr><th>Numéro de compte</th><td class="mono">${releve.numero_compte||'—'}</td></tr>
          <tr><th>RIB / IBAN</th><td class="mono">${maskCompte(releve.rib_iban)}</td></tr>
          <tr><th>Numéro de relevé</th><td>${releve.numero_releve||'—'}</td></tr>
          <tr><th>Devise</th><td>${releve.devise}</td></tr>
          <tr><th>Période</th><td>${releve.date_debut?new Date(releve.date_debut).toLocaleDateString('fr-FR'):'—'} → ${releve.date_fin?new Date(releve.date_fin).toLocaleDateString('fr-FR'):'—'}</td></tr>
          <tr><th>Date d'édition</th><td>${releve.date_edition?new Date(releve.date_edition).toLocaleDateString('fr-FR'):'—'}</td></tr>
          <tr><th>Taille du fichier</th><td>${formatBytes(releve.taille_octets)}</td></tr>
          <tr><th>Confiance OCR</th><td>${releve.confiance_ocr!=null ? `<div class="confidence-bar"><div style="width:${releve.confiance_ocr}%"></div></div>${parseFloat(releve.confiance_ocr).toFixed(1)} %` : '—'}</td></tr>
        </table>
      </div>
    </div>

    <div class="stat-cards" style="margin-top:12px;">
      <div class="stat-card"><div class="stat-icon bg-blue"><i class="fa-solid fa-scale-balanced"></i></div><div><div class="stat-value">${parseFloat(releve.solde_initial).toFixed(2)}</div><div class="stat-label">Solde initial</div></div></div>
      <div class="stat-card"><div class="stat-icon bg-green"><i class="fa-solid fa-arrow-down"></i></div><div><div class="stat-value" style="color:#1F7A5C;">${parseFloat(releve.total_credit).toFixed(2)}</div><div class="stat-label">Total crédits</div></div></div>
      <div class="stat-card"><div class="stat-icon bg-red"><i class="fa-solid fa-arrow-up"></i></div><div><div class="stat-value" style="color:#B23A2E;">${parseFloat(releve.total_debit).toFixed(2)}</div><div class="stat-label">Total débits</div></div></div>
      <div class="stat-card"><div class="stat-icon bg-amber"><i class="fa-solid fa-scale-balanced"></i></div><div><div class="stat-value">${parseFloat(releve.solde_final).toFixed(2)}</div><div class="stat-label">Solde final</div></div></div>
    </div>

    <div class="panel" style="margin-top:12px;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
        <h3 style="margin:0;">Mouvements détectés (${mouvements.length})</h3>
        <div style="display:flex;gap:8px;">
          ${isOwner && !locked ? `<button class="btn btn-outline btn-sm" id="btnRecalc"><i class="fa-solid fa-calculator"></i> Recalculer les totaux</button>
          <button class="btn btn-outline-primary btn-sm" id="btnAddMvt"><i class="fa-solid fa-plus"></i> Ajouter une ligne</button>` : ''}
        </div>
      </div>
      ${locked ? '<p style="font-size:12.5px;color:var(--text-muted);margin-bottom:10px;"><i class="fa-solid fa-lock"></i> Relevé validé : réouvrez-le pour modifier ses mouvements.</p>' : ''}
      <div class="table-responsive"><table>
        <thead><tr><th>Date opé.</th><th>Date valeur</th><th>Référence</th><th>Libellé</th><th>Mode</th><th>Catégorie</th>
          <th style="text-align:right;">Débit</th><th style="text-align:right;">Crédit</th><th style="text-align:right;">Solde</th>
          <th style="text-align:right;">Actions</th></tr></thead>
        <tbody>${mouvements.length ? mouvements.map(m => `<tr>
            <td>${m.date_operation?new Date(m.date_operation).toLocaleDateString('fr-FR'):'—'}</td>
            <td>${m.date_valeur?new Date(m.date_valeur).toLocaleDateString('fr-FR'):'—'}</td>
            <td>${m.reference_operation||'—'}</td>
            <td>${m.libelle_operation||'—'}</td><td>${m.mode_paiement||'—'}</td>
            <td><span class="chip">${m.categorie_comptable||'Divers'}</span></td>
            <td style="text-align:right;color:#B23A2E;">${m.montant_debit?parseFloat(m.montant_debit).toFixed(2):''}</td>
            <td style="text-align:right;color:#1F7A5C;">${m.montant_credit?parseFloat(m.montant_credit).toFixed(2):''}</td>
            <td style="text-align:right;">${m.solde_apres_operation!=null?parseFloat(m.solde_apres_operation).toFixed(2):'—'}</td>
            <td style="text-align:right;white-space:nowrap;">
              <button class="btn-icon-sm" title="Exporter cette ligne" onclick="exportMvt(${m.id_mouvement})"><i class="fa-solid fa-file-export"></i></button>
              ${isOwner && !locked ? `<button class="btn-icon-sm" title="Modifier" onclick="openMvtModal(${m.id_mouvement})"><i class="fa-solid fa-pen"></i></button>
              <button class="btn-icon-sm" style="color:#B23A2E;" title="Supprimer" onclick="deleteMvt(${m.id_mouvement})"><i class="fa-solid fa-trash"></i></button>` : ''}
            </td>
          </tr>`).join('') : `<tr><td colspan="10" style="text-align:center;color:var(--text-muted);padding:20px;">Aucun mouvement détecté.</td></tr>`}</tbody>
      </table></div>
    </div>

    <div class="panel statement-footer" style="border-bottom:3px solid #2B5C8A;">
      <table style="font-size:13.5px;">
        <tr><td style="padding:3px 12px 3px 0;color:var(--text-muted);">Solde initial</td><td>${fmtMontant(releve.solde_initial)} ${releve.devise||'TND'}</td></tr>
        <tr><td style="padding:3px 12px 3px 0;color:var(--text-muted);">Total débit</td><td>${fmtMontant(releve.total_debit)} ${releve.devise||'TND'}</td></tr>
        <tr><td style="padding:3px 12px 3px 0;color:var(--text-muted);">Total crédit</td><td>${fmtMontant(releve.total_credit)} ${releve.devise||'TND'}</td></tr>
      </table>
      <div style="margin-top:8px;background:#EEF4FA;border-radius:6px;padding:10px 14px;display:inline-block;min-width:260px;">
        <span style="font-size:14px;font-weight:bold;color:#2B5C8A;">Solde final</span>
        <span style="font-size:16px;font-weight:bold;color:#2B5C8A;float:right;">${fmtMontant(releve.solde_final)} ${releve.devise||'TND'}</span>
      </div>
      <p style="color:var(--text-muted);font-size:11.5px;margin-top:14px;margin-bottom:0;">Document généré automatiquement le ${new Date().toLocaleString('fr-FR')}</p>
    </div>

    <!-- Modale Modifier l'en-tête -->
    <div class="modal-overlay" id="headerModal">
      <div class="modal-box" style="max-width:640px;">
        <h5>Modifier les informations du relevé</h5>
        <form id="headerForm">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Numéro du relevé</label><input class="form-control" id="f_numero_releve" value="${esc(releve.numero_releve)}"></div>
            <div class="form-group"><label class="form-label">Banque</label><input class="form-control" id="f_banque" value="${esc(releve.banque)}"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Agence</label><input class="form-control" id="f_agence" value="${esc(releve.agence)}"></div>
            <div class="form-group"><label class="form-label">Titulaire du compte</label><input class="form-control" id="f_titulaire_compte" value="${esc(releve.titulaire_compte)}"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Numéro de compte</label><input class="form-control" id="f_numero_compte" value="${esc(releve.numero_compte)}"></div>
            <div class="form-group"><label class="form-label">RIB / IBAN</label><input class="form-control" id="f_rib_iban" value="${esc(releve.rib_iban)}"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Devise</label>
              <select class="form-control" id="f_devise"><option ${releve.devise==='TND'?'selected':''}>TND</option><option ${releve.devise==='EUR'?'selected':''}>EUR</option><option ${releve.devise==='USD'?'selected':''}>USD</option></select>
            </div>
            <div class="form-group"><label class="form-label">Date d'édition</label><input type="date" class="form-control" id="f_date_edition" value="${esc(releve.date_edition)}"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Date début période</label><input type="date" class="form-control" id="f_date_debut" value="${esc(releve.date_debut)}"></div>
            <div class="form-group"><label class="form-label">Date fin période</label><input type="date" class="form-control" id="f_date_fin" value="${esc(releve.date_fin)}"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Solde initial</label><input type="number" step="0.01" class="form-control" id="f_solde_initial" value="${releve.solde_initial}"></div>
            <div class="form-group"><label class="form-label">Solde final</label><input type="number" step="0.01" class="form-control" id="f_solde_final" value="${releve.solde_final}"></div>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('headerModal').classList.remove('open')">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modale Ajouter / Modifier un mouvement -->
    <div class="modal-overlay" id="mvtModal">
      <div class="modal-box" style="max-width:560px;">
        <h5 id="mvtModalTitle">Ajouter une ligne de mouvement</h5>
        <form id="mvtForm">
          <input type="hidden" id="m_id">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Date opération</label><input type="date" class="form-control" id="m_date_operation"></div>
            <div class="form-group"><label class="form-label">Date valeur</label><input type="date" class="form-control" id="m_date_valeur"></div>
          </div>
          <div class="form-group"><label class="form-label">Libellé de l'opération</label><input class="form-control" id="m_libelle_operation"></div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Référence</label><input class="form-control" id="m_reference_operation"></div>
            <div class="form-group"><label class="form-label">Mode de paiement</label>
              <select class="form-control" id="m_mode_paiement"><option value=""></option>${MODES.map(m=>`<option value="${m}">${m}</option>`).join('')}</select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Montant débit</label><input type="number" step="0.01" class="form-control" id="m_montant_debit"></div>
            <div class="form-group"><label class="form-label">Montant crédit</label><input type="number" step="0.01" class="form-control" id="m_montant_credit"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Solde après opération</label><input type="number" step="0.01" class="form-control" id="m_solde_apres_operation"></div>
            <div class="form-group"><label class="form-label">Catégorie</label><input class="form-control" id="m_categorie_comptable" list="catList"></div>
          </div>
          <div class="form-group"><label class="form-label">Observation</label><input class="form-control" id="m_observation"></div>
          <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('mvtModal').classList.remove('open')">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
    <datalist id="catList">${CATEGORIES.map(c=>`<option value="${c}">`).join('')}</datalist>`;

  wireActions();
}

async function reload() {
  const data = await apiGet('api/releves/get.php?id=' + releveId);
  if (data.ok) { releve = data.releve; mouvements = data.mouvements; }
}

function wireActions() {
  document.getElementById('btnDownload').addEventListener('click', () => {
    if (!releve.contenu_fichier) { showToast("Le fichier original n'est pas disponible pour ce relevé (donnée de démonstration).", 'danger'); return; }
    const a = document.createElement('a');
    a.href = releve.contenu_fichier; a.download = releve.nom_fichier;
    document.body.appendChild(a); a.click(); a.remove();
  });

  wireExportMenu('exportReleveMenu', async (format) => {
    showProcessing('Génération du fichier ' + format.toUpperCase() + '...');
    try {
      await DataTools.exportReleve(releve, mouvements, format);
      showToast(`Export ${format.toUpperCase()} du relevé généré (${mouvements.length} mouvement(s)).`, 'success');
    } catch (err) {
      console.error(err);
      showToast("Erreur lors de l'export : " + err.message, 'danger');
    } finally {
      hideProcessing();
    }
  });

  const btnEdit = document.getElementById('btnEditHeader');
  if (btnEdit) btnEdit.addEventListener('click', () => document.getElementById('headerModal').classList.add('open'));
  const headerForm = document.getElementById('headerForm');
  if (headerForm) headerForm.addEventListener('submit', async e => {
    e.preventDefault();
    const data = {
      id: releve.id_relev,
      numero_releve: document.getElementById('f_numero_releve').value.trim(),
      banque: document.getElementById('f_banque').value.trim(),
      agence: document.getElementById('f_agence').value.trim(),
      titulaire_compte: document.getElementById('f_titulaire_compte').value.trim(),
      numero_compte: document.getElementById('f_numero_compte').value.trim(),
      rib_iban: document.getElementById('f_rib_iban').value.trim(),
      devise: document.getElementById('f_devise').value,
      date_edition: document.getElementById('f_date_edition').value || null,
      date_debut: document.getElementById('f_date_debut').value || null,
      date_fin: document.getElementById('f_date_fin').value || null,
      solde_initial: parseFloat(document.getElementById('f_solde_initial').value) || 0,
      solde_final: parseFloat(document.getElementById('f_solde_final').value) || 0,
    };
    const res = await apiPost('api/releves/update-header.php', data);
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    showToast('Informations mises à jour.', 'success');
    document.getElementById('headerModal').classList.remove('open');
    await reload(); render();
  });

  const btnValidate = document.getElementById('btnValidate');
  if (btnValidate) btnValidate.addEventListener('click', () => {
    confirmModal('Valider ce relevé ? Les mouvements ne pourront plus être modifiés sans le réouvrir.', async () => {
      const res = await apiPost('api/releves/set-status.php', { id: releve.id_relev, statut: 'valide' });
      if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
      showToast('Relevé validé avec succès.', 'success');
      await reload(); render();
    });
  });
  const btnReopen = document.getElementById('btnReopen');
  if (btnReopen) btnReopen.addEventListener('click', () => {
    confirmModal('Réouvrir ce relevé pour le modifier ?', async () => {
      const res = await apiPost('api/releves/set-status.php', { id: releve.id_relev, statut: 'traite' });
      if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
      showToast('Relevé réouvert pour modification.', 'success');
      await reload(); render();
    });
  });

  const btnRecalc = document.getElementById('btnRecalc');
  if (btnRecalc) btnRecalc.addEventListener('click', async () => {
    const res = await apiPost('api/releves/recalc.php', { id: releve.id_relev });
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    showToast('Totaux recalculés à partir des mouvements.', 'success');
    await reload(); render();
  });
  const btnAddMvt = document.getElementById('btnAddMvt');
  if (btnAddMvt) btnAddMvt.addEventListener('click', () => openMvtModal(null));

  const mvtForm = document.getElementById('mvtForm');
  if (mvtForm) mvtForm.addEventListener('submit', async e => {
    e.preventDefault();
    const data = {
      id_relev: releve.id_relev,
      id: document.getElementById('m_id').value,
      date_operation: document.getElementById('m_date_operation').value || null,
      date_valeur: document.getElementById('m_date_valeur').value || null,
      reference_operation: document.getElementById('m_reference_operation').value.trim(),
      libelle_operation: document.getElementById('m_libelle_operation').value.trim(),
      mode_paiement: document.getElementById('m_mode_paiement').value,
      montant_debit: document.getElementById('m_montant_debit').value,
      montant_credit: document.getElementById('m_montant_credit').value,
      solde_apres_operation: document.getElementById('m_solde_apres_operation').value,
      categorie_comptable: document.getElementById('m_categorie_comptable').value.trim() || 'Divers',
      observation: document.getElementById('m_observation').value.trim(),
    };
    const wasEdit = !!data.id;
    const res = await apiPost('api/mouvements/save.php', data);
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    showToast(wasEdit ? 'Ligne modifiée avec succès.' : 'Ligne ajoutée avec succès.', 'success');
    if (res.doublon) showToast('Attention : une autre ligne identique (même date, libellé et montant) existe déjà dans ce relevé.', 'warning');
    document.getElementById('mvtModal').classList.remove('open');
    await reload(); render();
  });
}

function openMvtModal(id) {
  document.getElementById('mvtForm').reset();
  document.getElementById('m_id').value = '';
  document.getElementById('mvtModalTitle').textContent = id ? 'Modifier la ligne de mouvement' : 'Ajouter une ligne de mouvement';
  if (id) {
    const m = mouvements.find(x => x.id_mouvement === id);
    if (m) {
      document.getElementById('m_id').value = m.id_mouvement;
      document.getElementById('m_date_operation').value = m.date_operation || '';
      document.getElementById('m_date_valeur').value = m.date_valeur || '';
      document.getElementById('m_reference_operation').value = m.reference_operation || '';
      document.getElementById('m_libelle_operation').value = m.libelle_operation || '';
      document.getElementById('m_mode_paiement').value = m.mode_paiement || '';
      document.getElementById('m_montant_debit').value = m.montant_debit ?? '';
      document.getElementById('m_montant_credit').value = m.montant_credit ?? '';
      document.getElementById('m_solde_apres_operation').value = m.solde_apres_operation ?? '';
      document.getElementById('m_categorie_comptable').value = m.categorie_comptable || '';
      document.getElementById('m_observation').value = m.observation || '';
    }
  }
  document.getElementById('mvtModal').classList.add('open');
}
async function exportMvt(id) {
  const m = mouvements.find(x => x.id_mouvement === id);
  if (!m) return;
  showProcessing('Génération du fichier PDF...');
  try {
    await DataTools.exportMouvement(releve, m);
    showToast('Mouvement exporté avec succès.', 'success');
  } catch (err) {
    console.error(err);
    showToast("Erreur lors de l'export : " + err.message, 'danger');
  } finally {
    hideProcessing();
  }
}
function deleteMvt(id) {
  confirmModal('Supprimer cette ligne de mouvement ?', async () => {
    const res = await apiPost('api/mouvements/delete.php', { id, id_relev: releve.id_relev });
    if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
    showToast('Ligne supprimée avec succès.', 'success');
    await reload(); render();
  });
}

render();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
