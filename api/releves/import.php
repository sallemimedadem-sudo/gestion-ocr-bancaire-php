<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$h = $b['header'] ?? [];
$mouvements = $b['mouvements'] ?? [];
if (!is_array($h) || !is_array($mouvements)) json_response(['ok' => false], 400);

$nomFichier = trim($h['nom_fichier'] ?? '');
if (!$nomFichier) json_response(['ok' => false, 'message' => 'Fichier manquant.'], 422);
if (!trim($h['numero_releve'] ?? '')) json_response(['ok' => false, 'message' => 'Le numéro de relevé est obligatoire.'], 422);

$statutDemande = in_array($h['statut'] ?? '', ['importe', 'traite', 'valide', 'rejete'], true) ? $h['statut'] : 'importe';
$forcerDoublons = !empty($b['ignorer_doublons']);

$validation = validate_mouvements_batch($mouvements);
// La validation stricte (dates/montants/lignes vides/doublons) est appliquée uniquement
// lors de la validation définitive du relevé. Un enregistrement en brouillon ('traite')
// reste permissif pour ne pas bloquer une saisie en cours.
if ($statutDemande === 'valide') {
    if (!empty($validation['errors'])) {
        json_response([
            'ok' => false,
            'message' => 'Le relevé contient des erreurs à corriger avant validation.',
            'errors' => $validation['errors'],
        ], 422);
    }
    if (!empty($validation['duplicates']) && !$forcerDoublons) {
        json_response([
            'ok' => false,
            'code' => 'duplicates',
            'message' => 'Des lignes en double ont été détectées.',
            'duplicates' => $validation['duplicates'],
        ], 409);
    }
}
$mouvements = $validation['cleaned'];

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO releve_compte_ocr
         (nom_fichier, type_fichier, numero_releve, banque, agence, titulaire_compte, numero_compte, rib_iban, devise,
          date_debut, date_fin, date_edition, solde_initial, total_debit, total_credit, solde_final,
          texte_ocr, confiance_ocr, statut, taille_octets, contenu_fichier, id_user, date_creation)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
    );
    $stmt->execute([
        $nomFichier,
        in_array($h['type_fichier'] ?? '', ['PDF', 'JPG', 'PNG'], true) ? $h['type_fichier'] : 'PDF',
        nullify(trim($h['numero_releve'] ?? '')),
        nullify(trim($h['banque'] ?? '')),
        nullify(trim($h['agence'] ?? '')),
        nullify(trim($h['titulaire_compte'] ?? '')),
        nullify(trim($h['numero_compte'] ?? '')),
        nullify(trim($h['rib_iban'] ?? '')),
        trim($h['devise'] ?? '') ?: 'TND',
        nullify($h['date_debut'] ?? null),
        nullify($h['date_fin'] ?? null),
        nullify($h['date_edition'] ?? null),
        (float)($h['solde_initial'] ?? 0),
        (float)($h['total_debit'] ?? 0),
        (float)($h['total_credit'] ?? 0),
        (float)($h['solde_final'] ?? 0),
        (string)($h['texte_ocr'] ?? ''),
        (float)($h['confiance_ocr'] ?? 0),
        in_array($h['statut'] ?? '', ['importe', 'traite', 'valide', 'rejete'], true) ? $h['statut'] : 'importe',
        (int)($h['taille_octets'] ?? 0),
        $h['contenu_fichier'] ?? null,
        $user['id_user'],
    ]);
    $newId = (int)$pdo->lastInsertId();

    $mvtStmt = $pdo->prepare(
        'INSERT INTO mouvement_releve_ocr
         (id_relev, numero_ligne, date_operation, date_valeur, reference_operation, libelle_operation,
          mode_paiement, montant_debit, montant_credit, solde_apres_operation, categorie_comptable, observation)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    foreach ($mouvements as $i => $m) {
        $mvtStmt->execute([
            $newId,
            $i + 1,
            nullify($m['date_operation'] ?? null),
            nullify($m['date_valeur'] ?? ($m['date_operation'] ?? null)),
            nullify(trim($m['reference_operation'] ?? '')),
            nullify(trim($m['libelle_operation'] ?? '')),
            nullify(trim($m['mode_paiement'] ?? '')),
            $m['montant_debit'] !== '' && $m['montant_debit'] !== null ? (float)$m['montant_debit'] : null,
            $m['montant_credit'] !== '' && $m['montant_credit'] !== null ? (float)$m['montant_credit'] : null,
            $m['solde_apres_operation'] !== '' && $m['solde_apres_operation'] !== null ? (float)$m['solde_apres_operation'] : null,
            trim($m['categorie_comptable'] ?? '') ?: 'Divers',
            nullify(trim($m['observation'] ?? '')),
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Erreur lors de l\'enregistrement du relevé.'], 500);
}

// Les totaux saisis/détectés par l'OCR dans l'en-tête peuvent différer de la somme réelle des
// mouvements enregistrés (ligne rejetée par la validation, erreur de lecture OCR, etc.). On
// privilégie toujours les valeurs recalculées à partir des mouvements effectivement persistés,
// pour que total_debit/total_credit/solde_final restent cohérents avec les opérations réellement
// enregistrées en base (même logique que la référence Spring Boot : recalculerTotauxDepuisMouvements).
recalculer_totaux_releve($pdo, $newId);

$nbMvt = count($mouvements);
log_action((int)$user['id_user'], 'IMPORT', "Import OCR du relevé \"$nomFichier\" ($nbMvt mouvement(s))");
notify((int)$user['id_user'], 'Import terminé', "Votre relevé $nomFichier a été importé et analysé par OCR.", 'import');
if (($h['statut'] ?? '') === 'valide') {
    $numRel = trim($h['numero_releve'] ?? '');
    notify((int)$user['id_user'], 'Relevé validé', "Le relevé $numRel a été validé avec succès.", 'ocr');
}

json_response(['ok' => true, 'id' => $newId]);
