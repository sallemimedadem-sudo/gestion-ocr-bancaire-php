<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$admin = api_require_login();
if ($admin['role_nom'] !== 'Administrateur') json_response(['ok' => false], 403);

$b = read_json_body();
api_verify_csrf($b);
$rows = $b['rows'] ?? [];
if (!is_array($rows)) json_response(['ok' => false], 400);

$pdo = db();
$chkEmail = $pdo->prepare('SELECT id_user FROM user WHERE email = ?');
$ins = $pdo->prepare(
    'INSERT INTO user (nom, prenom, email, mot_de_passe, telephone, adresse, statut, id_role, date_inscription)
     VALUES (?,?,?,?,?,?,?,?,NOW())'
);

$count = 0;
foreach ($rows as $row) {
    $nom = trim($row['nom'] ?? '');
    $prenom = trim($row['prenom'] ?? '');
    $email = trim($row['email'] ?? '');
    if (!$nom || !$prenom || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;

    $chkEmail->execute([$email]);
    if ($chkEmail->fetch()) continue; // email déjà existant : ligne ignorée

    $hash = password_hash(trim($row['mot_de_passe'] ?? '') ?: 'password', PASSWORD_DEFAULT);
    $ins->execute([
        $nom, $prenom, $email, $hash,
        nullify(trim($row['telephone'] ?? '')),
        nullify(trim($row['adresse'] ?? '')),
        in_array($row['statut'] ?? '', ['actif', 'inactif'], true) ? $row['statut'] : 'actif',
        (int)($row['id_role'] ?? 2),
    ]);
    $count++;
}

log_action((int)$admin['id_user'], 'IMPORT', "Import de $count utilisateur(s) depuis un fichier");
json_response(['ok' => true, 'count' => $count]);
