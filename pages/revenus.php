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
    $sql = "INSERT INTO revenus (montant, date, description, user_id, entreprise_id) 
            VALUES (:montant, :date, :description, :user_id, :entreprise_id)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':montant' => $_POST['montant'],
        ':date' => $_POST['date'],
        ':description' => !empty($_POST['description']) ? $_POST['description'] : null,
        ':user_id' => $_SESSION['user_id'],
        ':entreprise_id' => getEntrepriseId()
    ]);
    logAction($conn, $_SESSION['user_id'], 'Ajout revenu', $_SERVER['REMOTE_ADDR']);
    $success = "Revenu ajouté avec succès";
}

// Modifier un revenu
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("UPDATE revenus SET montant = :montant, date = :date, description = :description WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([
        ':montant' => $_POST['montant'],
        ':date' => $_POST['date'],
        ':description' => !empty($_POST['description']) ? $_POST['description'] : null,
        ':id' => $id,
        ':eid' => getEntrepriseId()
    ]);
    logAction($conn, $_SESSION['user_id'], 'Modification revenu #' . $id, $_SERVER['REMOTE_ADDR']);
    $success = "Revenu modifié avec succès";
}

// Supprimer un revenu
if(isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM revenus WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => (int)$_GET['delete'], ':eid' => getEntrepriseId()]);
    logAction($conn, $_SESSION['user_id'], 'Suppression revenu #' . (int)$_GET['delete'], $_SERVER['REMOTE_ADDR']);
    $success = "Revenu supprimé";
}

// Revenu à modifier
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = false;
$form = ['montant' => '', 'date' => '', 'description' => ''];
if($editId) {
    $stmt = $conn->prepare("SELECT * FROM revenus WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => $editId, ':eid' => getEntrepriseId()]);
    $revenuEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    if($revenuEdit) {
        $editing = true;
        $form = $revenuEdit;
    } else {
        redirect('revenus.php');
    }
}

$stmt = $conn->prepare("SELECT r.*, u.nom as utilisateur FROM revenus r 
                      LEFT JOIN users u ON r.user_id = u.id 
                      WHERE r.entreprise_id = :eid
                      ORDER BY r.date DESC");
$stmt->execute([':eid' => getEntrepriseId()]);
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
    <h2><?php echo $editing ? 'Modifier le revenu' : '<i class="fas fa-plus-circle"></i> Ajouter un revenu'; ?></h2>
    <form method="POST">
        <?php if($editing): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$revenuEdit['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>
        <div class="form-group">
            <label>Montant</label>
            <input type="number" name="montant" step="0.01" value="<?php echo htmlspecialchars($form['montant']); ?>" required>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($form['date']); ?>" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?php echo htmlspecialchars($form['description'] ?? ''); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $editing ? 'Enregistrer' : 'Ajouter'; ?></button>
        <?php if($editing): ?>
            <a href="revenus.php" class="btn btn-danger">Annuler</a>
        <?php endif; ?>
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
                <td>
                    <a href="revenus.php?edit=<?php echo $r['id']; ?>" class="btn btn-warning btn-sm" title="Modifier">Modifier</a>
                    <a href="revenus.php?delete=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm delete-btn">Supprimer</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
