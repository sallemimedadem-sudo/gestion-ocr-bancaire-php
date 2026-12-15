<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/api_guard.php';

api_require_method('POST');
$b = read_json_body();

$nom = trim($b['name'] ?? '');
$email = trim($b['email'] ?? '');
$sujet = trim($b['subject'] ?? '');
$message = trim($b['message'] ?? '');

if (!$nom || !$message || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'Merci de renseigner un nom, un email valide et un message.'], 422);
}

$stmt = db()->prepare('INSERT INTO message_contact (nom, email, sujet, message) VALUES (?,?,?,?)');
$stmt->execute([$nom, $email, nullify($sujet), $message]);

json_response(['ok' => true]);
