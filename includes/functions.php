<?php
// includes/functions.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/** Ancienne fonction supprimée : plus de connexion "en tant qu'entreprise". */

function getEntrepriseId() {
    return $_SESSION['entreprise_id'] ?? 0;
}

function getEntrepriseNom() {
    return $_SESSION['entreprise_nom'] ?? '';
}

/** Rôle de l'utilisateur courant dans l'entreprise courante (depuis company_users). */
function currentRole($conn = null) {
    if (!isLoggedIn() || !getEntrepriseId()) { return null; }
    if (isset($_SESSION['role'])) { return $_SESSION['role']; }
    if ($conn) {
        $st = $conn->prepare("SELECT role FROM company_users WHERE user_id = :u AND company_id = :c");
        $st->execute([':u' => $_SESSION['user_id'], ':c' => getEntrepriseId()]);
        $r = $st->fetchColumn();
        if ($r) { $_SESSION['role'] = $r; return $r; }
    }
    return null;
}

function isAdmin() {
    return currentRole() === 'admin';
}

function isComptable() {
    return currentRole() === 'comptable';
}

function isSecretaire() {
    return currentRole() === 'secretaire';
}

function hasRole($roles) {
    $r = currentRole();
    return $r !== null && in_array($r, (array)$roles, true);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

/** Jeton CSRF : génération et vérification. */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
function csrf_valid($token) {
    return is_string($token) && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function logAction($conn, $user_id, $action, $ip) {
    $sql = "INSERT INTO logs (user_id, action, ip, entreprise_id) VALUES (:user_id, :action, :ip, :entreprise_id)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':user_id' => $user_id,
        ':action' => $action,
        ':ip' => $ip,
        ':entreprise_id' => getEntrepriseId() ?: null
    ]);
}

function getTotalRevenus($conn) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM revenus WHERE entreprise_id = :eid");
    $stmt->execute([':eid' => getEntrepriseId()]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getTotalDepenses($conn) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE entreprise_id = :eid");
    $stmt->execute([':eid' => getEntrepriseId()]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getFacturesNonPayees($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM factures WHERE entreprise_id = :eid AND statut = 'non payé'");
    $stmt->execute([':eid' => getEntrepriseId()]);
    return $stmt->fetchColumn();
}

/** Dossier de stockage des documents scannés : HORS de la racine web. */
function scan_storage_dir() {
    $dir = getenv('SCAN_STORAGE_DIR');
    if (!$dir) {
        // un niveau au-dessus du projet : jamais accessible par le navigateur
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'smart-finance-storage' . DIRECTORY_SEPARATOR . 'scans';
    }
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    return $dir;
}

function getFacturesRetard($conn) {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) FROM factures WHERE entreprise_id = :eid AND statut = 'non payé' AND date_echeance < :today");
    $stmt->execute([':eid' => getEntrepriseId(), ':today' => $today]);
    return $stmt->fetchColumn();
}
