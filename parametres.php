<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'parametres';
$pageTitle = 'Paramètres — Gestion Bancaire OCR';

require __DIR__ . '/includes/header.php';
?>
<script>
const langue = localStorage.getItem('gb_pref_langue') || 'fr';
const notifEmail = localStorage.getItem('gb_pref_notif_email') !== '0';

document.getElementById('pageContent').innerHTML = `
  <div class="page-head"><h1>Paramètres</h1><p style="color:var(--text-muted);">Personnalisez votre expérience et gérez votre sécurité.</p></div>
  <div id="alertBox"></div>
  <div class="settings-grid">
    <div class="panel">
      <h3><i class="fa-solid fa-palette"></i> Apparence</h3>
      <div class="settings-row">
        <div><div class="settings-label">Mode sombre / clair</div><div class="settings-desc">Bascule immédiate, mémorisée sur cet appareil.</div></div>
        <button class="btn btn-outline btn-sm" id="darkBtnSettings"><i class="fa-solid fa-circle-half-stroke"></i> Basculer</button>
      </div>
    </div>
    <div class="panel">
      <h3><i class="fa-solid fa-globe"></i> Langue &amp; notifications</h3>
      <div class="settings-row">
        <div><div class="settings-label">Langue de l'interface</div><div class="settings-desc">Français ou anglais.</div></div>
        <select id="langueSelect" style="width:140px;padding:8px;border-radius:8px;border:1px solid var(--border);background:var(--card);color:var(--text);">
          <option value="fr" ${langue==='fr'?'selected':''}>Français</option>
          <option value="en" ${langue==='en'?'selected':''}>English</option>
        </select>
      </div>
      <div class="settings-row">
        <div><div class="settings-label">Notifications par email</div><div class="settings-desc">Recevoir un email pour les événements importants.</div></div>
        <span class="switch"><input type="checkbox" id="notifEmailSwitch" ${notifEmail?'checked':''}><span class="slider"></span></span>
      </div>
      <button class="btn btn-primary btn-sm" id="saveSettingsBtn" style="margin-top:8px;"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
    </div>
    <div class="panel">
      <h3><i class="fa-solid fa-shield-halved"></i> Sécurité</h3>
      <div class="settings-row">
        <div><div class="settings-label">Changer le mot de passe</div><div class="settings-desc">Depuis votre page profil.</div></div>
        <a href="profil.php" class="btn btn-outline btn-sm">Ouvrir</a>
      </div>
      <div class="settings-row">
        <div><div class="settings-label">Déconnexion de tous les appareils</div><div class="settings-desc">Réinitialise votre session sur cet appareil.</div></div>
        <button class="btn btn-outline-danger btn-sm" id="logoutAllBtn">Déconnecter</button>
      </div>
    </div>
  </div>`;

document.getElementById('darkBtnSettings').addEventListener('click', () => document.getElementById('darkModeToggle').click());
document.getElementById('saveSettingsBtn').addEventListener('click', () => {
  localStorage.setItem('gb_pref_langue', document.getElementById('langueSelect').value);
  localStorage.setItem('gb_pref_notif_email', document.getElementById('notifEmailSwitch').checked ? '1' : '0');
  document.getElementById('alertBox').innerHTML = '<div class="alert alert-success">Préférences enregistrées.</div>';
});
document.getElementById('logoutAllBtn').addEventListener('click', () => {
  confirmModal('Confirmer la déconnexion de tous les appareils ?', () => {
    window.location.href = 'logout.php';
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
