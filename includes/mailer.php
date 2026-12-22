<?php
// includes/mailer.php — envoi d'e-mails (SMTP ou mode développement)

require_once __DIR__ . '/../config/email.php';

/** Envoie un e-mail. En mode DEV (pas de SMTP_USER), écrit le mail dans storage/mails/. */
function sendMail($to, $subject, $htmlBody, $textBody = '') {
    $cfg = require __DIR__ . '/../config/email.php';

    $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $boundary = '----=_Part_' . md5(uniqid('', true));

    $headers = "From: " . $cfg['FROM_NAME'] . " <" . $cfg['FROM_EMAIL'] . ">\r\n";
    $headers .= "Reply-To: " . $cfg['FROM_EMAIL'] . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";

    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $body .= ($textBody ?: strip_tags($htmlBody)) . "\r\n";
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $body .= $htmlBody . "\r\n";
    $body .= "--$boundary--\r\n";

    // ---- MODE DÉVELOPPEMENT : écrire dans un fichier ----
    if (empty($cfg['SMTP_USER'])) {
        $dir = __DIR__ . '/../storage/mails';
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        $file = $dir . '/' . date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $to) . '.html';
        file_put_contents($file, "À: $to\nSujet: $subject\n\n" . $htmlBody);
        error_log("MAIL DEV (fichier) => $file");
        return ['ok' => true, 'dev' => true, 'file' => $file];
    }

    // ---- MODE PRODUCTION : SMTP avec STARTTLS + AUTH LOGIN ----
    $errno = 0; $errstr = '';
    $fp = @fsockopen($cfg['SMTP_HOST'], $cfg['SMTP_PORT'], $errno, $errstr, 20);
    if (!$fp) { return ['ok' => false, 'error' => "Connexion SMTP impossible : $errstr"]; }

    $read = function () use ($fp) {
        $line = '';
        while ($line === '' && !feof($fp)) { $line = fgets($fp, 512); }
        return $line;
    };
    $write = function ($cmd) use ($fp) { fwrite($fp, $cmd . "\r\n"); };

    $read();                                  // 220
    $write('EHLO ' . gethostbyname(gethostname()));
    $hello = '';
    while (($l = fgets($fp, 512)) !== false) {
        $hello .= $l;
        if (substr($l, 3, 1) === ' ') { break; }
    }
    if ($cfg['SMTP_TLS']) {
        $write('STARTTLS');
        $read();
        stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $write('EHLO ' . gethostbyname(gethostname()));
        $hello = '';
        while (($l = fgets($fp, 512)) !== false) {
            $hello .= $l;
            if (substr($l, 3, 1) === ' ') { break; }
        }
    }
    $write('AUTH LOGIN'); $read();
    $write(base64_encode($cfg['SMTP_USER'])); $read();
    $write(base64_encode($cfg['SMTP_PASS'])); $auth = $read();
    if (substr($auth, 0, 3) !== '235') { fclose($fp); return ['ok' => false, 'error' => 'Authentification SMTP refusée']; }

    $write('MAIL FROM: <' . $cfg['FROM_EMAIL'] . '>'); $read();
    $write('RCPT TO: <' . $to . '>'); $read();
    $write('DATA'); $read();
    $msg = "Subject: $subject\r\n" . $headers . "\r\n" . $body . "\r\n.\r\n";
    fwrite($fp, $msg);
    $write('QUIT');
    fclose($fp);
    return ['ok' => true, 'dev' => false];
}

/** Modèles d'e-mails. */
function mailActivation($to, $prenom, $token) {
    $url = (require __DIR__ . '/../config/email.php')['APP_URL'] . '/pages/activate.php?token=' . urlencode($token);
    $html = "<h2>Bienvenue sur SmartFinanceManager, " . htmlspecialchars($prenom) . " !</h2>"
          . "<p>Votre entreprise et votre compte administrateur ont été créés.</p>"
          . "<p>Pour activer votre compte, cliquez sur le lien ci-dessous :</p>"
          . "<p><a href='$url' style='padding:12px 20px;background:#2E86C1;color:#fff;text-decoration:none;border-radius:6px;display:inline-block'>Activer mon compte</a></p>"
          . "<p>Ou copiez ce lien : <br><code>$url</code></p>"
          . "<p>Ce lien expire dans 24 heures.</p>";
    return sendMail($to, 'Activez votre compte SmartFinanceManager', $html, "Activez votre compte : $url");
}

function mailInvitation($to, $prenom, $role, $token) {
    $url = (require __DIR__ . '/../config/email.php')['APP_URL'] . '/pages/accept_invitation.php?token=' . urlencode($token);
    $html = "<h2>Bienvenue dans l'équipe, " . htmlspecialchars($prenom) . " !</h2>"
          . "<p>Vous avez été invité à rejoindre SmartFinanceManager avec le rôle : <strong>" . htmlspecialchars($role) . "</strong>.</p>"
          . "<p>Cliquez sur le lien pour choisir votre mot de passe et accéder à votre interface :</p>"
          . "<p><a href='$url' style='padding:12px 20px;background:#2E86C1;color:#fff;text-decoration:none;border-radius:6px;display:inline-block'>Accepter l'invitation</a></p>"
          . "<p>Ou copiez ce lien : <br><code>$url</code></p>"
          . "<p>Ce lien expire dans 24 heures.</p>";
    return sendMail($to, 'Invitation à rejoindre SmartFinanceManager', $html, "Acceptez l'invitation : $url");
}
