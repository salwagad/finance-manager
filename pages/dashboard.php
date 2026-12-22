<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();
$eid = getEntrepriseId();

$totalRevenus = getTotalRevenus($conn);
$totalDepenses = getTotalDepenses($conn);
$benefice = $totalRevenus - $totalDepenses;
$facturesNonPayees = getFacturesNonPayees($conn);
$facturesRetard = getFacturesRetard($conn);

// ---- Sprint 4 (US 28) : alertes actives, documents en attente, scans du mois ----
require_once '../includes/alertes.php';
alertes_tache_quotidienne($conn, $eid);
$alertesActives = alertes_compteur_non_lues($conn, $eid);

$documentsEnAttente = 0;
$scansMois = 0;
try {
    if ($conn->query("SELECT to_regclass('public.documents_scannes')")->fetchColumn()) {
        $st = $conn->prepare("SELECT COUNT(*) FROM documents_scannes WHERE entreprise_id=:e AND statut='en_attente'");
        $st->execute([':e' => $eid]);
        $documentsEnAttente = (int)$st->fetchColumn();
        $st = $conn->prepare("SELECT COUNT(*) FROM documents_scannes WHERE entreprise_id=:e AND created_at >= DATE_TRUNC('month', CURRENT_DATE)");
        $st->execute([':e' => $eid]);
        $scansMois = (int)$st->fetchColumn();
    }
} catch (Exception $ex) { $documentsEnAttente = 0; $scansMois = 0; }

// Factures récentes
$stmt = $conn->prepare("SELECT * FROM factures WHERE entreprise_id = :eid ORDER BY created_at DESC LIMIT 6");
$stmt->execute([':eid' => $eid]);
$facturesRecentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- DONNÉES POUR LES GRAPHIQUES ----
// 1. Évolution sur 6 mois (revenus vs dépenses, par date de création)
$moisData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COALESCE(SUM(montant),0) FROM revenus WHERE entreprise_id=:e AND to_char(date,'YYYY-MM')=:m");
    $stmt->execute([':e'=>$eid, ':m'=>$m]);
    $rev = (float)$stmt->fetchColumn();
    $stmt = $conn->prepare("SELECT COALESCE(SUM(montant),0) FROM depenses WHERE entreprise_id=:e AND to_char(date,'YYYY-MM')=:m");
    $stmt->execute([':e'=>$eid, ':m'=>$m]);
    $dep = (float)$stmt->fetchColumn();
    $moisData[] = ['label'=>$label, 'revenus'=>$rev, 'depenses'=>$dep];
}

// 2. Répartition des dépenses par type/catégorie
$stmt = $conn->prepare("SELECT type, SUM(montant) as total FROM depenses WHERE entreprise_id=:e GROUP BY type ORDER BY total DESC LIMIT 6");
$stmt->execute([':e'=>$eid]);
$depenseCats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Statut des factures (payées / non payées)
$stmt = $conn->prepare("SELECT statut, COUNT(*) as nb FROM factures WHERE entreprise_id=:e GROUP BY statut");
$stmt->execute([':e'=>$eid]);
$statutRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$statutData = ['payé'=>0, 'non payé'=>0];
foreach ($statutRows as $r) { $statutData[$r['statut']] = (int)$r['nb']; }

// 4. topped fournisseurs (montant total par fournisseur)
$stmt = $conn->prepare("SELECT fournisseur, SUM(montant) as total FROM factures WHERE entreprise_id=:e GROUP BY fournisseur ORDER BY total DESC LIMIT 5");
$stmt->execute([':e'=>$eid]);
$topFournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// encoder pour JS
$chartMoisLabels = json_encode(array_column($moisData, 'label'));
$chartMoisRevenus = json_encode(array_column($moisData, 'revenus'));
$chartMoisDepenses = json_encode(array_column($moisData, 'depenses'));
$chartDepLabels = json_encode(array_column($depenseCats, 'type'));
$chartDepValues = json_encode(array_map('floatval', array_column($depenseCats, 'total')));
$chartStatut = json_encode([$statutData['payé'], $statutData['non payé']]);

include '../includes/header.php';
?>

<!-- En-tête -->
<div class="page-head dash-head">
    <div class="page-head-icon"><i class="fas fa-chart-pie"></i></div>
    <div>
        <h1>Tableau de bord</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> <?php echo date('d/m/Y'); ?></p>
    </div>
    <div class="dash-head-actions">
        <a href="factures.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Nouvelle facture</a>
    </div>
</div>

<!-- Alertes -->
<?php if ($facturesRetard > 0): ?>
<div class="dash-alert"><i class="fas fa-exclamation-triangle"></i> Vous avez <strong><?php echo $facturesRetard; ?> facture(s) en retard</strong>. <a href="echeances.php">Consulter les échéances →</a></div>
<?php endif; ?>

<!-- KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card kpi-revenus">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-arrow-up"></i></span><span class="kpi-trend up"><i class="fas fa-chart-line"></i> Revenus</span></div>
        <div class="kpi-value"><?php echo number_format($totalRevenus, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Total des revenus</div>
    </div>
    <div class="kpi-card kpi-depenses">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-arrow-down"></i></span><span class="kpi-trend down"><i class="fas fa-chart-line"></i> Dépenses</span></div>
        <div class="kpi-value"><?php echo number_format($totalDepenses, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Total des dépenses</div>
    </div>
    <div class="kpi-card kpi-benefice">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-wallet"></i></span><span class="kpi-trend"><i class="fas fa-balance-scale"></i> Résultat</span></div>
        <div class="kpi-value <?php echo $benefice >= 0 ? 'pos' : 'neg'; ?>"><?php echo number_format($benefice, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Bénéfice net</div>
    </div>
    <div class="kpi-card kpi-factures">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-file-invoice"></i></span><span class="kpi-trend"><i class="fas fa-clock"></i> En attente</span></div>
        <div class="kpi-value"><?php echo $facturesNonPayees; ?></div>
        <div class="kpi-label">Factures non payées</div>
    </div>
    <div class="kpi-card kpi-retard">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-exclamation-triangle"></i></span><span class="kpi-trend"><i class="fas fa-calendar-times"></i> Alertes</span></div>
        <div class="kpi-value"><?php echo $facturesRetard; ?></div>
        <div class="kpi-label">Factures en retard</div>
    </div>
    <div class="kpi-card kpi-alertes">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-bell"></i></span><span class="kpi-trend"><i class="fas fa-envelope-open"></i> Alertes</span></div>
        <div class="kpi-value"><?php echo $alertesActives; ?></div>
        <div class="kpi-label"><a href="alertes.php">Alertes actives →</a></div>
    </div>
    <div class="kpi-card kpi-documents">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-file-alt"></i></span><span class="kpi-trend"><i class="fas fa-hourglass-half"></i> Documents</span></div>
        <div class="kpi-value"><?php echo $documentsEnAttente; ?></div>
        <div class="kpi-label">Documents en attente</div>
    </div>
    <div class="kpi-card kpi-scans">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-camera"></i></span><span class="kpi-trend"><i class="fas fa-calendar"></i> Scans</span></div>
        <div class="kpi-value"><?php echo $scansMois; ?></div>
        <div class="kpi-label">Scans du mois</div>
    </div>
</div>

<!-- Graphiques -->
<div class="chart-grid">
    <div class="chart-card chart-wide">
        <div class="chart-card-head"><div><h3><i class="fas fa-chart-area"></i> Évolution financière</h3><p>Revenus et dépenses sur les 6 derniers mois</p></div></div>
        <div class="chart-wrap"><canvas id="chartEvolution"></canvas></div>
    </div>
    <div class="chart-card">
        <div class="chart-card-head"><div><h3><i class="fas fa-chart-doughnut"></i> Statut des factures</h3><p>Répartition payées / non payées</p></div></div>
        <div class="chart-wrap small"><canvas id="chartStatut"></canvas></div>
    </div>
    <div class="chart-card">
        <div class="chart-card-head"><div><h3><i class="fas fa-chart-bar"></i> Dépenses par catégorie</h3><p>Répartition des sorties d'argent</p></div></div>
        <div class="chart-wrap small"><canvas id="chartDepenses"></canvas></div>
    </div>
</div>

<!-- Factures récentes + Top fournisseurs -->
<div class="bottom-grid">
    <div class="table-container recent-card">
        <h2><i class="fas fa-history"></i> Factures récentes</h2>
        <div class="table-responsive">
        <table class="table dash-table">
            <thead><tr><th>Fournisseur</th><th>Montant</th><th>Échéance</th><th>Statut</th></tr></thead>
            <tbody>
            <?php if(empty($facturesRecentes)): ?>
                <tr><td colspan="4" class="empty-row"><i class="fas fa-inbox"></i> Aucune facture pour le moment</td></tr>
            <?php endif; ?>
            <?php foreach($facturesRecentes as $facture): ?>
            <tr>
                <td><strong><i class="fas fa-store" style="color:#667eea;margin-right:5px;"></i><?php echo htmlspecialchars($facture['fournisseur']); ?></strong></td>
                <td class="amount-cell"><?php echo number_format($facture['montant'], 0, ',', ' '); ?> <small>FCFA</small></td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_echeance'])); ?></td>
                <td><span class="badge <?php echo $facture['statut']=='payé'?'badge-success':'badge-danger'; ?>"><i class="fas fa-<?php echo $facture['statut']=='payé'?'check-circle':'hourglass-half'; ?>"></i> <?php echo $facture['statut']; ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <div class="table-container top-card">
        <h2><i class="fas fa-crown"></i> Principaux fournisseurs</h2>
        <?php if(empty($topFournisseurs)): ?>
            <div class="empty-row"><i class="fas fa-inbox"></i> Aucune donnée</div>
        <?php else: ?>
        <ul class="top-list">
            <?php $max = !empty($topFournisseurs) ? (float)$topFournisseurs[0]['total'] : 1; foreach($topFournisseurs as $i=>$t): ?>
            <li>
                <span class="top-rank <?php echo $i==0?'gold':($i==1?'silver':($i==2?'bronze':'')); ?>"><?php echo $i+1; ?></span>
                <div class="top-info">
                    <div class="top-name"><?php echo htmlspecialchars($t['fournisseur']); ?></div>
                    <div class="top-bar"><span style="width:<?php echo ($t['total']/$max)*100; ?>%"></span></div>
                </div>
                <span class="top-amount"><?php echo number_format($t['total'],0,',',' '); ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const labelsMois = <?php echo $chartMoisLabels; ?>;
const revData = <?php echo $chartMoisRevenus; ?>;
const depData = <?php echo $chartMoisDepenses; ?>;
const statutData = <?php echo $chartStatut; ?>;
const depLabels = <?php echo $chartDepLabels; ?>;
const depValues = <?php echo $chartDepValues; ?>;

const colors = { primary:'#667eea', secondary:'#764ba2', green:'#27ae60', red:'#e74c3c', orange:'#f39c12', purple:'#9b59b6', teal:'#1abc9c', blue:'#3498db' };

if (document.getElementById('chartEvolution')) {
  new Chart(document.getElementById('chartEvolution'), {
    type: 'line',
    data: {
      labels: labelsMois,
      datasets: [
        { label:'Revenus', data:revData, borderColor:colors.green, backgroundColor:'rgba(39,174,96,0.12)', fill:true, tension:0.4, pointBackgroundColor:colors.green, pointRadius:4, pointHoverRadius:6, borderWidth:3 },
        { label:'Dépenses', data:depData, borderColor:colors.red, backgroundColor:'rgba(231,76,60,0.10)', fill:true, tension:0.4, pointBackgroundColor:colors.red, pointRadius:4, pointHoverRadius:6, borderWidth:3 }
      ]
    },
    options: {
      responsive:true, maintainAspectRatio:false,
      interaction:{ mode:'index', intersect:false },
      plugins:{ legend:{ position:'top', labels:{ usePointStyle:true, padding:20, font:{family:'Calibri',size:13} } },
                tooltip:{ callbacks:{ label:(c)=> ' '+c.dataset.label+' : '+new Intl.NumberFormat('fr-FR').format(c.parsed.y)+' FCFA' } } },
      scales:{ y:{ beginAtZero:true, grid:{ color:'#eef1f8' }, ticks:{ callback:(v)=> new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v) } },
               x:{ grid:{ display:false } } }
    }
  });
}

if (document.getElementById('chartStatut')) {
  new Chart(document.getElementById('chartStatut'), {
    type:'doughnut',
    data:{ labels:['Payées','Non payées'], datasets:[{ data:statutData, backgroundColor:[colors.green,colors.red], borderWidth:0, hoverOffset:8 }] },
    options:{ responsive:true, maintainAspectRatio:false, cutout:'72%',
      plugins:{ legend:{ position:'bottom', labels:{ usePointStyle:true, padding:16, font:{family:'Calibri',size:12} } } } }
  });
}

if (document.getElementById('chartDepenses') && depValues.length) {
  const palette=[colors.primary,colors.orange,colors.purple,colors.teal,colors.blue,colors.red];
  new Chart(document.getElementById('chartDepenses'), {
    type:'bar',
    data:{ labels:depLabels, datasets:[{ data:depValues, backgroundColor:palette, borderRadius:8, barPercentage:0.6 }] },
    options:{ responsive:true, maintainAspectRatio:false,
      plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label:(c)=> ' '+new Intl.NumberFormat('fr-FR').format(c.parsed.y)+' FCFA' } } },
      scales:{ y:{ beginAtZero:true, grid:{color:'#eef1f8'}, ticks:{ callback:(v)=> new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v) } }, x:{grid:{display:false}} }
    }
  });
}
</script>

<?php include '../includes/footer.php'; ?>
