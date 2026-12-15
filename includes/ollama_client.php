<?php
/**
 * includes/ollama_client.php — Communication avec le serveur Ollama local
 * (http://localhost:11434) via son API REST /api/chat. Aucun appel externe.
 */

/**
 * Envoie une liste de messages [{role, content}, ...] à Ollama et retourne
 * la réponse du modèle.
 *
 * @param array $messages Historique au format [['role'=>'system'|'user'|'assistant','content'=>string], ...]
 * @return array{ok:bool, content?:string, error?:string, message?:string}
 */
function ollama_chat(array $messages): array
{
    $url = rtrim(OLLAMA_HOST, '/') . '/api/chat';

    $payload = json_encode([
        'model'    => OLLAMA_MODEL,
        'messages' => $messages,
        'stream'   => false,
        // Température modérée : réponses factuelles, peu "créatives".
        // num_predict borne la longueur de la réponse (rapidité + concision).
        'options'  => ['temperature' => 0.3, 'num_predict' => OLLAMA_MAX_TOKENS],
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => OLLAMA_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => OLLAMA_CONNECT_TIMEOUT,
    ]);

    $raw     = curl_exec($ch);
    $errno   = curl_errno($ch);
    $curlErr = curl_error($ch);
    $status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // --- Ollama n'est pas lancé / port injoignable ---------------------
    if ($errno === CURLE_COULDNT_CONNECT || $errno === CURLE_OPERATION_TIMEDOUT) {
        return [
            'ok'      => false,
            'error'   => 'ollama_down',
            'message' => "Le service Ollama ne répond pas. Vérifiez qu'Ollama est bien lancé "
                       . "(commande : `ollama serve`) et que le modèle " . OLLAMA_MODEL . " est installé.",
        ];
    }

    // --- Autre erreur réseau (DNS, etc.) --------------------------------
    if ($errno) {
        return [
            'ok'      => false,
            'error'   => 'network',
            'message' => 'Erreur réseau lors de la communication avec Ollama : ' . $curlErr,
        ];
    }

    $data = json_decode((string)$raw, true);

    // --- Erreur HTTP renvoyée par Ollama (ex: modèle inconnu) -----------
    if ($status >= 400) {
        $detail = is_array($data) && isset($data['error']) ? $data['error'] : 'Erreur inconnue.';
        $isModelIssue = stripos((string)$detail, 'model') !== false;
        return [
            'ok'      => false,
            'error'   => $isModelIssue ? 'model_unavailable' : 'ollama_error',
            'message' => $isModelIssue
                ? "Le modèle \"" . OLLAMA_MODEL . "\" est introuvable. Installez-le avec : "
                  . "`ollama pull " . OLLAMA_MODEL . "`."
                : "Ollama a renvoyé une erreur : " . $detail,
        ];
    }

    // --- Réponse mal formée ----------------------------------------------
    if (!is_array($data) || !isset($data['message']['content'])) {
        return [
            'ok'      => false,
            'error'   => 'invalid_response',
            'message' => "Réponse inattendue du serveur Ollama.",
        ];
    }

    $content = trim((string)$data['message']['content']);
    // Réduit les sauts de ligne multiples renvoyés parfois par le modèle.
    $content = preg_replace("/\n{3,}/", "\n\n", $content);

    if ($content === '') {
        return [
            'ok'      => false,
            'error'   => 'empty_response',
            'message' => "Le modèle n'a renvoyé aucune réponse. Réessayez votre question.",
        ];
    }

    return [
        'ok'      => true,
        'content' => $content,
    ];
}
