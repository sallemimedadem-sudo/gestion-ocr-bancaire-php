<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$photo = (string)($b['photo_profil'] ?? '');
if (!$photo || strpos($photo, 'data:image/') !== 0) {
    json_response(['ok' => false, 'message' => 'Image invalide.'], 422);
}
// Limite de taille raisonnable côté serveur (~2.7 Mo encodés en base64 pour 2 Mo réels).
if (strlen($photo) > 2_800_000) {
    json_response(['ok' => false, 'message' => 'Image trop lourde (2 Mo max).'], 422);
}

$stmt = db()->prepare('UPDATE user SET photo_profil = ? WHERE id_user = ?');
$stmt->execute([$photo, $user['id_user']]);

log_action((int)$user['id_user'], 'UPDATE', 'Changement de photo de profil');
json_response(['ok' => true]);
