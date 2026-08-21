<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

// Ajouter un revenu
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $sql = "INSERT INTO revenus (montant, date, description, user_id) 
            VALUES (:montant, :date, :description, :user_id)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':montant' => $_POST['montant'],
        ':date' => $_POST['date'],
        ':description' => !empty($_POST['description']) ? $_POST['description'] : null,
        ':user_id' => $_SESSION['user_id']
    ]);
    logAction($conn, $_SESSION['user_id'], 'Ajout revenu', $_SERVER['REMOTE_ADDR']);
    $success = "Revenu ajouté avec succès";
}

// Supprimer un revenu
if(isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM revenus WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['delete']]);
    logAction($conn, $_SESSION['user_id'], 'Suppression revenu #' . (int)$_GET['delete'], $_SERVER['REMOTE_ADDR']);
    $success = "Revenu supprimé";
}

$stmt = $conn->query("SELECT r.*, u.nom as utilisateur FROM revenus r 
                      LEFT JOIN users u ON r.user_id = u.id 
                      ORDER BY r.date DESC");
$revenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRevenus = getTotalRevenus($conn);

include '../includes/header.php';
?>

<h1>Gestion des Revenus</h1>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-info">
            <h3>Total revenus</h3>
            <p class="profit"><?php echo number_format($totalRevenus, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
</div>

<div class="table-container">
    <h2>Ajouter un revenu</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Montant</label>
            <input type="number" name="montant" step="0.01" required>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Ajouter</button>
    </form>
</div>

<div class="table-container">
    <h2>Liste des revenus</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Montant</th>
                <th>Date</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($revenus as $r): ?>
            <tr>
                <td><?php echo $r['id']; ?></td>
                <td><?php echo number_format($r['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($r['date'])); ?></td>
                <td><?php echo htmlspecialchars($r['description']); ?></td>
                <td><a href="revenus.php?delete=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm delete-btn">Supprimer</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
