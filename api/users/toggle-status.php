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

$pdo = db();
$stmt = $pdo->prepare('SELECT statut, email FROM user WHERE id_user = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) json_response(['ok' => false, 'message' => 'Utilisateur introuvable.'], 404);

$next = $u['statut'] === 'actif' ? 'inactif' : 'actif';
$upd = $pdo->prepare('UPDATE user SET statut = ? WHERE id_user = ?');
$upd->execute([$next, $id]);

log_action((int)$admin['id_user'], 'UPDATE', ($next === 'actif' ? 'Activation' : 'Désactivation') . " du compte #$id ({$u['email']})");
json_response(['ok' => true, 'statut' => $next]);
