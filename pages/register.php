<?php
// pages/register.php — création entreprise + admin (en une transaction)
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        $mat = strtoupper(trim($_POST['matricule_fiscal'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // contrôles
        if (!preg_match('/^[A-Z0-9\-]{6,50}$/', $mat)) {
            $error = 'Matricule fiscal invalide (6 à 50 caractères alphanumériques).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse e-mail invalide.';
        } elseif (strlen($password) < 12) {
            $error = 'Le mot de passe doit contenir au moins 12 caractères.';
        } elseif ($password !== $confirm) {
            $error = 'La confirmation du mot de passe ne correspond pas.';
        } else {
            // unicité matricule + email (entreprise et users)
            $a = $conn->prepare("SELECT id FROM companies WHERE matricule_fiscal = :m OR lower(email) = :e");
            $a->execute([':m' => $mat, ':e' => $email]);
            $b = $conn->prepare("SELECT id FROM users WHERE lower(email) = :e");
            $b->execute([':e' => $email]);
            if ($a->fetchColumn() || $b->fetchColumn()) {
                $error = 'Ce matricule fiscal ou cet email est déjà utilisé.';
            } else {
                $res = registerEntreprise($conn, [
                    'nom_entreprise'  => trim($_POST['nom_entreprise'] ?? ''),
                    'matricule_fiscal'=> $mat,
                    'secteur_activite'=> trim($_POST['secteur_activite'] ?? ''),
                    'nom_admin'       => trim($_POST['nom_admin'] ?? ''),
                    'email'           => $email,
                    'password'        => $password,
                    'telephone'       => $_POST['telephone'] ?? '',
                    'adresse'         => $_POST['adresse'] ?? '',
                ]);
                if ($res['ok']) {
                    $success = "Votre entreprise et votre compte administrateur ont été créés. "
                             . "Un lien d'activation a été envoyé à <strong>$email</strong>. "
                             . "Veuillez consulter votre boîte mail avant de vous connecter.";
                } else {
                    $error = 'Erreur lors de la création : ' . htmlspecialchars($res['error']);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer mon entreprise — Smart Finance Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-page register-page">

    <a href="home.php" class="reg-back"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>

    <div class="reg-layout">

        <!-- ========== PANNEAU GAUCHE : FORMULAIRE ========== -->
        <div class="reg-main">
            <div class="reg-brand">
                <span class="brand-logo"><i class="fas fa-chart-line"></i></span>
                <span class="brand-text">Smart<span>Finance</span>Manager</span>
            </div>

            <div class="reg-head">
                <span class="reg-step"><i class="fas fa-building"></i> ÉTAPE 1 SUR 1</span>
                <h1>Créez votre entreprise</h1>
                <p>Quelques informations pour mettre en place votre espace sécurisé. Votre compte administrateur est créé automatiquement.</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success reg-alert"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <div class="reg-success-actions">
                    <a href="login.php" class="btn btn-primary btn-lg"><i class="fas fa-sign-in-alt"></i> Aller à la connexion</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?><div class="alert alert-danger reg-alert"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

                <form method="POST" class="reg-form">
                    <?= csrf_field() ?>

                    <div class="reg-section-title"><i class="fas fa-building"></i> Informations de l'entreprise</div>
                    <div class="reg-row">
                        <div class="form-group">
                            <label><i class="fas fa-id-card"></i> Matricule fiscal *</label>
                            <input type="text" name="matricule_fiscal" placeholder="Ex : 12345678" value="<?= htmlspecialchars($_POST['matricule_fiscal'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-signature"></i> Nom de l'entreprise *</label>
                            <input type="text" name="nom_entreprise" value="<?= htmlspecialchars($_POST['nom_entreprise'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-industry"></i> Secteur d'activité *</label>
                        <input type="text" name="secteur_activite" placeholder="Ex : Commerce, services, industrie..." value="<?= htmlspecialchars($_POST['secteur_activite'] ?? '') ?>" required>
                    </div>

                    <div class="reg-section-title"><i class="fas fa-user-shield"></i> Compte administrateur</div>
                    <div class="reg-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nom du responsable *</label>
                            <input type="text" name="nom_admin" value="<?= htmlspecialchars($_POST['nom_admin'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email (entreprise & admin) *</label>
                            <input type="email" name="email" placeholder="admin@entreprise.tn" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="reg-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Téléphone</label>
                            <input type="text" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Adresse</label>
                            <input type="text" name="adresse" value="<?= htmlspecialchars($_POST['adresse'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="reg-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Mot de passe * <span class="reg-hint">12 caractères min.</span></label>
                            <input type="password" name="password" minlength="12" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirmer le mot de passe *</label>
                            <input type="password" name="confirm_password" minlength="12" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg reg-submit"><i class="fas fa-rocket"></i> Créer mon entreprise</button>
                    <p class="reg-login-link">Déjà un compte ? <a href="login.php">Se connecter</a></p>
                </form>
            <?php endif; ?>
        </div>

        <!-- ========== PANNEAU DROIT : INFORMATIONS ========== -->
        <aside class="reg-aside">
            <div class="reg-aside-inner">
                <span class="hero-badge"><i class="fas fa-star"></i> Simple · Sécurisé · Multi-entreprises</span>
                <h2>Votre espace financier,<br>prêt en <span>quelques minutes</span></h2>
                <p class="reg-aside-text">En créant votre entreprise, vous obtenez automatiquement un compte administrateur pour gérer votre équipe et vos finances.</p>

                <ul class="reg-benefits">
                    <li><span class="benefit-icon blue"><i class="fas fa-user-shield"></i></span><div><strong>Admin créé automatiquement</strong><small>Aucune étape supplémentaire.</small></div></li>
                    <li><span class="benefit-icon green"><i class="fas fa-envelope-open-text"></i></span><div><strong>Activation par e-mail</strong><small>Un lien sécurisé pour activer votre compte.</small></div></li>
                    <li><span class="benefit-icon purple"><i class="fas fa-layer-group"></i></span><div><strong>Espace 100% isolé</strong><small>Vos données restent privées.</small></div></li>
                    <li><span class="benefit-icon orange"><i class="fas fa-users"></i></span><div><strong>Invitez votre équipe</strong><small>Comptable, secrétaire, employé.</small></div></li>
                </ul>

                <div class="reg-aside-note">
                    <i class="fas fa-shield-alt"></i>
                    <span>Vos données sont protégées et isolées par entreprise.</span>
                </div>
            </div>
        </aside>
    </div>
</body>
</html>
