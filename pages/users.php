<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

if(!isAdmin()) {
    redirect('dashboard.php');
}

$db = new Database();
$conn = $db->getConnection();

// Créer un utilisateur
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $check = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $check->execute([':email' => $_POST['email']]);
    if($check->rowCount() > 0) {
        $error = "Cet email est déjà utilisé";
    } else {
        registerUser($conn, $_POST['nom'], $_POST['email'], $_POST['password'], $_POST['role']);
        logAction($conn, $_SESSION['user_id'], 'Création utilisateur ' . $_POST['email'], $_SERVER['REMOTE_ADDR']);
        $success = "Utilisateur créé avec succès";
    }
}

// Supprimer un utilisateur
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if($id != $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        logAction($conn, $_SESSION['user_id'], 'Suppression utilisateur #' . $id, $_SERVER['REMOTE_ADDR']);
        $success = "Utilisateur supprimé";
    } else {
        $error = "Vous ne pouvez pas supprimer votre propre compte";
    }
}

$stmt = $conn->query("SELECT id, nom, email, role, created_at FROM users ORDER BY id");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h1>Gestion des Utilisateurs</h1>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>
<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="table-container">
    <h2>Ajouter un utilisateur</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Nom complet</label>
            <input type="text" name="nom" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Rôle</label>
            <select name="role">
                <option value="assistante">Assistante</option>
                <option value="comptable">Comptable</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Créer</button>
    </form>
</div>

<div class="table-container">
    <h2>Liste des utilisateurs</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Créé le</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($users as $u): ?>
            <tr>
                <td><?php echo $u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['nom']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><span class="badge badge-warning"><?php echo $u['role']; ?></span></td>
                <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                <td>
                    <?php if($u['id'] != $_SESSION['user_id']): ?>
                    <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm delete-btn">Supprimer</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
