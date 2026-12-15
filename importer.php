<?php
require_once __DIR__ . '/config/config.php';

$user = require_role(['Utilisateur', 'Client', 'Administrateur']);
$activePage = 'importer';
$pageTitle = 'Importer un relevé — Gestion Bancaire OCR';

require __DIR__ . '/includes/header.php';
?>
<script src="js/ocr-engine.js"></script>
<script>
const MODES = ['Virement', 'Prélèvement', 'Carte', 'Chèque', 'Espèces', 'Retrait', 'Autre'];
const CATEGORIES = ['Revenu', 'Charges', 'Divers', 'Abonnement', 'Alimentation', 'Transport', 'Santé', 'Loisirs'];

let step = 1;
let selectedFile = null;
let ocrData = null;
let headerData = {};

function stepperHtml() {
  const labels = ['Importer le fichier', 'Analyse OCR', 'Vérifier & valider'];
  return `<ul class="wizard-steps">${labels.map((l,i) => {
    const n = i+1;
    const cls = n < step ? 'done' : (n === step ? 'active' : '');
    return `<li class="${cls}"><div class="num">${n < step ? '<i class=\"fa-solid fa-check\"></i>' : n}</div>${l}</li>`;
  }).join('')}</ul>`;
}

function renderRoot() {
  document.getElementById('pageContent').innerHTML = `
    <div class="page-head">
      <h1>Importer un relevé de compte</h1>
      <p style="color:var(--text-muted);">Formats acceptés : PDF, JPG ou PNG. Le document est analysé automatiquement par OCR pour extraire l'en-tête et les mouvements bancaires.</p>
    </div>
    ${stepperHtml()}
    <div id="wizardBody"></div>`;
  if (step === 1) renderStep1();
  else if (step === 2) renderStep2();
  else renderStep3();
}

function renderStep1() {
  document.getElementById('wizardBody').innerHTML = `
    <div class="panel" style="max-width:640px;margin:0 auto;">
      <div class="import-drop" id="dropZone" style="padding:44px 20px;">
        <i class="fa-solid fa-file-arrow-up fa-2x"></i>
        <div style="margin-top:6px;font-size:14.5px;">Glissez-déposez votre relevé ici, ou cliquez pour le sélectionner</div>
        <div style="font-size:12px;margin-top:6px;">PDF, JPG ou PNG — 8 Mo maximum</div>
        <input type="file" id="fileInput" accept=".pdf,.jpg,.jpeg,.png" style="display:none;">
      </div>
      <div id="fileChosen" style="display:none;margin-top:16px;padding:12px 14px;background:var(--bg);border-radius:10px;align-items:center;gap:10px;">
        <i class="fa-solid fa-file-circle-check" style="color:#1F7A5C;font-size:20px;"></i>
        <div style="flex:1;">
          <div id="fileChosenName" style="font-weight:600;font-size:13.5px;"></div>
          <div id="fileChosenMeta" style="font-size:12px;color:var(--text-muted);"></div>
        </div>
        <button class="btn-icon-sm" id="btnClearFile" title="Retirer"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="modal-actions" style="justify-content:flex-end;margin-top:20px;">
        <button class="btn btn-primary" id="btnNext1" disabled><i class="fa-solid fa-magnifying-glass"></i> Lancer l'analyse OCR</button>
      </div>
    </div>`;

  const dropZone = document.getElementById('dropZone');
  const fileInput = document.getElementById('fileInput');
  dropZone.addEventListener('click', () => fileInput.click());
  dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
  dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
  dropZone.addEventListener('drop', e => {
    e.preventDefault(); dropZone.classList.remove('dragover');
    if (e.dataTransfer.files.length) chooseFile(e.dataTransfer.files[0]);
  });
  fileInput.addEventListener('change', e => { if (e.target.files.length) chooseFile(e.target.files[0]); });
  document.getElementById('btnClearFile').addEventListener('click', () => { selectedFile = null; renderStep1(); });
  document.getElementById('btnNext1').addEventListener('click', () => { step = 2; renderRoot(); runOcr(); });

  function chooseFile(file) {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!['pdf','jpg','jpeg','png'].includes(ext)) { showToast('Format non supporté. Utilisez un fichier PDF, JPG ou PNG.', 'danger'); return; }
    if (file.size > 8 * 1024 * 1024) { showToast('Fichier trop volumineux (8 Mo maximum).', 'danger'); return; }
    selectedFile = file;
    document.getElementById('fileChosen').style.display = 'flex';
    document.getElementById('fileChosenName').textContent = file.name;
    document.getElementById('fileChosenMeta').textContent = `${ext.toUpperCase()} — ${(file.size/1024).toFixed(0)} Ko`;
    document.getElementById('btnNext1').disabled = false;
  }
}

function renderStep2() {
  document.getElementById('wizardBody').innerHTML = `
    <div class="panel ocr-progress-wrap">
      <span class="loader" style="width:34px;height:34px;border-width:4px;"></span>
      <h3 style="margin-top:14px;">Analyse OCR en cours…</h3>
      <p style="color:var(--text-muted);font-size:13px;" id="ocrStatusMsg">Lecture du document…</p>
      <div class="ocr-progress-bar"><div id="ocrProgressFill" style="width:0%;"></div></div>
      <div style="font-size:12px;color:var(--text-muted);" id="ocrProgressPct">0 %</div>
    </div>`;
}

async function runOcr() {
  const fill = () => document.getElementById('ocrProgressFill');
  const pct = () => document.getElementById('ocrProgressPct');
  const msg = () => document.getElementById('ocrStatusMsg');
  const update = (p) => {
    if (!fill()) return;
    fill().style.width = p + '%'; pct().textContent = p + ' %';
    msg().textContent = p < 15 ? 'Chargement du moteur OCR…' : (p < 95 ? 'Reconnaissance du texte…' : 'Extraction des données…');
  };
  try {
    update(5);
    const result = await OcrEngine.processFile(selectedFile, (p) => update(Math.min(95, p)));
    update(97);
    ocrData = result;
    const parsedHeader = OcrEngine.parseHeader(result.texte_ocr);
    const parsedMvts = OcrEngine.parseMouvements(result.texte_ocr);
    headerData = Object.assign({
      nom_fichier: selectedFile.name,
      type_fichier: result.type_fichier,
      taille_octets: result.taille_octets,
    }, parsedHeader);
    if (!headerData.numero_releve) headerData.numero_releve = 'REL-' + Date.now().toString().slice(-8);
    pendingMvts = parsedMvts;
    update(100);
    setTimeout(() => { step = 3; renderRoot(); }, 250);
  } catch (err) {
    console.error(err);
    document.getElementById('wizardBody').innerHTML = `
      <div class="panel" style="max-width:560px;margin:0 auto;text-align:center;">
        <i class="fa-solid fa-triangle-exclamation fa-2x" style="color:#B23A2E;"></i>
        <h3 style="margin-top:12px;">L'analyse OCR a échoué</h3>
        <p style="color:var(--text-muted);font-size:13.5px;margin:8px 0 16px;">${(err.message||'Erreur inconnue')}. Vous pouvez réessayer ou saisir le relevé manuellement.</p>
        <div style="display:flex;gap:10px;justify-content:center;">
          <button class="btn btn-outline" onclick="step=1;renderRoot();">Réessayer</button>
          <button class="btn btn-primary" onclick="skipOcrAndEditManually()">Saisir manuellement</button>
        </div>
      </div>`;
  }
}
function skipOcrAndEditManually() {
  ocrData = { texte_ocr: '', confiance_ocr: 0, contenu_fichier: null, type_fichier: (selectedFile.name.split('.').pop()||'PDF').toUpperCase(), taille_octets: selectedFile.size };
  headerData = { nom_fichier: selectedFile.name, type_fichier: ocrData.type_fichier, taille_octets: ocrData.taille_octets,
    numero_releve: 'REL-' + Date.now().toString().slice(-8), banque:'', agence:'', titulaire_compte:'', numero_compte:'', rib_iban:'',
    devise:'TND', date_debut:null, date_fin:null, date_edition:null, solde_initial:0, solde_final:0, total_debit:0, total_credit:0 };
  pendingMvts = [];
  step = 3; renderRoot();
}

let pendingMvts = [];
let mvtSeq = 0;

function renderStep3() {
  const h = headerData;
  const confPct = Math.round(ocrData.confiance_ocr || 0);
  const isPdf = h.type_fichier === 'PDF';

  document.getElementById('wizardBody').innerHTML = `
    <div class="alert alert-success" style="display:flex;align-items:center;gap:8px;">
      <i class="fa-solid fa-circle-check"></i> Analyse OCR terminée — vérifiez et corrigez les données ci-dessous avant d'enregistrer.
    </div>
    <div class="detail-grid">
      <div class="panel"><h3>Aperçu du document</h3>
        <div class="doc-preview">
          ${ocrData.contenu_fichier
            ? (isPdf ? `<iframe src="${ocrData.contenu_fichier}"></iframe>` : `<img src="${ocrData.contenu_fichier}" alt="Aperçu">`)
            : '<span><i class="fa-solid fa-file-lines fa-2x"></i><br>Aperçu indisponible</span>'}
        </div>
        <div style="margin-top:12px;">
          <div style="font-size:12.5px;color:var(--text-muted);margin-bottom:4px;">Confiance OCR</div>
          <div class="confidence-bar" style="width:160px;"><div style="width:${confPct}%;"></div></div> ${confPct} %
        </div>
        <details style="margin-top:12px;">
          <summary style="cursor:pointer;font-size:13px;color:var(--blue);">Voir le texte brut extrait par OCR</summary>
          <div class="ocr-text-box" style="margin-top:8px;">${(ocrData.texte_ocr || '(aucun texte détecté)').replace(/</g,'&lt;')}</div>
        </details>
      </div>

      <div class="panel"><h3>Informations générales (à corriger si nécessaire)</h3>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Numéro du relevé</label><input class="form-control" id="h_numero_releve" value="${esc(h.numero_releve)}"></div>
          <div class="form-group"><label class="form-label">Banque</label><input class="form-control" id="h_banque" value="${esc(h.banque)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Agence</label><input class="form-control" id="h_agence" value="${esc(h.agence)}"></div>
          <div class="form-group"><label class="form-label">Titulaire du compte</label><input class="form-control" id="h_titulaire_compte" value="${esc(h.titulaire_compte)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Numéro de compte</label><input class="form-control" id="h_numero_compte" value="${esc(h.numero_compte)}"></div>
          <div class="form-group"><label class="form-label">RIB / IBAN</label><input class="form-control" id="h_rib_iban" value="${esc(h.rib_iban)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Devise</label>
            <select class="form-control" id="h_devise"><option ${h.devise==='TND'?'selected':''}>TND</option><option ${h.devise==='EUR'?'selected':''}>EUR</option><option ${h.devise==='USD'?'selected':''}>USD</option></select>
          </div>
          <div class="form-group"><label class="form-label">Date d'édition</label><input type="date" class="form-control" id="h_date_edition" value="${esc(h.date_edition)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Date début période</label><input type="date" class="form-control" id="h_date_debut" value="${esc(h.date_debut)}"></div>
          <div class="form-group"><label class="form-label">Date fin période</label><input type="date" class="form-control" id="h_date_fin" value="${esc(h.date_fin)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Solde initial</label><input type="number" step="0.01" class="form-control" id="h_solde_initial" value="${num(h.solde_initial)}"></div>
          <div class="form-group"><label class="form-label">Solde final</label><input type="number" step="0.01" class="form-control" id="h_solde_final" value="${num(h.solde_final)}"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Total débit</label><input type="number" step="0.01" class="form-control" id="h_total_debit" value="${num(h.total_debit)}"></div>
          <div class="form-group"><label class="form-label">Total crédit</label><input type="number" step="0.01" class="form-control" id="h_total_credit" value="${num(h.total_credit)}"></div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="btnRecalc"><i class="fa-solid fa-calculator"></i> Recalculer les totaux depuis les mouvements</button>
      </div>
    </div>

    <div class="panel">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
        <h3 style="margin:0;">Mouvements détectés (<span id="mvtCount">${pendingMvts.length}</span>)</h3>
        <button type="button" class="btn btn-outline btn-sm" id="btnAddMvt"><i class="fa-solid fa-plus"></i> Ajouter une ligne</button>
      </div>
      <p style="font-size:12.5px;color:var(--text-muted);margin-bottom:10px;">Corrigez, ajoutez ou supprimez des lignes avant d'enregistrer le relevé.</p>
      <div class="table-responsive"><table class="mvt-edit-table">
        <thead><tr>
          <th style="width:36px;">#</th><th>Date opé.</th><th>Date valeur</th><th>Référence</th><th style="min-width:180px;">Libellé</th>
          <th>Mode</th><th style="width:100px;">Débit</th><th style="width:100px;">Crédit</th><th style="width:100px;">Solde après</th>
          <th style="min-width:130px;">Catégorie</th><th>Observation</th><th></th>
        </tr></thead>
        <tbody id="mvtBody"></tbody>
      </table></div>
    </div>

    <div class="modal-actions" style="justify-content:space-between;">
      <button class="btn btn-outline" id="btnRestart"><i class="fa-solid fa-arrow-left"></i> Recommencer</button>
      <div style="display:flex;gap:10px;">
        <button class="btn btn-outline-primary" id="btnSaveDraft"><i class="fa-solid fa-floppy-disk"></i> Enregistrer en brouillon</button>
        <button class="btn btn-primary" id="btnValidate"><i class="fa-solid fa-check-double"></i> Valider et enregistrer</button>
      </div>
    </div>`;

  mvtSeq = 0;
  document.getElementById('mvtBody').innerHTML = '';
  pendingMvts.forEach(m => addMvtRow(m));

  document.getElementById('btnAddMvt').addEventListener('click', () => addMvtRow({}));
  document.getElementById('btnRestart').addEventListener('click', () => {
    confirmModal('Voulez-vous recommencer ? Les données saisies seront perdues.', () => { step = 1; selectedFile = null; ocrData = null; renderRoot(); });
  });
  document.getElementById('btnRecalc').addEventListener('click', recalcFromRows);
  document.getElementById('btnSaveDraft').addEventListener('click', () => saveReleve('traite'));
  document.getElementById('btnValidate').addEventListener('click', () => saveReleve('valide'));
  document.getElementById('mvtBody').addEventListener('input', e => {
    const el = e.target;
    if (el.classList.contains('field-error')) el.classList.remove('field-error');
    const tr = el.closest('tr');
    if (tr && !tr.querySelector('.field-error')) tr.classList.remove('row-error', 'row-duplicate');
  });
}

function esc(v) { return v === null || v === undefined ? '' : String(v).replace(/"/g,'&quot;'); }
function num(v) { return v === null || v === undefined || isNaN(v) ? 0 : v; }

/* ===== Validation avancée des mouvements (formats, montants, lignes vides, doublons) =====
   Miroir côté client des règles appliquées côté serveur dans validate_mouvements_batch()
   (includes/functions.php), pour donner un retour instantané avant l'appel API. */
function isValidIsoDate(v) {
  if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return false;
  const [y, m, d] = v.split('-').map(Number);
  const dt = new Date(y, m - 1, d);
  return dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d;
}
function parseMontantClient(v) {
  if (v === null || v === undefined || v === '') return null;
  const s = String(v).trim().replace(',', '.');
  if (!/^-?\d+(\.\d+)?$/.test(s)) return false;
  return parseFloat(s);
}
function validateRowsClient(rows) {
  const errors = [];
  const seen = {};
  rows.forEach((m, i) => {
    const ligne = i + 1;
    const date = (m.date_operation || '').trim();
    const libelle = (m.libelle_operation || '').trim();
    const debitRaw = m.montant_debit;
    const creditRaw = m.montant_credit;
    const estVide = !date && !libelle && (debitRaw === '' || debitRaw == null) && (creditRaw === '' || creditRaw == null);
    if (estVide) return; // ligne totalement vide : ignorée silencieusement, comme côté serveur

    if (!date || !isValidIsoDate(date)) errors.push({ ligne, champ: 'date_operation', message: `Ligne ${ligne} : date d'opération manquante ou invalide.` });
    if (!libelle) errors.push({ ligne, champ: 'libelle_operation', message: `Ligne ${ligne} : le libellé est obligatoire.` });

    let debit = parseMontantClient(debitRaw);
    let credit = parseMontantClient(creditRaw);
    if (debit === false) { errors.push({ ligne, champ: 'montant_debit', message: `Ligne ${ligne} : montant débit invalide (nombre attendu).` }); debit = null; }
    else if (debit !== null && debit < 0) errors.push({ ligne, champ: 'montant_debit', message: `Ligne ${ligne} : le débit doit être un montant positif.` });
    if (credit === false) { errors.push({ ligne, champ: 'montant_credit', message: `Ligne ${ligne} : montant crédit invalide (nombre attendu).` }); credit = null; }
    else if (credit !== null && credit < 0) errors.push({ ligne, champ: 'montant_credit', message: `Ligne ${ligne} : le crédit doit être un montant positif.` });
    if (!debit && !credit) errors.push({ ligne, champ: 'montant', message: `Ligne ${ligne} : renseignez un montant en débit ou en crédit.` });

    const key = date + '|' + libelle.toLowerCase() + '|' + (debit ?? '') + '|' + (credit ?? '');
    if (key !== '|||') (seen[key] = seen[key] || []).push(ligne);
  });
  const duplicates = Object.values(seen).filter(l => l.length > 1);
  return { errors, duplicates };
}
const MVT_FIELD_SELECTOR = {
  date_operation: '.mvt-date_operation', libelle_operation: '.mvt-libelle_operation',
  montant_debit: '.mvt-montant_debit', montant_credit: '.mvt-montant_credit', montant: '.mvt-montant_debit',
};
function clearRowHighlights() {
  document.querySelectorAll('#mvtBody tr').forEach(tr => {
    tr.classList.remove('row-error', 'row-duplicate');
    tr.querySelectorAll('input,select').forEach(el => el.classList.remove('field-error'));
  });
}
function highlightRowIssues(errors, duplicates) {
  clearRowHighlights();
  const rows = document.querySelectorAll('#mvtBody tr');
  errors.forEach(err => {
    const tr = rows[err.ligne - 1];
    if (!tr) return;
    tr.classList.add('row-error');
    const sel = MVT_FIELD_SELECTOR[err.champ];
    const el = sel ? tr.querySelector(sel) : null;
    if (el) el.classList.add('field-error');
  });
  duplicates.forEach(group => group.forEach(ligne => {
    const tr = rows[ligne - 1];
    if (tr && !tr.classList.contains('row-error')) tr.classList.add('row-duplicate');
  }));
}

function addMvtRow(m) {
  mvtSeq++;
  const idx = mvtSeq;
  const tr = document.createElement('tr');
  tr.dataset.idx = idx;
  tr.innerHTML = `
    <td class="mvt-num">${idx}</td>
    <td><input type="date" class="mvt-date_operation" value="${esc(m.date_operation)}"></td>
    <td><input type="date" class="mvt-date_valeur" value="${esc(m.date_valeur || m.date_operation)}"></td>
    <td><input type="text" class="mvt-reference_operation" value="${esc(m.reference_operation)}"></td>
    <td><input type="text" class="mvt-libelle_operation" value="${esc(m.libelle_operation)}"></td>
    <td><select class="mvt-mode_paiement">${['',...MODES].map(o=>`<option value="${o}" ${m.mode_paiement===o?'selected':''}>${o||'—'}</option>`).join('')}</select></td>
    <td><input type="number" step="0.01" class="mvt-montant_debit" value="${m.montant_debit!=null?m.montant_debit:''}"></td>
    <td><input type="number" step="0.01" class="mvt-montant_credit" value="${m.montant_credit!=null?m.montant_credit:''}"></td>
    <td><input type="number" step="0.01" class="mvt-solde_apres_operation" value="${m.solde_apres_operation!=null?m.solde_apres_operation:''}"></td>
    <td><input type="text" list="catList" class="mvt-categorie_comptable" value="${esc(m.categorie_comptable || 'Divers')}"></td>
    <td><input type="text" class="mvt-observation" value="${esc(m.observation)}"></td>
    <td><button type="button" class="btn-icon-sm" style="color:#B23A2E;" title="Supprimer la ligne" onclick="this.closest('tr').remove(); renumberRows();"><i class="fa-solid fa-trash"></i></button></td>`;
  document.getElementById('mvtBody').appendChild(tr);
  if (!document.getElementById('catList')) {
    const dl = document.createElement('datalist'); dl.id = 'catList';
    dl.innerHTML = CATEGORIES.map(c=>`<option value="${c}">`).join('');
    document.body.appendChild(dl);
  }
  renumberRows();
}
function renumberRows() {
  document.querySelectorAll('#mvtBody tr').forEach((tr,i) => { tr.querySelector('.mvt-num').textContent = i+1; });
  document.getElementById('mvtCount').textContent = document.querySelectorAll('#mvtBody tr').length;
}
function readRowsFromDom() {
  return Array.from(document.querySelectorAll('#mvtBody tr')).map((tr, i) => ({
    numero_ligne: i + 1,
    date_operation: tr.querySelector('.mvt-date_operation').value || null,
    date_valeur: tr.querySelector('.mvt-date_valeur').value || null,
    reference_operation: tr.querySelector('.mvt-reference_operation').value.trim(),
    libelle_operation: tr.querySelector('.mvt-libelle_operation').value.trim(),
    mode_paiement: tr.querySelector('.mvt-mode_paiement').value,
    montant_debit: tr.querySelector('.mvt-montant_debit').value,
    montant_credit: tr.querySelector('.mvt-montant_credit').value,
    solde_apres_operation: tr.querySelector('.mvt-solde_apres_operation').value,
    categorie_comptable: tr.querySelector('.mvt-categorie_comptable').value.trim() || 'Divers',
    observation: tr.querySelector('.mvt-observation').value.trim(),
  }));
}
function recalcFromRows() {
  const rows = readRowsFromDom();
  const totalDebit = rows.reduce((s,r)=>s+(parseFloat(r.montant_debit)||0),0);
  const totalCredit = rows.reduce((s,r)=>s+(parseFloat(r.montant_credit)||0),0);
  const soldeInitial = parseFloat(document.getElementById('h_solde_initial').value) || 0;
  document.getElementById('h_total_debit').value = totalDebit.toFixed(2);
  document.getElementById('h_total_credit').value = totalCredit.toFixed(2);
  document.getElementById('h_solde_final').value = (soldeInitial - totalDebit + totalCredit).toFixed(2);
  showToast('Totaux recalculés à partir des mouvements.', 'success');
}

async function submitReleve(header, mouvements, statutFinal, ignorerDoublons) {
  const res = await apiPost('api/releves/import.php', { header, mouvements, ignorer_doublons: !!ignorerDoublons });
  if (!res.ok) {
    if (res.code === 'duplicates') {
      // Filet de sécurité si la détection client n'a rien vu (ex: onglets multiples) :
      // le serveur a détecté des doublons, on redemande confirmation.
      highlightRowIssues([], res.duplicates || []);
      confirmModal('Le serveur a détecté des lignes en double. Voulez-vous valider quand même ?', () => {
        submitReleve(header, mouvements, statutFinal, true);
      });
      return;
    }
    if (Array.isArray(res.errors) && res.errors.length) highlightRowIssues(res.errors, []);
    showToast(res.message || "Erreur lors de l'enregistrement.", 'danger');
    return;
  }
  showToast(statutFinal === 'valide' ? 'Relevé validé et enregistré avec succès.' : 'Relevé enregistré en brouillon.', 'success');
  window.location.href = 'releve-detail.php?id=' + res.id;
}

async function saveReleve(statutFinal) {
  if (!document.getElementById('h_numero_releve').value.trim()) {
    showToast('Le numéro de relevé est obligatoire.', 'danger'); return;
  }
  const header = {
    nom_fichier: headerData.nom_fichier, type_fichier: headerData.type_fichier, taille_octets: headerData.taille_octets,
    numero_releve: document.getElementById('h_numero_releve').value.trim(),
    banque: document.getElementById('h_banque').value.trim(), agence: document.getElementById('h_agence').value.trim(),
    titulaire_compte: document.getElementById('h_titulaire_compte').value.trim(),
    numero_compte: document.getElementById('h_numero_compte').value.trim(),
    rib_iban: document.getElementById('h_rib_iban').value.trim(),
    devise: document.getElementById('h_devise').value,
    date_debut: document.getElementById('h_date_debut').value || null,
    date_fin: document.getElementById('h_date_fin').value || null,
    date_edition: document.getElementById('h_date_edition').value || null,
    solde_initial: parseFloat(document.getElementById('h_solde_initial').value) || 0,
    solde_final: parseFloat(document.getElementById('h_solde_final').value) || 0,
    total_debit: parseFloat(document.getElementById('h_total_debit').value) || 0,
    total_credit: parseFloat(document.getElementById('h_total_credit').value) || 0,
    texte_ocr: ocrData.texte_ocr || '', confiance_ocr: ocrData.confiance_ocr || 0,
    contenu_fichier: ocrData.contenu_fichier || null,
    statut: statutFinal,
  };
  const mouvements = readRowsFromDom();

  // La validation stricte (formats, montants, doublons) ne bloque que la validation
  // définitive ; un enregistrement en brouillon reste permissif pour une saisie en cours.
  if (statutFinal === 'valide') {
    const { errors, duplicates } = validateRowsClient(mouvements);
    if (errors.length) {
      highlightRowIssues(errors, duplicates);
      showToast(`${errors.length} erreur(s) détectée(s) — les lignes concernées sont surlignées en rouge. Corrigez-les avant de valider.`, 'danger');
      return;
    }
    if (duplicates.length) {
      highlightRowIssues(errors, duplicates);
      const lignes = duplicates.map(g => g.join(' / ')).join(', ');
      confirmModal(`Des lignes semblent en double (même date, libellé et montant) : lignes ${lignes}. Voulez-vous valider quand même ?`, () => {
        submitReleve(header, mouvements, statutFinal, true);
      });
      return;
    }
    clearRowHighlights();
  }
  await submitReleve(header, mouvements, statutFinal, false);
}

renderRoot();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
