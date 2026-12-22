<?php
// api/factures_api.php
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
    $stmt = $conn->prepare("SELECT f.*, u.nom as utilisateur FROM factures f 
                          LEFT JOIN users u ON f.user_id = u.id 
                          WHERE f.entreprise_id = :eid
                          ORDER BY f.date_facture DESC");
    $stmt->execute([':eid' => getEntrepriseId()]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $data['action'] ?? '';

    if($action == 'add') {
        $sql = "INSERT INTO factures (fournisseur, montant, date_facture, type_paiement, statut, date_echeance, user_id, entreprise_id) 
                VALUES (:fournisseur, :montant, :date_facture, :type_paiement, 'non payé', :date_echeance, :user_id, :entreprise_id)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':fournisseur' => $data['fournisseur'],
            ':montant' => $data['montant'],
            ':date_facture' => $data['date_facture'],
            ':type_paiement' => $data['type_paiement'],
            ':date_echeance' => $data['date_echeance'],
            ':user_id' => $_SESSION['user_id'],
            ':entreprise_id' => getEntrepriseId()
        ]);
        logAction($conn, $_SESSION['user_id'], 'API ajout facture', $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
        exit();
    }

    if($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM factures WHERE id = :id AND entreprise_id = :eid");
        $stmt->execute([':id' => (int)$data['id'], ':eid' => getEntrepriseId()]);
        logAction($conn, $_SESSION['user_id'], 'API suppression facture #' . (int)$data['id'], $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true]);
        exit();
    }
}

echo json_encode(['error' => 'Requête invalide']);
