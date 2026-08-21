<?php
// index.php - Redirection vers la page appropriée
require_once 'includes/functions.php';

if(isset($_SESSION['user_id'])) {
    redirect('pages/dashboard.php');
} else {
    redirect('pages/login.php');
}
