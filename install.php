<?php
/**
 * install.php — Assistant d'installation à usage unique.
 * --------------------------------------------------------------
 * 1) Si la base n'existe pas encore, importe automatiquement sql/database.sql.
 * 2) Recalcule systématiquement (idempotent) un hash password_hash() valide
 *    pour les 3 comptes de démonstration, avec le mot de passe "password".
 *
 * Supprimez ce fichier une fois l'installation terminée (recommandé en prod).
 */
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Installation — GestionOCR</title>
<style>body{font-family:system-ui,sans-serif;max-width:680px;margin:60px auto;padding:0 20px;line-height:1.6;}
code{background:#eee;padding:2px 6px;border-radius:4px;} .ok{color:#1F7A5C;} .err{color:#B23A2E;}</style></head><body>';
echo '<h1>Installation de GestionOCR</h1>';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Étape 1 : la base existe-t-elle déjà ?
    $exists = $pdo->query(
        "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = " . $pdo->quote(DB_NAME)
    )->fetch();

    if (!$exists) {
        echo '<p>Base introuvable — import de <code>sql/database.sql</code>...</p>';
        $sql = file_get_contents(__DIR__ . '/sql/database.sql');
        // Exécution multi-requêtes (chaque instruction séparée par ;)
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $query) {
            if ($query === '' || str_starts_with(ltrim($query), '--')) continue;
            $pdo->exec($query);
        }
        echo '<p class="ok">✔ Base de données créée et peuplée avec les données de démonstration.</p>';
    } else {
        echo '<p class="ok">✔ La base <code>' . DB_NAME . '</code> existe déjà — import ignoré.</p>';
    }

    // Étape 2 : (re)hashage correct du mot de passe démo "password"
    $pdo->exec('USE `' . DB_NAME . '`');
    $hash = password_hash('password', PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE user SET mot_de_passe = ? WHERE email IN ('admin@ocr.com','user1@ocr.com','user2@ocr.com')");
    $upd->execute([$hash]);
    echo '<p class="ok">✔ Mots de passe de démonstration réinitialisés (valeur : <code>password</code>).</p>';

    echo '<hr><p><strong>Installation terminée.</strong> Vous pouvez maintenant <a href="login.php">vous connecter</a>.</p>';
    echo '<p style="color:#B23A2E;">Pensez à supprimer <code>install.php</code> une fois en production.</p>';
} catch (Throwable $e) {
    echo '<p class="err">Erreur : ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Vérifiez les identifiants dans <code>config/database.php</code> et que le service MySQL est démarré.</p>';
}

echo '</body></html>';
