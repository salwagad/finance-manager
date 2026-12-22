<?php
// pages/alertes.php — Sprint 4 (US 26) : alertes intelligentes avec statut lu / non lu
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/alertes.php';

if (!isLoggedIn()) { redirect('login.php'); }

$db = new Database();
$conn = $db->getConnection();
$eid = getEntrepriseId();

// Tâche planifiée quotidienne (génération + purge des conversations à 90 jours)
alertes_tache_quotidienne($conn, $eid);

// ----- Actions -----
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $message = "Session expirée. Veuillez réessayer.";
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'tout_lu') {
            $conn->prepare("UPDATE alertes SET lu = TRUE WHERE entreprise_id = :e AND lu = FALSE")->execute([':e' => $eid]);
            $message = "Toutes les alertes ont été marquées comme lues.";
        } elseif ($action === 'marquer' && $id) {
            $conn->prepare("UPDATE alertes SET lu = TRUE WHERE id = :i AND entreprise_id = :e")->execute([':i' => $id, ':e' => $eid]);
            $message = "Alerte marquée comme lue.";
        } elseif ($action === 'nonlu' && $id) {
            $conn->prepare("UPDATE alertes SET lu = FALSE WHERE id = :i AND entreprise_id = :e")->execute([':i' => $id, ':e' => $eid]);
            $message = "Alerte marquée comme non lue.";
        } elseif ($action === 'supprimer' && $id) {
            $conn->prepare("DELETE FROM alertes WHERE id = :i AND entreprise_id = :e")->execute([':i' => $id, ':e' => $eid]);
            $message = "Alerte supprimée.";
        }
    }
}

// ----- Filtres -----
$etat = $_GET['etat'] ?? 'toutes';
$type = $_GET['type'] ?? 'toutes';
$where = "entreprise_id = :e";
$args = [':e' => $eid];
if ($etat === 'non_lues') { $where .= " AND lu = FALSE"; }
elseif ($etat === 'lues') { $where .= " AND lu = TRUE"; }
if (in_array($type, ['echeance', 'retard', 'anomalie', 'budget'], true)) { $where .= " AND type = :t"; $args[':t'] = $type; }

$st = $conn->prepare("SELECT * FROM alertes WHERE $where ORDER BY lu ASC, created_at DESC LIMIT 200");
$st->execute($args);
$liste = $st->fetchAll(PDO::FETCH_ASSOC);

// ----- Compteurs -----
$nonLues = alertes_compteur_non_lues($conn, $eid);
$st = $conn->prepare("SELECT type, COUNT(*) AS nb FROM alertes WHERE entreprise_id = :e GROUP BY type");
$st->execute([':e' => $eid]);
$parType = ['echeance' => 0, 'retard' => 0, 'anomalie' => 0, 'budget' => 0];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $parType[$r['type']] = (int)$r['nb']; }
$total = array_sum($parType);

$icones = ['echeance' => 'fa-clock', 'retard' => 'fa-calendar-times', 'anomalie' => 'fa-chart-line', 'budget' => 'fa-wallet'];
$libelles = ['echeance' => 'Échéance proche', 'retard' => 'Retard', 'anomalie' => 'Dépense inhabituelle', 'budget' => 'Budget'];

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon ia"><i class="fas fa-bell"></i></div>
    <div>
        <h1>Alertes</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> échéances, retards, dépenses inhabituelles et budgets</p>
    </div>
    <div class="dash-head-actions">
        <?php if ($nonLues > 0): ?>
        <form method="POST" class="inline-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="tout_lu">
            <button class="btn btn-primary btn-sm"><i class="fas fa-check-double"></i> Tout marquer comme lu</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- KPI -->
<div class="kpi-grid alertes-kpi">
    <div class="kpi-card kpi-retard">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-bell"></i></span><span class="kpi-trend"><i class="fas fa-envelope-open"></i> Non lues</span></div>
        <div class="kpi-value"><?php echo $nonLues; ?></div>
        <div class="kpi-label">Alertes non lues</div>
    </div>
    <div class="kpi-card kpi-factures">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-clock"></i></span><span class="kpi-trend">Échéance</span></div>
        <div class="kpi-value"><?php echo $parType['echeance']; ?></div>
        <div class="kpi-label">Échéances proches (J-3)</div>
    </div>
    <div class="kpi-card kpi-retard">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-calendar-times"></i></span><span class="kpi-trend">Retard</span></div>
        <div class="kpi-value"><?php echo $parType['retard']; ?></div>
        <div class="kpi-label">Factures en retard</div>
    </div>
    <div class="kpi-card kpi-benefice">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-chart-line"></i></span><span class="kpi-trend">Anomalies</span></div>
        <div class="kpi-value"><?php echo $parType['anomalie']; ?></div>
        <div class="kpi-label">Dépenses inhabituelles</div>
    </div>
    <div class="kpi-card kpi-revenus">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-wallet"></i></span><span class="kpi-trend">Budgets</span></div>
        <div class="kpi-value"><?php echo $parType['budget']; ?></div>
        <div class="kpi-label">Alertes de budget</div>
    </div>
</div>

<!-- Filtres -->
<div class="alertes-toolbar">
    <div class="alertes-tabs">
        <a href="alertes.php?etat=toutes&type=<?php echo $type; ?>" class="<?php echo $etat === 'toutes' ? 'active' : ''; ?>">Toutes <span><?php echo $total; ?></span></a>
        <a href="alertes.php?etat=non_lues&type=<?php echo $type; ?>" class="<?php echo $etat === 'non_lues' ? 'active' : ''; ?>">Non lues <span><?php echo $nonLues; ?></span></a>
        <a href="alertes.php?etat=lues&type=<?php echo $type; ?>" class="<?php echo $etat === 'lues' ? 'active' : ''; ?>">Lues</a>
    </div>
    <div class="alertes-chips">
        <a href="alertes.php?etat=<?php echo $etat; ?>&type=toutes" class="chip <?php echo $type === 'toutes' ? 'active' : ''; ?>">Tous les types</a>
        <?php foreach ($libelles as $k => $lib): ?>
        <a href="alertes.php?etat=<?php echo $etat; ?>&type=<?php echo $k; ?>" class="chip <?php echo $type === $k ? 'active' : ''; ?>"><i class="fas <?php echo $icones[$k]; ?>"></i> <?php echo $lib; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Liste -->
<div class="alertes-list">
    <?php if (empty($liste)): ?>
        <div class="alertes-empty">
            <i class="fas fa-check-circle"></i>
            <h3>Aucune alerte</h3>
            <p>Votre entreprise est à jour : aucune échéance proche, aucun retard, aucune dépense inhabituelle, aucun budget dépassé.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($liste as $a): ?>
    <div class="alerte-card alerte-<?php echo $a['type']; ?> <?php echo $a['lu'] ? 'lue' : 'non-lue'; ?>">
        <div class="alerte-icon"><i class="fas <?php echo $icones[$a['type']]; ?>"></i></div>
        <div class="alerte-body">
            <div class="alerte-head">
                <strong><?php echo htmlspecialchars($a['titre']); ?></strong>
                <span class="badge badge-<?php echo $a['niveau'] === 'danger' ? 'danger' : ($a['niveau'] === 'warning' ? 'warning' : 'primary'); ?>"><?php echo $libelles[$a['type']]; ?></span>
                <?php if (!$a['lu']): ?><span class="alerte-dot" title="Non lue"></span><?php endif; ?>
            </div>
            <p><?php echo htmlspecialchars($a['message']); ?></p>
            <small><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($a['created_at'])); ?>
                <?php if (!empty($a['lien'])): ?> · <a href="<?php echo htmlspecialchars($a['lien']); ?>">Voir →</a><?php endif; ?>
            </small>
        </div>
        <div class="alerte-actions">
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                <?php if ($a['lu']): ?>
                    <input type="hidden" name="action" value="nonlu">
                    <button class="btn btn-outline btn-sm" title="Marquer non lue"><i class="fas fa-envelope"></i></button>
                <?php else: ?>
                    <input type="hidden" name="action" value="marquer">
                    <button class="btn btn-success btn-sm" title="Marquer lue"><i class="fas fa-check"></i></button>
                <?php endif; ?>
            </form>
            <form method="POST" onsubmit="return confirm('Supprimer cette alerte ?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                <input type="hidden" name="action" value="supprimer">
                <button class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>
