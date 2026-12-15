<?php
/**
 * config/config.php — Point d'entrée de configuration chargé par toutes les pages.
 */

// En développement, affichez les erreurs ; passez à '0' / 'Off' en production.
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('APP_NAME', 'GestionOCR');
define('APP_ROOT', dirname(__DIR__));   // dossier racine du projet
define('BASE_URL', '');                 // ex : '/gestion-bancaire-ocr' si sous-dossier

// Code secret exigé pour créer un compte Administrateur depuis la page
// d'inscription publique (register.php). Changez-le en production et
// communiquez-le uniquement aux personnes habilitées.
define('ADMIN_SIGNUP_CODE', 'OCR-ADMIN-2026');

date_default_timezone_set('Africa/Tunis');

// --- Session sécurisée -------------------------------------------------
// Durée d'inactivité avant expiration automatique (protection accès non autorisé
// sur un poste laissé sans surveillance) et durée de vie absolue de la session.
define('SESSION_IDLE_TIMEOUT', 30 * 60);         // 30 minutes d'inactivité
define('SESSION_ABSOLUTE_TIMEOUT', 8 * 60 * 60); // 8 heures max, même active
define('SESSION_REGEN_INTERVAL', 15 * 60);       // régénère l'ID de session toutes les 15 min

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,   // cookie transmis en HTTPS uniquement si le site est en HTTPS
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// --- Expiration de session (inactivité + durée absolue) -----------------
enforce_session_expiration();
