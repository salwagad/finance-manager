<?php
// pages/accept_invitation.php — le collaborateur choisit son mot de passe
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/tokens.php';

$db = new Database();
$conn = $db->getConnection();
$token = $_GET['token'] ?? '';
$inv = $token ? verifyToken($conn, 'invitations', $token) : false;
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $inv) {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée.';
    } else {
        $p = $_POST['password'] ?? '';
        $c = $_POST['confirm_password'] ?? '';
        if (strlen($p) < 12) { $error = 'Le mot de passe doit contenir au moins 12 caractères.'; }
        elseif ($p !== $c) { $error = 'Les deux mots de passe ne correspondent pas.'; }
        elseif (acceptInvitation($conn, $token, $p)) { $done = true; }
        else { $error = "Impossible d'accepter l'invitation."; }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accepter l'invitation — SmartFinanceManager</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="auth-page">
<div class="auth-container"><div class="auth-box">
    <h1><i class="fas fa-calculator"></i> SmartFinanceManager</h1>
    <h2>Accepter l'invitation</h2>
    <?php if ($done): ?>
        <div class="alert alert-success">Votre mot de passe est enregistré. Vous pouvez vous connecter.</div>
        <p class="auth-link"><a href="login.php">Se connecter</a></p>
    <?php elseif (!$inv): ?>
        <div class="alert alert-danger">Ce lien d'invitation est invalide ou a expiré.</div>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <p>Vous êtes invité avec le rôle <strong><?= htmlspecialchars($inv['role']) ?></strong>.</p>
        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group"><label>Nouveau mot de passe (12 caractères min.)</label><input type="password" name="password" minlength="12" required></div>
            <div class="form-group"><label>Confirmer le mot de passe</label><input type="password" name="confirm_password" minlength="12" required></div>
            <button type="submit" class="btn btn-primary">Valider mon mot de passe</button>
        </form>
    <?php endif; ?>
</div></div>
</body>
</html>
