<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$nom = trim($b['nom'] ?? '');
$prenom = trim($b['prenom'] ?? '');
$email = trim($b['email'] ?? '');
if (!$nom || !$prenom || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'Merci de renseigner un nom, un prénom et un email valide.'], 422);
}

$pdo = db();
$chk = $pdo->prepare('SELECT id_user FROM user WHERE email = ?');
$chk->execute([$email]);
$existing = $chk->fetch();
if ($existing && (int)$existing['id_user'] !== (int)$user['id_user']) {
    json_response(['ok' => false, 'message' => 'Cet email est déjà utilisé par un autre compte.'], 409);
}

$stmt = $pdo->prepare('UPDATE user SET nom=?, prenom=?, email=?, telephone=?, adresse=? WHERE id_user = ?');
$stmt->execute([
    $nom, $prenom, $email,
    nullify(trim($b['telephone'] ?? '')),
    nullify(trim($b['adresse'] ?? '')),
    $user['id_user'],
]);

log_action((int)$user['id_user'], 'UPDATE', 'Mise à jour du profil');
json_response(['ok' => true]);
