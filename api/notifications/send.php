<?php
/**
 * api/notifications/send.php — Envoi d'une notification par un Administrateur
 * à un utilisateur. Réservé au rôle Administrateur.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$admin = api_require_login();
if ($admin['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Réservé aux administrateurs.'], 403);
}

$b = read_json_body();
api_verify_csrf($b);

$receiverId = (int)($b['receiver_id'] ?? 0);
$objet = trim((string)($b['objet'] ?? ''));
$message = trim((string)($b['message'] ?? ''));
$priorite = ($b['priorite'] ?? 'normale') === 'importante' ? 'importante' : 'normale';

if ($receiverId <= 0 || $objet === '' || $message === '') {
    json_response(['ok' => false, 'message' => 'Merci de choisir un destinataire et de renseigner un objet et un message.'], 422);
}
if (mb_strlen($objet) > 150) {
    json_response(['ok' => false, 'message' => "L'objet est limité à 150 caractères."], 422);
}
if (mb_strlen($message) > 500) {
    json_response(['ok' => false, 'message' => 'Le message est limité à 500 caractères.'], 422);
}

$pdo = db();
$chk = $pdo->prepare("SELECT id_user, nom, prenom, email, statut FROM user WHERE id_user = ?");
$chk->execute([$receiverId]);
$receiver = $chk->fetch();
if (!$receiver) {
    json_response(['ok' => false, 'message' => 'Destinataire introuvable.'], 404);
}

$newId = notify($receiverId, $objet, $message, 'admin', (int)$admin['id_user'], $priorite);

log_action(
    (int)$admin['id_user'],
    'NOTIFICATION_SEND',
    "Envoi d'une notification à {$receiver['prenom']} {$receiver['nom']} ({$receiver['email']}) — Objet : {$objet}",
    'admin'
);

json_response(['ok' => true, 'id' => $newId]);
