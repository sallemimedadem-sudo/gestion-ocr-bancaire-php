<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$b = read_json_body();
api_verify_csrf($b);

$email = trim((string)($b['email'] ?? ''));
$password = (string)($b['password'] ?? '');
$mode = trim((string)($b['mode'] ?? '')); // 'admin' | 'user' — espace choisi sur login.php

if (!$email || !$password) {
    json_response(['ok' => false, 'message' => 'Merci de renseigner votre email et votre mot de passe.'], 422);
}

$result = attempt_login($email, $password);
if (!$result['ok']) {
    json_response(['ok' => false, 'message' => $result['message']], 401);
}

$loggedUser = $result['user'];
$isAdmin = $loggedUser['role_nom'] === 'Administrateur';

// Le formulaire choisi (Administrateur / Utilisateur) doit correspondre au
// rôle réel du compte : sinon on refuse et on annule la session qui vient
// d'être ouverte par attempt_login().
if ($mode === 'admin' && !$isAdmin) {
    log_action((int)$loggedUser['id_user'], 'LOGIN_REFUSED_ROLE',
        "Tentative de connexion à l'espace Administrateur refusée (rôle réel : {$loggedUser['role_nom']})", 'client');
    $_SESSION = [];
    session_unset();
    session_destroy();
    json_response(['ok' => false, 'message' => "Vous n'êtes pas autorisé à accéder à l'espace Administrateur."], 403);
}
if ($mode === 'user' && $isAdmin) {
    log_action((int)$loggedUser['id_user'], 'LOGIN_REFUSED_ROLE',
        "Tentative de connexion à l'espace Utilisateur refusée (compte Administrateur)", 'admin');
    $_SESSION = [];
    session_unset();
    session_destroy();
    json_response(['ok' => false, 'message' => "Cet espace est réservé aux utilisateurs. Veuillez utiliser l'espace Administrateur."], 403);
}

json_response(['ok' => true, 'dashboard_url' => dashboard_url_for($loggedUser)]);
