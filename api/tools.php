<?php
// api/tools.php — outils de l'agent IA (tableau 4.4 du rapport)
// Les outils de LECTURE interrogent la base avec l'entreprise_id imposé.
// Les outils d'ÉCRITURE ne font que PROPOSER une action (pending_actions).

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/agent_token.php';

/** Exécute un outil. $ctx = ['uid'=>int,'eid'=>int,'role'=>string]. */
function agent_run_tool($conn, $outil, $params, $ctx) {
    $eid = (int)$ctx['eid'];  // TOUJOURS imposé par le serveur

    switch ($outil) {

        // ---------- LECTURE ----------
        case 'get_totaux':
            $periode = $params['periode'] ?? 'tous';
            $where = "entreprise_id = :e";
            $args = [':e' => $eid];
            if ($periode === 'mois') {
                $where .= " AND date >= DATE_TRUNC('month', CURRENT_DATE)";
            } elseif ($periode === 'trimestre') {
                $where .= " AND date >= CURRENT_DATE - INTERVAL '3 months'";
            }
            $rev = $conn->prepare("SELECT COALESCE(SUM(montant),0) FROM revenus WHERE $where");
            $rev->execute($args);
            $dep = $conn->prepare("SELECT COALESCE(SUM(montant),0) FROM depenses WHERE $where");
            $dep->execute($args);
            $r = (float)$rev->fetchColumn(); $d = (float)$dep->fetchColumn();
            return [
                'texte' => "Sur la période « $periode » : revenus " . number_format($r,0,',',' ') . " FCFA, dépenses " . number_format($d,0,',',' ') . " FCFA, bénéfice " . number_format($r-$d,0,',',' ') . " FCFA.",
                'donnees' => ['revenus'=>$r,'depenses'=>$d,'benefice'=>$r-$d],
                'periode' => $periode, 'filtres' => [],
            ];

        case 'lister_factures':
            $where = "entreprise_id = :e"; $args = [':e'=>$eid];
            if (!empty($params['statut'])) { $where .= " AND statut = :s"; $args[':s']=$params['statut']; }
            if (!empty($params['fournisseur'])) { $where .= " AND fournisseur ILIKE :f"; $args[':f']='%'.$params['fournisseur'].'%'; }
            if (!empty($params['montant'])) { $where .= " AND montant = :m"; $args[':m']=(float)$params['montant']; }
            if (!empty($params['date_debut'])) { $where .= " AND date_facture >= :dd"; $args[':dd']=$params['date_debut']; }
            if (!empty($params['date_fin'])) { $where .= " AND date_facture <= :df"; $args[':df']=$params['date_fin']; }
            $st=$conn->prepare("SELECT fournisseur,montant,statut,date_facture,date_echeance FROM factures WHERE $where ORDER BY date_facture DESC LIMIT 20");
            $st->execute($args); $rows=$st->fetchAll(PDO::FETCH_ASSOC);
            $lignes=[]; foreach($rows as $r){$lignes[]=$r['fournisseur'].' — '.number_format($r['montant'],0,',',' ').' FCFA ('.$r['statut'].', échéance '.date('d/m/Y',strtotime($r['date_echeance'])).')';}
            $texte = count($rows) ? count($rows)." facture(s) trouvée(s) :\n- ".implode("\n- ",$lignes) : "Aucune facture ne correspond à ces critères.";
            return ['texte'=>$texte,'donnees'=>$rows,'periode'=>'','filtres'=>$params];

        case 'factures_en_retard':
            $st=$conn->prepare("SELECT fournisseur,montant,date_echeance,(CURRENT_DATE - date_echeance) AS jours FROM factures WHERE entreprise_id=:e AND statut='non payé' AND date_echeance < CURRENT_DATE ORDER BY date_echeance");
            $st->execute([':e'=>$eid]); $rows=$st->fetchAll(PDO::FETCH_ASSOC);
            $total=0; $lignes=[]; foreach($rows as $r){$total+=$r['montant'];$lignes[]=$r['fournisseur'].' — '.number_format($r['montant'],0,',',' ').' FCFA (retard '.$r['jours'].' j)';}
            $texte = count($rows) ? count($rows)." facture(s) en retard pour ".number_format($total,0,',',' ')." FCFA :\n- ".implode("\n- ",$lignes) : "Aucune facture en retard.";
            return ['texte'=>$texte,'donnees'=>$rows,'periode'=>'','filtres'=>[]];

        case 'depenses_par_categorie':
            $where="entreprise_id = :e"; $args=[':e'=>$eid];
            if (($params['periode']??'tous')==='mois') { $where.=" AND date >= DATE_TRUNC('month',CURRENT_DATE)"; }
            $st=$conn->prepare("SELECT type, SUM(montant) AS total FROM depenses WHERE $where GROUP BY type ORDER BY total DESC");
            $st->execute($args); $rows=$st->fetchAll(PDO::FETCH_ASSOC);
            $lignes=[];foreach($rows as $r){$lignes[]=$r['type'].' : '.number_format($r['total'],0,',',' ').' FCFA';}
            $texte=count($rows)?"Répartition des dépenses :\n- ".implode("\n- ",$lignes):"Aucune dépense enregistrée.";
            return ['texte'=>$texte,'donnees'=>$rows,'periode'=>$params['periode']??'tous','filtres'=>[]];

        case 'comparer_periodes':
            $st=$conn->prepare("SELECT COALESCE(SUM(montant),0) FROM revenus WHERE entreprise_id=:e AND date >= CURRENT_DATE - INTERVAL '30 days'");
            $st->execute([':e'=>$eid]); $r1=(float)$st->fetchColumn();
            $st=$conn->prepare("SELECT COALESCE(SUM(montant),0) FROM revenus WHERE entreprise_id=:e AND date >= CURRENT_DATE - INTERVAL '60 days' AND date < CURRENT_DATE - INTERVAL '30 days'");
            $st->execute([':e'=>$eid]); $r2=(float)$st->fetchColumn();
            $diff=$r1-$r2;
            return ['texte'=>"Revenus 30 derniers jours : ".number_format($r1,0,',',' ')." FCFA ; 30 jours précédents : ".number_format($r2,0,',',' ')." FCFA. Écart : ".number_format($diff,0,',',' ')." FCFA.",'donnees'=>['recent'=>$r1,'precedent'=>$r2,'ecart'=>$diff],'periode'=>'60 jours','filtres'=>[]];

        case 'previsions_tresorerie':
            $st=$conn->prepare("SELECT COALESCE(SUM(montant),0) FROM factures WHERE entreprise_id=:e AND statut='non payé' AND date_echeance >= CURRENT_DATE AND date_echeance <= CURRENT_DATE + INTERVAL '30 days'");
            $st->execute([':e'=>$eid]); $prev=(float)$st->fetchColumn();
            return ['texte'=>"Projection simple : ".number_format($prev,0,',',' ')." FCFA d'encaissements prévus sur les 30 prochains jours (échéances à venir).",'donnees'=>['prevision'=>$prev],'periode'=>'30 jours','filtres'=>[]];

        case 'resumer_financier':
            $parts=[];
            foreach (['get_totaux','factures_en_retard','depenses_par_categorie'] as $t) {
                $r=agent_run_tool($conn,$t,['periode'=>'tous'], $ctx); $parts[]=$r['texte'];
            }
            return ['texte'=>"RÉSUMÉ FINANCIER\n\n".implode("\n\n",$parts),'donnees'=>[],'periode'=>'','filtres'=>[]];

        // ---------- ÉCRITURE : PROPOSITION UNIQUEMENT ----------
        case 'creer_depense':
            $montant=(float)($params['montant']??0);
            if ($montant<=0) { return ['texte'=>'Montant invalide pour la dépense.','donnees'=>[],'erreur'=>true]; }
            return [
                'action' => true,
                'outil' => 'creer_depense',
                'parametres' => ['type'=>$params['type']??'Divers','montant'=>$montant,'date'=>$params['date']??date('Y-m-d'),'description'=>$params['description']??''],
                'description' => "Ajouter une dépense de ".number_format($montant,0,',',' ')." FCFA (type : ".($params['type']??'Divers').")",
            ];

        case 'marquer_facture_payee':
            $fid=(int)($params['facture_id']??0);
            if (!$fid) { return ['texte'=>'Identifiant de facture manquant.','donnees'=>[],'erreur'=>true]; }
            $st=$conn->prepare("SELECT fournisseur,montant,statut FROM factures WHERE id=:i AND entreprise_id=:e");
            $st->execute([':i'=>$fid,':e'=>$eid]); $f=$st->fetch(PDO::FETCH_ASSOC);
            if (!$f) { return ['texte'=>'Facture introuvable dans votre entreprise.','donnees'=>[],'erreur'=>true]; }
            if ($f['statut']==='payé') { return ['texte'=>'Cette facture est déjà payée.','donnees'=>[],'erreur'=>true]; }
            return [
                'action' => true,
                'outil' => 'marquer_facture_payee',
                'parametres' => ['facture_id'=>$fid],
                'description' => "Marquer la facture de ".$f['fournisseur']." (".number_format($f['montant'],0,',',' ')." FCFA) comme payée",
            ];
    }
    return ['texte'=>"Outil inconnu : ".htmlspecialchars($outil),'donnees'=>[],'erreur'=>true];
}

function agent_tools_list() {
    return [
        ['nom'=>'get_totaux','description'=>'Revenus, dépenses et bénéfice sur une période (mois, trimestre, tous).'],
        ['nom'=>'lister_factures','description'=>'Factures filtrées par statut, fournisseur, montant ou dates.'],
        ['nom'=>'factures_en_retard','description'=>'Factures en retard et nombre de jours de retard.'],
        ['nom'=>'depenses_par_categorie','description'=>'Répartition des dépenses par catégorie.'],
        ['nom'=>'comparer_periodes','description'=>'Écarts de revenus entre les 30 derniers jours et les 30 précédents.'],
        ['nom'=>'previsions_tresorerie','description'=>'Projection des encaissements à 30 jours.'],
        ['nom'=>'resumer_financier','description'=>'Synthèse complète : revenus, dépenses, bénéfice, retards, catégories.'],
        ['nom'=>'creer_depense','description'=>'Proposer l’ajout d’une dépense (nécessite confirmation).'],
        ['nom'=>'marquer_facture_payee','description'=>'Proposer de marquer une facture payée (nécessite confirmation).'],
    ];
}

// ============================================================
// ENDPOINT HTTP : appelé par le service Python FastAPI
// ============================================================
if (php_sapi_name() !== 'cli' && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'tools.php') {
    // Appel direct via HTTP (service Python FastAPI) : initialiser la connexion BDD.
    // Ce bloc ne s'exécute PAS quand tools.php est inclus depuis agent.php.
    $db = new Database();
    $conn = $db->getConnection();

    // Vérification du jeton signé
    $token = $_POST['token'] ?? $_SERVER['HTTP_X_AGENT_TOKEN'] ?? '';
    $payload = agent_token_verify($token, $conn);
    if (!$payload) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Jeton invalide.']); exit; }

    $outil = $_POST['outil'] ?? '';
    $params = json_decode($_POST['params'] ?? '{}', true) ?: [];
    $ctx = ['uid' => (int)$payload['uid'], 'eid' => (int)$payload['eid'], 'role' => $payload['role']];

    $result = agent_run_tool($conn, $outil, $params, $ctx);
    echo json_encode(['ok'=>true,'result'=>$result], JSON_UNESCAPED_UNICODE);
    exit;
}
