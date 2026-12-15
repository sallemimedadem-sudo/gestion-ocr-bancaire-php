<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$id = (int)($b['id'] ?? 0);
if (!$id) json_response(['ok' => false], 400);

$pdo = db();
$chk = $pdo->prepare('SELECT id_user, nom_fichier FROM releve_compte_ocr WHERE id_relev = ?');
$chk->execute([$id]);
$releve = $chk->fetch();
if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$del = $pdo->prepare('DELETE FROM releve_compte_ocr WHERE id_relev = ?');
$del->execute([$id]);

log_action((int)$user['id_user'], 'DELETE', "Suppression du relevé #$id ({$releve['nom_fichier']})");
json_response(['ok' => true]);
