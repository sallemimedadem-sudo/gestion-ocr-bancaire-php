<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();

// Jointure sur user pour associer le nom/prénom de l'utilisateur au relevé (§6 cahier des
// charges). Alias user_nom/user_prenom pour éviter toute ambiguïté avec d'autres champs du relevé.
$stmt = db()->prepare(
    'SELECT r.*, u.nom AS user_nom, u.prenom AS user_prenom,
            (SELECT COUNT(*) FROM mouvement_releve_ocr m WHERE m.id_relev = r.id_relev) AS nb_mouvements
     FROM releve_compte_ocr r JOIN user u ON u.id_user = r.id_user
     WHERE r.id_user = ? ORDER BY r.date_creation DESC'
);
$stmt->execute([$user['id_user']]);
json_response(['ok' => true, 'releves' => $stmt->fetchAll()]);
