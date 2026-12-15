<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$nomFichier = trim($b['nom_fichier'] ?? '');
if (!$nomFichier) {
    json_response(['ok' => false, 'message' => 'Le nom du fichier est obligatoire.'], 422);
}

$pdo = db();
$id = isset($b['id']) && $b['id'] !== '' ? (int)$b['id'] : null;

$fields = [
    'nom_fichier'      => $nomFichier,
    'type_fichier'     => in_array($b['type_fichier'] ?? '', ['PDF', 'JPG', 'PNG'], true) ? $b['type_fichier'] : 'PDF',
    'banque'           => nullify(trim($b['banque'] ?? '')),
    'numero_releve'    => nullify(trim($b['numero_releve'] ?? '')),
    'titulaire_compte' => nullify(trim($b['titulaire_compte'] ?? '')),
    'numero_compte'    => nullify(trim($b['numero_compte'] ?? '')),
    'rib_iban'         => nullify(trim($b['rib_iban'] ?? '')),
    'date_edition'     => nullify($b['date_edition'] ?? null),
    'date_debut'       => nullify($b['date_debut'] ?? null),
    'date_fin'         => nullify($b['date_fin'] ?? null),
    'solde_initial'    => (float)($b['solde_initial'] ?? 0),
    'solde_final'      => (float)($b['solde_final'] ?? 0),
    'total_debit'      => (float)($b['total_debit'] ?? 0),
    'total_credit'     => (float)($b['total_credit'] ?? 0),
    'statut'           => in_array($b['statut'] ?? '', ['importe', 'traite', 'valide', 'rejete'], true) ? $b['statut'] : 'importe',
];

if ($id) {
    // Vérifie que le relevé appartient bien à l'utilisateur (ou admin).
    $chk = $pdo->prepare('SELECT id_user FROM releve_compte_ocr WHERE id_relev = ?');
    $chk->execute([$id]);
    $owner = $chk->fetch();
    if (!$owner) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
    if ($owner['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
        json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
    }
    $stmt = $pdo->prepare(
        'UPDATE releve_compte_ocr SET nom_fichier=?, type_fichier=?, banque=?, numero_releve=?, titulaire_compte=?,
         numero_compte=?, rib_iban=?, date_edition=?, date_debut=?, date_fin=?, solde_initial=?, solde_final=?,
         total_debit=?, total_credit=?, statut=? WHERE id_relev=?'
    );
    $stmt->execute(array_merge(array_values($fields), [$id]));
    log_action((int)$user['id_user'], 'UPDATE', "Modification du relevé #$id");
    json_response(['ok' => true, 'id' => $id]);
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO releve_compte_ocr
         (nom_fichier, type_fichier, banque, numero_releve, titulaire_compte, numero_compte, rib_iban,
          date_edition, date_debut, date_fin, solde_initial, solde_final, total_debit, total_credit, statut, id_user, date_creation)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())'
    );
    $stmt->execute(array_merge(array_values($fields), [$user['id_user']]));
    $newId = (int)$pdo->lastInsertId();
    log_action((int)$user['id_user'], 'CREATE', "Ajout manuel du relevé #$newId");
    json_response(['ok' => true, 'id' => $newId]);
}
