<?php
/**
 * includes/rate_limiter.php — Limitation simple du nombre de messages
 * qu'un utilisateur peut envoyer au chatbot sur une fenêtre de temps
 * glissante (protège Ollama et évite les abus).
 */

/**
 * Vérifie si l'utilisateur a dépassé la limite autorisée.
 * S'appuie sur les messages 'user' déjà enregistrés dans chat_message,
 * pas de table supplémentaire nécessaire.
 *
 * @return array{allowed:bool, retry_after?:int}
 */
function chatbot_check_rate_limit(int $idUser): array
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS nb, MIN(date_message) AS oldest
         FROM chat_message
         WHERE id_user = ? AND role = 'user'
           AND date_message >= (NOW() - INTERVAL " . (int)CHATBOT_RATE_LIMIT_WINDOW_SECONDS . " SECOND)"
    );
    $stmt->execute([$idUser]);
    $row = $stmt->fetch();

    $count = (int)($row['nb'] ?? 0);
    if ($count < CHATBOT_RATE_LIMIT_MAX) {
        return ['allowed' => true];
    }

    // Calcule dans combien de secondes la fenêtre se libère un peu.
    $oldest = $row['oldest'] ?? null;
    $retryAfter = CHATBOT_RATE_LIMIT_WINDOW_SECONDS;
    if ($oldest) {
        $elapsed = time() - strtotime((string)$oldest);
        $retryAfter = max(1, CHATBOT_RATE_LIMIT_WINDOW_SECONDS - $elapsed);
    }

    return ['allowed' => false, 'retry_after' => $retryAfter];
}
