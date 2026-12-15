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
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mot de passe oublié — GestionOCR</title>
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
      <h2>Récupérez l'accès à votre espace en toute sécurité.</h2>
      <p>Indiquez votre email de connexion : si un compte existe, un lien de réinitialisation vous sera envoyé.</p>
    </div>

    <div class="login-mini-scan">
      <div class="doc-head"><span>SÉCURITÉ</span><span>GestionOCR</span></div>
      <div class="row"><span>Vérification d'identité</span><span>✓</span></div>
      <div class="row"><span>Lien à usage unique</span><span>✓</span></div>
      <div class="row"><span>Expiration automatique</span><span>30 min</span></div>
    </div>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <a href="login.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Retour à la connexion</a>

      <h1>Mot de passe oublié</h1>
      <p class="sub">Saisissez votre email, nous vous enverrons les instructions de réinitialisation.</p>

      <div class="form-error" id="formError">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span id="formErrorMsg">Merci de renseigner un email valide.</span>
      </div>
      <div class="form-success" id="formSuccess">
        <i class="fa-solid fa-circle-check"></i>
        <span>Si un compte existe avec cet email, des instructions viennent d'être envoyées.</span>
      </div>

      <form id="resetForm" novalidate>
        <div class="field">
          <label for="email">Email</label>
          <div class="input-wrap">
            <i class="fa-solid fa-envelope field-icon"></i>
            <input type="email" id="email" name="email" placeholder="vous@exemple.com" autocomplete="username" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="resetSubmit">Envoyer le lien</button>
      </form>

      <p class="login-footer-link">Vous vous souvenez de votre mot de passe ? <a href="login.php">Se connecter</a></p>
      <p style="text-align:center;color:#8b95a5;font-size:12px;margin-top:14px;">Un lien de réinitialisation à usage unique (valable 30 min) est envoyé par email. En environnement local sans serveur SMTP configuré, il est aussi journalisé dans <code>logs/mails.log</code> pour les besoins de développement.</p>
    </div>
  </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrf) ?>;
const form = document.getElementById('resetForm');
const errorBox = document.getElementById('formError');
const successBox = document.getElementById('formSuccess');
const submitBtn = document.getElementById('resetSubmit');

form.addEventListener('submit', async e => {
  e.preventDefault();
  errorBox.classList.remove('show');
  successBox.classList.remove('show');

  const email = document.getElementById('email').value.trim();
  if (!email || !email.includes('@')) {
    document.getElementById('formErrorMsg').textContent = 'Merci de renseigner un email valide.';
    errorBox.classList.add('show');
    return;
  }

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi en cours...';

  await fetch('api/auth/forgot-password.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, csrf_token: CSRF_TOKEN }),
  });

  successBox.classList.add('show');
  form.reset();
  submitBtn.disabled = false;
  submitBtn.innerHTML = 'Envoyer le lien';
});
</script>
</body>
</html>
