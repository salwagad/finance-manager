<?php
// includes/agent_intent.php — moteur d'intentions local (mode hybride)
// Comprend une question en français et détermine quel(s) outil(s) appeler.

/** Analyse la question et retourne ['outils'=>[...], 'reponse_intro'=>string]. */
function agent_detect_intent($question) {
    $q = mb_strtolower(trim($question));
    $outils = [];
    $params = [];

    // Période
    $periode = 'tous';
    if (preg_match('/(ce mois|ce mois-ci|mois en cours|mois dernier)/u', $q)) { $periode = 'mois'; }
    elseif (preg_match('/(trimestre|3 derniers mois)/u', $q)) { $periode = 'trimestre'; }

    // Statut facture
    $statut = null;
    if (preg_match('/non pay/u', $q)) { $statut = 'non payé'; }
    elseif (preg_match('/payée|payees|payé/u', $q)) { $statut = 'payé'; }

    // Montant
    $montant = null;
    if (preg_match('/(\d[\d\s]*)\s*(fcfa|francs?)?/u', $q, $m)) {
        $v = (float)str_replace(' ', '', $m[1]);
        if ($v >= 100) { $montant = $v; }
    }

    // Intention : résumé
    if (preg_match('/(résumé|resume|synthèse|synthese|bilan|vue d.ensemble|comment va mon entreprise|situation)/u', $q)) {
        return ['outils'=>[['nom'=>'resumer_financier','params'=>[]]], 'intro'=>'Voici votre situation financière :'];
    }

    // ⚠ Ordre important : les intentions SPECIFIQUES avant les générales.

    // Intention : ECRITURE - ajouter une dépense (testé avant "dépenses" général)
    if (preg_match('/(ajoute|ajouter|créer|creer|enregistrer|nouvelle dépense).*(dépense|depense)/u', $q)) {
        $p = ['type'=>'Divers','description'=>mb_substr($question,0,150)];
        if ($montant) $p['montant'] = $montant;
        if (preg_match('/(bureau|transport|fourniture|loyer|repas|carburant)/u', $q, $t)) { $p['type'] = ucfirst($t[1]); }
        return ['outils'=>[['nom'=>'creer_depense','params'=>$p]], 'intro'=>'Action proposée :'];
    }
    // Intention : ECRITURE - marquer payé (jamais pour « non payée » / « impayée » = consultation)
    if (!preg_match('/(non pay|impay)/u', $q)
        && preg_match('/(marque|marquer|passer).*(payé|paye)|facture.*payée/u', $q)) {
        return ['outils'=>[['nom'=>'marquer_facture_payee','params'=>[]]], 'intro'=>'Action proposée :'];
    }

    // Intention : dépenses par catégorie / répartition
    if (preg_match('/(catégorie|categorie|réparti|reparti|type de dépense|ou vont mes dépenses|depenses par type)/u', $q)) {
        return ['outils'=>[['nom'=>'depenses_par_categorie','params'=>['periode'=>$periode]]], 'intro'=>'Répartition de vos dépenses :'];
    }

    // Intention : retard
    if (preg_match('/(retard|en retard|échéance dépassée|echeance depassee|impayé|impaye)/u', $q)) {
        return ['outils'=>[['nom'=>'factures_en_retard','params'=>[]]], 'intro'=>'Voici les factures en retard :'];
    }

    // Intention : prévisions / trésorerie
    if (preg_match('/(prévision|prevision|trésorerie|tresorerie|prévoir|prochaine échéance|avenir)/u', $q)) {
        return ['outils'=>[['nom'=>'previsions_tresorerie','params'=>[]]], 'intro'=>'Projection de trésorerie :'];
    }

    // Intention : comparer
    if (preg_match('/(comparer|compare|comparaison|écart|ecart|évolution|evolution|par rapport)/u', $q)) {
        return ['outils'=>[['nom'=>'comparer_periodes','params'=>[]]], 'intro'=>'Comparaison des périodes :'];
    }

    // Intention : dépenses (totales)
    if (preg_match('/(dépense|depense|sortie d.argent|mes dépenses)/u', $q)) {
        return ['outils'=>[['nom'=>'get_totaux','params'=>['periode'=>$periode]]], 'intro'=>'Voici vos dépenses et revenus :'];
    }

    // Intention : revenus / bénéfice / totaux
    if (preg_match('/(revenu|recette|chiffre d.affaires|bénéfice|benefice|résultat|resultat|totaux|total|combien|gain|argent)/u', $q)) {
        return ['outils'=>[['nom'=>'get_totaux','params'=>['periode'=>$periode]]], 'intro'=>'Voici vos indicateurs :'];
    }

    // Intention : factures (liste)
    if (preg_match('/(facture|factures|client|fournisseur)/u', $q)) {
        $p = ['periode'=>$periode];
        if ($statut) $p['statut'] = $statut;
        if ($montant) $p['montant'] = $montant;
        return ['outils'=>[['nom'=>'lister_factures','params'=>$p]], 'intro'=>'Voici les factures correspondantes :'];
    }

    // Par défaut : résumé
    return ['outils'=>[['nom'=>'resumer_financier','params'=>[]]], 'intro'=>'Je ne suis pas sûr d\'avoir compris, voici un résumé de vos finances :'];
}

/** Suggestions de questions affichées dans l'interface. */
function agent_suggestions() {
    return [
        'Quel est mon chiffre d\'affaires ce mois ?',
        'Quelles factures sont en retard ?',
        'Résume-moi ma situation financière',
        'Comment se répartissent mes dépenses ?',
        'Quelles sont mes prévisions de trésorerie ?',
    ];
}
