<?php
/**
 * includes/functions.php — Fonctions utilitaires transverses.
 */

/** Échappe une valeur pour affichage HTML (protection XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Transforme une chaîne vide en NULL (pour les colonnes nullable). */
function nullify(?string $value)
{
    $value = trim((string)$value);
    return $value === '' ? null : $value;
}

/** Redirige puis arrête l'exécution. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Génère (ou réutilise) le jeton CSRF de la session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Vérifie un jeton CSRF fourni ; termine la requête si invalide. */
function verify_csrf(?string $token): bool
{
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        return false;
    }
    return true;
}

/** Lit le corps JSON d'une requête POST et le retourne en tableau associatif. */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Envoie une réponse JSON standardisée et termine le script. */
function json_response(array $payload, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Adresse IP du client (gère les proxys locaux courants type WAMP/Laragon). */
function client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if ($ip !== '') return $ip;
        }
    }
    return '0.0.0.0';
}

/**
 * Enregistre une action dans le journal d'audit, avec IP et type d'utilisateur
 * (demandé dans le cahier des charges). $typeUtilisateur : 'admin' | 'client' |
 * 'utilisateur' | null (déduit automatiquement depuis la session si omis).
 * Les appels existants avec 3 arguments continuent de fonctionner tels quels.
 */
function log_action(?int $idUser, string $action, string $description, ?string $typeUtilisateur = null): void
{
    if ($typeUtilisateur === null) {
        $u = current_user();
        if ($u && (int)($u['id_user'] ?? 0) === (int)$idUser) {
            $typeUtilisateur = $u['role_nom'] === 'Administrateur' ? 'admin' : 'client';
        }
    }
    $stmt = db()->prepare(
        'INSERT INTO audit_log (id_user, action, description, adresse_ip, type_utilisateur) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$idUser, $action, $description, client_ip(), $typeUtilisateur]);
}

/** Génère un mot de passe temporaire sécurisé et lisible (évite 0/O/1/l ambigus). */
function generate_secure_password(int $length = 12): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
    $password = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $alphabet[random_int(0, $max)];
    }
    return $password;
}

/**
 * Envoie un email (best-effort). Sous WAMP/XAMPP en local, mail() n'a
 * généralement pas de serveur SMTP configuré : dans ce cas, le message
 * est simplement journalisé dans logs/mails.log pour que l'admin puisse
 * quand même récupérer l'information (mot de passe temporaire, lien de
 * réinitialisation...) pendant le développement. En production, configurez
 * php.ini (SMTP) ou remplacez cette fonction par PHPMailer/une vraie API.
 */
function send_mail_safe(string $to, string $subject, string $htmlBody): bool
{
    $headers = "MIME-Version: 1.0\r\n" .
        "Content-Type: text/html; charset=UTF-8\r\n" .
        'From: ' . APP_NAME . ' <no-reply@gestionocr.local>' . "\r\n";

    $sent = false;
    try {
        $sent = @mail($to, $subject, $htmlBody, $headers);
    } catch (Throwable $e) {
        $sent = false;
    }

    if (!$sent) {
        $logDir = APP_ROOT . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $entry = '[' . date('Y-m-d H:i:s') . "] À: $to | Sujet: $subject\n" .
            strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)) . "\n" .
            str_repeat('-', 60) . "\n";
        @file_put_contents($logDir . '/mails.log', $entry, FILE_APPEND | LOCK_EX);
    }
    return $sent;
}

/**
 * Crée une notification pour un utilisateur.
 * $senderId : Administrateur émetteur (null = notification système automatique).
 * $priorite : 'normale' | 'importante'.
 * $conversationId : conversation liée (messagerie), pour permettre à la
 * notification de renvoyer directement vers messagerie.php.
 */
function notify(int $idUser, string $titre, string $message, string $type = 'import', ?int $senderId = null, string $priorite = 'normale', ?int $conversationId = null): int
{
    $priorite = $priorite === 'importante' ? 'importante' : 'normale';
    $stmt = db()->prepare(
        'INSERT INTO notification (id_user, sender_id, conversation_id, titre, message, type, priorite) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$idUser, $senderId, $conversationId, $titre, $message, $type, $priorite]);
    return (int)db()->lastInsertId();
}

/** Nombre de notifications non lues pour un utilisateur (badge cloche). */
function unread_notifications_count(int $idUser): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM notification WHERE id_user = ? AND etat = 'non_lue'");
    $stmt->execute([$idUser]);
    return (int)$stmt->fetchColumn();
}

/** Nombre de messages non lus reçus par un utilisateur (badge icône messagerie). */
function unread_messages_count(int $idUser): int
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND deleted_at IS NULL'
    );
    $stmt->execute([$idUser]);
    return (int)$stmt->fetchColumn();
}

/**
 * Administrateur par défaut auquel assigner une nouvelle conversation créée
 * par un utilisateur (le premier compte Administrateur actif). Retourne null
 * si aucun administrateur n'existe encore.
 */
function default_admin_id(): ?int
{
    $stmt = db()->query(
        "SELECT u.id_user FROM user u JOIN role r ON r.id_role = u.id_role
         WHERE r.nom_role = 'Administrateur' AND u.statut = 'actif'
         ORDER BY u.id_user ASC LIMIT 1"
    );
    $id = $stmt->fetchColumn();
    return $id !== false ? (int)$id : null;
}

/**
 * Détection simple et lisible du navigateur à partir du User-Agent
 * (suffisante pour l'affichage "Dernière connexion", pas destinée à du
 * device detection fiable). Retourne par ex. "Chrome", "Firefox", "Safari".
 */
function detect_browser(?string $userAgent): string
{
    $ua = $userAgent ?? '';
    if ($ua === '') return 'Inconnu';
    if (stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge') !== false) return 'Edge';
    if (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) return 'Opera';
    if (stripos($ua, 'Chrome') !== false && stripos($ua, 'Chromium') === false) return 'Chrome';
    if (stripos($ua, 'Firefox') !== false) return 'Firefox';
    if (stripos($ua, 'Safari') !== false && stripos($ua, 'Chrome') === false) return 'Safari';
    if (stripos($ua, 'MSIE') !== false || stripos($ua, 'Trident') !== false) return 'Internet Explorer';
    return 'Autre';
}

// Durée d'inactivité au-delà de laquelle un utilisateur est considéré hors
// ligne malgré une session encore valide (badge 🟢/🔴).
define('ONLINE_THRESHOLD_SECONDS', 3 * 60);

/** Indique si un utilisateur est considéré "en ligne" (activité récente). */
function is_online(?string $derniereActivite): bool
{
    if (!$derniereActivite) return false;
    return (time() - strtotime($derniereActivite)) <= ONLINE_THRESHOLD_SECONDS;
}

/**
 * Met à jour l'horodatage d'activité de l'utilisateur courant (heartbeat),
 * pour alimenter le statut en ligne/hors ligne. Throttlé via la session
 * (une écriture BDD au plus toutes les 60s) pour ne pas surcharger la base.
 */
function touch_user_activity(int $idUser): void
{
    $now = time();
    if (!empty($_SESSION['last_activity_write']) && ($now - $_SESSION['last_activity_write']) < 60) {
        return;
    }
    $_SESSION['last_activity_write'] = $now;
    db()->prepare('UPDATE user SET derniere_activite = NOW() WHERE id_user = ?')->execute([$idUser]);
}

/** Formate un nombre d'octets en unité lisible (o, Ko, Mo, Go). */
function format_bytes($bytes): string
{
    $bytes = (float)$bytes;
    if ($bytes <= 0) return '—';
    $units = ['o', 'Ko', 'Mo', 'Go'];
    $i = min(count($units) - 1, (int)floor(log($bytes) / log(1024)));
    return number_format($bytes / (1024 ** $i), 1) . ' ' . $units[$i];
}

/**
 * Vérifie qu'une chaîne est une date valide au format ISO (YYYY-MM-DD).
 * Refuse aussi les dates "valides" par débordement de PHP (ex: 2024-02-31
 * ne doit pas être silencieusement transformé en 2024-03-02).
 */
function is_valid_iso_date(?string $value): bool
{
    if (!$value) return false;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
    [$y, $m, $d] = array_map('intval', explode('-', $value));
    return checkdate($m, $d, $y);
}

/**
 * Vérifie qu'une valeur représente un montant numérique valide (accepte
 * '.' ou ',' comme séparateur décimal). Retourne le float, ou null si
 * la valeur est vide/absente, ou false si le format est invalide.
 */
function parse_montant($value)
{
    if ($value === null || $value === '') return null;
    if (is_float($value) || is_int($value)) return (float)$value;
    $normalized = str_replace(',', '.', trim((string)$value));
    if (!preg_match('/^-?\d+(\.\d+)?$/', $normalized)) return false;
    return (float)$normalized;
}

/**
 * Recalcule total_debit, total_credit et solde_final d'un relevé à partir des mouvements
 * RÉELLEMENT enregistrés en base pour ce relevé (jamais à partir de valeurs saisies/OCR qui
 * peuvent être incomplètes ou incohérentes), puis persiste le résultat.
 * Formule : solde_final = solde_initial + total_credit - total_debit.
 * Appelée après chaque import (OCR unitaire ou groupé) et après chaque ajout/modification/
 * suppression manuelle d'une ligne de mouvement, afin que les totaux affichés (détail du
 * relevé, historique) soient toujours synchronisés avec les mouvements réellement stockés.
 */
function recalculer_totaux_releve(PDO $pdo, int $idRelev): array
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(montant_debit),0) AS total_debit, COALESCE(SUM(montant_credit),0) AS total_credit
         FROM mouvement_releve_ocr WHERE id_relev = ?'
    );
    $stmt->execute([$idRelev]);
    $sums = $stmt->fetch();
    $totalDebit = (float)($sums['total_debit'] ?? 0);
    $totalCredit = (float)($sums['total_credit'] ?? 0);

    $soldeStmt = $pdo->prepare('SELECT solde_initial FROM releve_compte_ocr WHERE id_relev = ?');
    $soldeStmt->execute([$idRelev]);
    $soldeInitial = (float)($soldeStmt->fetchColumn() ?: 0);
    $soldeFinal = $soldeInitial + $totalCredit - $totalDebit;

    $upd = $pdo->prepare('UPDATE releve_compte_ocr SET total_debit = ?, total_credit = ?, solde_final = ? WHERE id_relev = ?');
    $upd->execute([$totalDebit, $totalCredit, $soldeFinal, $idRelev]);

    return ['total_debit' => $totalDebit, 'total_credit' => $totalCredit, 'solde_final' => $soldeFinal];
}

/**
 * Valide un lot de lignes de mouvements bancaires avant enregistrement
 * définitif d'un relevé (cahier des charges : formats de dates, montants
 * numériques, lignes vides, doublons, débits/crédits positifs).
 *
 * Retourne :
 *  - 'errors'    : liste d'erreurs bloquantes [ ['ligne' => n, 'champ' => ..., 'message' => ...], ... ]
 *  - 'duplicates': groupes de numéros de ligne identiques (même date + libellé + débit + crédit)
 *  - 'cleaned'    : les mouvements avec montants normalisés en float (ou null), lignes vides exclues
 */
function validate_mouvements_batch(array $mouvements): array
{
    $errors = [];
    $cleaned = [];
    $seen = [];       // clé de doublon => [numéros de ligne]

    foreach ($mouvements as $i => $m) {
        $numLigne = $i + 1;
        $date = trim((string)($m['date_operation'] ?? ''));
        $libelle = trim((string)($m['libelle_operation'] ?? ''));
        $debitRaw = $m['montant_debit'] ?? '';
        $creditRaw = $m['montant_credit'] ?? '';

        // Ligne totalement vide (aucune date, aucun libellé, aucun montant) : on l'ignore
        // silencieusement plutôt que de la faire échouer (l'utilisateur a pu laisser une ligne
        // ajoutée par erreur sans la remplir).
        if ($date === '' && $libelle === '' && ($debitRaw === '' || $debitRaw === null) && ($creditRaw === '' || $creditRaw === null)) {
            continue;
        }

        if ($date === '' || !is_valid_iso_date($date)) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'date_operation', 'message' => "Ligne $numLigne : date d'opération manquante ou invalide."];
        }
        if ($libelle === '') {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'libelle_operation', 'message' => "Ligne $numLigne : le libellé est obligatoire."];
        }

        $debit = parse_montant($debitRaw);
        $credit = parse_montant($creditRaw);
        if ($debit === false) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'montant_debit', 'message' => "Ligne $numLigne : montant débit invalide (nombre attendu)."];
            $debit = null;
        } elseif ($debit !== null && $debit < 0) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'montant_debit', 'message' => "Ligne $numLigne : le débit doit être un montant positif."];
        }
        if ($credit === false) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'montant_credit', 'message' => "Ligne $numLigne : montant crédit invalide (nombre attendu)."];
            $credit = null;
        } elseif ($credit !== null && $credit < 0) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'montant_credit', 'message' => "Ligne $numLigne : le crédit doit être un montant positif."];
        }
        if (($debit === null || $debit == 0) && ($credit === null || $credit == 0)) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'montant', 'message' => "Ligne $numLigne : renseignez un montant en débit ou en crédit."];
        }

        $solde = parse_montant($m['solde_apres_operation'] ?? '');
        if ($solde === false) {
            $errors[] = ['ligne' => $numLigne, 'champ' => 'solde_apres_operation', 'message' => "Ligne $numLigne : solde après opération invalide (nombre attendu)."];
            $solde = null;
        }

        // Détection de doublons : même date + libellé + débit + crédit.
        $dupKey = $date . '|' . mb_strtolower($libelle) . '|' . ($debit ?? '') . '|' . ($credit ?? '');
        if ($dupKey !== '|||') {
            $seen[$dupKey][] = $numLigne;
        }

        $row = $m;
        $row['montant_debit'] = $debit;
        $row['montant_credit'] = $credit;
        $row['solde_apres_operation'] = $solde;
        $cleaned[] = $row;
    }

    $duplicates = [];
    foreach ($seen as $lignes) {
        if (count($lignes) > 1) $duplicates[] = $lignes;
    }

    return ['errors' => $errors, 'duplicates' => $duplicates, 'cleaned' => $cleaned];
}
