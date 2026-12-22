<?php
// pages/users.php — gestion du personnel de l'entreprise courante (invitations)
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) { redirect('login.php'); }
if (!isAdmin()) { redirect('dashboard.php'); }

$db = new Database();
$conn = $db->getConnection();
$cid = getEntrepriseId();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'invite') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée.';
    } else {
        $res = inviteUser($conn, strtolower(trim($_POST['email'] ?? '')), $_POST['role'] ?? '', trim($_POST['nom'] ?? ''));
        if ($res['ok']) { $success = "Invitation envoyée à " . htmlspecialchars($_POST['email']) . "."; }
        else { $error = $res['error']; }
    }
}

if (isset($_GET['remove'])) {
    $uid = (int)$_GET['remove'];
    if ($uid != $_SESSION['user_id']) {
        $st = $conn->prepare("DELETE FROM company_users WHERE user_id=:u AND company_id=:c AND role<>'admin'");
        $st->execute([':u' => $uid, ':c' => $cid]);
        logAction($conn, $_SESSION['user_id'], 'Retrait membre #' . $uid, $_SERVER['REMOTE_ADDR']);
        $success = 'Membre retiré de l’entreprise.';
    } else {
        $error = 'Vous ne pouvez pas retirer votre propre compte.';
    }
}

$st = $conn->prepare("SELECT u.id, u.nom, u.email, u.statut, cu.role, cu.created_at
                      FROM company_users cu JOIN users u ON u.id=cu.user_id
                      WHERE cu.company_id=:c ORDER BY cu.id");
$st->execute([':c' => $cid]);
$members = $st->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>
<!-- En-tête de page -->
<div class="page-head users-head">
    <div class="page-head-icon"><i class="fas fa-users"></i></div>
    <div>
        <h1>Gestion du personnel</h1>
        <p><i class="fas fa-building"></i> <?= htmlspecialchars(getEntrepriseNom()) ?> <span class="dot-sep">•</span> espace isolé des autres entreprises</p>
    </div>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

<!-- Statistiques rapides -->
<div class="users-stats">
    <div class="ustat">
        <span class="ustat-icon blue"><i class="fas fa-users"></i></span>
        <div><strong><?= count($members) ?></strong><small>Membres de l'équipe</small></div>
    </div>
    <div class="ustat">
        <span class="ustat-icon purple"><i class="fas fa-user-shield"></i></span>
        <div><strong><?= count(array_filter($members, fn($m) => $m['role'] === 'admin')) ?></strong><small>Administrateurs</small></div>
    </div>
    <div class="ustat">
        <span class="ustat-icon green"><i class="fas fa-check-circle"></i></span>
        <div><strong><?= count(array_filter($members, fn($m) => $m['statut'] === 'active')) ?></strong><small>Comptes actifs</small></div>
    </div>
</div>

<div class="users-grid">

    <!-- Formulaire d'invitation -->
    <div class="table-container invite-card">
        <h2><i class="fas fa-paper-plane"></i> Inviter un collaborateur</h2>
        <p class="invite-intro">Le collaborateur recevra un e-mail avec un lien pour choisir son mot de passe.</p>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="invite">
            <div class="form-group"><label><i class="fas fa-user"></i> Nom complet</label><input type="text" name="nom" placeholder="Ex : Marie Dupont" required></div>
            <div class="form-group"><label><i class="fas fa-envelope"></i> Adresse e-mail</label><input type="email" name="email" placeholder="marie@entreprise.tn" required></div>
            <div class="form-group">
                <label><i class="fas fa-user-tag"></i> Rôle dans l'entreprise</label>
                <select name="role">
                    <option value="comptable">Comptable — gestion financière complète</option>
                    <option value="secretaire">Secrétaire — saisie et consultation</option>
                    <option value="employe">Employé — accès limité</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary invite-submit"><i class="fas fa-paper-plane"></i> Envoyer l'invitation</button>
        </form>
        <div class="invite-note"><i class="fas fa-info-circle"></i> Chaque membre est rattaché à cette entreprise uniquement.</div>
    </div>

    <!-- Liste des membres -->
    <div class="table-container members-card">
        <h2><i class="fas fa-id-card"></i> Membres de l'équipe <span class="count-pill"><?= count($members) ?></span></h2>
        <div class="table-responsive">
            <table class="table members-table">
                <thead><tr><th>Membre</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <?php
                        $roleColors = ['admin' => 'gold', 'comptable' => 'blue', 'secretaire' => 'purple', 'employe' => 'gray'];
                        $rc = $roleColors[$m['role']] ?? 'gray';
                        $initials = strtoupper(mb_substr($m['nom'], 0, 1));
                    ?>
                    <tr>
                        <td>
                            <div class="member-cell">
                                <span class="member-avatar <?= $rc ?>"><?= htmlspecialchars($initials) ?></span>
                                <div><strong><?= htmlspecialchars($m['nom']) ?></strong><small>#<?= $m['id'] ?></small></div>
                            </div>
                        </td>
                        <td class="member-email"><?= htmlspecialchars($m['email']) ?></td>
                        <td><span class="role-badge <?= $rc ?>"><i class="fas fa-user-tag"></i> <?= htmlspecialchars($m['role']) ?></span></td>
                        <td><span class="status-badge <?= $m['statut'] === 'active' ? 'ok' : 'pending' ?>"><span class="status-dot"></span> <?= htmlspecialchars($m['statut']) ?></span></td>
                        <td>
                            <?php if ($m['role'] !== 'admin' && $m['id'] != $_SESSION['user_id']): ?>
                                <a href="users.php?remove=<?= $m['id'] ?>" class="btn btn-danger btn-sm delete-btn" title="Retirer ce membre"><i class="fas fa-user-minus"></i> Retirer</a>
                            <?php else: ?>
                                <span class="no-action" title="Compte protégé"><i class="fas fa-lock"></i></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
