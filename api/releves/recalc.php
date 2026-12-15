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
$chk = $pdo->prepare('SELECT id_user FROM releve_compte_ocr WHERE id_relev = ?');
$chk->execute([$id]);
$releve = $chk->fetch();
if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$totals = recalculer_totaux_releve($pdo, $id);

json_response(array_merge(['ok' => true], $totals));
