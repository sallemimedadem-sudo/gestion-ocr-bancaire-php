<?php
/**
 * includes/api_guard.php — Garde-fous communs à tous les endpoints /api/*.php
 */

/** Impose une méthode HTTP donnée. */
function api_require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        json_response(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
    }
}

/** Impose une session active pour les appels API (réponse JSON 401 sinon). */
function api_require_login(): array
{
    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'message' => 'Non authentifié.'], 401);
    }
    return $user;
}

/** Vérifie le jeton CSRF transmis dans le corps JSON ; coupe la requête sinon. */
function api_verify_csrf(array $body): void
{
    if (!verify_csrf($body['csrf_token'] ?? null)) {
        json_response(['ok' => false, 'message' => 'Jeton de sécurité invalide, veuillez rafraîchir la page.'], 419);
    }
}
