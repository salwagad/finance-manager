<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Finance Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php if(isset($_SESSION['user_id'])): ?>
    <nav class="navbar">
        <div class="nav-brand">
            <i class="fas fa-calculator"></i>
            Smart Finance Manager
        </div>
        <ul class="nav-menu">
            <li><a href="../pages/dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="../pages/factures.php"><i class="fas fa-file-invoice"></i> Factures</a></li>
            <li><a href="../pages/paiements.php"><i class="fas fa-money-bill-wave"></i> Paiements</a></li>
            <li><a href="../pages/depenses.php"><i class="fas fa-arrow-down"></i> Dépenses</a></li>
            <li><a href="../pages/revenus.php"><i class="fas fa-arrow-up"></i> Revenus</a></li>
            <li><a href="../pages/echeances.php"><i class="fas fa-clock"></i> Échéances</a></li>
            <?php if(isAdmin()): ?>
                <li><a href="../pages/users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                <li><a href="../pages/logs.php"><i class="fas fa-history"></i> Logs</a></li>
            <?php endif; ?>
            <li><a href="../pages/login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </nav>
    <?php endif; ?>
    <div class="container">
