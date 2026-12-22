<?php
// pages/login.php — connexion des PERSONNES uniquement (plus d'onglet Entreprise)
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$db = new Database();
$conn = $db->getConnection();

if (isset($_GET['logout'])) { logout(); }

$error = '';
$notice = $_GET['msg'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        if (authenticate($conn, $email, $password)) {
            redirect('dashboard.php');
        } else {
            // distinguer un compte en attente d'activation (sans révéler le mot de passe)
            $st = $conn->prepare("SELECT 1 FROM users WHERE lower(email)=:e AND statut='en_attente'");
            $st->execute([':e' => $email]);
            $error = $st->fetchColumn()
                ? "Votre compte n'est pas encore activé. Vérifiez votre e-mail (lien d'activation ou d'invitation)."
                : 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Smart Finance Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-page login-page">

    <a href="home.php" class="reg-back"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>

    <div class="reg-layout">

        <!-- ========== PANNEAU GAUCHE : CONNEXION ========== -->
        <div class="reg-main">
            <div class="reg-brand">
                <span class="brand-logo"><i class="fas fa-chart-line"></i></span>
                <span class="brand-text">Smart<span>Finance</span>Manager</span>
            </div>

            <div class="reg-head">
                <span class="reg-step"><i class="fas fa-sign-in-alt"></i> ACCÈS À VOTRE ESPACE</span>
                <h1>Bon retour 👋</h1>
                <p>Connectez-vous avec votre compte personnel pour accéder à votre espace financier sécurisé.</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger reg-alert"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            <?php if ($notice === 'activated'): ?><div class="alert alert-success reg-alert"><i class="fas fa-check-circle"></i> Compte activé avec succès. Connectez-vous.</div><?php endif; ?>
            <?php if ($notice === 'password_set'): ?><div class="alert alert-success reg-alert"><i class="fas fa-check-circle"></i> Mot de passe enregistré. Connectez-vous.</div><?php endif; ?>

            <form method="POST" class="reg-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Adresse e-mail</label>
                    <input type="email" name="email" placeholder="admin@entreprise.tn" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Mot de passe</label>
                    <input type="password" name="password" placeholder="Votre mot de passe" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg reg-submit"><i class="fas fa-sign-in-alt"></i> Se connecter</button>
            </form>

            <div class="login-divider"><span>ou</span></div>
            <p class="reg-login-link">Pas encore de compte ? <a href="register.php"><i class="fas fa-building"></i> Créer mon entreprise</a></p>
        </div>

        <!-- ========== PANNEAU DROIT :Informations ========== -->
        <aside class="reg-aside login-aside">
            <div class="reg-aside-inner">
                <span class="hero-badge"><i class="fas fa-shield-alt"></i> Espace sécurisé & isolé</span>
                <h2>Vos finances,<br>toujours sous <span>contrôle</span></h2>
                <p class="reg-aside-text">Retrouvez vos factures, paiements, dépenses et échéances dans un tableau de bord clair, accessible uniquement à votre équipe.</p>

                <ul class="reg-benefits">
                    <li><span class="benefit-icon blue"><i class="fas fa-chart-pie"></i></span><div><strong>Tableau de bord complet</strong><small>Vision instantanée de votre activité.</small></div></li>
                    <li><span class="benefit-icon green"><i class="fas fa-lock"></i></span><div><strong>Données isolées</strong><small>Chaque entreprise a son espace.</small></div></li>
                    <li><span class="benefit-icon purple"><i class="fas fa-users"></i></span><div><strong>Accès par rôle</strong><small>Admin, comptable, secrétaire, employé.</small></div></li>
                </ul>

                <div class="reg-aside-note">
                    <i class="fas fa-info-circle"></i>
                    <span>Compte non activé ? Consultez votre e-mail pour le lien d'activation ou d'invitation.</span>
                </div>
            </div>
        </aside>
    </div>
</body>
</html>
