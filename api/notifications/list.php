<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

$user = api_require_login();
$stmt = db()->prepare(
    "SELECT n.*, CONCAT(s.prenom, ' ', s.nom) AS sender_nom
     FROM notification n
     LEFT JOIN user s ON s.id_user = n.sender_id
     WHERE n.id_user = ? AND n.is_deleted = 0
     ORDER BY n.date_notification DESC"
);
$stmt->execute([$user['id_user']]);
json_response(['ok' => true, 'notifications' => $stmt->fetchAll()]);
