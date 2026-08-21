<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

$totalRevenus = getTotalRevenus($conn);
$totalDepenses = getTotalDepenses($conn);
$benefice = $totalRevenus - $totalDepenses;
$facturesNonPayees = getFacturesNonPayees($conn);
$facturesRetard = getFacturesRetard($conn);

// Récupérer les factures récentes
$stmt = $conn->query("SELECT * FROM factures ORDER BY created_at DESC LIMIT 5");
$facturesRecentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h1>Dashboard</h1>
<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-info">
            <h3>Revenus</h3>
            <p><?php echo number_format($totalRevenus, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-info">
            <h3>Dépenses</h3>
            <p><?php echo number_format($totalDepenses, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
        <div class="stat-info">
            <h3>Bénéfice</h3>
            <p class="<?php echo $benefice >= 0 ? 'profit' : 'loss'; ?>">
                <?php echo number_format($benefice, 0, ',', ' '); ?> FCFA
            </p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
        <div class="stat-info">
            <h3>Factures non payées</h3>
            <p><?php echo $facturesNonPayees; ?></p>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3>Factures en retard</h3>
            <p><?php echo $facturesRetard; ?></p>
        </div>
    </div>
</div>

<div class="recent-factures">
    <h2>Factures récentes</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Date échéance</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($facturesRecentes as $facture): ?>
            <tr>
                <td><?php echo htmlspecialchars($facture['fournisseur']); ?></td>
                <td><?php echo number_format($facture['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_echeance'])); ?></td>
                <td>
                    <span class="badge <?php echo $facture['statut'] == 'payé' ? 'badge-success' : 'badge-danger'; ?>">
                        <?php echo $facture['statut']; ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
