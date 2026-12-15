<?php
/**
 * config/database.php — Connexion PDO unique (singleton) à MySQL.
 * Modifiez les constantes ci-dessous selon votre environnement local.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_bancaire_ocr');
define('DB_USER', 'root');
define('DB_PASS', '');       // XAMPP/WAMP/Laragon : mot de passe root vide par défaut
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne l'instance PDO partagée pour toute la requête.
 * Utilise le mode exceptions pour que toute erreur SQL remonte proprement.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées (anti-injection SQL)
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erreur de connexion à la base de données. Vérifiez config/database.php et que MySQL est démarré. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
