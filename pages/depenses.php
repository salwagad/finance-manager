<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/alertes.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

// Ajouter une dépense
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $sql = "INSERT INTO depenses (type, montant, date, description, user_id, entreprise_id) 
            VALUES (:type, :montant, :date, :description, :user_id, :entreprise_id)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':type' => $_POST['type'],
        ':montant' => $_POST['montant'],
        ':date' => $_POST['date'],
        ':description' => !empty($_POST['description']) ? $_POST['description'] : null,
        ':user_id' => $_SESSION['user_id'],
        ':entreprise_id' => getEntrepriseId()
    ]);
    $nouvelleDepense = (int)$conn->lastInsertId();
    logAction($conn, $_SESSION['user_id'], 'Ajout dépense', $_SERVER['REMOTE_ADDR']);
    alertes_verifier_depense($conn, getEntrepriseId(), $nouvelleDepense);
    $success = "Dépense ajoutée avec succès";
}

// Modifier une dépense
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("UPDATE depenses SET type = :type, montant = :montant, date = :date, description = :description WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([
        ':type' => $_POST['type'],
        ':montant' => $_POST['montant'],
        ':date' => $_POST['date'],
        ':description' => !empty($_POST['description']) ? $_POST['description'] : null,
        ':id' => $id,
        ':eid' => getEntrepriseId()
    ]);
    logAction($conn, $_SESSION['user_id'], 'Modification dépense #' . $id, $_SERVER['REMOTE_ADDR']);
    $success = "Dépense modifiée avec succès";
}

// Supprimer une dépense
if(isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM depenses WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => (int)$_GET['delete'], ':eid' => getEntrepriseId()]);
    logAction($conn, $_SESSION['user_id'], 'Suppression dépense #' . (int)$_GET['delete'], $_SERVER['REMOTE_ADDR']);
    $success = "Dépense supprimée";
}

// Dépense à modifier
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = false;
$form = ['type' => '', 'montant' => '', 'date' => '', 'description' => ''];
if($editId) {
    $stmt = $conn->prepare("SELECT * FROM depenses WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => $editId, ':eid' => getEntrepriseId()]);
    $depenseEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    if($depenseEdit) {
        $editing = true;
        $form = $depenseEdit;
    } else {
        redirect('depenses.php');
    }
}

$stmt = $conn->prepare("SELECT d.*, u.nom as utilisateur FROM depenses d 
                      LEFT JOIN users u ON d.user_id = u.id 
                      WHERE d.entreprise_id = :eid
                      ORDER BY d.date DESC");
$stmt->execute([':eid' => getEntrepriseId()]);
$depenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalDepenses = getTotalDepenses($conn);

include '../includes/header.php';
?>

<h1>Gestion des Dépenses</h1>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-info">
            <h3>Total dépenses</h3>
            <p class="loss"><?php echo number_format($totalDepenses, 0, ',', ' '); ?> FCFA</p>
        </div>
    </div>
</div>

<div class="table-container">
    <h2><?php echo $editing ? 'Modifier la dépense' : '<i class="fas fa-plus-circle"></i> Ajouter une dépense'; ?></h2>
    <form method="POST">
        <?php if($editing): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$depenseEdit['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>
        <div class="form-group">
            <label>Type</label>
            <input type="text" name="type" value="<?php echo htmlspecialchars($form['type']); ?>" placeholder="Ex : bureau, transport..." required>
        </div>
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
            <a href="depenses.php" class="btn btn-danger">Annuler</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-container">
    <h2>Liste des dépenses</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Montant</th>
                <th>Date</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($depenses as $d): ?>
            <tr>
                <td><?php echo $d['id']; ?></td>
                <td><?php echo htmlspecialchars($d['type']); ?></td>
                <td><?php echo number_format($d['montant'], 0, ',', ' '); ?> FCFA</td>
                <td><?php echo date('d/m/Y', strtotime($d['date'])); ?></td>
                <td><?php echo htmlspecialchars($d['description']); ?></td>
                <td>
                    <a href="depenses.php?edit=<?php echo $d['id']; ?>" class="btn btn-warning btn-sm" title="Modifier">Modifier</a>
                    <a href="depenses.php?delete=<?php echo $d['id']; ?>" class="btn btn-danger btn-sm delete-btn">Supprimer</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
