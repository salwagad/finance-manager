<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

// Ajouter une facture
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if($_POST['action'] == 'add') {
        $sql = "INSERT INTO factures (fournisseur, montant, date_facture, type_paiement, statut, date_echeance, user_id) 
                VALUES (:fournisseur, :montant, :date_facture, :type_paiement, :statut, :date_echeance, :user_id)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':fournisseur' => $_POST['fournisseur'],
            ':montant' => $_POST['montant'],
            ':date_facture' => $_POST['date_facture'],
            ':type_paiement' => $_POST['type_paiement'],
            ':statut' => 'non payé',
            ':date_echeance' => $_POST['date_echeance'],
            ':user_id' => $_SESSION['user_id']
        ]);
        logAction($conn, $_SESSION['user_id'], 'Ajout facture', $_SERVER['REMOTE_ADDR']);
        $success = "Facture ajoutée avec succès";
    }
}

// Récupérer les factures
$search = $_GET['search'] ?? '';
$sql = "SELECT f.*, u.nom as utilisateur FROM factures f 
        LEFT JOIN users u ON f.user_id = u.id";
if($search) {
    $sql .= " WHERE f.fournisseur LIKE :search OR f.type_paiement LIKE :search";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':search' => '%' . $search . '%']);
} else {
    $stmt = $conn->query($sql);
}
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h1>Gestion des Factures</h1>

<div class="form-container">
    <h2>Ajouter une facture</h2>
    <form method="POST" class="form-inline">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <input type="text" name="fournisseur" placeholder="Fournisseur" required>
            </div>
            <div class="form-group">
                <input type="number" name="montant" placeholder="Montant" step="0.01" required>
            </div>
            <div class="form-group">
                <input type="date" name="date_facture" required>
            </div>
            <div class="form-group">
                <select name="type_paiement" required>
                    <option value="espèces">Espèces</option>
                    <option value="chèque">Chèque</option>
                    <option value="traite">Traite</option>
                </select>
            </div>
            <div class="form-group">
                <input type="date" name="date_echeance" required>
            </div>
            <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
    </form>
</div>

<div class="table-container">
    <div class="table-toolbar">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
            <button onclick="searchFactures()" class="btn btn-primary"><i class="fas fa-search"></i></button>
        </div>
        <div class="filter-box">
            <select id="filterSelect">
                <option value="all">Tous les statuts</option>
                <option value="payé">Payé</option>
                <option value="non payé">Non payé</option>
            </select>
        </div>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Date facture</th>
                <th>Type paiement</th>
                <th>Échéance</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($factures as $facture): ?>
            <tr>
                <td><?php echo $facture['id']; ?></td>
                <td><?php echo htmlspecialchars($facture['fournisseur']); ?></td>
                <td><?php echo number_format($facture['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_facture'])); ?></td>
                <td><?php echo $facture['type_paiement']; ?></td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_echeance'])); ?></td>
                <td>
                    <span class="badge <?php echo $facture['statut'] == 'payé' ? 'badge-success' : 'badge-danger'; ?>">
                        <?php echo $facture['statut']; ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-success btn-sm" onclick="marquerPaye(<?php echo $facture['id']; ?>)">
                        <i class="fas fa-check"></i>
                    </button>
                    <a href="paiements.php?facture_id=<?php echo $facture['id']; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-money-bill"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function searchFactures() {
    const search = document.getElementById('searchInput').value;
    window.location.href = 'factures.php?search=' + encodeURIComponent(search);
}

function marquerPaye(id) {
    if(confirm('Marquer cette facture comme payée ?')) {
        window.location.href = 'paiements.php?marquer_paye=' + id;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
