<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT f.* FROM factures f 
                      WHERE f.entreprise_id = :eid AND f.statut = 'non payé' 
                      ORDER BY f.date_echeance ASC");
$stmt->execute([':eid' => getEntrepriseId()]);
$echeances = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$totalAttente = 0;
$totalRetard = 0;
foreach($echeances as $e) {
    if($e['date_echeance'] < $today) {
        $totalRetard += $e['montant'];
    } else {
        $totalAttente += $e['montant'];
    }
}

include '../includes/header.php';
?>

<h1>Échéances</h1>

<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <h3>Total en attente</h3>
            <p><?php echo number_format($totalAttente, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
            <h3>Total en retard</h3>
            <p class="loss"><?php echo number_format($totalRetard, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
</div>

<div class="table-container">
    <h2>Factures non payées</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Date facture</th>
                <th>Échéance</th>
                <th>Retard</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($echeances as $e): ?>
            <?php 
                $retard = (strtotime($today) - strtotime($e['date_echeance'])) / 86400;
                $enRetard = $retard > 0;
            ?>
            <tr>
                <td><?php echo $e['id']; ?></td>
                <td><?php echo htmlspecialchars($e['fournisseur']); ?></td>
                <td><?php echo number_format($e['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($e['date_facture'])); ?></td>
                <td><?php echo date('d/m/Y', strtotime($e['date_echeance'])); ?></td>
                <td><?php echo $enRetard ? floor($retard) . ' jours' : '-'; ?></td>
                <td>
                    <span class="badge <?php echo $enRetard ? 'badge-danger' : 'badge-warning'; ?>">
                        <?php echo $enRetard ? 'En retard' : 'À venir'; ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
