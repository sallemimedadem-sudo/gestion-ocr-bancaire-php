<?php
require_once __DIR__ . '/config/config.php';

if ($u = current_user()) {
    redirect(dashboard_url_for($u));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — GestionOCR</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/entree.css">
</head>
<body>

<div class="access-shell">
  <a href="accueil.php" class="brand" style="margin-bottom:34px;">
    <span class="brand-mark"><i class="fa-solid fa-landmark"></i></span>
    Gestion<b style="color:var(--blue);">OCR</b>
  </a>

  <div class="access-header">
    <h1>Choisissez votre espace de connexion</h1>
    <p>Sélectionnez le type de compte pour accéder au formulaire de connexion adapté.</p>
  </div>

  <div class="access-cards">
    <a href="login-admin.php" class="access-card" style="text-decoration:none;color:inherit;">
      <div class="access-icon">👨‍💼</div>
      <h2>Espace Administrateur</h2>
      <p>Connexion réservée aux administrateurs.</p>
      <span class="btn btn-primary btn-block">Se connecter</span>
    </a>
    <a href="login-user.php" class="access-card" style="text-decoration:none;color:inherit;">
      <div class="access-icon">👤</div>
      <h2>Espace Utilisateur</h2>
      <p>Connexion réservée aux utilisateurs.</p>
      <span class="btn btn-primary btn-block">Se connecter</span>
    </a>
  </div>

  <p class="login-footer-link" style="margin-top:36px;"><a href="accueil.php"><i class="fa-solid fa-arrow-left"></i> Retour à l'accueil</a></p>
  <p class="login-footer-link" style="margin-top:8px;">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
</div>

</body>
</html>
