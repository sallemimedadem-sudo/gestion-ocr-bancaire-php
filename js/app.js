/**
 * app.js — Utilitaires transverses : thème, sidebar mobile, toasts, modale.
 */
document.addEventListener('DOMContentLoaded', () => {
  const saved = localStorage.getItem('gb_theme');
  if (saved) document.documentElement.setAttribute('data-theme', saved);

  const darkBtn = document.getElementById('darkModeToggle');
  if (darkBtn) {
    darkBtn.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next === 'light' ? '' : next);
      localStorage.setItem('gb_theme', next);
      darkBtn.querySelector('i').className = next === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    });
  }
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
});

function showToast(message, type = 'success', link = null) {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  const textHtml = link
    ? `<a href="${link}" style="color:inherit;text-decoration:underline;">${message}</a>`
    : `<span>${message}</span>`;
  el.innerHTML = `${textHtml}<button style="background:none;border:none;cursor:pointer;color:var(--text-muted);" onclick="this.parentElement.remove()">✕</button>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), 6000);
}

function confirmModal(message, onConfirm) {
  let overlay = document.getElementById('confirmModal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'confirmModal';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `<div class="modal-box">
        <h5>Confirmation</h5>
        <p id="confirmModalMsg" style="color:var(--text-muted);font-size:14px;"></p>
        <div class="modal-actions">
          <button class="btn btn-outline" onclick="document.getElementById('confirmModal').classList.remove('open')">Annuler</button>
          <button class="btn btn-danger" id="confirmModalBtn">Confirmer</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
  }
  document.getElementById('confirmModalMsg').textContent = message;
  overlay.classList.add('open');
  const btn = document.getElementById('confirmModalBtn');
  const newBtn = btn.cloneNode(true);
  btn.parentNode.replaceChild(newBtn, btn);
  newBtn.addEventListener('click', () => { overlay.classList.remove('open'); onConfirm(); });
}

/* ===== Menus déroulants génériques (.dropdown > .dropdown-toggle + .dropdown-menu) ===== */
document.addEventListener('click', (e) => {
  const toggle = e.target.closest('.dropdown-toggle');
  document.querySelectorAll('.dropdown.open').forEach(d => {
    if (!toggle || d !== toggle.closest('.dropdown')) d.classList.remove('open');
  });
  if (toggle) toggle.closest('.dropdown').classList.toggle('open');
});

/* ===== Overlay de traitement (import/export) ===== */
function showProcessing(message) {
  let overlay = document.getElementById('processingOverlay');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'processingOverlay';
    overlay.className = 'processing-overlay';
    overlay.innerHTML = `<div class="processing-box"><span class="loader"></span><span id="processingMsg"></span></div>`;
    document.body.appendChild(overlay);
  }
  document.getElementById('processingMsg').textContent = message || 'Traitement en cours...';
  overlay.classList.add('open');
}
function hideProcessing() {
  const overlay = document.getElementById('processingOverlay');
  if (overlay) overlay.classList.remove('open');
}

/**
 * Construit le menu déroulant d'export standard (Word/Excel/PDF/CSV/JSON/XML)
 * avec un choix de portée (Tout / Filtré / Sélection) si nécessaire.
 * onExport(format, scope) est appelé lors du clic.
 */
function buildExportMenu(id, scopes = ['filtered','all','selected']) {
  const scopeLabels = { filtered: 'Filtrés', all: 'Tout', selected: 'Sélection' };
  const scopeHtml = scopes.length > 1 ? `
    <div class="dd-scope">
      ${scopes.map((s,i) => `<button type="button" class="scope-btn ${i===0?'active':''}" data-scope="${s}">${scopeLabels[s]}</button>`).join('')}
    </div><hr>` : '';
  return `<div class="dropdown" id="${id}">
    <button type="button" class="btn btn-outline btn-sm dropdown-toggle"><i class="fa-solid fa-file-export"></i> Exporter <i class="fa-solid fa-chevron-down" style="font-size:10px;"></i></button>
    <div class="dropdown-menu">
      ${scopeHtml}
      <div class="dd-section-title">Format</div>
      <button type="button" data-format="docx"><i class="fa-solid fa-file-word"></i> Word (.docx)</button>
      <button type="button" data-format="xlsx"><i class="fa-solid fa-file-excel"></i> Excel (.xlsx)</button>
      <button type="button" data-format="pdf"><i class="fa-solid fa-file-pdf"></i> PDF (.pdf)</button>
      <button type="button" data-format="csv"><i class="fa-solid fa-file-csv"></i> CSV (.csv)</button>
      <button type="button" data-format="json"><i class="fa-solid fa-file-code"></i> JSON (.json)</button>
      <button type="button" data-format="xml"><i class="fa-solid fa-file-code"></i> XML (.xml)</button>
    </div>
  </div>`;
}
function wireExportMenu(id, onExport) {
  const root = document.getElementById(id);
  if (!root) return;
  let scope = 'filtered';
  root.querySelectorAll('.scope-btn').forEach(b => b.addEventListener('click', () => {
    root.querySelectorAll('.scope-btn').forEach(x => x.classList.remove('active'));
    b.classList.add('active'); scope = b.dataset.scope;
  }));
  root.querySelectorAll('button[data-format]').forEach(b => b.addEventListener('click', () => {
    root.classList.remove('open');
    onExport(b.dataset.format, scope);
  }));
}
