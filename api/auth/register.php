<?php
/**
 * api/auth/register.php — Création de compte publique, avec deux modes
 * (voir register.php) :
 *   - mode 'user'  : compte Utilisateur (id_role = 2), photo de profil optionnelle.
 *   - mode 'admin' : compte Administrateur (id_role = 1), protégé par un
 *                    code secret (ADMIN_SIGNUP_CODE, config/config.php).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$b = read_json_body();
api_verify_csrf($b);

$mode = (string)($b['mode'] ?? '');
if (!in_array($mode, ['user', 'admin'], true)) {
    json_response(['ok' => false, 'message' => 'Merci de choisir un type de compte.'], 422);
}

$nom = trim((string)($b['nom'] ?? ''));
$prenom = trim((string)($b['prenom'] ?? ''));
$email = trim((string)($b['email'] ?? ''));
$password = (string)($b['password'] ?? '');
$passwordConfirm = (string)($b['password_confirm'] ?? '');
$telephone = trim((string)($b['telephone'] ?? ''));

if (!$nom || !$prenom || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'Merci de renseigner un nom, un prénom et un email valide.'], 422);
}
if (strlen($password) < 6) {
    json_response(['ok' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères.'], 422);
}
if ($password !== $passwordConfirm) {
    json_response(['ok' => false, 'message' => 'La confirmation ne correspond pas au mot de passe.'], 422);
}

$pdo = db();
$chk = $pdo->prepare('SELECT id_user FROM user WHERE email = ?');
$chk->execute([$email]);
if ($chk->fetch()) {
    json_response(['ok' => false, 'message' => 'Un compte existe déjà avec cet email.'], 409);
}

$photoProfil = null;

if ($mode === 'admin') {
    $idRole = 1; // Administrateur

    // Le compte Administrateur ne peut être créé que si le code secret est
    // valide, ou si la requête provient d'un administrateur déjà connecté.
    $codeSecret = (string)($b['code_secret'] ?? '');
    $currentUser = current_user();
    $isLoggedInAdmin = $currentUser && $currentUser['role_nom'] === 'Administrateur';

    if (!$isLoggedInAdmin && (!$codeSecret || !hash_equals(ADMIN_SIGNUP_CODE, $codeSecret))) {
        json_response(['ok' => false, 'message' => 'Code secret Administrateur invalide.'], 403);
    }
} else {
    $idRole = 2; // Utilisateur

    // Photo de profil optionnelle (data URL base64, même convention que
    // api/profile/update-photo.php).
    $photo = (string)($b['photo_profil'] ?? '');
    if ($photo !== '') {
        if (strpos($photo, 'data:image/') !== 0) {
            json_response(['ok' => false, 'message' => 'Photo de profil invalide.'], 422);
        }
        if (strlen($photo) > 2_800_000) {
            json_response(['ok' => false, 'message' => 'Photo de profil trop lourde (2 Mo max).'], 422);
        }
        $photoProfil = $photo;
    }
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare(
    'INSERT INTO user (nom, prenom, email, mot_de_passe, telephone, photo_profil, statut, id_role, date_inscription)
     VALUES (?,?,?,?,?,?,\'actif\',?,NOW())'
);
$stmt->execute([$nom, $prenom, $email, $hash, nullify($telephone), $photoProfil, $idRole]);
$newId = (int)$pdo->lastInsertId();

$typeUtilisateur = $mode === 'admin' ? 'admin' : 'client';
log_action($newId, 'CREATE', 'Création de compte (' . ($mode === 'admin' ? 'Administrateur' : 'Utilisateur') . ') via inscription publique', $typeUtilisateur);

json_response(['ok' => true, 'id' => $newId]);
