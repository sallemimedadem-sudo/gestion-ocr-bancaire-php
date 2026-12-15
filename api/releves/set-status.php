<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$id = (int)($b['id'] ?? 0);
$statut = $b['statut'] ?? '';
if (!$id || !in_array($statut, ['valide', 'traite'], true)) json_response(['ok' => false], 400);

$pdo = db();
$chk = $pdo->prepare('SELECT id_user, numero_releve, nom_fichier FROM releve_compte_ocr WHERE id_relev = ?');
$chk->execute([$id]);
$releve = $chk->fetch();
if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$upd = $pdo->prepare('UPDATE releve_compte_ocr SET statut = ? WHERE id_relev = ?');
$upd->execute([$statut, $id]);

if ($statut === 'valide') {
    log_action((int)$user['id_user'], 'VALIDATE', "Validation du relevé #$id");
    $label = $releve['numero_releve'] ?: $releve['nom_fichier'];
    notify((int)$user['id_user'], 'Relevé validé', "Le relevé $label a été validé avec succès.", 'ocr');
} else {
    log_action((int)$user['id_user'], 'UPDATE', "Réouverture du relevé #$id pour modification");
}

json_response(['ok' => true]);
