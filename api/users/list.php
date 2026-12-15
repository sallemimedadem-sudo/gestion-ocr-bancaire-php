<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
if ($user['role_nom'] !== 'Administrateur') json_response(['ok' => false], 403);

$stmt = db()->query(
    'SELECT u.*, r.nom_role AS role_nom FROM user u JOIN role r ON r.id_role = u.id_role ORDER BY u.date_inscription DESC'
);
json_response(['ok' => true, 'users' => $stmt->fetchAll()]);
