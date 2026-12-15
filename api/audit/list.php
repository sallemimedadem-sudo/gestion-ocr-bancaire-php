<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
if ($user['role_nom'] !== 'Administrateur') json_response(['ok' => false], 403);

$stmt = db()->query(
    "SELECT l.id_log, l.id_user, l.action, l.description, l.date_action, l.adresse_ip, l.type_utilisateur,
            COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Utilisateur supprimé') AS user_nom,
            COALESCE(u.email, '—') AS user_email
     FROM audit_log l
     LEFT JOIN user u ON u.id_user = l.id_user
     ORDER BY l.date_action DESC"
);
json_response(['ok' => true, 'logs' => $stmt->fetchAll()]);
