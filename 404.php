<?php
require_once __DIR__ . '/config/config.php';
$u = current_user();
$loginHref = 'login.php';
$loginLabel = '<i class="fa-solid fa-right-to-bracket"></i> Se connecter';
if ($u) {
    $loginHref = dashboard_url_for($u);
    $loginLabel = '<i class="fa-solid fa-gauge"></i> Mon tableau de bord';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Page introuvable (404) — GestionOCR</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/entree.css">
<style>
  .nf-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 24px;text-align:center;background:radial-gradient(circle at 50% 0%, rgba(43,92,138,0.08), transparent 60%);}
  .nf-code{font-family:var(--font-head);font-size:120px;font-weight:800;line-height:1;background:linear-gradient(135deg,var(--blue),var(--blue-dark));-webkit-background-clip:text;background-clip:text;color:transparent;letter-spacing:-2px;}
  .nf-icon{width:64px;height:64px;border-radius:16px;background:var(--blue-light);color:var(--blue);display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 20px;}
  .nf-title{font-size:24px;font-weight:700;margin:10px 0 8px;}
  .nf-text{color:var(--text-muted);font-size:15px;max-width:440px;margin:0 auto 30px;}
  .nf-actions{display:flex;gap:14px;justify-content:center;flex-wrap:wrap;}
</style>
</head>
<body>

<div class="nf-wrap">
  <div>
    <div class="nf-icon"><i class="fa-solid fa-file-circle-question"></i></div>
    <div class="nf-code">404</div>
    <h1 class="nf-title">Cette page n'existe pas</h1>
    <p class="nf-text">Le lien que vous avez suivi est peut-être incorrect, ou la page a été déplacée ou supprimée.</p>
    <div class="nf-actions">
      <a href="accueil.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-house"></i> Retour à l'accueil</a>
      <a href="<?= e($loginHref) ?>" class="btn btn-ghost btn-lg"><?= $loginLabel ?></a>
    </div>
  </div>
</div>

</body>
</html>
