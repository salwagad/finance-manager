<?php
// pages/activate.php — activation du compte entreprise via le lien e-mail
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$db = new Database();
$conn = $db->getConnection();
$ok = false;
$msg = '';

$token = $_GET['token'] ?? '';
if ($token) {
    $ok = activateAccount($conn, $token);
    $msg = $ok
        ? "Votre compte est activé. Vous pouvez maintenant vous connecter."
        : "Ce lien d'activation est invalide ou a expiré.";
} else {
    $msg = "Lien d'activation manquant.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Activation — SmartFinanceManager</title>
<link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="auth-page">
<div class="auth-container"><div class="auth-box">
    <h1><i class="fas fa-calculator"></i> SmartFinanceManager</h1>
    <h2>Activation du compte</h2>
    <div class="alert <?= $ok ? 'alert-success' : 'alert-danger' ?>"><?= $msg ?></div>
    <p class="auth-link"><a href="login.php">Aller à la connexion</a></p>
</div></div>
</body>
</html>
