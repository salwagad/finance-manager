<?php
// config/email.php — configuration SMTP et mode développement
//
// MODE DÉVELOPPEMENT (SMTP_USER vide) : les e-mails ne sont pas envoyés,
// ils sont écrits dans storage/mails/ et une exception affiche le lien.
// MODE PRODUCTION : renseigner SMTP_HOST, SMTP_USER, SMTP_PASS (App Password).

return [
    'SMTP_HOST'   => getenv('SMTP_HOST')   ?: 'smtp.gmail.com',
    'SMTP_PORT'   => (int)(getenv('SMTP_PORT') ?: 587),
    'SMTP_USER'   => getenv('SMTP_USER')   ?: '',   // ex: votre.compte@gmail.com
    'SMTP_PASS'   => getenv('SMTP_PASS')   ?: '',   // ex: App Password Gmail (16 caractères)
    'SMTP_TLS'    => true,                          // STARTTLS sur le port 587
    'FROM_EMAIL'  => getenv('FROM_EMAIL')  ?: 'no-reply@salwa.local',
    'FROM_NAME'   => 'SmartFinanceManager — Gestion financière',
    'APP_URL'     => getenv('APP_URL')     ?: 'http://127.0.0.1:8888',
];
