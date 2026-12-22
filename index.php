<?php
// index.php - Redirection vers la page appropriée
require_once 'includes/functions.php';

if(isset($_SESSION['user_id'])) {
    redirect('pages/dashboard.php');
} elseif(isset($_SESSION['entreprise_login'])) {
    redirect('pages/entreprise.php');
} else {
    redirect('pages/home.php');
}
