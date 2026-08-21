<?php
// includes/functions.php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isComptable() {
    return isset($_SESSION['role']) && ($_SESSION['role'] == 'comptable' || $_SESSION['role'] == 'admin');
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function logAction($conn, $user_id, $action, $ip) {
    $sql = "INSERT INTO logs (user_id, action, ip) VALUES (:user_id, :action, :ip)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id, ':action' => $action, ':ip' => $ip]);
}

function getTotalRevenus($conn) {
    $stmt = $conn->query("SELECT COALESCE(SUM(montant), 0) as total FROM revenus");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}

function getTotalDepenses($conn) {
    $stmt = $conn->query("SELECT COALESCE(SUM(montant), 0) as total FROM depenses");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}

function getFacturesNonPayees($conn) {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM factures WHERE statut = 'non payé'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}

function getFacturesRetard($conn) {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM factures 
                           WHERE statut = 'non payé' AND date_echeance < :today");
    $stmt->execute([':today' => $today]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}
?>
