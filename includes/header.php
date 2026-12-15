<?php
/**
 * includes/header.php — Coquille d'application (sidebar / topbar).
 * À inclure après avoir défini $user (require_login/require_role) et
 * $activePage (clé du lien actif dans la sidebar). Remplace layout.js.
 */
if (!isset($user) || !isset($activePage)) {
    throw new RuntimeException('header.php requiert $user et $activePage.');
}
$isAdmin = $user['role_nom'] === 'Administrateur';
$dashboardHref = dashboard_url_for($user);
$unread = unread_notifications_count((int)$user['id_user']);
$unreadMessages = unread_messages_count((int)$user['id_user']);
$csrf = csrf_token();

$navLink = function (string $href, string $icon, string $label, string $key) use ($activePage) {
    $cls = $activePage === $key ? ' class="active"' : '';
    echo '<a href="' . e($href) . '"' . $cls . '><i class="fa-solid ' . e($icon) . '"></i> ' . e($label) . '</a>';
};
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'GestionOCR') ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/chatbot.css">
</head>
<body>
<script>
  const CSRF_TOKEN = <?= json_encode($csrf) ?>;
  const CURRENT_USER = <?= json_encode([
      'id_user' => (int)$user['id_user'],
      'nom' => $user['nom'],
      'prenom' => $user['prenom'],
      'email' => $user['email'],
      'role_nom' => $user['role_nom'],
  ], JSON_UNESCAPED_UNICODE) ?>;
  /** Petit assistant fetch() : ajoute le jeton CSRF et gère le JSON. */
  async function apiPost(url, data = {}) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...data, csrf_token: CSRF_TOKEN }),
    });
    let body;
    try { body = await res.json(); } catch (e) { body = { ok: false, message: 'Réponse invalide du serveur.' }; }
    return body;
  }
  async function apiGet(url) {
    const res = await fetch(url);
    return res.json();
  }
</script>
<!-- Chargés ICI (avant le contenu de la page) et non dans footer.php, car les
     scripts inline de chaque page (ex: gestion-utilisateurs.php) appellent
     buildExportMenu()/DataTools dès leur première ligne, sans attendre
     DOMContentLoaded. S'ils étaient chargés après le contenu (comme avant),
     ces fonctions seraient encore undefined et le script de la page
     planterait immédiatement (tableau vide, boutons inactifs). -->
<script src="js/app.js"></script>
<script src="js/data-tools.js"></script>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand"><i class="fa-solid fa-landmark"></i> <span>Gestion<b>OCR</b></span></div>
    <nav class="sidebar-nav">
      <?php $navLink($dashboardHref, 'fa-gauge', 'Dashboard', 'dashboard'); ?>
      <?php $navLink('importer.php', 'fa-file-import', 'Importer un relevé', 'importer'); ?>
      <?php $navLink('historique.php', 'fa-clock-rotate-left', 'Historique', 'historique'); ?>
      <?php if ($isAdmin): ?>
      <div class="sidebar-section">Administration</div>
      <?php $navLink('gestion-utilisateurs.php', 'fa-users', 'Utilisateurs', 'users'); ?>
      <?php $navLink('envoyer-notification.php', 'fa-paper-plane', 'Envoyer une notification', 'notif-send'); ?>
      <?php $navLink('notifications-historique.php', 'fa-clock-rotate-left', 'Historique notifications', 'notif-history'); ?>
      <?php $navLink('journal-audit.php', 'fa-list-check', "Journal d'audit", 'audit'); ?>
      <?php endif; ?>
      <?php $navLink('messagerie.php', 'fa-comments', 'Messagerie', 'messagerie'); ?>
      <?php $navLink('notifications.php', 'fa-bell', 'Notifications', 'notifications'); ?>
      <?php $navLink('profil.php', 'fa-user', 'Profil', 'profil'); ?>
      <?php $navLink('parametres.php', 'fa-gear', 'Paramètres', 'parametres'); ?>
      <a href="logout.php" id="logoutLink" class="text-danger" style="color:#B23A2E;"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
    </nav>
  </aside>
  <div class="main-col">
    <header class="topbar">
      <button class="btn-icon" id="sidebarToggle" style="display:none;"><i class="fa-solid fa-bars"></i></button>
      <div class="search-box"><i class="fa-solid fa-magnifying-glass"></i><input type="text" placeholder="Rechercher..."></div>
      <div class="topbar-actions">
        <button class="btn-icon" id="darkModeToggle" title="Mode sombre/clair"><i class="fa-solid fa-moon"></i></button>
        <a href="messagerie.php" class="btn-icon" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Messagerie">
          <i class="fa-solid fa-comments"></i>
          <span class="notif-badge <?= $unreadMessages > 0 ? '' : 'hidden' ?>" id="messagesBadge" style="<?= $unreadMessages > 0 ? '' : 'display:none;' ?>"><?= (int)$unreadMessages ?></span>
        </a>
        <a href="notifications.php" class="btn-icon" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Notifications">
          <i class="fa-solid fa-bell"></i>
          <span class="notif-badge <?= $unread > 0 ? '' : 'hidden' ?>" id="bellBadge" style="<?= $unread > 0 ? '' : 'display:none;' ?>"><?= (int)$unread ?></span>
        </a>
        <div class="user-chip">
          <div class="avatar"><?= $user['photo_profil'] ? '<img src="' . e($user['photo_profil']) . '" alt="">' : e(mb_strtoupper(mb_substr($user['prenom'], 0, 1))) ?></div>
          <div><div class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></div><div class="user-role"><?= e($user['role_nom']) ?></div></div>
        </div>
      </div>
    </header>
    <main class="content" id="pageContent">
