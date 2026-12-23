<?php
// pages/scanner.php — Sprint 5 (US 14) : import sécurisé d'une facture ou d'un ticket
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) { redirect('login.php'); }

$db = new Database();
$conn = $db->getConnection();
$eid = getEntrepriseId();

$success = '';
$error = '';

// ---------- Traitement de l'import ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        $type = in_array($_POST['type'] ?? '', ['facture', 'ticket'], true) ? $_POST['type'] : 'facture';

        // fichier choisi (dépôt) ou photo prise par la caméra
        $file = null;
        foreach (['photo', 'document'] as $champ) {
            if (!empty($_FILES[$champ]) && ($_FILES[$champ]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES[$champ];
                break;
            }
        }

        if (!$file) {
            $error = 'Aucun fichier sélectionné. Choisissez une facture ou un ticket.';
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $error = 'Fichier trop volumineux : 5 Mo maximum.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "Erreur lors de l'envoi du fichier (code " . (int)$file['error'] . ').';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Fichier trop volumineux (' . number_format($file['size'] / 1048576, 1, ',', ' ') . ' Mo) : 5 Mo maximum.';
        } else {
            // type RÉEL du fichier (contenu, et non extension)
            $mime = null;
            $info = @getimagesize($file['tmp_name']);
            if ($info && in_array($info['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                $mime = $info['mime'];
            } else {
                $fh = @fopen($file['tmp_name'], 'rb');
                $entete = $fh ? fread($fh, 5) : '';
                if ($fh) { fclose($fh); }
                if ($entete === '%PDF-') { $mime = 'application/pdf'; }
            }
            $autorises = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

            if (!$mime || !isset($autorises[$mime])) {
                $error = 'Format non autorisé. Utilisez JPEG, PNG ou PDF.';
            } else {
                $ext = $autorises[$mime];
                $nomAleatoire = bin2hex(random_bytes(16)) . '.' . $ext;
                $dest = scan_storage_dir() . DIRECTORY_SEPARATOR . $nomAleatoire;
                $sha = hash_file('sha256', $file['tmp_name']);

                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $error = "Impossible d'enregistrer le document sur le serveur.";
                } else {
                    $st = $conn->prepare(
                        "INSERT INTO documents_scannes (entreprise_id, user_id, fichier, nom_original, mime, taille, sha256, type, statut)
                         VALUES (:e, :u, :f, :n, :m, :t, :s, :ty, 'en_attente') RETURNING id"
                    );
                    $st->execute([
                        ':e' => $eid,
                        ':u' => $_SESSION['user_id'],
                        ':f' => $nomAleatoire,
                        ':n' => mb_substr($file['name'], 0, 255),
                        ':m' => $mime,
                        ':t' => $file['size'],
                        ':s' => $sha,
                        ':ty' => $type,
                    ]);
                    $docId = (int)$st->fetchColumn();
                    logAction($conn, $_SESSION['user_id'], 'Import document scanné #' . $docId, $_SERVER['REMOTE_ADDR']);
                    $success = "Document #$docId importé avec succès (statut : en attente d'analyse).";
                }
            }
        }
    }
}

// ---------- Liste des documents ----------
$st = $conn->prepare("SELECT * FROM documents_scannes WHERE entreprise_id = :e ORDER BY created_at DESC LIMIT 25");
$st->execute([':e' => $eid]);
$documents = $st->fetchAll(PDO::FETCH_ASSOC);

$statuts = [
    'en_attente' => ['En attente', 'badge-warning', 'hourglass-half'],
    'analyse'    => ['Analysé', 'badge-primary', 'search'],
    'valide'     => ['Validé', 'badge-success', 'check-circle'],
    'rejete'     => ['Rejeté', 'badge-danger', 'times-circle'],
    'echec'      => ['Échec', 'badge-danger', 'exclamation-circle'],
];

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon ia"><i class="fas fa-camera"></i></div>
    <div>
        <h1>Scanner un document</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> importez une facture ou un ticket pour extraction automatique</p>
    </div>
</div>

<div class="alert alert-info">
    <i class="fas fa-shield-alt"></i> Formats acceptés : <strong>JPEG, PNG ou PDF</strong> · <strong>5 Mo maximum</strong>. Le fichier est stocké de manière sécurisée, hors de la racine web, avec son empreinte SHA-256.
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="table-container">
    <h2><i class="fas fa-cloud-upload-alt"></i> Importer un document</h2>
    <form method="POST" enctype="multipart/form-data" class="scan-form" id="scanForm">
        <?php echo csrf_field(); ?>
        <div class="scan-grid">
            <label class="drop-zone" id="dropZone" for="document">
                <i class="fas fa-file-import"></i>
                <strong>Déposez votre facture ou ticket ici</strong>
                <span>ou cliquez pour choisir un fichier</span>
                <small>JPEG · PNG · PDF — 5 Mo maximum</small>
                <input type="file" name="document" id="document" accept="image/jpeg,image/png,application/pdf">
                <em id="fileName">Aucun fichier sélectionné</em>
            </label>
            <div class="scan-side">
                <div class="form-group">
                    <label><i class="fas fa-tags"></i> Type de document</label>
                    <select name="type">
                        <option value="facture">Facture</option>
                        <option value="ticket">Ticket</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-camera"></i> Ou prendre une photo</label>
                    <input type="file" name="photo" id="photo" accept="image/*" capture="environment">
                </div>
                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-upload"></i> Importer le document</button>
            </div>
        </div>
    </form>
</div>

<div class="table-container">
    <h2><i class="fas fa-folder-open"></i> Mes documents scannés <span class="count-pill"><?php echo count($documents); ?></span></h2>
    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr><th>#</th><th>Type</th><th>Fichier</th><th>Taille</th><th>Empreinte</th><th>Statut</th><th>Date</th></tr>
        </thead>
        <tbody>
            <?php if (empty($documents)): ?>
                <tr><td colspan="7" class="empty-row"><i class="fas fa-inbox"></i> Aucun document importé pour le moment</td></tr>
            <?php endif; ?>
            <?php foreach ($documents as $d):
                $s = $statuts[$d['statut']] ?? [$d['statut'], 'badge-primary', 'info-circle'];
            ?>
            <tr>
                <td><?php echo $d['id']; ?></td>
                <td><i class="fas fa-<?php echo $d['type'] === 'ticket' ? 'receipt' : 'file-invoice'; ?>"></i> <?php echo ucfirst($d['type']); ?></td>
                <td><?php echo htmlspecialchars($d['nom_original'] ?? $d['fichier']); ?></td>
                <td><?php echo number_format($d['taille'] / 1024, 0, ',', ' '); ?> Ko</td>
                <td><code class="scan-hash" title="<?php echo htmlspecialchars($d['sha256']); ?>"><?php echo substr($d['sha256'], 0, 10); ?>…</code></td>
                <td><span class="badge <?php echo $s[1]; ?>"><i class="fas fa-<?php echo $s[2]; ?>"></i> <?php echo $s[0]; ?></span></td>
                <td><?php echo date('d/m/Y H:i', strtotime($d['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
(function(){
    const zone = document.getElementById('dropZone');
    const input = document.getElementById('document');
    const nameEl = document.getElementById('fileName');

    function showName(){
        nameEl.textContent = input.files && input.files.length
            ? input.files[0].name + ' (' + (input.files[0].size / 1024).toFixed(0) + ' Ko)'
            : 'Aucun fichier sélectionné';
    }
    input.addEventListener('change', showName);

    ['dragenter','dragover'].forEach(ev => zone.addEventListener(ev, e => {
        e.preventDefault(); zone.classList.add('dragover');
    }));
    ['dragleave','drop'].forEach(ev => zone.addEventListener(ev, e => {
        e.preventDefault(); zone.classList.remove('dragover');
    }));
    zone.addEventListener('drop', e => {
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            showName();
        }
    });
})();
</script>

<?php include '../includes/footer.php'; ?>
