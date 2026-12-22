<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

if(!isAdmin()) {
    redirect('dashboard.php');
}

$db = new Database();
$conn = $db->getConnection();

// Vider le journal
if(isset($_GET['clear'])) {
    $conn->prepare("DELETE FROM logs WHERE entreprise_id = :eid")->execute([':eid' => getEntrepriseId()]);
    logAction($conn, $_SESSION['user_id'], 'Vidage du journal', $_SERVER['REMOTE_ADDR']);
}

$stmt = $conn->prepare("SELECT l.*, u.nom as utilisateur FROM logs l 
                      LEFT JOIN users u ON l.user_id = u.id 
                      WHERE l.entreprise_id = :eid
                      ORDER BY l.created_at DESC 
                      LIMIT 200");
$stmt->execute([':eid' => getEntrepriseId()]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<h1>Journal des Logs</h1>

<div class="table-container">
    <a href="logs.php?clear=1" class="btn btn-danger delete-btn">Vider le journal</a>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Utilisateur</th>
                <th>Action</th>
                <th>IP</th>
                <th>Date / heure</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($logs as $log): ?>
            <tr>
                <td><?php echo $log['id']; ?></td>
                <td><?php echo htmlspecialchars($log['utilisateur'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars($log['action']); ?></td>
                <td><?php echo htmlspecialchars($log['ip']); ?></td>
                <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
