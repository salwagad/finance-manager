<?php
// includes/alertes.php — Sprint 4 (US 26, 27, 29)
// Génération des alertes (échéance J-3, retard, anomalie de dépense, budget 80/100 %),
// tâche planifiée quotidienne et purge des conversations à 90 jours.
// Toutes les requêtes sont isolées par entreprise_id.

require_once __DIR__ . '/functions.php';

/** Formate un montant en FCFA. */
function alertes_fcfa($n) {
    return number_format((float)$n, 0, ',', ' ') . ' FCFA';
}

/** Insère une alerte sans doublon. Retourne true si une nouvelle alerte a été créée. */
function alertes_ajouter($conn, $eid, $type, $niveau, $titre, $message, $cle, $lien = null) {
    $st = $conn->prepare(
        "INSERT INTO alertes (entreprise_id, type, niveau, titre, message, cle, lien)
         VALUES (:e, :t, :n, :ti, :m, :c, :l)
         ON CONFLICT (entreprise_id, cle) DO NOTHING"
    );
    $st->execute([
        ':e' => (int)$eid, ':t' => $type, ':n' => $niveau,
        ':ti' => $titre, ':m' => $message, ':c' => $cle, ':l' => $lien,
    ]);
    return $st->rowCount() > 0;
}

/**
 * Génère toutes les alertes de l'entreprise :
 *  - échéance à J-3 (une seule fois par facture)
 *  - facture en retard
 *  - dépense anormale (moyenne catégorie + 2 écarts-types, >= 5 dépenses)
 *  - budget à 80 % et 100 % de consommation
 */
function alertes_generer($conn, $eid) {
    $eid = (int)$eid;

    // 1) Échéances J-3 et retards (factures non payées)
    $st = $conn->prepare(
        "SELECT id, fournisseur, montant, date_echeance,
                (CURRENT_DATE - date_echeance) AS jours
         FROM factures
         WHERE entreprise_id = :e AND statut = 'non payé'
           AND date_echeance <= CURRENT_DATE + INTERVAL '3 days'
         ORDER BY date_echeance"
    );
    $st->execute([':e' => $eid]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
        $jours = (int)$f['jours'];
        if ($jours > 0) {
            alertes_ajouter($conn, $eid, 'retard', 'danger',
                'Facture en retard : ' . $f['fournisseur'],
                'La facture de ' . alertes_fcfa($f['montant']) . ' est en retard de ' . $jours . ' jour(s) (échéance du ' . date('d/m/Y', strtotime($f['date_echeance'])) . ').',
                'facture:' . $f['id'] . ':retard',
                'factures.php'
            );
        } elseif ($jours === -3) {
            alertes_ajouter($conn, $eid, 'echeance', 'warning',
                'Échéance proche : ' . $f['fournisseur'],
                'La facture de ' . alertes_fcfa($f['montant']) . ' arrive à échéance dans 3 jours (' . date('d/m/Y', strtotime($f['date_echeance'])) . ').',
                'facture:' . $f['id'] . ':j3',
                'echeances.php'
            );
        }
    }

    // 2) Anomalies de dépenses par catégorie (>= 5 dépenses historiques)
    $st = $conn->prepare(
        "SELECT type FROM depenses WHERE entreprise_id = :e
         GROUP BY type HAVING COUNT(*) >= 5"
    );
    $st->execute([':e' => $eid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $cat) {
        $agg = $conn->prepare(
            "SELECT AVG(montant) AS moy, STDDEV_POP(montant) AS ecart
             FROM depenses WHERE entreprise_id = :e AND type = :t"
        );
        $agg->execute([':e' => $eid, ':t' => $cat]);
        $a = $agg->fetch(PDO::FETCH_ASSOC);
        $seuil = (float)$a['moy'] + 2 * (float)$a['ecart'];
        if ($seuil <= 0) { continue; }
        $deps = $conn->prepare(
            "SELECT id, montant, date FROM depenses
             WHERE entreprise_id = :e AND type = :t AND montant > :s
             ORDER BY date DESC LIMIT 20"
        );
        $deps->execute([':e' => $eid, ':t' => $cat, ':s' => $seuil]);
        foreach ($deps->fetchAll(PDO::FETCH_ASSOC) as $d) {
            alertes_ajouter($conn, $eid, 'anomalie', 'warning',
                'Dépense inhabituelle : ' . $cat,
                'Une dépense de ' . alertes_fcfa($d['montant']) . ' (' . date('d/m/Y', strtotime($d['date'])) . ') dépasse la moyenne de la catégorie « ' . $cat . ' » plus deux écarts-types (' . alertes_fcfa($seuil) . ').',
                'depense:' . $d['id'] . ':anomalie',
                'depenses.php'
            );
        }
    }

    // 3) Budgets : 80 % et 100 % de consommation du mois en cours
    $st = $conn->prepare("SELECT id FROM budgets WHERE entreprise_id = :e");
    $st->execute([':e' => $eid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $bid) {
        alertes_verifier_budget($conn, $eid, (int)$bid);
    }
}

/** Vérifie les seuils 80 % / 100 % d'un budget pour le mois en cours. */
function alertes_verifier_budget($conn, $eid, $budgetId) {
    $st = $conn->prepare("SELECT id, categorie, montant FROM budgets WHERE id = :i AND entreprise_id = :e");
    $st->execute([':i' => (int)$budgetId, ':e' => (int)$eid]);
    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) { return; }

    $conso = $conn->prepare(
        "SELECT COALESCE(SUM(montant),0) FROM depenses
         WHERE entreprise_id = :e AND type = :t
           AND date >= DATE_TRUNC('month', CURRENT_DATE)"
    );
    $conso->execute([':e' => (int)$eid, ':t' => $b['categorie']]);
    $depense = (float)$conso->fetchColumn();
    $budget = (float)$b['montant'];
    if ($budget <= 0) { return; }

    $pct = ($depense / $budget) * 100;
    $mois = date('Y-m');
    $lien = 'budgets.php';

    if ($pct >= 100) {
        alertes_ajouter($conn, $eid, 'budget', 'danger',
            'Budget dépassé : ' . $b['categorie'],
            'Vous avez dépensé ' . alertes_fcfa($depense) . ' sur un budget de ' . alertes_fcfa($budget) . ' (' . round($pct) . ' %) pour « ' . $b['categorie'] . ' ».',
            'budget:' . $b['id'] . ':100:' . $mois, $lien
        );
    } elseif ($pct >= 80) {
        alertes_ajouter($conn, $eid, 'budget', 'warning',
            'Budget bientôt atteint : ' . $b['categorie'],
            'Vous avez dépensé ' . alertes_fcfa($depense) . ' sur un budget de ' . alertes_fcfa($budget) . ' (' . round($pct) . ' %) pour « ' . $b['categorie'] . ' ».',
            'budget:' . $b['id'] . ':80:' . $mois, $lien
        );
    }
}

/** Vérifications immédiates à l'enregistrement d'une dépense (US 26). */
function alertes_verifier_depense($conn, $eid, $depenseId) {
    $eid = (int)$eid;
    $st = $conn->prepare("SELECT id, type, montant, date FROM depenses WHERE id = :i AND entreprise_id = :e");
    $st->execute([':i' => (int)$depenseId, ':e' => $eid]);
    $d = $st->fetch(PDO::FETCH_ASSOC);
    if (!$d) { return; }

    // Anomalie : historique de la catégorie HORS cette dépense, au moins 5 dépenses
    $agg = $conn->prepare(
        "SELECT COUNT(*) AS n, AVG(montant) AS moy, STDDEV_POP(montant) AS ecart
         FROM depenses
         WHERE entreprise_id = :e AND type = :t AND id <> :i"
    );
    $agg->execute([':e' => $eid, ':t' => $d['type'], ':i' => $d['id']]);
    $a = $agg->fetch(PDO::FETCH_ASSOC);
    if ((int)$a['n'] >= 5) {
        $seuil = (float)$a['moy'] + 2 * (float)$a['ecart'];
        if ($seuil > 0 && (float)$d['montant'] > $seuil) {
            alertes_ajouter($conn, $eid, 'anomalie', 'warning',
                'Dépense inhabituelle : ' . $d['type'],
                'Une dépense de ' . alertes_fcfa($d['montant']) . ' dépasse la moyenne de la catégorie plus deux écarts-types (' . alertes_fcfa($seuil) . ').',
                'depense:' . $d['id'] . ':anomalie',
                'depenses.php'
            );
        }
    }

    // Budget de la catégorie
    $b = $conn->prepare("SELECT id FROM budgets WHERE entreprise_id = :e AND categorie = :t");
    $b->execute([':e' => $eid, ':t' => $d['type']]);
    foreach ($b->fetchAll(PDO::FETCH_COLUMN) as $bid) {
        alertes_verifier_budget($conn, $eid, (int)$bid);
    }
}

/** Nombre d'alertes non lues (compteur de la cloche). */
function alertes_compteur_non_lues($conn, $eid) {
    $st = $conn->prepare("SELECT COUNT(*) FROM alertes WHERE entreprise_id = :e AND lu = FALSE");
    $st->execute([':e' => (int)$eid]);
    return (int)$st->fetchColumn();
}

/** Purge des conversations de plus de 90 jours (US 29). */
function alertes_purger_conversations($conn, $eid) {
    $st = $conn->prepare(
        "DELETE FROM conversations
         WHERE entreprise_id = :e AND created_at < NOW() - INTERVAL '90 days'"
    );
    $st->execute([':e' => (int)$eid]);
    return $st->rowCount();
}

/**
 * Tâche planifiée quotidienne : génération des alertes + purge des conversations.
 * S'exécute au maximum une fois par jour et par entreprise.
 */
function alertes_tache_quotidienne($conn, $eid) {
    $eid = (int)$eid;
    if ($eid <= 0) { return; }
    $today = date('Y-m-d');
    try {
        $st = $conn->prepare("SELECT derniere_execution FROM taches_planifiees WHERE entreprise_id = :e AND nom = 'alertes'");
        $st->execute([':e' => $eid]);
        $last = $st->fetchColumn();
        if ($last === $today) { return; }

        alertes_generer($conn, $eid);
        alertes_purger_conversations($conn, $eid);

        $up = $conn->prepare(
            "INSERT INTO taches_planifiees (entreprise_id, nom, derniere_execution)
             VALUES (:e, 'alertes', :d)
             ON CONFLICT (entreprise_id, nom) DO UPDATE SET derniere_execution = :d"
        );
        $up->execute([':e' => $eid, ':d' => $today]);
    } catch (Exception $ex) {
        // ne jamais bloquer l'affichage d'une page à cause de la tâche planifiée
        error_log('alertes_tache_quotidienne : ' . $ex->getMessage());
    }
}
