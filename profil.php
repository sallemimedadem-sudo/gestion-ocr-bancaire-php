<?php
require_once __DIR__ . '/config/config.php';

$user = require_login();
$activePage = 'profil';
$pageTitle = 'Mon profil — Gestion Bancaire OCR';

require __DIR__ . '/includes/header.php';
?>
<script>
let user = <?= json_encode($user, JSON_UNESCAPED_UNICODE) ?>;

function draw() {
  const avatarHtml = user.photo_profil
    ? `<img src="${user.photo_profil}" class="profile-photo">`
    : `<div class="profile-photo profile-photo-placeholder">${user.prenom.charAt(0).toUpperCase()}</div>`;

  document.getElementById('pageContent').innerHTML = `
    <div class="page-head"><h1>Mon profil</h1><p style="color:var(--text-muted);">Gérez vos informations personnelles et votre sécurité.</p></div>
    <div id="alertBox"></div>
    <div class="profile-grid">
      <div class="panel" style="text-align:center;">
        <div class="profile-photo-wrap">${avatarHtml}</div>
        <h4 style="margin-top:12px;margin-bottom:0;">${user.prenom} ${user.nom}</h4>
        <p style="color:var(--text-muted);font-size:13px;">${user.role_nom}</p>
        <input type="file" id="photoInput" accept="image/jpeg,image/png,image/webp" style="display:none;">
        <button class="btn btn-outline-primary btn-sm" style="margin-top:10px;" onclick="document.getElementById('photoInput').click()"><i class="fa-solid fa-camera"></i> Changer la photo</button>
        <p style="color:var(--text-muted);font-size:12px;margin-top:8px;">JPG, PNG ou WEBP — 2 Mo max</p>
      </div>
      <div class="panel">
        <div class="tabs">
          <button class="tab-btn active" data-tab="infos">Informations</button>
          <button class="tab-btn" data-tab="password">Mot de passe</button>
        </div>
        <div class="tab-pane active" id="tab-infos">
          <form id="infoForm">
            <div class="form-row">
              <div class="form-group"><label class="form-label">Nom</label><input type="text" name="nom" class="form-control" value="${user.nom}" required></div>
              <div class="form-group"><label class="form-label">Prénom</label><input type="text" name="prenom" class="form-control" value="${user.prenom}" required></div>
            </div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="${user.email}" required></div>
            <div class="form-group"><label class="form-label">Téléphone</label><input type="text" name="telephone" class="form-control" value="${user.telephone||''}"></div>
            <div class="form-group"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control" value="${user.adresse||''}"></div>
            <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
          </form>
        </div>
        <div class="tab-pane" id="tab-password">
          <form id="pwdForm">
            <div class="form-group"><label class="form-label">Mot de passe actuel</label><input type="password" name="current" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Nouveau mot de passe</label><input type="password" name="new" class="form-control" minlength="6" required></div>
            <div class="form-group"><label class="form-label">Confirmer le nouveau mot de passe</label><input type="password" name="confirm" class="form-control" minlength="6" required></div>
            <button class="btn btn-primary"><i class="fa-solid fa-key"></i> Changer le mot de passe</button>
          </form>
        </div>
      </div>
    </div>`;

  document.querySelectorAll('.tab-btn').forEach(btn => btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
  }));

  document.getElementById('infoForm').addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await apiPost('api/profile/update-info.php', {
      nom: fd.get('nom'), prenom: fd.get('prenom'), email: fd.get('email'),
      telephone: fd.get('telephone'), adresse: fd.get('adresse'),
    });
    if (!res.ok) { document.getElementById('alertBox').innerHTML = `<div class="alert alert-danger">${res.message}</div>`; return; }
    user = { ...user, nom: fd.get('nom'), prenom: fd.get('prenom'), email: fd.get('email'), telephone: fd.get('telephone'), adresse: fd.get('adresse') };
    document.getElementById('alertBox').innerHTML = '<div class="alert alert-success">Profil mis à jour avec succès.</div>';
    draw();
  });

  document.getElementById('pwdForm').addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData(e.target);
    if (fd.get('new') !== fd.get('confirm')) {
      document.getElementById('alertBox').innerHTML = '<div class="alert alert-danger">La confirmation ne correspond pas.</div>'; return;
    }
    const res = await apiPost('api/profile/change-password.php', { current: fd.get('current'), new: fd.get('new'), confirm: fd.get('confirm') });
    if (!res.ok) { document.getElementById('alertBox').innerHTML = `<div class="alert alert-danger">${res.message}</div>`; return; }
    document.getElementById('alertBox').innerHTML = '<div class="alert alert-success">Mot de passe modifié avec succès.</div>';
    e.target.reset();
  });

  document.getElementById('photoInput').addEventListener('change', e => {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2*1024*1024) { showToast('Image trop lourde (2 Mo max).', 'danger'); return; }
    const reader = new FileReader();
    reader.onload = async () => {
      const res = await apiPost('api/profile/update-photo.php', { photo_profil: reader.result });
      if (!res.ok) { showToast(res.message || 'Erreur.', 'danger'); return; }
      user = { ...user, photo_profil: reader.result };
      showToast('Photo de profil mise à jour.', 'success');
      draw();
    };
    reader.readAsDataURL(file);
  });
}
draw();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
