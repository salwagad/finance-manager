<?php
// api/paiements_api.php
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
    $stmt = $conn->prepare("SELECT id, fournisseur, montant, type_paiement, statut, date_echeance, numero_cheque, numero_traite 
                          FROM factures WHERE entreprise_id = :eid ORDER BY date_echeance ASC");
    $stmt->execute([':eid' => getEntrepriseId()]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $data['action'] ?? '';

    if($action == 'marquer_paye') {
        $sql = "UPDATE factures SET statut = 'payé', type_paiement = :type_paiement,
                numero_cheque = :numero_cheque, numero_traite = :numero_traite, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND entreprise_id = :eid";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':type_paiement' => $data['type_paiement'] ?? null,
            ':numero_cheque' => !empty($data['numero_cheque']) ? $data['numero_cheque'] : null,
            ':numero_traite' => !empty($data['numero_traite']) ? $data['numero_traite'] : null,
            ':id' => (int)$data['id'],
            ':eid' => getEntrepriseId()
        ]);
        logAction($conn, $_SESSION['user_id'], 'API paiement facture #' . (int)$data['id'], $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true]);
        exit();
    }

    if($action == 'annuler') {
        $stmt = $conn->prepare("UPDATE factures SET statut = 'non payé', updated_at = CURRENT_TIMESTAMP WHERE id = :id AND entreprise_id = :eid");
        $stmt->execute([':id' => (int)$data['id'], ':eid' => getEntrepriseId()]);
        logAction($conn, $_SESSION['user_id'], 'API annulation paiement #' . (int)$data['id'], $_SERVER['REMOTE_ADDR']);
        echo json_encode(['success' => true]);
        exit();
    }
}

echo json_encode(['error' => 'Requête invalide']);
