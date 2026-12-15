<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$admin = api_require_login();
if ($admin['role_nom'] !== 'Administrateur') json_response(['ok' => false], 403);

$b = read_json_body();
api_verify_csrf($b);

$nom = trim($b['nom'] ?? '');
$prenom = trim($b['prenom'] ?? '');
$email = trim($b['email'] ?? '');
if (!$nom || !$prenom || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'Merci de renseigner un nom, un prénom et un email valide.'], 422);
}

$pdo = db();
$id = isset($b['id']) && $b['id'] !== '' ? (int)$b['id'] : null;

$chkEmail = $pdo->prepare('SELECT id_user FROM user WHERE email = ?');
$chkEmail->execute([$email]);
$existing = $chkEmail->fetch();
if ($existing && (!$id || (int)$existing['id_user'] !== $id)) {
    json_response(['ok' => false, 'message' => 'Cet email est déjà utilisé par un autre compte.'], 409);
}

$telephone = nullify(trim($b['telephone'] ?? ''));
$adresse = nullify(trim($b['adresse'] ?? ''));
$idRole = (int)($b['id_role'] ?? 2);
$statut = in_array($b['statut'] ?? '', ['actif', 'inactif'], true) ? $b['statut'] : 'actif';

if ($id) {
    $stmt = $pdo->prepare(
        'UPDATE user SET nom=?, prenom=?, email=?, telephone=?, adresse=?, id_role=?, statut=? WHERE id_user = ?'
    );
    $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $idRole, $statut, $id]);
    log_action((int)$admin['id_user'], 'UPDATE', "Modification de l'utilisateur #$id");
    json_response(['ok' => true, 'id' => $id]);
} else {
    // Génère toujours un mot de passe temporaire sécurisé côté serveur (l'admin
    // ne choisit plus le mot de passe : il est communiqué au client par email,
    // et un changement est exigé à la première connexion).
    $motDePasseTemp = generate_secure_password(12);
    $hash = password_hash($motDePasseTemp, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO user (nom, prenom, email, mot_de_passe, doit_changer_mdp, telephone, adresse, statut, id_role, date_inscription)
         VALUES (?,?,?,?,1,?,?,?,?,NOW())'
    );
    $stmt->execute([$nom, $prenom, $email, $hash, $telephone, $adresse, $statut, $idRole]);
    $newId = (int)$pdo->lastInsertId();

    $loginUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://')
        . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME'], 3) . '/login.php';
    $body = "<p>Bonjour {$prenom},</p>"
        . "<p>Votre compte " . APP_NAME . " a été créé.</p>"
        . "<p><b>Email :</b> {$email}<br><b>Mot de passe temporaire :</b> {$motDePasseTemp}</p>"
        . "<p>Merci de vous connecter sur <a href=\"{$loginUrl}\">{$loginUrl}</a> puis de choisir un nouveau mot de passe : "
        . "cela vous sera demandé automatiquement à la première connexion.</p>";
    $mailSent = send_mail_safe($email, 'Votre compte ' . APP_NAME . ' a été créé', $body);

    log_action((int)$admin['id_user'], 'CREATE', "Création de l'utilisateur #$newId ($email)");
    notify($newId, 'Bienvenue', 'Votre compte a été créé. Un mot de passe temporaire vous a été envoyé par email.', 'system');

    json_response([
        'ok' => true,
        'id' => $newId,
        'mail_sent' => $mailSent,
        // Uniquement pour faciliter les démonstrations/tests locaux sans SMTP :
        // en production, ne JAMAIS renvoyer le mot de passe dans la réponse API.
        'temp_password_dev_only' => $mailSent ? null : $motDePasseTemp,
    ]);
}
