<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartFinanceManager - Smart Finance Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php if(isset($_SESSION['user_id'])): $appLayout = true; ?>
    <header class="topbar">
        <div class="topbar-brand">
            <i class="fas fa-calculator"></i> SmartFinanceManager
        </div>
        <div class="topbar-user">
            <?php
            $__nbAlertes = 0;
            if (isset($conn) && isLoggedIn() && getEntrepriseId()) {
                try {
                    require_once __DIR__ . '/alertes.php';
                    $__nbAlertes = alertes_compteur_non_lues($conn, getEntrepriseId());
                } catch (Exception $__e) { $__nbAlertes = 0; }
            }
            ?>
            <a href="../pages/alertes.php" class="topbar-bell" title="Alertes">
                <i class="fas fa-bell"></i>
                <?php if ($__nbAlertes > 0): ?><span class="bell-badge"><?php echo $__nbAlertes > 99 ? '99+' : $__nbAlertes; ?></span><?php endif; ?>
            </a>
            <i class="fas fa-building"></i>
            <span><?php echo htmlspecialchars(getEntrepriseNom()); ?></span>
            <span class="role-badge"><?php echo ucfirst($_SESSION['role']); ?></span>
        </div>
    </header>
    <div class="app-body">
        <nav class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="../pages/dashboard.php" class="<?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
                <li><a href="../pages/entreprise.php" class="<?php echo $currentPage == 'entreprise.php' ? 'active' : ''; ?>"><i class="fas fa-building"></i> Mon entreprise</a></li>
                <li><a href="../pages/factures.php" class="<?php echo $currentPage == 'factures.php' ? 'active' : ''; ?>"><i class="fas fa-file-invoice"></i> Factures</a></li>
                <li><a href="../pages/paiements.php" class="<?php echo $currentPage == 'paiements.php' ? 'active' : ''; ?>"><i class="fas fa-money-bill-wave"></i> Paiements</a></li>
                <li><a href="../pages/depenses.php" class="<?php echo $currentPage == 'depenses.php' ? 'active' : ''; ?>"><i class="fas fa-arrow-down"></i> Dépenses</a></li>
                <li><a href="../pages/revenus.php" class="<?php echo $currentPage == 'revenus.php' ? 'active' : ''; ?>"><i class="fas fa-arrow-up"></i> Revenus</a></li>
                <li><a href="../pages/echeances.php" class="<?php echo $currentPage == 'echeances.php' ? 'active' : ''; ?>"><i class="fas fa-clock"></i> Échéances</a></li>
                <li><a href="../pages/scanner.php" class="<?php echo $currentPage == 'scanner.php' ? 'active' : ''; ?>"><i class="fas fa-camera"></i> Scanner</a></li>
                <li><a href="../pages/alertes.php" class="<?php echo $currentPage == 'alertes.php' ? 'active' : ''; ?>"><i class="fas fa-bell"></i> Alertes<?php if ($__nbAlertes > 0): ?> <span class="sidebar-badge"><?php echo $__nbAlertes; ?></span><?php endif; ?></a></li>
                <?php if (hasRole(['admin','comptable'])): ?>
                    <li><a href="../pages/budgets.php" class="<?php echo $currentPage == 'budgets.php' ? 'active' : ''; ?>"><i class="fas fa-wallet"></i> Budgets</a></li>
                <?php endif; ?>
                <li><a href="../pages/assistant.php" class="<?php echo $currentPage == 'assistant.php' ? 'active' : ''; ?>"><i class="fas fa-robot"></i> Assistant IA</a></li>
                <?php if(isAdmin()): ?>
                    <li><a href="../pages/users.php" class="<?php echo $currentPage == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Personnel</a></li>
                    <li><a href="../pages/logs.php" class="<?php echo $currentPage == 'logs.php' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Logs</a></li>
                <?php endif; ?>
            </ul>
            <div class="sidebar-footer">
                <a href="../pages/login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
        <div class="app-content">
            <div class="container">
    <?php else: ?>
    <div class="container">
    <?php endif; ?>
