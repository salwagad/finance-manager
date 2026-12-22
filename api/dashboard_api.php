<?php
// api/dashboard_api.php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/functions.php';

if(!isLoggedIn()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$data = [
    'totalRevenus' => getTotalRevenus($conn),
    'totalDepenses' => getTotalDepenses($conn),
    'benefice' => getTotalRevenus($conn) - getTotalDepenses($conn),
    'facturesNonPayees' => getFacturesNonPayees($conn),
    'facturesRetard' => getFacturesRetard($conn)
];

echo json_encode($data);
?>
