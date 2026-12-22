<?php
// api/revenus_api.php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/functions.php';

if(!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'GET') {
    $stmt = $conn->prepare("SELECT r.*, u.nom as utilisateur FROM revenus r 
                          LEFT JOIN users u ON r.user_id = u.id 
                          WHERE r.entreprise_id = :eid
                          ORDER BY r.date DESC");
    $stmt->execute([':eid' => getEntrepriseId()]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $data['action'] ?? '';

    if($action == 'add') {
        $sql = "INSERT INTO revenus (montant, date, description, user_id, entreprise_id) 
                VALUES (:montant, :date, :description, :user_id, :entreprise_id)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':montant' => $data['montant'],
            ':date' => $data['date'],
            ':description' => !empty($data['description']) ? $data['description'] : null,
            ':user_id' => $_SESSION['user_id'],
            ':entreprise_id' => getEntrepriseId()
        ]);
        logAction($conn, $_SESSION['user_id'], 'API ajout revenu', $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
        exit();
    }

    if($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM revenus WHERE id = :id AND entreprise_id = :eid");
        $stmt->execute([':id' => (int)$data['id'], ':eid' => getEntrepriseId()]);
        logAction($conn, $_SESSION['user_id'], 'API suppression revenu #' . (int)$data['id'], $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true]);
        exit();
    }
}

echo json_encode(['error' => 'Requête invalide']);
