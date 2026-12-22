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
    $stmt = $conn->prepare("UPDATE factures SET statut = 'payé', updated_at = CURRENT_TIMESTAMP WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => $id, ':eid' => getEntrepriseId()]);
    logAction($conn, $_SESSION['user_id'], 'Paiement facture #' . $id, $_SERVER['REMOTE_ADDR']);
    if(isset($_GET['retour']) && $_GET['retour'] == 'factures') {
        $tab = isset($_GET['tab']) ? '&tab=' . urlencode($_GET['tab']) : '';
        redirect('factures.php?msg=paid' . $tab);
    }
    $success = "Facture #$id marquée comme payée";
}

// Enregistrer un paiement détaillé (type, n° chèque / traite)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'payer') {
    $id = (int)$_POST['facture_id'];
    $sql = "UPDATE factures SET statut = 'payé', type_paiement = :type_paiement,
            numero_cheque = :numero_cheque, numero_traite = :numero_traite, numero_effet = :numero_effet, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND entreprise_id = :eid";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':type_paiement' => $_POST['type_paiement'],
        ':numero_cheque' => !empty($_POST['numero_cheque']) ? $_POST['numero_cheque'] : null,
        ':numero_traite' => !empty($_POST['numero_traite']) ? $_POST['numero_traite'] : null,
        ':numero_effet' => !empty($_POST['numero_effet']) ? $_POST['numero_effet'] : null,
        ':id' => $id,
        ':eid' => getEntrepriseId()
    ]);
    logAction($conn, $_SESSION['user_id'], 'Paiement détaillé facture #' . $id, $_SERVER['REMOTE_ADDR']);
    $success = "Paiement enregistré pour la facture #$id";
}

// Facture sélectionnée pour paiement détaillé
$factureSelectionnee = null;
if(isset($_GET['facture_id'])) {
    $stmt = $conn->prepare("SELECT * FROM factures WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => (int)$_GET['facture_id'], ':eid' => getEntrepriseId()]);
    $factureSelectionnee = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer toutes les factures
$stmt = $conn->prepare("SELECT f.*, u.nom as utilisateur FROM factures f 
                      LEFT JOIN users u ON f.user_id = u.id 
                      WHERE f.entreprise_id = :eid
                      ORDER BY f.date_echeance ASC");
$stmt->execute([':eid' => getEntrepriseId()]);
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

$payees = array_filter($factures, function($f) { return $f['statut'] == 'payé'; });
$nonPayees = array_filter($factures, function($f) { return $f['statut'] != 'payé'; });

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon green"><i class="fas fa-money-bill-wave"></i></div>
    <div>
        <h1>Gestion des Paiements</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> encaissements et suivi des règlements</p>
    </div>
</div>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>

<?php if($factureSelectionnee): ?>
<div class="table-container">
    <h2><i class="fas fa-cash-register"></i> Enregistrer le paiement — <?php echo htmlspecialchars($factureSelectionnee['fournisseur']); ?></h2>
    <div class="pay-amount"><i class="fas fa-coins"></i> Montant à encaisser : <strong><?php echo number_format($factureSelectionnee['montant'], 0, ',', ' '); ?> FCFA</strong></div>
    <form method="POST">
        <input type="hidden" name="action" value="payer">
        <input type="hidden" name="facture_id" value="<?php echo $factureSelectionnee['id']; ?>">
        <div class="form-group">
            <label><i class="fas fa-credit-card"></i> Type de paiement</label>
            <select name="type_paiement" id="typePaiementPay" onchange="toggleNumPay()" required>
                <option value="espèces">Espèces</option>
                <option value="chèque">Chèque</option>
                <option value="traite">Traite</option>
                <option value="effet">Effet</option>
            </select>
        </div>
        <div class="form-group num-group" id="pay_chéque" style="display:none;">
            <label><i class="fas fa-hashtag"></i> Numéro de chèque</label>
            <input type="text" name="numero_cheque">
        </div>
        <div class="form-group num-group" id="pay_traite" style="display:none;">
            <label><i class="fas fa-hashtag"></i> Numéro de traite</label>
            <input type="text" name="numero_traite">
        </div>
        <div class="form-group num-group" id="pay_effet" style="display:none;">
            <label><i class="fas fa-hashtag"></i> Numéro d'effet</label>
            <input type="text" name="numero_effet">
        </div>
        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Encaisser</button>
        <a href="paiements.php" class="btn btn-danger"><i class="fas fa-times"></i> Annuler</a>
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
    <h2><i class="fas fa-hourglass-half" style="color:#e67e22;"></i> Factures en attente de paiement <span class="count-pill"><?php echo count($nonPayees); ?></span></h2>
    <div class="table-responsive"><table class="table pay-table">
        <thead>
            <tr>
                <th>#</th>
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
                <td class="amount-cell"><?php echo number_format($f['montant'], 0, ',', ' '); ?> <small>FCFA</small></td>
                <td><?php echo date('d/m/Y', strtotime($f['date_echeance'])); ?></td>
                <td><a href="paiements.php?facture_id=<?php echo $f['id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-hand-holding-usd"></i> Payer</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<div class="table-container">
    <h2><i class="fas fa-check-circle" style="color:#27ae60;"></i> Paiements effectués <span class="count-pill"><?php echo count($payees); ?></span></h2>
    <div class="table-responsive"><table class="table pay-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Type</th>
                <th>N° chèque</th>
                <th>N° traite</th>
                <th>N° effet</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($payees as $f): ?>
            <tr>
                <td><?php echo $f['id']; ?></td>
                <td><?php echo htmlspecialchars($f['fournisseur']); ?></td>
                <td class="amount-cell"><?php echo number_format($f['montant'], 0, ',', ' '); ?> <small>FCFA</small></td>
                <td><?php echo $f['type_paiement']; ?></td>
                <td><?php echo $f['numero_cheque']; ?></td>
                <td><?php echo $f['numero_traite']; ?></td>
                <td><?php echo $f['numero_effet'] ?? ''; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<script>
function toggleNumPay() {
    const type = document.getElementById('typePaiementPay').value;
    const mappings = { 'chèque': 'pay_chéque', 'traite': 'pay_traite', 'effet': 'pay_effet' };
    ['pay_chéque', 'pay_traite', 'pay_effet'].forEach(id => {
        const el = document.getElementById(id);
        const isVisible = mappings[type] === id;
        el.style.display = isVisible ? 'block' : 'none';
        const input = el.querySelector('input');
        if(isVisible) { input.setAttribute('required', 'required'); }
        else { input.removeAttribute('required'); }
    });
}
toggleNumPay();
</script>

<?php include '../includes/footer.php'; ?>
