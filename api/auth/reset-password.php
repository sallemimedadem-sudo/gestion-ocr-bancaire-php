<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$b = read_json_body();
api_verify_csrf($b);

$token = trim((string)($b['token'] ?? ''));
$password = (string)($b['password'] ?? '');
$confirm = (string)($b['confirm'] ?? '');

if (!$token) {
    json_response(['ok' => false, 'message' => 'Jeton manquant.'], 422);
}
$user = verify_password_reset_token($token);
if (!$user) {
    json_response(['ok' => false, 'message' => 'Ce lien est invalide ou a expiré. Merci de refaire une demande.'], 410);
}
if (strlen($password) < 6) {
    json_response(['ok' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères.'], 422);
}
if ($password !== $confirm) {
    json_response(['ok' => false, 'message' => 'La confirmation ne correspond pas.'], 422);
}

reset_password_with_token($token, $password);
json_response(['ok' => true]);
