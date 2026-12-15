<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$rows = $b['rows'] ?? [];
if (!is_array($rows)) json_response(['ok' => false], 400);

$pdo = db();

$relStmt = $pdo->prepare(
    'INSERT INTO releve_compte_ocr
     (nom_fichier, type_fichier, numero_releve, banque, agence, titulaire_compte, numero_compte, rib_iban, devise,
      date_debut, date_fin, date_edition, solde_initial, total_debit, total_credit, solde_final,
      texte_ocr, confiance_ocr, statut, taille_octets, contenu_fichier, id_user, date_creation)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
);
$mvtStmt = $pdo->prepare(
    'INSERT INTO mouvement_releve_ocr
     (id_relev, numero_ligne, date_operation, date_valeur, reference_operation, libelle_operation,
      mode_paiement, montant_debit, montant_credit, solde_apres_operation, categorie_comptable, observation)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
);

$count = 0;
$totalMouvements = 0;

$pdo->beginTransaction();
try {
    foreach ($rows as $i => $row) {
        if (!is_array($row)) continue;
        // Chaque ligne reçue depuis le client a la forme { header, mouvements } (voir
        // historique.php / OcrEngine.parseExcelReleves côté JS) : un même fichier Excel/CSV/JSON
        // peut contenir PLUSIEURS relevés, chacun avec STRICTEMENT ses propres mouvements.
        $h = $row['header'] ?? null;
        $mouvementsBruts = $row['mouvements'] ?? [];
        if (!is_array($h) || !is_array($mouvementsBruts)) continue;

        $nomFichier = trim($h['nom_fichier'] ?? '');
        if (!$nomFichier) continue; // ligne vide/inexploitable : ignorée silencieusement

        $validation = validate_mouvements_batch($mouvementsBruts);
        $mouvements = $validation['cleaned'];

        $relStmt->execute([
            $nomFichier,
            in_array($h['type_fichier'] ?? '', ['PDF', 'JPG', 'PNG', 'XLSX'], true) ? $h['type_fichier'] : 'PDF',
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

        // Chaque mouvement est explicitement rattaché à CE relevé ($newId) : les mouvements d'un
        // import groupé ne peuvent donc jamais se retrouver associés à un autre relevé du même
        // fichier (voir §5/§7 du cahier des charges).
        $numeroLigne = 0;
        foreach ($mouvements as $m) {
            $numeroLigne++;
            $mvtStmt->execute([
                $newId,
                $numeroLigne,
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

        // Totaux toujours recalculés depuis les mouvements réellement enregistrés (jamais les
        // valeurs brutes du fichier importé), même logique que import.php / la référence Spring Boot.
        recalculer_totaux_releve($pdo, $newId);

        $count++;
        $totalMouvements += $numeroLigne;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Erreur lors de l\'import groupé.'], 500);
}

log_action((int)$user['id_user'], 'IMPORT', "Import groupé de $count relevé(s) ($totalMouvements mouvement(s) au total)");
json_response(['ok' => true, 'count' => $count, 'total_mouvements' => $totalMouvements]);
