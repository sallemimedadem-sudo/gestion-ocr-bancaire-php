<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$id = (int)($b['id'] ?? 0);
$idRelev = (int)($b['id_relev'] ?? 0);
if (!$id || !$idRelev) json_response(['ok' => false], 400);

$pdo = db();
$chk = $pdo->prepare(
    'SELECT r.id_user, r.statut FROM mouvement_releve_ocr m
     JOIN releve_compte_ocr r ON r.id_relev = m.id_relev
     WHERE m.id_mouvement = ? AND m.id_relev = ?'
);
$chk->execute([$id, $idRelev]);
$row = $chk->fetch();
if (!$row) json_response(['ok' => false, 'message' => 'Ligne introuvable.'], 404);
if ($row['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}
if ($row['statut'] === 'valide') {
    json_response(['ok' => false, 'message' => 'Relevé validé : réouvrez-le pour modifier ses mouvements.'], 409);
}

$del = $pdo->prepare('DELETE FROM mouvement_releve_ocr WHERE id_mouvement = ?');
$del->execute([$id]);

log_action((int)$user['id_user'], 'DELETE', "Suppression d'une ligne de mouvement du relevé #$idRelev");
// Une suppression de ligne doit elle aussi re-synchroniser immédiatement les totaux du relevé.
$totals = recalculer_totaux_releve($pdo, $idRelev);
json_response(array_merge(['ok' => true], $totals));
