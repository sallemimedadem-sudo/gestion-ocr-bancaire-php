<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
$id = (int)($_GET['id'] ?? 0);
if (!$id) json_response(['ok' => false, 'message' => 'Identifiant manquant.'], 400);

// Jointure sur user pour associer le nom/prénom de l'utilisateur propriétaire au relevé
// (§6/§7 cahier des charges), affiché sur le relevé et repris dans les exports.
$stmt = db()->prepare(
    'SELECT r.*, u.nom AS user_nom, u.prenom AS user_prenom
     FROM releve_compte_ocr r JOIN user u ON u.id_user = r.id_user
     WHERE r.id_relev = ?'
);
$stmt->execute([$id]);
$releve = $stmt->fetch();

if (!$releve) json_response(['ok' => false, 'message' => 'Relevé introuvable.'], 404);
// Un utilisateur ne peut voir que ses propres relevés ; un administrateur voit tout.
if ($releve['id_user'] != $user['id_user'] && $user['role_nom'] !== 'Administrateur') {
    json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
}

$mvt = db()->prepare('SELECT * FROM mouvement_releve_ocr WHERE id_relev = ? ORDER BY numero_ligne ASC');
$mvt->execute([$id]);

json_response(['ok' => true, 'releve' => $releve, 'mouvements' => $mvt->fetchAll()]);
