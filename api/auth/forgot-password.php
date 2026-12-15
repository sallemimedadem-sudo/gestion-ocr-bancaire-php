<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api_guard.php';

api_require_method('POST');
$b = read_json_body();
api_verify_csrf($b);

$email = trim((string)($b['email'] ?? ''));

if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmt = db()->prepare('SELECT id_user, nom, prenom, email FROM user WHERE email = ? AND statut = "actif"');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = create_password_reset_token((int)$user['id_user']);
        $resetUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://')
            . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME'], 2)
            . '/reinitialiser-mot-de-passe.php?token=' . urlencode($token);

        $body = "<p>Bonjour {$user['prenom']},</p>"
            . "<p>Vous avez demandé la réinitialisation de votre mot de passe " . APP_NAME . ".</p>"
            . "<p><a href=\"{$resetUrl}\">Cliquez ici pour choisir un nouveau mot de passe</a></p>"
            . "<p>Ce lien est à usage unique et expire dans 30 minutes. Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.</p>";

        send_mail_safe($user['email'], 'Réinitialisation de votre mot de passe — ' . APP_NAME, $body);
        log_action((int)$user['id_user'], 'RESET_REQUEST', 'Demande de réinitialisation de mot de passe (lien envoyé)');
    }
}

// Toujours "ok" côté UI, qu'un compte existe ou non (bonne pratique sécurité :
// ne pas révéler si un email est enregistré).
json_response(['ok' => true]);
