<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

// Marquer une facture comme payée (lien depuis factures.php)
if(isset($_GET['marquer_paye'])) {
    $id = (int)$_GET['marquer_paye'];
    $stmt = $conn->prepare("UPDATE factures SET statut = 'payé', updated_at = CURRENT_TIMESTAMP WHERE id = :id");
    $stmt->execute([':id' => $id]);
    logAction($conn, $_SESSION['user_id'], 'Paiement facture #' . $id, $_SERVER['REMOTE_ADDR']);
    $success = "Facture #$id marquée comme payée";
}

// Enregistrer un paiement détaillé (type, n° chèque / traite)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'payer') {
    $id = (int)$_POST['facture_id'];
    $sql = "UPDATE factures SET statut = 'payé', type_paiement = :type_paiement,
            numero_cheque = :numero_cheque, numero_traite = :numero_traite, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':type_paiement' => $_POST['type_paiement'],
        ':numero_cheque' => !empty($_POST['numero_cheque']) ? $_POST['numero_cheque'] : null,
        ':numero_traite' => !empty($_POST['numero_traite']) ? $_POST['numero_traite'] : null,
        ':id' => $id
    ]);
    logAction($conn, $_SESSION['user_id'], 'Paiement détaillé facture #' . $id, $_SERVER['REMOTE_ADDR']);
    $success = "Paiement enregistré pour la facture #$id";
}

// Facture sélectionnée pour paiement détaillé
$factureSelectionnee = null;
if(isset($_GET['facture_id'])) {
    $stmt = $conn->prepare("SELECT * FROM factures WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['facture_id']]);
    $factureSelectionnee = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer toutes les factures
$stmt = $conn->query("SELECT f.*, u.nom as utilisateur FROM factures f 
                      LEFT JOIN users u ON f.user_id = u.id 
                      ORDER BY f.date_echeance ASC");
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

$payees = array_filter($factures, function($f) { return $f['statut'] == 'payé'; });
$nonPayees = array_filter($factures, function($f) { return $f['statut'] != 'payé'; });

include '../includes/header.php';
?>

<h1>Gestion des Paiements</h1>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($factureSelectionnee): ?>
<div class="table-container">
    <h2>Enregistrer le paiement - <?php echo htmlspecialchars($factureSelectionnee['fournisseur']); ?></h2>
    <p>Montant : <strong><?php echo number_format($factureSelectionnee['montant'], 0, ',', ' '); ?> FCFA</strong></p>
    <form method="POST">
        <input type="hidden" name="action" value="payer">
        <input type="hidden" name="facture_id" value="<?php echo $factureSelectionnee['id']; ?>">
        <div class="form-group">
            <label>Type de paiement</label>
            <select name="type_paiement" required>
                <option value="espèces">Espèces</option>
                <option value="chèque">Chèque</option>
                <option value="traite">Traite</option>
            </select>
        </div>
        <div class="form-group">
            <label>Numéro de chèque</label>
            <input type="text" name="numero_cheque">
        </div>
        <div class="form-group">
            <label>Numéro de traite</label>
            <input type="text" name="numero_traite">
        </div>
        <button type="submit" class="btn btn-success">Encaisser</button>
        <a href="paiements.php" class="btn btn-danger">Annuler</a>
    </form>
</div>
<?php endif; ?>

<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-info">
            <h3>Paiements effectués</h3>
            <p><?php echo count($payees); ?></p>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <h3>En attente</h3>
            <p><?php echo count($nonPayees); ?></p>
        </div>
    </div>
</div>

<div class="table-container">
    <h2>Factures en attente de paiement</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Échéance</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($nonPayees as $f): ?>
            <tr>
                <td><?php echo $f['id']; ?></td>
                <td><?php echo htmlspecialchars($f['fournisseur']); ?></td>
                <td><?php echo number_format($f['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($f['date_echeance'])); ?></td>
                <td><a href="paiements.php?facture_id=<?php echo $f['id']; ?>" class="btn btn-primary btn-sm">Payer</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="table-container">
    <h2>Paiements effectués</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Type</th>
                <th>N° chèque</th>
                <th>N° traite</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($payees as $f): ?>
            <tr>
                <td><?php echo $f['id']; ?></td>
                <td><?php echo htmlspecialchars($f['fournisseur']); ?></td>
                <td><?php echo number_format($f['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo $f['type_paiement']; ?></td>
                <td><?php echo $f['numero_cheque']; ?></td>
                <td><?php echo $f['numero_traite']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
