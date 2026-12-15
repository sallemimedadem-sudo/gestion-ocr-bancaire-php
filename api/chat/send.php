<?php
/**
 * api/chat/send.php — Reçoit un message utilisateur, interroge Ollama avec
 * la base de connaissances + l'historique récent, sauvegarde l'échange.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/ollama.php';
require_once __DIR__ . '/../../includes/api_guard.php';
require_once __DIR__ . '/../../includes/knowledge_base.php';
require_once __DIR__ . '/../../includes/ollama_client.php';
require_once __DIR__ . '/../../includes/rate_limiter.php';

api_require_method('POST');
$user = api_require_login();
$b = read_json_body();
api_verify_csrf($b);

$question = trim((string)($b['message'] ?? ''));
// Retire les caractères de contrôle invisibles (hors saut de ligne/tab).
$question = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $question);
$question = trim((string)$question);

if ($question === '') {
    json_response(['ok' => false, 'message' => 'Le message est vide.'], 400);
}
if (mb_strlen($question) > CHATBOT_MAX_MESSAGE_LENGTH) {
    json_response(['ok' => false, 'message' => 'Message trop long (' . CHATBOT_MAX_MESSAGE_LENGTH . ' caractères maximum).'], 400);
}

$idUser = (int)$user['id_user'];

// --- Limitation du débit ------------------------------------------------
$rate = chatbot_check_rate_limit($idUser);
if (!$rate['allowed']) {
    json_response([
        'ok'      => false,
        'error'   => 'rate_limited',
        'message' => 'Vous avez envoyé trop de messages en peu de temps. '
                   . 'Merci de patienter ' . $rate['retry_after'] . ' secondes avant de réessayer.',
    ], 429);
}

// 1) Enregistre immédiatement le message de l'utilisateur.
$insert = db()->prepare('INSERT INTO chat_message (id_user, role, contenu) VALUES (?, ?, ?)');
$insert->execute([$idUser, 'user', $question]);

// 2) Récupère les derniers messages pour donner du contexte au modèle.
$histStmt = db()->prepare(
    'SELECT role, contenu FROM chat_message WHERE id_user = ? ORDER BY date_message DESC, id_message DESC LIMIT ?'
);
$histStmt->bindValue(1, $idUser, PDO::PARAM_INT);
$histStmt->bindValue(2, OLLAMA_HISTORY_LIMIT, PDO::PARAM_INT);
$histStmt->execute();
$recent = array_reverse($histStmt->fetchAll()); // remis en ordre chronologique

// 3) Construit la liste de messages envoyée à Ollama : system + historique.
$messages = [['role' => 'system', 'content' => chatbot_system_prompt()]];
foreach ($recent as $row) {
    $messages[] = ['role' => $row['role'], 'content' => $row['contenu']];
}

// 4) Appelle Ollama.
$result = ollama_chat($messages);

if (!$result['ok']) {
    // On ne sauvegarde pas de fausse réponse assistant en cas d'échec ;
    // le front affichera le message d'erreur retourné ici.
    json_response([
        'ok'      => false,
        'error'   => $result['error'],
        'message' => $result['message'],
    ]);
}

// 5) Sauvegarde la réponse de l'assistant.
$reply = $result['content'];
$insertReply = db()->prepare('INSERT INTO chat_message (id_user, role, contenu) VALUES (?, ?, ?)');
$insertReply->execute([$idUser, 'assistant', $reply]);

json_response(['ok' => true, 'reply' => $reply]);
