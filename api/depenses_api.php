<?php
// api/depenses_api.php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/alertes.php';

if(!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'GET') {
    $stmt = $conn->prepare("SELECT d.*, u.nom as utilisateur FROM depenses d 
                          LEFT JOIN users u ON d.user_id = u.id 
                          WHERE d.entreprise_id = :eid
                          ORDER BY d.date DESC");
    $stmt->execute([':eid' => getEntrepriseId()]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $data['action'] ?? '';

    if($action == 'add') {
        $sql = "INSERT INTO depenses (type, montant, date, description, user_id, entreprise_id) 
                VALUES (:type, :montant, :date, :description, :user_id, :entreprise_id)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':type' => $data['type'],
            ':montant' => $data['montant'],
            ':date' => $data['date'],
            ':description' => !empty($data['description']) ? $data['description'] : null,
            ':user_id' => $_SESSION['user_id'],
            ':entreprise_id' => getEntrepriseId()
        ]);
        $nouvelleDepense = (int)$conn->lastInsertId();
        logAction($conn, $_SESSION['user_id'], 'API ajout dépense', $_SERVER['REMOTE_ADDR']);
        alertes_verifier_depense($conn, getEntrepriseId(), $nouvelleDepense);
        echo json_encode(['success' => true, 'id' => $nouvelleDepense]);
        exit();
    }

    if($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM depenses WHERE id = :id AND entreprise_id = :eid");
        $stmt->execute([':id' => (int)$data['id'], ':eid' => getEntrepriseId()]);
        logAction($conn, $_SESSION['user_id'], 'API suppression dépense #' . (int)$data['id'], $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true]);
        exit();
    }
}

echo json_encode(['error' => 'Requête invalide']);
