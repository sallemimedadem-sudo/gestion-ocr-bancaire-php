<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$current = (string)($b['current'] ?? '');
$new = (string)($b['new'] ?? '');
$confirm = (string)($b['confirm'] ?? '');

if (!password_verify($current, $user['mot_de_passe'])) {
    json_response(['ok' => false, 'message' => 'Mot de passe temporaire incorrect.'], 422);
}
if (strlen($new) < 6) {
    json_response(['ok' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 6 caractères.'], 422);
}
if ($new !== $confirm) {
    json_response(['ok' => false, 'message' => 'La confirmation ne correspond pas.'], 422);
}
if ($current === $new) {
    json_response(['ok' => false, 'message' => 'Le nouveau mot de passe doit être différent du mot de passe temporaire.'], 422);
}

$hash = password_hash($new, PASSWORD_DEFAULT);
$stmt = db()->prepare('UPDATE user SET mot_de_passe = ?, doit_changer_mdp = 0 WHERE id_user = ?');
$stmt->execute([$hash, $user['id_user']]);

$type = $user['role_nom'] === 'Administrateur' ? 'admin' : 'client';
log_action((int)$user['id_user'], 'UPDATE', 'Changement du mot de passe temporaire (première connexion)', $type);

json_response(['ok' => true, 'dashboard_url' => dashboard_url_for($user)]);
