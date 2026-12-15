<?php
require_once __DIR__ . '/config/config.php';

// Cette page reste accessible même quand doit_changer_mdp est actif
// (require_login autorise explicitement cette page dans ce cas).
$user = require_login();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Changer votre mot de passe — GestionOCR</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/entree.css">
</head>
<body>

<div class="login-shell">
  <div class="login-visual">
    <a href="accueil.php" class="brand">
      <span class="brand-mark"><i class="fa-solid fa-landmark"></i></span>
      Gestion<b style="color:#fff;">OCR</b>
    </a>
    <div class="login-quote">
      <h2>Bienvenue, <?= e($user['prenom']) ?>.</h2>
      <p>Pour votre sécurité, vous devez choisir un nouveau mot de passe avant de continuer, puisque celui-ci vous a été communiqué par email.</p>
    </div>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <h1>Choisissez votre mot de passe</h1>
      <p class="sub">Ce mot de passe remplacera celui qui vous a été envoyé par email.</p>

      <div class="form-error" id="formError">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span id="formErrorMsg"></span>
      </div>

      <form id="pwdForm" novalidate>
        <div class="field">
          <label for="current">Mot de passe temporaire (reçu par email)</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock field-icon"></i>
            <input type="password" id="current" autocomplete="current-password" required>
          </div>
        </div>
        <div class="field">
          <label for="new">Nouveau mot de passe</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock field-icon"></i>
            <input type="password" id="new" minlength="6" autocomplete="new-password" required>
          </div>
        </div>
        <div class="field">
          <label for="confirm">Confirmer le nouveau mot de passe</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock field-icon"></i>
            <input type="password" id="confirm" minlength="6" autocomplete="new-password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="submitBtn">Valider et continuer</button>
      </form>
      <p class="login-footer-link"><a href="logout.php">Se déconnecter</a></p>
    </div>
  </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrf) ?>;
const form = document.getElementById('pwdForm');
const errorBox = document.getElementById('formError');
const errorMsg = document.getElementById('formErrorMsg');
const submitBtn = document.getElementById('submitBtn');

form.addEventListener('submit', async e => {
  e.preventDefault();
  errorBox.classList.remove('show');

  const current = document.getElementById('current').value;
  const pwd = document.getElementById('new').value;
  const confirm = document.getElementById('confirm').value;

  if (pwd.length < 6) {
    errorMsg.textContent = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    errorBox.classList.add('show');
    return;
  }
  if (pwd !== confirm) {
    errorMsg.textContent = 'La confirmation ne correspond pas.';
    errorBox.classList.add('show');
    return;
  }

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';

  try {
    const res = await fetch('api/auth/change-password-forced.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ current, new: pwd, confirm, csrf_token: CSRF_TOKEN }),
    });
    const data = await res.json();
    if (data.ok) {
      window.location.href = data.dashboard_url || 'dashboard-user.php';
    } else {
      errorMsg.textContent = data.message || 'Une erreur est survenue.';
      errorBox.classList.add('show');
      submitBtn.disabled = false;
      submitBtn.innerHTML = 'Valider et continuer';
    }
  } catch (err) {
    errorMsg.textContent = 'Impossible de contacter le serveur.';
    errorBox.classList.add('show');
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Valider et continuer';
  }
});
</script>
</body>
</html>
