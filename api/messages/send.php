<?php
/**
 * api/messages/send.php — Envoi d'un message dans une conversation existante,
 * ou création d'une nouvelle conversation (côté utilisateur ou côté admin).
 * Requête multipart/form-data (pour supporter la pièce jointe optionnelle) :
 *   - conversation_id (optionnel : si absent, on crée une conversation)
 *   - receiver_id     (requis seulement si un ADMIN crée une nouvelle conversation)
 *   - objet           (requis seulement à la création)
 *   - contenu         (requis, sauf si une pièce jointe est fournie)
 *   - fichier         (optionnel, $_FILES['fichier'])
 *   - csrf_token
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$user = api_require_login();
$isAdmin = $user['role_nom'] === 'Administrateur';

// Requête multipart : le jeton CSRF et les champs arrivent dans $_POST (pas
// en JSON), contrairement aux autres endpoints de l'application.
if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'message' => 'Jeton de sécurité invalide, veuillez rafraîchir la page.'], 419);
}

$contenu = trim((string)($_POST['contenu'] ?? ''));
$convId = (int)($_POST['conversation_id'] ?? 0);
$objet = trim((string)($_POST['objet'] ?? ''));
$hasFile = isset($_FILES['fichier']) && $_FILES['fichier']['error'] !== UPLOAD_ERR_NO_FILE;

if ($contenu === '' && !$hasFile) {
    json_response(['ok' => false, 'message' => 'Le message ne peut pas être vide.'], 422);
}
if (mb_strlen($contenu) > 3000) {
    json_response(['ok' => false, 'message' => 'Le message est limité à 3000 caractères.'], 422);
}

$pdo = db();

// --- 1) Récupère ou crée la conversation -------------------------------
if ($convId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM conversations WHERE id_conversation = ?');
    $stmt->execute([$convId]);
    $conversation = $stmt->fetch();
    if (!$conversation) {
        json_response(['ok' => false, 'message' => 'Conversation introuvable.'], 404);
    }
    if (!$isAdmin && (int)$conversation['id_user'] !== (int)$user['id_user']) {
        json_response(['ok' => false, 'message' => 'Accès refusé.'], 403);
    }
} else {
    if ($objet === '') {
        json_response(['ok' => false, 'message' => 'Merci de préciser un objet pour démarrer la conversation.'], 422);
    }
    if (mb_strlen($objet) > 150) {
        json_response(['ok' => false, 'message' => "L'objet est limité à 150 caractères."], 422);
    }

    if ($isAdmin) {
        // Un administrateur ouvre une conversation vers un utilisateur précis.
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $chk = $pdo->prepare('SELECT id_user FROM user WHERE id_user = ? AND statut = ?');
        $chk->execute([$receiverId, 'actif']);
        if ($receiverId <= 0 || !$chk->fetch()) {
            json_response(['ok' => false, 'message' => 'Destinataire introuvable.'], 404);
        }
        $ins = $pdo->prepare(
            'INSERT INTO conversations (id_user, admin_id, objet) VALUES (?, ?, ?)'
        );
        $ins->execute([$receiverId, $user['id_user'], $objet]);
    } else {
        // Un utilisateur écrit à "l'administration" : assignée au premier
        // administrateur actif, mais visible/répondable par tous les admins.
        $adminId = default_admin_id();
        $ins = $pdo->prepare(
            'INSERT INTO conversations (id_user, admin_id, objet) VALUES (?, ?, ?)'
        );
        $ins->execute([$user['id_user'], $adminId, $objet]);
    }
    $convId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT * FROM conversations WHERE id_conversation = ?');
    $stmt->execute([$convId]);
    $conversation = $stmt->fetch();
}

// --- 2) Détermine expéditeur / destinataire -----------------------------
if ($isAdmin) {
    $receiverId = (int)$conversation['id_user'];
    // Le premier admin qui répond devient "propriétaire" de la conversation.
    if (empty($conversation['admin_id'])) {
        $pdo->prepare('UPDATE conversations SET admin_id = ? WHERE id_conversation = ?')
            ->execute([$user['id_user'], $convId]);
    }
} else {
    $receiverId = (int)($conversation['admin_id'] ?: default_admin_id());
    if (!$receiverId) {
        json_response(['ok' => false, 'message' => "Aucun administrateur n'est disponible pour le moment."], 503);
    }
}

// --- 3) Pièce jointe optionnelle -----------------------------------------
$fichierJoint = null;
$fichierNomOriginal = null;
if ($hasFile) {
    $file = $_FILES['fichier'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'message' => "Échec du téléversement du fichier."], 422);
    }
    $maxSize = 5 * 1024 * 1024; // 5 Mo
    if ($file['size'] > $maxSize) {
        json_response(['ok' => false, 'message' => 'Le fichier ne doit pas dépasser 5 Mo.'], 422);
    }
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        json_response(['ok' => false, 'message' => 'Type de fichier non autorisé.'], 422);
    }

    $uploadDir = APP_ROOT . '/uploads/messages';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $uploadDir . '/' . $randomName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        json_response(['ok' => false, 'message' => "Échec de l'enregistrement du fichier."], 500);
    }
    $fichierJoint = 'uploads/messages/' . $randomName;
    $fichierNomOriginal = mb_substr(basename($file['name']), 0, 255);
}

// --- 4) Insertion du message ---------------------------------------------
$ins = $pdo->prepare(
    'INSERT INTO messages (conversation_id, sender_id, receiver_id, contenu, fichier_joint, fichier_nom_original)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$ins->execute([$convId, $user['id_user'], $receiverId, $contenu, $fichierJoint, $fichierNomOriginal]);
$messageId = (int)$pdo->lastInsertId();

$pdo->prepare('UPDATE conversations SET updated_at = NOW() WHERE id_conversation = ?')->execute([$convId]);

// --- 5) Notification automatique au destinataire -------------------------
$apercu = mb_strlen($contenu) > 120 ? (mb_substr($contenu, 0, 117) . '…') : $contenu;
if ($apercu === '' && $fichierNomOriginal) {
    $apercu = '📎 ' . $fichierNomOriginal;
}
notify(
    $receiverId,
    $conversation['objet'],
    $apercu,
    'message',
    (int)$user['id_user'],
    'normale',
    $convId
);

$type = $isAdmin ? 'admin' : 'client';
log_action((int)$user['id_user'], 'MESSAGE_SEND', "Envoi d'un message dans la conversation #$convId ({$conversation['objet']})", $type);

json_response(['ok' => true, 'conversation_id' => $convId, 'message_id' => $messageId]);
