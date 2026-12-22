<?php
// api/agent.php — orchestrateur de l'agent IA (Sprint 3)
// Mode 'local' : moteur d'intentions PHP (par défaut, fonctionne hors ligne)
// Mode 'api'   : service Python FastAPI + LLM (Groq/OpenAI), avec fallback local

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/agent_token.php';
require_once __DIR__ . '/../includes/agent_guard.php';
require_once __DIR__ . '/../includes/agent_intent.php';
require_once __DIR__ . '/../api/tools.php';
require_once __DIR__ . '/../config/agent.php';

header('Content-Type: application/json; charset=utf-8');

$db = new Database();
$conn = $db->getConnection();

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (!isLoggedIn()) { respond(['ok'=>false,'error'=>'Non authentifié.'], 401); }

$token = $_POST['token'] ?? $_SERVER['HTTP_X_AGENT_TOKEN'] ?? '';
$payload = agent_token_verify($token, $conn);
if (!$payload) { respond(['ok'=>false,'error'=>'Jeton invalide ou expiré.'], 403); }

$question = trim($_POST['question'] ?? '');
$cid = (int)($payload['eid']);
$uid = (int)($payload['uid']);
$role = $payload['role'];

// Garde-fous (US 25)
$guard = agent_guard_check($conn, $uid, $cid, $question);
if (!$guard['ok']) { respond(['ok'=>false,'error'=>$guard['error']], 429); }

if (agent_is_out_of_scope($question)) {
    agent_guard_trace($conn, $uid, $cid, $question, ['hors_perimetre']);
    respond(['ok'=>true,'texte'=>"Je suis désolé, je ne peux répondre qu'à des questions sur vos finances (factures, dépenses, revenus, échéances, trésorerie).", 'outils'=>[], 'hors_perimetre'=>true]);
}

// Conversation (historique)
$convId = (int)($_POST['conversation_id'] ?? 0);
if (!$convId) {
    $st = $conn->prepare("INSERT INTO conversations (entreprise_id,user_id,titre) VALUES (:e,:u,:t) RETURNING id");
    $st->execute([':e'=>$cid, ':u'=>$uid, ':t'=>mb_substr($question,0,60)]);
    $convId = $st->fetchColumn();
}

$cfg = agent_config();
$mode = $cfg['mode'];

// ================= MODE API : service Python FastAPI =================
if ($mode === 'api') {
    $serviceUrl = (getenv('AGENT_SERVICE_URL') ?: 'http://127.0.0.1:8001') . '/v1/chat';
    $ch = curl_init($serviceUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['token'=>$token,'question'=>$question,'conversation_id'=>$convId]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    @curl_close($ch);

    if ($response && $httpCode === 200) {
        $data = json_decode($response, true);
        if ($data && !empty($data['ok'])) {
            // enregistrer les messages localement aussi
            $conn->prepare("INSERT INTO messages (conversation_id,role,contenu,outils_utilises,periode,filtres) VALUES (:c,'user',:q,NULL,NULL,NULL)")
                ->execute([':c'=>$convId, ':q'=>$question]);
            $conn->prepare("INSERT INTO messages (conversation_id,role,contenu,outils_utilises,periode,filtres) VALUES (:c,'assistant',:r,:o,:p,:f)")
                ->execute([':c'=>$convId, ':r'=>$data['texte'], ':o'=>implode(', ',$data['outils']??[]), ':p'=>$data['periode']??'', ':f'=>json_encode($data['filtres']??[])]);
            agent_guard_trace($conn, $uid, $cid, $question, $data['outils']??[]);

            respond([
                'ok' => true,
                'texte' => $data['texte'],
                'conversation_id' => $convId,
                'outils' => $data['outils'] ?? [],
                'periode' => $data['periode'] ?? '',
                'filtres' => $data['filtres'] ?? [],
                'actions' => $data['actions'] ?? [],
                'mode' => 'api',
                'mention' => 'Réponse générée par IA (LLM) — chiffres issus des outils de l’entreprise.',
            ]);
        }
    }
    // Fallback local si le service Python est indisponible
    error_log("Service IA indisponible ($curlErr / HTTP $httpCode), fallback local.");
}

// ================= MODE LOCAL : moteur d'intentions PHP =================
$intent = agent_detect_intent($question);
$intro = $intent['intro'];
$parts = []; $outilsUtilises = []; $actions = []; $periode = ''; $filtres = [];

foreach ($intent['outils'] as $tool) {
    $nom = $tool['nom'];
    $resultat = agent_run_tool($conn, $nom, $tool['params'], ['uid'=>$uid,'eid'=>$cid,'role'=>$role]);
    $outilsUtilises[] = $nom;
    if (!empty($resultat['action'])) {
        $desc = $resultat['description'];
        $st = $conn->prepare("INSERT INTO pending_actions (entreprise_id,user_id,outil,parametres,description) VALUES (:e,:u,:o,:p,:d) RETURNING id");
        $st->execute([':e'=>$cid, ':u'=>$uid, ':o'=>$nom, ':p'=>json_encode($resultat['parametres']), ':d'=>$desc]);
        $aid = $st->fetchColumn();
        $actions[] = ['id'=>$aid, 'outil'=>$nom, 'description'=>$desc];
        $parts[] = "➡️ " . $desc;
    } else {
        if (!empty($resultat['periode'])) $periode = $resultat['periode'];
        if (!empty($resultat['filtres'])) $filtres = array_merge($filtres, $resultat['filtres']);
        $parts[] = $resultat['texte'];
    }
}
$texte = $intro . "\n\n" . implode("\n\n", $parts);

$conn->prepare("INSERT INTO messages (conversation_id,role,contenu,outils_utilises,periode,filtres) VALUES (:c,'user',:q,NULL,NULL,NULL)")
     ->execute([':c'=>$convId, ':q'=>$question]);
$conn->prepare("INSERT INTO messages (conversation_id,role,contenu,outils_utilises,periode,filtres) VALUES (:c,'assistant',:r,:o,:p,:f)")
     ->execute([':c'=>$convId, ':r'=>$texte, ':o'=>implode(', ',$outilsUtilises), ':p'=>$periode, ':f'=>json_encode($filtres)]);

agent_guard_trace($conn, $uid, $cid, $question, $outilsUtilises);

respond([
    'ok' => true,
    'texte' => $texte,
    'conversation_id' => $convId,
    'outils' => $outilsUtilises,
    'periode' => $periode,
    'filtres' => $filtres,
    'actions' => $actions,
    'mode' => 'local',
    'mention' => 'Réponse générée par l’assistant — chiffres issus des outils de l’entreprise.',
]);
