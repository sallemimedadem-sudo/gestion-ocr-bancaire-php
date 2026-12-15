<?php
/**
 * api/chat/status.php — Vérification rapide de la disponibilité d'Ollama
 * (sans passer par le modèle). Appelé à l'ouverture du widget pour
 * afficher immédiatement le bon statut (en ligne / hors ligne).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/ollama.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_login();

$ch = curl_init(rtrim(OLLAMA_HOST, '/') . '/api/tags');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => OLLAMA_CONNECT_TIMEOUT,
    CURLOPT_CONNECTTIMEOUT => OLLAMA_CONNECT_TIMEOUT,
]);
$raw    = curl_exec($ch);
$errno  = curl_errno($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$online = !$errno && $status >= 200 && $status < 300;

// Vérifie aussi que le modèle configuré est bien installé, si la requête a réussi.
$modelReady = false;
if ($online) {
    $data = json_decode((string)$raw, true);
    $models = is_array($data['models'] ?? null) ? $data['models'] : [];
    foreach ($models as $m) {
        if (stripos((string)($m['name'] ?? ''), OLLAMA_MODEL) === 0) {
            $modelReady = true;
            break;
        }
    }
}

json_response([
    'ok'          => true,
    'online'      => $online,
    'model_ready' => $modelReady,
]);
