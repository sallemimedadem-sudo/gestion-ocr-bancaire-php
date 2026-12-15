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
<title>Connexion Administrateur — GestionOCR</title>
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
      <h2>👨‍💼 Espace Administrateur</h2>
      <p>Gérez les utilisateurs, supervisez les relevés importés et pilotez la plateforme en toute sécurité.</p>
    </div>

    <div class="login-mini-scan">
      <div class="doc-head"><span>Journal d'audit</span><span>Sécurisé</span></div>
      <div class="row"><span>Connexions</span><span>Journalisées</span></div>
      <div class="row"><span>Accès</span><span>Basé sur le rôle</span></div>
      <div class="row"><span>Sessions</span><span>Chiffrées</span></div>
    </div>
  </div>

  <div class="login-form-side">
    <div class="login-card">
      <a href="login.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Choisir un autre espace</a>

      <h1>Espace Administrateur</h1>
      <p class="sub">Connexion réservée aux administrateurs.</p>

      <div class="form-error" id="formError">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span id="formErrorMsg">Email ou mot de passe incorrect.</span>
      </div>

      <form id="loginForm" novalidate>
        <div class="field">
          <label for="email">Nom d'utilisateur (email)</label>
          <div class="input-wrap">
            <i class="fa-solid fa-user-shield field-icon"></i>
            <input type="text" id="email" name="email" placeholder="admin@ocr.com" autocomplete="username" required>
          </div>
        </div>

        <div class="field">
          <label for="password">Mot de passe</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock field-icon"></i>
            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="toggle-pwd" id="togglePwd" aria-label="Afficher/masquer le mot de passe">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
        </div>

        <div class="field-row">
          <label class="remember">
            <input type="checkbox" id="remember" name="remember"> Se souvenir de moi
          </label>
          <a href="mot-de-passe-oublie.php" class="forgot-link">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginSubmit">Connexion</button>
      </form>

      <p style="text-align:center;color:#8b95a5;font-size:12px;margin-top:14px;">Démo : admin@ocr.com — mot de passe : password</p>
    </div>
  </div>
</div>

<script>const CSRF_TOKEN = <?= json_encode($csrf) ?>; const LOGIN_MODE = 'admin';</script>
<script src="assets/js/integration.js"></script>
<script src="assets/js/login.js"></script>
</body>
</html>
