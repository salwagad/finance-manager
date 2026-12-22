<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$db = new Database();
$conn = $db->getConnection();

// Message de confirmation
$success = '';
$error = '';
$msg = $_GET['msg'] ?? '';
switch($msg) {
    case 'added':   $success = "Facture ajoutée avec succès"; break;
    case 'updated': $success = "Facture modifiée avec succès"; break;
    case 'deleted': $success = "Facture supprimée"; break;
    case 'paid':    $success = "Facture marquée comme payée"; break;
}

// Conserver les filtres lors des redirections
function keepQuery() {
    $p = array_intersect_key($_GET, array_flip(['tab', 'q', 'm', 'df', 'de', 'nt', 'ne']));
    return $p ? '?' . http_build_query($p) : '';
}
$qs = keepQuery();
$sep = $qs ? '&' : '?';
$qsRow = $qs ? '&' . substr($qs, 1) : '';

// Supprimer une facture
if(isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM factures WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => (int)$_GET['delete'], ':eid' => getEntrepriseId()]);
    logAction($conn, $_SESSION['user_id'], 'Suppression facture #' . (int)$_GET['delete'], $_SERVER['REMOTE_ADDR']);
    redirect('factures.php' . $qs . $sep . 'msg=deleted');
}

// Ajouter une facture
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if($_POST['action'] == 'add') {
        $sql = "INSERT INTO factures (fournisseur, montant, date_facture, type_paiement, statut, date_echeance, numero_cheque, numero_traite, numero_effet, user_id, entreprise_id)
                VALUES (:fournisseur, :montant, :date_facture, :type_paiement, :statut, :date_echeance, :numero_cheque, :numero_traite, :numero_effet, :user_id, :entreprise_id)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':fournisseur' => $_POST['fournisseur'],
            ':montant' => $_POST['montant'],
            ':date_facture' => $_POST['date_facture'],
            ':type_paiement' => $_POST['type_paiement'],
            ':statut' => $_POST['statut'],
            ':date_echeance' => $_POST['date_echeance'],
            ':numero_cheque' => !empty($_POST['numero_cheque']) ? $_POST['numero_cheque'] : null,
            ':numero_traite' => !empty($_POST['numero_traite']) ? $_POST['numero_traite'] : null,
            ':numero_effet' => !empty($_POST['numero_effet']) ? $_POST['numero_effet'] : null,
            ':user_id' => $_SESSION['user_id'],
            ':entreprise_id' => getEntrepriseId()
        ]);
        logAction($conn, $_SESSION['user_id'], 'Ajout facture', $_SERVER['REMOTE_ADDR']);
        redirect('factures.php' . $qs . $sep . 'msg=added');
    }

    // Modifier une facture
    if($_POST['action'] == 'update') {
        $id = (int)$_POST['id'];
        $sql = "UPDATE factures SET fournisseur = :fournisseur, montant = :montant,
                date_facture = :date_facture, type_paiement = :type_paiement, statut = :statut,
                date_echeance = :date_echeance, numero_cheque = :numero_cheque,
                numero_traite = :numero_traite, numero_effet = :numero_effet, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND entreprise_id = :eid";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':fournisseur' => $_POST['fournisseur'],
            ':montant' => $_POST['montant'],
            ':date_facture' => $_POST['date_facture'],
            ':type_paiement' => $_POST['type_paiement'],
            ':statut' => $_POST['statut'],
            ':date_echeance' => $_POST['date_echeance'],
            ':numero_cheque' => !empty($_POST['numero_cheque']) ? $_POST['numero_cheque'] : null,
            ':numero_traite' => !empty($_POST['numero_traite']) ? $_POST['numero_traite'] : null,
            ':numero_effet' => !empty($_POST['numero_effet']) ? $_POST['numero_effet'] : null,
            ':id' => $id,
            ':eid' => getEntrepriseId()
        ]);
        logAction($conn, $_SESSION['user_id'], 'Modification facture #' . $id, $_SERVER['REMOTE_ADDR']);
        redirect('factures.php' . $qs . $sep . 'msg=updated');
    }
}

// Facture à modifier
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = false;
if($editId) {
    $stmt = $conn->prepare("SELECT * FROM factures WHERE id = :id AND entreprise_id = :eid");
    $stmt->execute([':id' => $editId, ':eid' => getEntrepriseId()]);
    $factureEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    if($factureEdit) {
        $editing = true;
    } else {
        redirect('factures.php');
    }
}

// Valeurs du formulaire (ajout ou modification)
$form = $editing ? $factureEdit : [
    'fournisseur' => '', 'montant' => '', 'date_facture' => '', 'type_paiement' => 'espèces',
    'statut' => 'non payé', 'date_echeance' => '', 'numero_cheque' => '', 'numero_traite' => '', 'numero_effet' => ''
];

// Filtres de recherche
$tab = $_GET['tab'] ?? 'tous';
$q = trim($_GET['q'] ?? '');
$m = trim($_GET['m'] ?? '');
$df = trim($_GET['df'] ?? '');
$de = trim($_GET['de'] ?? '');
$nt = trim($_GET['nt'] ?? '');   // numéro de traite
$ne = trim($_GET['ne'] ?? '');   // numéro d'effet

$where = ["f.entreprise_id = :eid"];
$params = [':eid' => getEntrepriseId()];

switch($tab) {
    case 'payees':      $where[] = "f.statut = 'payé'"; break;
    case 'non_payees':  $where[] = "f.statut = 'non payé'"; break;
    case 'effets':      $where[] = "f.type_paiement = 'effet'"; break;
    case 'traites':     $where[] = "f.type_paiement = 'traite'"; break;
}
if($q !== '') { $where[] = "f.fournisseur ILIKE :q";    $params[':q'] = '%' . $q . '%'; }
if($m !== '') { $where[] = "f.montant = :m";            $params[':m'] = $m; }
if($df !== '') { $where[] = "f.date_facture = :df";     $params[':df'] = $df; }
if($de !== '') { $where[] = "f.date_echeance = :de";    $params[':de'] = $de; }
if($nt !== '') { $where[] = "f.numero_traite ILIKE :nt"; $params[':nt'] = '%' . $nt . '%'; }
if($ne !== '') { $where[] = "f.numero_effet ILIKE :ne";  $params[':ne'] = '%' . $ne . '%'; }

$sql = "SELECT f.*, u.nom as utilisateur FROM factures f 
        LEFT JOIN users u ON f.user_id = u.id 
        WHERE " . implode(' AND ', $where) . " 
        ORDER BY f.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compteurs pour les onglets
$countTotal = $conn->prepare("SELECT COUNT(*) FROM factures WHERE entreprise_id = :eid");
$countTotal->execute([':eid' => getEntrepriseId()]);
$tousCount = $countTotal->fetchColumn();
$countPayees = $conn->prepare("SELECT COUNT(*) FROM factures WHERE entreprise_id = :eid AND statut = 'payé'");
$countPayees->execute([':eid' => getEntrepriseId()]);
$payeesCount = $countPayees->fetchColumn();
$countEffets = $conn->prepare("SELECT COUNT(*) FROM factures WHERE entreprise_id = :eid AND type_paiement = 'effet'");
$countEffets->execute([':eid' => getEntrepriseId()]);
$effetsCount = $countEffets->fetchColumn();
$countTraites = $conn->prepare("SELECT COUNT(*) FROM factures WHERE entreprise_id = :eid AND type_paiement = 'traite'");
$countTraites->execute([':eid' => getEntrepriseId()]);
$traitesCount = $countTraites->fetchColumn();

function tabHref($tab) {
    $p = array_intersect_key($_GET, array_flip(['q', 'm', 'df', 'de', 'nt', 'ne']));
    $p['tab'] = $tab;
    return 'factures.php?' . http_build_query($p);
}

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon"><i class="fas fa-file-invoice"></i></div>
    <div>
        <h1>Gestion des Factures</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> suivi complet de vos factures et encaissements</p>
    </div>
</div>

<?php if($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="table-container">
    <h2><i class="fas fa-<?php echo $editing ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editing ? 'Modifier la facture — ' . htmlspecialchars($form['fournisseur']) : 'Ajouter une facture'; ?></h2>
    <form method="POST" class="facture-form">
        <?php if($editing): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$form['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-store"></i> Fournisseur *</label>
                <input type="text" name="fournisseur" value="<?php echo htmlspecialchars($form['fournisseur']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-coins"></i> Montant (FCFA) *</label>
                <input type="number" name="montant" step="0.01" value="<?php echo htmlspecialchars($form['montant']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar"></i> Date facture *</label>
                <input type="date" name="date_facture" value="<?php echo htmlspecialchars($form['date_facture']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-credit-card"></i> Type de paiement *</label>
                <select name="type_paiement" id="typePaiement" onchange="setupNum('typePaiement','num')" required>
                    <option value="espèces" <?php echo $form['type_paiement'] == 'espèces' ? 'selected' : ''; ?>>Espèces</option>
                    <option value="chèque" <?php echo $form['type_paiement'] == 'chèque' ? 'selected' : ''; ?>>Chèque</option>
                    <option value="traite" <?php echo $form['type_paiement'] == 'traite' ? 'selected' : ''; ?>>Traite</option>
                    <option value="effet" <?php echo $form['type_paiement'] == 'effet' ? 'selected' : ''; ?>>Effet</option>
                </select>
            </div>
            <div class="form-group num-group" id="num_chéque" style="display:none;">
                <label><i class="fas fa-hashtag"></i> N° chèque</label>
                <input type="text" name="numero_cheque" value="<?php echo htmlspecialchars($form['numero_cheque'] ?? ''); ?>">
            </div>
            <div class="form-group num-group" id="num_traite" style="display:none;">
                <label><i class="fas fa-hashtag"></i> N° traite</label>
                <input type="text" name="numero_traite" value="<?php echo htmlspecialchars($form['numero_traite'] ?? ''); ?>">
            </div>
            <div class="form-group num-group" id="num_effet" style="display:none;">
                <label><i class="fas fa-hashtag"></i> N° effet</label>
                <input type="text" name="numero_effet" value="<?php echo htmlspecialchars($form['numero_effet'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar-check"></i> Date d'échéance *</label>
                <input type="date" name="date_echeance" value="<?php echo htmlspecialchars($form['date_echeance']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-toggle-on"></i> Statut *</label>
                <select name="statut" required>
                    <option value="non payé" <?php echo $form['statut'] == 'non payé' ? 'selected' : ''; ?>>Non payé</option>
                    <option value="payé" <?php echo $form['statut'] == 'payé' ? 'selected' : ''; ?>>Payé</option>
                </select>
            </div>
            <div class="form-group form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-<?php echo $editing ? 'save' : 'plus'; ?>"></i> <?php echo $editing ? 'Enregistrer' : 'Ajouter la facture'; ?></button>
                <?php if($editing): ?>
                    <a href="factures.php<?php echo $qs; ?>" class="btn btn-danger">Annuler</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="table-container">
    <div class="tabs">
        <a href="<?php echo tabHref('tous'); ?>" class="tab <?php echo $tab == 'tous' ? 'active' : ''; ?>">Toutes (<?php echo $tousCount; ?>)</a>
        <a href="<?php echo tabHref('payees'); ?>" class="tab <?php echo $tab == 'payees' ? 'active' : ''; ?>"><i class="fas fa-check-circle"></i> Payées (<?php echo $payeesCount; ?>)</a>
        <a href="<?php echo tabHref('non_payees'); ?>" class="tab <?php echo $tab == 'non_payees' ? 'active' : ''; ?>"><i class="fas fa-hourglass-half"></i> Non payées</a>
        <a href="<?php echo tabHref('effets'); ?>" class="tab <?php echo $tab == 'effets' ? 'active' : ''; ?>"><i class="fas fa-file-invoice"></i> Effets (<?php echo $effetsCount; ?>)</a>
        <a href="<?php echo tabHref('traites'); ?>" class="tab <?php echo $tab == 'traites' ? 'active' : ''; ?>"><i class="fas fa-file-signature"></i> Traites (<?php echo $traitesCount; ?>)</a>
    </div>

    <form method="get" class="filter-bar">
        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
        <div class="filter-group">
            <label>Fournisseur</label>
            <input type="text" name="q" placeholder="Nom du fournisseur" value="<?php echo htmlspecialchars($q); ?>">
        </div>
        <div class="filter-group">
            <label>Montant</label>
            <input type="number" name="m" step="0.01" placeholder="Montant exact" value="<?php echo htmlspecialchars($m); ?>">
        </div>
        <div class="filter-group">
            <label>Date facture</label>
            <input type="date" name="df" value="<?php echo htmlspecialchars($df); ?>">
        </div>
        <div class="filter-group">
            <label>Date échéance</label>
            <input type="date" name="de" value="<?php echo htmlspecialchars($de); ?>">
        </div>
        <div class="filter-group">
            <label>N° traite</label>
            <input type="text" name="nt" placeholder="N° de traite" value="<?php echo htmlspecialchars($nt); ?>">
        </div>
        <div class="filter-group">
            <label>N° effet</label>
            <input type="text" name="ne" placeholder="N° d'effet" value="<?php echo htmlspecialchars($ne); ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filtrer</button>
        <a href="factures.php" class="btn btn-warning"><i class="fas fa-undo"></i> Réinitialiser</a>
    </form>

    <div class="table-count"><i class="fas fa-list"></i> <?php echo count($factures); ?> facture(s) affichée(s)</div>

    <div class="table-responsive"><table class="table factures-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Fournisseur</th>
                <th>Montant</th>
                <th>Date facture</th>
                <th>Type</th>
                <th>N°</th>
                <th>Échéance</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($factures)): ?>
            <tr>
                <td colspan="9" style="text-align:center;">Aucune facture trouvée</td>
            </tr>
            <?php endif; ?>
            <?php foreach($factures as $facture): ?>
            <tr>
                <td><?php echo $facture['id']; ?></td>
                <td><strong><i class="fas fa-store" style="color:#667eea;margin-right:5px;"></i><?php echo htmlspecialchars($facture['fournisseur']); ?></strong></td>
                <td class="amount-cell"><?php echo number_format($facture['montant'], 0, ',', ' '); ?> <small>FCFA</small></td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_facture'])); ?></td>
                <td><?php echo $facture['type_paiement']; ?></td>
                <td>
                    <?php
                    $num = $facture['numero_effet'] ?? null;
                    if($facture['type_paiement'] == 'chèque') { $num = $facture['numero_cheque'] ?? null; }
                    elseif($facture['type_paiement'] == 'traite') { $num = $facture['numero_traite'] ?? null; }
                    echo $num ? htmlspecialchars($num) : '-';
                    ?>
                </td>
                <td><?php echo date('d/m/Y', strtotime($facture['date_echeance'])); ?></td>
                <td>
                    <span class="badge <?php echo $facture['statut'] == 'payé' ? 'badge-success' : 'badge-danger'; ?>"><i class="fas fa-<?php echo $facture['statut'] == 'payé' ? 'check-circle' : 'hourglass-half'; ?>"></i> <?php echo $facture['statut']; ?></span>
                </td>
                <td>
                    <?php if($facture['statut'] == 'non payé'): ?>
                    <button class="btn btn-success btn-sm" onclick="marquerPaye(<?php echo $facture['id']; ?>)">
                        <i class="fas fa-check"></i>
                    </button>
                    <?php endif; ?>
                    <a href="factures.php?edit=<?php echo $facture['id'] . $qsRow; ?>" class="btn btn-warning btn-sm" title="Modifier">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="factures.php?delete=<?php echo $facture['id'] . $qsRow; ?>" class="btn btn-danger btn-sm delete-btn" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </a>
                    <a href="paiements.php?facture_id=<?php echo $facture['id']; ?>" class="btn btn-primary btn-sm" title="Détail paiement">
                        <i class="fas fa-money-bill"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<script>
function setupNum(selectId, prefix) {
    const sel = document.getElementById(selectId);
    if(!sel) return;
    const type = sel.value;
    const map = { 'chèque': prefix + '_chéque', 'traite': prefix + '_traite', 'effet': prefix + '_effet' };
    [prefix + '_chéque', prefix + '_traite', prefix + '_effet'].forEach(id => {
        const el = document.getElementById(id);
        if(!el) return;
        const visible = map[type] === id;
        el.style.display = visible ? 'block' : 'none';
        const input = el.querySelector('input');
        if(visible) { input.setAttribute('required', 'required'); }
        else { input.removeAttribute('required'); }
    });
}

function marquerPaye(id) {
    if(confirm('Marquer cette facture comme payée ?')) {
        window.location.href = 'paiements.php?marquer_paye=' + id + '&retour=factures&tab=<?php echo $tab; ?>';
    }
}
</script>

<?php include '../includes/footer.php'; ?>