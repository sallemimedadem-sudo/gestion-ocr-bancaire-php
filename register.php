<?php
require_once __DIR__ . '/config/config.php';

if ($u = current_user()) {
    redirect(dashboard_url_for($u));
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer un compte — Gestion Bancaire OCR</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/entree.css">
<link rel="stylesheet" href="css/style.css">
<style>
  /* Réutilise .access-shell/.access-cards (assets/css/entree.css) pour le
     choix du mode, puis un .auth-card (css/style.css) un peu élargi pour
     le formulaire — cohérence visuelle avec login.php. */
  .register-form-card{background:var(--card);border-radius:18px;box-shadow:0 10px 40px rgba(30,50,80,0.12);padding:40px;width:100%;max-width:460px;}
  .register-form-card h1{font-size:22px;margin-bottom:4px;}
  .mode-badge{display:inline-flex;align-items:center;gap:8px;background:var(--blue-light);color:var(--blue-dark);font-size:12.5px;font-weight:600;padding:6px 12px;border-radius:20px;margin-bottom:16px;}
  .photo-picker{display:flex;align-items:center;gap:14px;margin-bottom:16px;}
  .photo-picker .preview{width:56px;height:56px;border-radius:50%;background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;color:var(--text-muted);flex-shrink:0;}
  .photo-picker .preview img{width:100%;height:100%;object-fit:cover;}
  .step{display:none;} .step.active{display:block;}
  /* Les deux cartes de choix de mode doivent rester alignées même quand un
     titre passe sur deux lignes (ex: "Créer un compte Administrateur") :
     tout le contenu est centré, et le bouton "Continuer" est poussé en bas
     de la carte (margin-top:auto) pour que les deux boutons s'alignent. */
  .access-cards .access-card{display:flex;flex-direction:column;align-items:center;text-align:center;}
  .access-cards .access-card h2{width:100%;}
  .access-cards .access-card p{width:100%;}
  .access-cards .access-card .btn{margin-top:auto;}
</style>
</head>
<body>

<div class="access-shell">
  <a href="accueil.php" class="brand" style="margin-bottom:34px;">
    <span class="brand-mark"><i class="fa-solid fa-landmark"></i></span>
    Gestion<b style="color:var(--blue);">OCR</b>
  </a>

  <!-- Étape 1 : choix du mode -->
  <div class="step active" id="stepChoice">
    <div class="access-header">
      <h1>Créer un compte</h1>
      <p>Choisissez le type de compte que vous souhaitez créer.</p>
    </div>
    <div class="access-cards">
      <button type="button" class="access-card" style="cursor:pointer;border:1px solid var(--border);font:inherit;" onclick="showForm('user')">
        <div class="access-icon">👤</div>
        <h2>Créer un compte Utilisateur</h2>
        <p>Gérez et suivez vos relevés bancaires OCR.</p>
        <span class="btn btn-primary btn-block">Continuer</span>
      </button>
      <button type="button" class="access-card" style="cursor:pointer;border:1px solid var(--border);font:inherit;" onclick="showForm('admin')">
        <div class="access-icon">👨‍💼</div>
        <h2>Créer un compte Administrateur</h2>
        <p>Accès complet à la gestion de la plateforme.</p>
        <span class="btn btn-primary btn-block">Continuer</span>
      </button>
    </div>
    <p class="login-footer-link" style="margin-top:36px;">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
  </div>

  <!-- Étape 2 : formulaire (contenu injecté par mode) -->
  <div class="step" id="stepForm">
    <div class="register-form-card">
      <button type="button" onclick="showChoice()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:13px;margin-bottom:14px;padding:0;"><i class="fa-solid fa-arrow-left"></i> Changer de mode</button>
      <span class="mode-badge" id="modeBadge"></span>
      <h1 id="formTitle">Créer un compte</h1>
      <p style="color:var(--text-muted);margin-bottom:18px;font-size:13.5px;" id="formSubtitle"></p>
      <div id="alertBox"></div>

      <form id="registerForm">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nom</label><input type="text" name="nom" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Prénom</label><input type="text" name="prenom" class="form-control" required></div>
        </div>
        <div class="form-group">
          <label class="form-label" id="emailLabel">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group"><label class="form-label">Téléphone</label><input type="text" name="telephone" class="form-control"></div>

        <!-- Champ photo (compte Utilisateur uniquement) -->
        <div class="form-group" id="photoGroup" style="display:none;">
          <label class="form-label">Photo de profil (optionnelle)</label>
          <div class="photo-picker">
            <div class="preview" id="photoPreview"><i class="fa-solid fa-user"></i></div>
            <input type="file" name="photo" id="photoInput" accept="image/*" class="form-control">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group"><label class="form-label">Mot de passe</label><input type="password" name="password" class="form-control" minlength="6" required></div>
          <div class="form-group"><label class="form-label">Confirmation</label><input type="password" name="password_confirm" class="form-control" minlength="6" required></div>
        </div>

        <!-- Champ code secret (compte Administrateur uniquement) -->
        <div class="form-group" id="codeGroup" style="display:none;">
          <label class="form-label">Code secret Administrateur</label>
          <input type="text" name="code_secret" class="form-control" autocomplete="off">
          <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">Demandez ce code à un administrateur déjà en poste.</div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
      </form>
    </div>
    <p class="login-footer-link" style="margin-top:20px;">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
  </div>
</div>

<script>
  const CSRF_TOKEN = <?= json_encode($csrf) ?>;
  let currentMode = null;
  let photoDataUrl = null;

  function showForm(mode) {
    currentMode = mode;
    document.getElementById('stepChoice').classList.remove('active');
    document.getElementById('stepForm').classList.add('active');
    document.getElementById('alertBox').innerHTML = '';
    document.getElementById('registerForm').reset();
    photoDataUrl = null;
    document.getElementById('photoPreview').innerHTML = '<i class="fa-solid fa-user"></i>';

    const isAdmin = mode === 'admin';
    document.getElementById('modeBadge').innerHTML = isAdmin
      ? '<i class="fa-solid fa-user-shield"></i> Compte Administrateur'
      : '<i class="fa-solid fa-user"></i> Compte Utilisateur';
    document.getElementById('formTitle').textContent = isAdmin ? 'Créer un compte Administrateur' : 'Créer un compte Utilisateur';
    document.getElementById('formSubtitle').textContent = isAdmin
      ? 'Un code secret valide est requis pour finaliser la création.'
      : 'Quelques informations pour commencer.';
    document.getElementById('emailLabel').textContent = isAdmin ? 'Email professionnel' : 'Email';
    document.getElementById('photoGroup').style.display = isAdmin ? 'none' : 'block';
    document.getElementById('codeGroup').style.display = isAdmin ? 'block' : 'none';
    document.querySelector('#codeGroup input').required = isAdmin;
  }
  function showChoice() {
    document.getElementById('stepForm').classList.remove('active');
    document.getElementById('stepChoice').classList.add('active');
  }

  document.getElementById('photoInput').addEventListener('change', e => {
    const file = e.target.files[0];
    if (!file) { photoDataUrl = null; return; }
    if (file.size > 2 * 1024 * 1024) {
      document.getElementById('alertBox').innerHTML = '<div class="alert alert-danger">Image trop lourde (2 Mo max).</div>';
      e.target.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      photoDataUrl = reader.result;
      document.getElementById('photoPreview').innerHTML = `<img src="${reader.result}" alt="">`;
    };
    reader.readAsDataURL(file);
  });

  document.getElementById('registerForm').addEventListener('submit', async e => {
    e.preventDefault();
    const alertBox = document.getElementById('alertBox');
    alertBox.innerHTML = '';
    const fd = new FormData(e.target);

    if (fd.get('password').length < 6) {
      alertBox.innerHTML = '<div class="alert alert-danger">Mot de passe : 6 caractères minimum.</div>';
      return;
    }
    if (fd.get('password') !== fd.get('password_confirm')) {
      alertBox.innerHTML = '<div class="alert alert-danger">La confirmation ne correspond pas au mot de passe.</div>';
      return;
    }
    if (currentMode === 'admin' && !fd.get('code_secret').trim()) {
      alertBox.innerHTML = '<div class="alert alert-danger">Le code secret Administrateur est requis.</div>';
      return;
    }

    const payload = {
      mode: currentMode,
      nom: fd.get('nom'), prenom: fd.get('prenom'), email: fd.get('email'),
      password: fd.get('password'), password_confirm: fd.get('password_confirm'),
      telephone: fd.get('telephone'), csrf_token: CSRF_TOKEN,
    };
    if (currentMode === 'admin') payload.code_secret = fd.get('code_secret');
    if (currentMode === 'user' && photoDataUrl) payload.photo_profil = photoDataUrl;

    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    try {
      const res = await fetch('api/auth/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await res.json();
      if (!result.ok) {
        alertBox.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
      } else {
        window.location.href = 'login.php';
      }
    } catch (err) {
      alertBox.innerHTML = '<div class="alert alert-danger">Impossible de contacter le serveur, merci de réessayer.</div>';
    } finally {
      submitBtn.disabled = false;
    }
  });
</script>
</body>
</html>
