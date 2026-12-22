<?php
// includes/agent_token.php — jeton signé HMAC pour le service IA
// Le jeton porte l'identité de l'utilisateur et de l'entreprise.
// L'entreprise_id est TOUJOURS imposé par le serveur, jamais déduit du texte.

require_once __DIR__ . '/../config/agent.php';

function agent_token_create($user_id, $entreprise_id, $role) {
    $cfg = agent_config();
    $payload = [
        'uid' => (int)$user_id,
        'eid' => (int)$entreprise_id,
        'role' => $role,
        'exp' => time() + $cfg['token_ttl'],
        'iat' => time(),
    ];
    $data = base64url_encode(json_encode($payload));
    $sig  = base64url_encode(hash_hmac('sha256', $data, $cfg['secret'], true));
    return $data . '.' . $sig;
}

function agent_token_verify($token, $conn = null) {
    $cfg = agent_config();
    $parts = explode('.', $token);
    if (count($parts) !== 2) { return false; }
    [$data, $sig] = $parts;
    $expected = base64url_encode(hash_hmac('sha256', $data, $cfg['secret'], true));
    if (!hash_equals($expected, $sig)) { return false; }           // signature invalide
    $payload = json_decode(base64url_decode($data), true);
    if (!is_array($payload)) { return false; }
    if (empty($payload['exp']) || $payload['exp'] < time()) { return false; } // expiré
    if (empty($payload['eid']) || empty($payload['uid'])) { return false; }
    // vérification optionnelle que l'utilisateur appartient bien à l'entreprise
    if ($conn) {
        $st = $conn->prepare("SELECT 1 FROM company_users WHERE user_id=:u AND company_id=:e");
        $st->execute([':u' => $payload['uid'], ':e' => $payload['eid']]);
        if (!$st->fetchColumn()) { return false; }
    }
    return $payload;
}

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}
