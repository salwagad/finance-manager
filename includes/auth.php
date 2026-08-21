<?php
// includes/auth.php
require_once 'functions.php';

function authenticate($conn, $email, $password) {
    $sql = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        
        logAction($conn, $user['id'], 'Connexion', $_SERVER['REMOTE_ADDR']);
        return true;
    }
    return false;
}

function registerUser($conn, $nom, $email, $password, $role = 'assistante') {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (nom, email, password, role) VALUES (:nom, :email, :password, :role)";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([
        ':nom' => $nom,
        ':email' => $email,
        ':password' => $hashedPassword,
        ':role' => $role
    ]);
}

function logout() {
    session_destroy();
    redirect('login.php');
}
?>
