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
$chk = $pdo->prepare('SELECT id_user, statut FROM releve_compte_ocr WHERE id_relev = ?');
$chk->execute([$id]);
$releve = $chk->fetch();
if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$stmt = $pdo->prepare(
    'UPDATE releve_compte_ocr SET numero_releve=?, banque=?, agence=?, titulaire_compte=?, numero_compte=?,
     rib_iban=?, devise=?, date_edition=?, date_debut=?, date_fin=?, solde_initial=?, solde_final=? WHERE id_relev=?'
);
$stmt->execute([
    nullify(trim($b['numero_releve'] ?? '')),
    nullify(trim($b['banque'] ?? '')),
    nullify(trim($b['agence'] ?? '')),
    nullify(trim($b['titulaire_compte'] ?? '')),
    nullify(trim($b['numero_compte'] ?? '')),
    nullify(trim($b['rib_iban'] ?? '')),
    trim($b['devise'] ?? '') ?: 'TND',
    nullify($b['date_edition'] ?? null),
    nullify($b['date_debut'] ?? null),
    nullify($b['date_fin'] ?? null),
    (float)($b['solde_initial'] ?? 0),
    (float)($b['solde_final'] ?? 0),
    $id,
]);

log_action((int)$user['id_user'], 'UPDATE', "Modification de l'en-tête du relevé #$id");
json_response(['ok' => true]);
