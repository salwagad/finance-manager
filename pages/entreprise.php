<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isset($_SESSION['entreprise_id'])) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();
$eid = getEntrepriseId();
$isAdmin = isLoggedIn() && isAdmin();  // plus de connexion "entreprise" : seul l'admin gère

// Mettre à jour les informations de l'entreprise
if($_SERVER['REQUEST_METHOD'] == 'POST' && $isAdmin && isset($_POST['action']) && $_POST['action'] == 'update') {
    $stmt = $conn->prepare("UPDATE companies SET nom = :nom, telephone = :telephone, adresse = :adresse WHERE id = :id");
    $stmt->execute([
        ':nom' => $_POST['nom'],
        ':telephone' => !empty($_POST['telephone']) ? $_POST['telephone'] : null,
        ':adresse' => !empty($_POST['adresse']) ? $_POST['adresse'] : null,
        ':id' => $eid
    ]);
    $_SESSION['entreprise_nom'] = $_POST['nom'];
    if(isset($_SESSION['user_id'])) {
        logAction($conn, $_SESSION['user_id'], 'Modification infos entreprise', $_SERVER['REMOTE_ADDR']);
    }
    $success = "Informations de l'entreprise mises à jour";
}

// Récupérer les informations de l'entreprise
$stmt = $conn->prepare("SELECT * FROM companies WHERE id = :id");
$stmt->execute([':id' => $eid]);
$entreprise = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer l'équipe
$stmt = $conn->prepare("SELECT u.id, u.nom, u.email, cu.role, cu.created_at FROM company_users cu JOIN users u ON u.id = cu.user_id WHERE cu.company_id = :eid ORDER BY cu.id");
$stmt->execute([':eid' => $eid]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?><?php include '../includes/header.php'; ?>

<!-- En-tête de page -->
<div class="page-head">
    <div class="page-head-icon"><i class="fas fa-building"></i></div>
    <div>
        <h1>Mon entreprise</h1>
        <p><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($entreprise['matricule_fiscal']); ?> <span class="dot-sep">•</span> <?php echo htmlspecialchars($entreprise['secteur_activite'] ?? 'Secteur non renseigné'); ?></p>
    </div>
</div>

<?php if($isAdmin): ?>
    <div class="alert alert-success"><i class="fas fa-info-circle"></i> Espace entreprise : vous gérez les informations de votre société. Votre équipe se connecte avec son propre compte personnel.</div>
<?php endif; ?>
<?php if(isset($success)): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>

<!-- Statistiques -->
<div class="users-stats">
    <div class="ustat">
        <span class="ustat-icon blue"><i class="fas fa-building"></i></span>
        <div><strong style="font-size:16px;"><?php echo htmlspecialchars($entreprise['nom']); ?></strong><small>Entreprise</small></div>
    </div>
    <div class="ustat">
        <span class="ustat-icon green"><i class="fas fa-users"></i></span>
        <div><strong><?php echo count($users); ?></strong><small>Membres de l'équipe</small></div>
    </div>
    <div class="ustat">
        <span class="ustat-icon purple"><i class="fas fa-user-shield"></i></span>
        <div><strong style="font-size:15px;">4</strong><small>Rôles disponibles</small></div>
    </div>
</div>

<?php if($isAdmin): ?>
<div class="table-container">
    <h2><i class="fas fa-edit"></i> Informations de l'entreprise</h2>
    <form method="POST" class="reg-form">
        <input type="hidden" name="action" value="update">
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-building"></i> Nom de l'entreprise</label>
                <input type="text" name="nom" value="<?php echo htmlspecialchars($entreprise['nom']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email (non modifiable)</label>
                <input type="email" value="<?php echo htmlspecialchars($entreprise['email']); ?>" disabled>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Téléphone</label>
                <input type="text" name="telephone" value="<?php echo htmlspecialchars($entreprise['telephone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Adresse</label>
                <input type="text" name="adresse" value="<?php echo htmlspecialchars($entreprise['adresse'] ?? ''); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer les modifications</button>
    </form>
</div>
<?php endif; ?>

<div class="table-container">
    <h2><i class="fas fa-id-card"></i> Équipe de l'entreprise <span class="count-pill"><?php echo count($users); ?></span></h2>
    <div class="table-responsive">
        <table class="table members-table">
            <thead>
                <tr><th>Membre</th><th>Email</th><th>Rôle</th><th>Membre depuis</th></tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <?php
                    $roleColors = ['admin'=>'gold', 'comptable'=>'blue', 'secretaire'=>'purple', 'employe'=>'gray'];
                    $rc = $roleColors[$u['role']] ?? 'gray';
                    $initials = strtoupper(mb_substr($u['nom'], 0, 1));
                ?>
                <tr>
                    <td>
                        <div class="member-cell">
                            <span class="member-avatar <?php echo $rc; ?>"><?php echo htmlspecialchars($initials); ?></span>
                            <div><strong><?php echo htmlspecialchars($u['nom']); ?></strong></div>
                        </div>
                    </td>
                    <td class="member-email"><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><span class="role-badge <?php echo $rc; ?>"><i class="fas fa-user-tag"></i> <?php echo htmlspecialchars($u['role']); ?></span></td>
                    <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if(isLoggedIn() && isAdmin()): ?>
        <p class="auth-link" style="text-align:left;"><a href="users.php"><i class="fas fa-user-plus"></i> Gérer mon équipe (inviter comptable / secrétaire / employé)</a></p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
