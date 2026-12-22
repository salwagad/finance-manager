<?php
// api/agent_action.php — confirmer ou refuser une action proposée par l'agent (US 23)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/alertes.php';

header('Content-Type: application/json; charset=utf-8');
$db = new Database(); $conn = $db->getConnection();

function respond($d,$c=200){ http_response_code($c); echo json_encode($d,JSON_UNESCAPED_UNICODE); exit; }

if (!isLoggedIn()) { respond(['ok'=>false,'error'=>'Non authentifié.'],401); }

$actionId = (int)($_POST['action_id'] ?? 0);
$decision = $_POST['decision'] ?? '';  // 'confirmer' | 'refuser'
$cid = getEntrepriseId();
$uid = $_SESSION['user_id'];

if (!$actionId || !in_array($decision,['confirmer','refuser'],true)) {
    respond(['ok'=>false,'error'=>'Paramètres invalides.'],400);
}

$st=$conn->prepare("SELECT * FROM pending_actions WHERE id=:i AND entreprise_id=:e AND statut='en_attente'");
$st->execute([':i'=>$actionId,':e'=>$cid]);
$a=$st->fetch(PDO::FETCH_ASSOC);
if (!$a) { respond(['ok'=>false,'error'=>'Action introuvable ou déjà traitée.'],404); }

if ($decision === 'refuser') {
    $conn->prepare("UPDATE pending_actions SET statut='refusee', traitee_at=NOW() WHERE id=:i")->execute([':i'=>$actionId]);
    logAction($conn,$uid,'Action IA refusée #'.$actionId,$_SERVER['REMOTE_ADDR']);
    respond(['ok'=>true,'message'=>'Action refusée. Aucune écriture effectuée.']);
}

// CONFIRMER : vérifier les droits puis exécuter via la couche métier
$outil=$a['outil']; $params=json_decode($a['parametres'],true) ?: [];
$role=currentRole($conn);
$error=null;
$nouvelleDepenseId=0;

try {
    $conn->beginTransaction();
    if ($outil === 'creer_depense') {
        if (!in_array($role,['admin','comptable'],true)) { throw new Exception('Droits insuffisants pour créer une dépense.'); }
        $montant=(float)($params['montant']??0);
        if ($montant<=0) { throw new Exception('Montant invalide.'); }
        $conn->prepare("INSERT INTO depenses (type,montant,date,description,user_id,entreprise_id) VALUES (:t,:m,:d,:desc,:u,:e)")
             ->execute([':t'=>$params['type']??'Divers', ':m'=>$montant, ':d'=>$params['date']??date('Y-m-d'),
                        ':desc'=>($params['description']??'').' [via agent IA]', ':u'=>$uid, ':e'=>$cid]);
        $nouvelleDepenseId=(int)$conn->lastInsertId();
        $msg='Dépense de '.number_format($montant,0,',',' ').' FCFA créée via agent IA.';
    }
    elseif ($outil === 'marquer_facture_payee') {
        if (!in_array($role,['admin','comptable'],true)) { throw new Exception('Droits insuffisants pour marquer une facture payée.'); }
        $fid=(int)($params['facture_id']??0);
        $conn->prepare("UPDATE factures SET statut='payé', updated_at=CURRENT_TIMESTAMP WHERE id=:i AND entreprise_id=:e AND statut='non payé'")
             ->execute([':i'=>$fid,':e'=>$cid]);
        $msg='Facture #'.$fid.' marquée payée via agent IA.';
    }
    else { throw new Exception('Outil non exécutable.'); }

    $conn->prepare("UPDATE pending_actions SET statut='confirmee', traitee_at=NOW() WHERE id=:i")->execute([':i'=>$actionId]);
    $conn->commit();
    logAction($conn,$uid,'Action IA confirmée : '.$outil.' #'.$actionId,$_SERVER['REMOTE_ADDR']);
    if ($nouvelleDepenseId) {
        try { alertes_verifier_depense($conn, $cid, $nouvelleDepenseId); }
        catch (Exception $ex) { error_log('alertes_verifier_depense : ' . $ex->getMessage()); }
    }
    respond(['ok'=>true,'message'=>$msg]);
} catch (Exception $e) {
    if ($conn->inTransaction()) { $conn->rollBack(); }
    respond(['ok'=>false,'error'=>$e->getMessage()],400);
}
