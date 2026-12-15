<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$admin = api_require_login();
if ($admin['role_nom'] !== 'Administrateur') json_response(['ok' => false], 403);

$b = read_json_body();
api_verify_csrf($b);
$id = (int)($b['id'] ?? 0);
if (!$id) json_response(['ok' => false], 400);
if ($id === (int)$admin['id_user']) {
    json_response(['ok' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT email FROM user WHERE id_user = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) json_response(['ok' => false, 'message' => 'Utilisateur introuvable.'], 404);

$del = $pdo->prepare('DELETE FROM user WHERE id_user = ?');
$del->execute([$id]);

log_action((int)$admin['id_user'], 'DELETE', "Suppression de l'utilisateur #$id ({$u['email']})");
json_response(['ok' => true]);
