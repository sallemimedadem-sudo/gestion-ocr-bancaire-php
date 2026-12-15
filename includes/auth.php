<?php
/**
 * includes/auth.php — Authentification et gestion de session PHP.
 * Remplace l'ancien "auth.js" (sessionStorage côté client) par une
 * vraie session serveur + vérifications de rôle côté PHP.
 */

/**
 * Vérifie l'expiration de session (inactivité + durée absolue) et détruit
 * la session si l'une des deux limites est dépassée. Régénère aussi
 * périodiquement l'identifiant de session (protection contre le
 * détournement / la fixation de session). Appelée à chaque requête,
 * juste après session_start() dans config/config.php.
 */
function enforce_session_expiration(): void
{
    if (empty($_SESSION['id_user'])) {
        return;
    }
    $now = time();

    if (!empty($_SESSION['last_activity']) && ($now - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        session_unset();
        session_destroy();
        return;
    }
    if (!empty($_SESSION['login_time']) && ($now - $_SESSION['login_time']) > SESSION_ABSOLUTE_TIMEOUT) {
        session_unset();
        session_destroy();
        return;
    }

    if (empty($_SESSION['login_time'])) {
        $_SESSION['login_time'] = $now;
    }
    if (empty($_SESSION['last_regen'])) {
        $_SESSION['last_regen'] = $now;
    } elseif (($now - $_SESSION['last_regen']) > SESSION_REGEN_INTERVAL) {
        session_regenerate_id(true);
        $_SESSION['last_regen'] = $now;
    }
    $_SESSION['last_activity'] = $now;
    touch_user_activity((int)$_SESSION['id_user']);
}

/** Retourne l'utilisateur courant (avec son rôle) ou null si non connecté. */
function current_user(): ?array
{
    if (empty($_SESSION['id_user'])) {
        return null;
    }
    static $cache = null;
    if ($cache !== null) return $cache;

    $stmt = db()->prepare(
        'SELECT u.*, r.nom_role AS role_nom FROM user u
         JOIN role r ON r.id_role = u.id_role
         WHERE u.id_user = ?'
    );
    $stmt->execute([$_SESSION['id_user']]);
    $user = $stmt->fetch();
    if (!$user || $user['statut'] !== 'actif') {
        // Compte supprimé ou désactivé entre-temps : on force la déconnexion.
        session_unset();
        session_destroy();
        return null;
    }
    $cache = $user;
    return $user;
}

/** Impose une session active ; sinon redirige vers login.php. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    // Mot de passe temporaire non encore changé : on bloque l'accès au reste
    // du site tant que l'utilisateur n'est pas passé par changer-mot-de-passe.php.
    $allowedWhileForced = ['changer-mot-de-passe.php', 'logout.php'];
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($user['doit_changer_mdp']) && !in_array($current, $allowedWhileForced, true)) {
        redirect('changer-mot-de-passe.php');
    }
    return $user;
}

/**
 * Impose un rôle (ou une liste de rôles) en plus d'être connecté.
 * @param string|string[] $roles
 */
function require_role($roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role_nom'], $allowed, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Accès refusé</title></head>' .
             '<body style="font-family:sans-serif;padding:60px;text-align:center;">' .
             'Accès refusé : réservé au(x) rôle(s) ' . e(implode(', ', $allowed)) . '.' .
             ' <a href="dashboard-user.php">Retour</a></body></html>';
        exit;
    }
    return $user;
}

// Anti brute-force : nombre d'échecs consécutifs tolérés avant verrouillage
// temporaire du compte, et durée de ce verrouillage.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 15 * 60);

/**
 * Tente une connexion. Retourne ['ok'=>bool, 'message'=>?string, 'user'=>?array].
 * Protège contre le brute-force par verrouillage temporaire du compte après
 * plusieurs échecs consécutifs, et journalise chaque tentative (succès/échec)
 * avec l'adresse IP dans audit_log.
 */
function attempt_login(string $email, string $password): array
{
    $stmt = db()->prepare(
        'SELECT u.*, r.nom_role AS role_nom FROM user u
         JOIN role r ON r.id_role = u.id_role
         WHERE u.email = ?'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Compte verrouillé suite à trop d'échecs récents.
    if ($user && !empty($user['bloque_jusqu_a']) && strtotime($user['bloque_jusqu_a']) > time()) {
        $minutes = (int)ceil((strtotime($user['bloque_jusqu_a']) - time()) / 60);
        log_action((int)$user['id_user'], 'LOGIN_BLOCKED', "Tentative refusée (compte verrouillé, $minutes min restantes)", 'inconnu');
        return ['ok' => false, 'message' => "Trop de tentatives échouées. Réessayez dans $minutes minute(s)."];
    }

    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        if ($user) {
            $echecs = (int)$user['echecs_connexion'] + 1;
            $lockUntil = null;
            if ($echecs >= LOGIN_MAX_ATTEMPTS) {
                $lockUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_SECONDS);
            }
            $upd = db()->prepare('UPDATE user SET echecs_connexion = ?, bloque_jusqu_a = ? WHERE id_user = ?');
            $upd->execute([$echecs, $lockUntil, $user['id_user']]);
            log_action((int)$user['id_user'], 'LOGIN_FAILED', 'Échec de connexion (mot de passe incorrect)', 'inconnu');
            if ($lockUntil) {
                return ['ok' => false, 'message' => 'Trop de tentatives échouées. Compte verrouillé 15 minutes.'];
            }
        }
        return ['ok' => false, 'message' => 'Email ou mot de passe incorrect.'];
    }
    if ($user['statut'] !== 'actif') {
        log_action((int)$user['id_user'], 'LOGIN_FAILED', 'Tentative de connexion sur compte désactivé', 'inconnu');
        return ['ok' => false, 'message' => 'Ce compte est désactivé.'];
    }

    session_regenerate_id(true); // anti fixation de session
    $_SESSION['id_user'] = (int)$user['id_user'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['last_regen'] = time();
    $_SESSION['check_new_messages_on_next_page'] = true; // déclenche la vérif "nouveaux messages" sur la 1re page

    $navigateur = detect_browser($_SERVER['HTTP_USER_AGENT'] ?? null);
    $upd = db()->prepare(
        'UPDATE user SET derniere_connexion = NOW(), derniere_connexion_ip = ?, derniere_connexion_navigateur = ?,
         derniere_activite = NOW(), echecs_connexion = 0, bloque_jusqu_a = NULL WHERE id_user = ?'
    );
    $upd->execute([client_ip(), $navigateur, $user['id_user']]);

    $type = $user['role_nom'] === 'Administrateur' ? 'admin' : 'client';
    log_action((int)$user['id_user'], 'LOGIN', 'Connexion réussie', $type);

    return ['ok' => true, 'user' => $user];
}

// Durée de validité d'un lien de réinitialisation de mot de passe.
define('RESET_TOKEN_TTL_SECONDS', 30 * 60); // 30 minutes

/**
 * Génère un jeton de réinitialisation à usage unique pour l'utilisateur donné,
 * le stocke (haché) en base avec une expiration, et retourne le jeton EN CLAIR
 * (à insérer dans le lien envoyé par email — jamais stocké en clair en base).
 */
function create_password_reset_token(int $idUser): string
{
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expire = date('Y-m-d H:i:s', time() + RESET_TOKEN_TTL_SECONDS);

    $stmt = db()->prepare('UPDATE user SET reset_token = ?, reset_token_expire = ? WHERE id_user = ?');
    $stmt->execute([$hash, $expire, $idUser]);

    return $token;
}

/**
 * Vérifie un jeton de réinitialisation reçu par email. Retourne l'utilisateur
 * correspondant si le jeton est valide et non expiré, sinon null.
 */
function verify_password_reset_token(string $token): ?array
{
    if ($token === '') return null;
    $hash = hash('sha256', $token);
    $stmt = db()->prepare(
        'SELECT u.*, r.nom_role AS role_nom FROM user u
         JOIN role r ON r.id_role = u.id_role
         WHERE u.reset_token = ? LIMIT 1'
    );
    $stmt->execute([$hash]);
    $user = $stmt->fetch();
    if (!$user || empty($user['reset_token_expire']) || strtotime($user['reset_token_expire']) < time()) {
        return null;
    }
    return $user;
}

/** Applique un nouveau mot de passe via un jeton valide, puis invalide le jeton. */
function reset_password_with_token(string $token, string $newPassword): bool
{
    $user = verify_password_reset_token($token);
    if (!$user) return false;

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'UPDATE user SET mot_de_passe = ?, doit_changer_mdp = 0, reset_token = NULL, reset_token_expire = NULL,
         echecs_connexion = 0, bloque_jusqu_a = NULL WHERE id_user = ?'
    );
    $stmt->execute([$hash, $user['id_user']]);

    $type = $user['role_nom'] === 'Administrateur' ? 'admin' : 'client';
    log_action((int)$user['id_user'], 'UPDATE', 'Mot de passe réinitialisé via lien sécurisé', $type);
    return true;
}

/** Déconnecte l'utilisateur courant. */
function do_logout(): void
{
    $user = current_user();
    if ($user) {
        log_action((int)$user['id_user'], 'LOGOUT', 'Déconnexion');
        db()->prepare('UPDATE user SET derniere_activite = NULL WHERE id_user = ?')->execute([$user['id_user']]);
    }
    $_SESSION = [];
    session_unset();
    session_destroy();
}

/** URL du tableau de bord adapté au rôle. */
function dashboard_url_for(array $user): string
{
    return $user['role_nom'] === 'Administrateur' ? 'dashboard-admin.php' : 'dashboard-user.php';
}
