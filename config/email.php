<?php
// config/email.php — configuration e-mail et mode développement
//
// ORDRE DE PRIORITÉ :
//   1. API Brevo (BREVO_API_KEY)  -> envoi réel via https://api.brevo.com
//   2. SMTP (SMTP_USER/SMTP_PASS) -> envoi réel via SMTP
//   3. Mode développement        -> e-mail écrit dans storage/mails/ (aucun envoi)
//
// En production (Render) : définir BREVO_API_KEY, FROM_EMAIL et APP_URL
// comme variables d'environnement.

$local = is_file(__DIR__ . '/email.local.php') ? (require __DIR__ . '/email.local.php') : [];

return [
    'BREVO_API_KEY' => getenv('BREVO_API_KEY') ?: ($local['BREVO_API_KEY'] ?? ''),
    'SMTP_HOST'   => getenv('SMTP_HOST')   ?: 'smtp.gmail.com',
    'SMTP_PORT'   => (int)(getenv('SMTP_PORT') ?: 587),
    'SMTP_USER'   => getenv('SMTP_USER')   ?: '',
    'SMTP_PASS'   => getenv('SMTP_PASS')   ?: '',
    'SMTP_TLS'    => true,
    'FROM_EMAIL'  => getenv('FROM_EMAIL')  ?: ($local['FROM_EMAIL'] ?? 'no-reply@salwa.local'),
    'FROM_NAME'   => 'SmartFinanceManager — Gestion financière',
    'APP_URL'     => getenv('APP_URL')     ?: 'http://127.0.0.1:8888',
    // Bundle de certificats (utile sous Windows en local ; ignoré en production)
    'CA_BUNDLE'   => getenv('CA_BUNDLE')   ?: (is_file(__DIR__ . '/cacert.pem') ? __DIR__ . '/cacert.pem' : ''),
];
