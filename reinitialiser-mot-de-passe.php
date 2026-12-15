<?php
require_once __DIR__ . '/config/config.php';

if ($u = current_user()) {
    redirect(dashboard_url_for($u));
}

$token = trim((string)($_GET['token'] ?? ''));
$valid = $token !== '' && verify_password_reset_token($token) !== null;
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réinitialiser le mot de passe — GestionOCR</title>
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
      <h2>Choisissez un nouveau mot de passe.</h2>
      <p>Ce lien est à usage unique et expire automatiquement après 30 minutes.</p>
    </div>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <a href="login.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Retour à la connexion</a>

      <?php if (!$valid): ?>
        <h1>Lien invalide</h1>
        <p class="sub">Ce lien de réinitialisation est invalide ou a expiré.</p>
        <a href="mot-de-passe-oublie.php" class="btn btn-primary btn-block btn-lg">Faire une nouvelle demande</a>
      <?php else: ?>
        <h1>Nouveau mot de passe</h1>
        <p class="sub">Choisissez un mot de passe d'au moins 6 caractères.</p>

        <div class="form-error" id="formError">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span id="formErrorMsg"></span>
        </div>
        <div class="form-success" id="formSuccess">
          <i class="fa-solid fa-circle-check"></i>
          <span>Mot de passe mis à jour. Vous pouvez maintenant vous connecter.</span>
        </div>

        <form id="resetForm" novalidate>
          <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <div class="input-wrap">
              <i class="fa-solid fa-lock field-icon"></i>
              <input type="password" id="password" minlength="6" autocomplete="new-password" required>
            </div>
          </div>
          <div class="field">
            <label for="confirm">Confirmer le mot de passe</label>
            <div class="input-wrap">
              <i class="fa-solid fa-lock field-icon"></i>
              <input type="password" id="confirm" minlength="6" autocomplete="new-password" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg" id="submitBtn">Réinitialiser le mot de passe</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($valid): ?>
<script>
const CSRF_TOKEN = <?= json_encode($csrf) ?>;
const TOKEN = <?= json_encode($token) ?>;
const form = document.getElementById('resetForm');
const errorBox = document.getElementById('formError');
const errorMsg = document.getElementById('formErrorMsg');
const successBox = document.getElementById('formSuccess');
const submitBtn = document.getElementById('submitBtn');

form.addEventListener('submit', async e => {
  e.preventDefault();
  errorBox.classList.remove('show');
  successBox.classList.remove('show');

  const password = document.getElementById('password').value;
  const confirm = document.getElementById('confirm').value;
  if (password.length < 6) {
    errorMsg.textContent = 'Le mot de passe doit contenir au moins 6 caractères.';
    errorBox.classList.add('show');
    return;
  }
  if (password !== confirm) {
    errorMsg.textContent = 'La confirmation ne correspond pas.';
    errorBox.classList.add('show');
    return;
  }

  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';

  try {
    const res = await fetch('api/auth/reset-password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: TOKEN, password, confirm, csrf_token: CSRF_TOKEN }),
    });
    const data = await res.json();
    if (data.ok) {
      successBox.classList.add('show');
      form.style.display = 'none';
      setTimeout(() => { window.location.href = 'login.php'; }, 1800);
    } else {
      errorMsg.textContent = data.message || 'Une erreur est survenue.';
      errorBox.classList.add('show');
      submitBtn.disabled = false;
      submitBtn.innerHTML = 'Réinitialiser le mot de passe';
    }
  } catch (err) {
    errorMsg.textContent = 'Impossible de contacter le serveur.';
    errorBox.classList.add('show');
    submitBtn.disabled = false;
    submitBtn.innerHTML = 'Réinitialiser le mot de passe';
  }
});
</script>
<?php endif; ?>
</body>
</html>
