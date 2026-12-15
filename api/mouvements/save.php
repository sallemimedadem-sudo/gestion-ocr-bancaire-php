<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$idRelev = (int)($b['id_relev'] ?? 0);
if (!$idRelev) json_response(['ok' => false], 400);

$pdo = db();
$chk = $pdo->prepare('SELECT id_user, statut FROM releve_compte_ocr WHERE id_relev = ?');
$chk->execute([$idRelev]);
$releve = $chk->fetch();
if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}
if ($releve['statut'] === 'valide') {
    json_response(['ok' => false, 'message' => 'Relevé validé : réouvrez-le pour modifier ses mouvements.'], 409);
}

$id = isset($b['id']) && $b['id'] !== '' ? (int)$b['id'] : null;

// Valide cette ligne isolément avec les mêmes règles que l'import par lot
// (date obligatoire et valide, montants numériques et positifs, au moins
// un montant renseigné).
$check = validate_mouvements_batch([$b]);
if (!empty($check['errors'])) {
    json_response([
        'ok' => false,
        'message' => $check['errors'][0]['message'],
        'errors' => $check['errors'],
    ], 422);
}
$row = $check['cleaned'][0] ?? null;
if (!$row) {
    json_response(['ok' => false, 'message' => 'La ligne est vide.'], 422);
}

// Avertit (sans bloquer) si une autre ligne du même relevé est identique
// (même date + libellé + débit + crédit).
$dupStmt = $pdo->prepare(
    'SELECT id_mouvement FROM mouvement_releve_ocr
     WHERE id_relev = ? AND date_operation <=> ? AND libelle_operation <=> ?
       AND montant_debit <=> ? AND montant_credit <=> ? AND id_mouvement != ?'
);
$dupStmt->execute([
    $idRelev,
    nullify((string)($row['date_operation'] ?? '')),
    nullify(trim((string)($row['libelle_operation'] ?? ''))),
    $row['montant_debit'],
    $row['montant_credit'],
    $id ?? 0,
]);
$doublonDetecte = (bool)$dupStmt->fetchColumn();

$data = [
    nullify($row['date_operation'] ?? null),
    nullify($row['date_valeur'] ?? ($row['date_operation'] ?? null)),
    nullify(trim($row['reference_operation'] ?? '')),
    nullify(trim($row['libelle_operation'] ?? '')),
    nullify(trim($row['mode_paiement'] ?? '')),
    $row['montant_debit'],
    $row['montant_credit'],
    $row['solde_apres_operation'],
    trim($row['categorie_comptable'] ?? '') ?: 'Divers',
    nullify(trim($row['observation'] ?? '')),
];
if ($id) {
    $own = $pdo->prepare('SELECT id_relev FROM mouvement_releve_ocr WHERE id_mouvement = ?');
    $own->execute([$id]);
    $m = $own->fetch();
    if (!$m || (int)$m['id_relev'] !== $idRelev) json_response(['ok' => false, 'message' => 'Ligne introuvable.'], 404);

    $stmt = $pdo->prepare(
        'UPDATE mouvement_releve_ocr SET date_operation=?, date_valeur=?, reference_operation=?, libelle_operation=?,
         mode_paiement=?, montant_debit=?, montant_credit=?, solde_apres_operation=?, categorie_comptable=?, observation=?
         WHERE id_mouvement=?'
    );
    $stmt->execute(array_merge($data, [$id]));
    log_action((int)$user['id_user'], 'UPDATE', "Modification d'une ligne de mouvement du relevé #$idRelev");
    // Chaque ajout/modification de ligne doit immédiatement re-synchroniser les totaux du relevé
    // (total_debit, total_credit, solde_final) : sans cela, le détail du relevé et l'historique
    // restent bloqués sur les anciennes valeurs jusqu'à un recalcul manuel.
    $totals = recalculer_totaux_releve($pdo, $idRelev);
    json_response(array_merge(['ok' => true, 'id' => $id, 'doublon' => $doublonDetecte], $totals));
} else {
    $numLigne = $pdo->prepare('SELECT COALESCE(MAX(numero_ligne),0)+1 FROM mouvement_releve_ocr WHERE id_relev = ?');
    $numLigne->execute([$idRelev]);
    $next = (int)$numLigne->fetchColumn();

    $stmt = $pdo->prepare(
        'INSERT INTO mouvement_releve_ocr
         (id_relev, numero_ligne, date_operation, date_valeur, reference_operation, libelle_operation,
          mode_paiement, montant_debit, montant_credit, solde_apres_operation, categorie_comptable, observation)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute(array_merge([$idRelev, $next], $data));
    $newMvtId = (int)$pdo->lastInsertId();
    log_action((int)$user['id_user'], 'CREATE', "Ajout d'une ligne de mouvement au relevé #$idRelev");
    $totals = recalculer_totaux_releve($pdo, $idRelev);
    json_response(array_merge(['ok' => true, 'id' => $newMvtId, 'doublon' => $doublonDetecte], $totals));
}
