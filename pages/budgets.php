<?php
// pages/budgets.php — Sprint 4 (US 27) : budgets mensuels par catégorie avec jauge de consommation
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/alertes.php';

if (!isLoggedIn()) { redirect('login.php'); }

$db = new Database();
$conn = $db->getConnection();
$eid = getEntrepriseId();
$role = currentRole($conn);
$peutGerer = in_array($role, ['admin', 'comptable'], true);

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $peutGerer) {
    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        $erreur = 'Session expirée. Veuillez réessayer.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $categorie = trim($_POST['categorie'] ?? '');
            $montant = (float)str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0');
            if ($categorie === '' || $montant <= 0) {
                $erreur = 'Catégorie obligatoire et montant strictement positif.';
            } else {
                $st = $conn->prepare(
                    "INSERT INTO budgets (entreprise_id, categorie, montant)
                     VALUES (:e, :c, :m)
                     ON CONFLICT (entreprise_id, categorie)
                     DO UPDATE SET montant = :m, updated_at = NOW()
                     RETURNING id"
                );
                $st->execute([':e' => $eid, ':c' => $categorie, ':m' => $montant]);
                $bid = (int)$st->fetchColumn();
                alertes_verifier_budget($conn, $eid, $bid);
                logAction($conn, $_SESSION['user_id'], 'Budget défini : ' . $categorie, $_SERVER['REMOTE_ADDR']);
                $message = 'Budget enregistré pour « ' . $categorie . ' ».';
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $conn->prepare("DELETE FROM budgets WHERE id = :i AND entreprise_id = :e")->execute([':i' => $id, ':e' => $eid]);
            logAction($conn, $_SESSION['user_id'], 'Budget supprimé #' . $id, $_SERVER['REMOTE_ADDR']);
            $message = 'Budget supprimé.';
        }
    }
}

// ----- Budgets + consommation du mois en cours -----
$st = $conn->prepare(
    "SELECT b.*,
            COALESCE((SELECT SUM(d.montant) FROM depenses d
                      WHERE d.entreprise_id = b.entreprise_id
                        AND d.type = b.categorie
                        AND d.date >= DATE_TRUNC('month', CURRENT_DATE)), 0) AS consomme
     FROM budgets b
     WHERE b.entreprise_id = :e
     ORDER BY b.categorie"
);
$st->execute([':e' => $eid]);
$budgets = $st->fetchAll(PDO::FETCH_ASSOC);

$totalBudget = 0; $totalConso = 0;
foreach ($budgets as $b) { $totalBudget += (float)$b['montant']; $totalConso += (float)$b['consomme']; }

// Catégories proposées : types de dépenses + budgets existants
$st = $conn->prepare("SELECT DISTINCT type FROM depenses WHERE entreprise_id = :e ORDER BY type");
$st->execute([':e' => $eid]);
$categories = $st->fetchAll(PDO::FETCH_COLUMN);
foreach ($budgets as $b) { if (!in_array($b['categorie'], $categories, true)) { $categories[] = $b['categorie']; } }
sort($categories);

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon ia"><i class="fas fa-wallet"></i></div>
    <div>
        <h1>Budgets</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> budgets mensuels par catégorie et jauge de consommation</p>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($erreur): ?><div class="alert alert-danger"><?php echo htmlspecialchars($erreur); ?></div><?php endif; ?>

<?php if (!$peutGerer): ?>
    <div class="alert alert-danger"><i class="fas fa-lock"></i> Accès réservé à l'administrateur et au comptable.</div>
<?php endif; ?>

<!-- KPI -->
<div class="kpi-grid budgets-kpi">
    <div class="kpi-card kpi-revenus">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-wallet"></i></span><span class="kpi-trend">Budgets</span></div>
        <div class="kpi-value"><?php echo number_format($totalBudget, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Total budgets du mois</div>
    </div>
    <div class="kpi-card kpi-depenses">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-arrow-down"></i></span><span class="kpi-trend down">Dépensé</span></div>
        <div class="kpi-value"><?php echo number_format($totalConso, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Consommation du mois</div>
    </div>
    <div class="kpi-card kpi-benefice">
        <div class="kpi-top"><span class="kpi-icon"><i class="fas fa-balance-scale"></i></span><span class="kpi-trend">Reste</span></div>
        <div class="kpi-value <?php echo ($totalBudget - $totalConso) >= 0 ? 'pos' : 'neg'; ?>"><?php echo number_format($totalBudget - $totalConso, 0, ',', ' '); ?> <small>FCFA</small></div>
        <div class="kpi-label">Disponible</div>
    </div>
</div>

<?php if ($peutGerer): ?>
<!-- Formulaire -->
<div class="table-container budget-form-card">
    <h2><i class="fas fa-plus-circle"></i> Définir un budget mensuel</h2>
    <form method="POST" class="budget-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <div class="form-group">
            <label>Catégorie</label>
            <input type="text" name="categorie" list="categoriesListe" placeholder="Ex : Loyer, Bureau, Transport..." required>
            <datalist id="categoriesListe">
                <?php foreach ($categories as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php endforeach; ?>
            </datalist>
        </div>
        <div class="form-group">
            <label>Montant mensuel (FCFA)</label>
            <input type="number" name="montant" step="0.01" min="1" placeholder="Ex : 400000" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
    </form>
    <p class="hint"><i class="fas fa-info-circle"></i> Si un budget existe déjà pour cette catégorie, il sera mis à jour (un seul budget par catégorie et par entreprise).</p>
</div>
<?php endif; ?>

<!-- Cartes des budgets -->
<div class="budget-grid">
    <?php if (empty($budgets)): ?>
        <div class="alertes-empty">
            <i class="fas fa-wallet"></i>
            <h3>Aucun budget défini</h3>
            <p>Définissez un budget mensuel par catégorie pour suivre votre consommation et recevoir des alertes à 80 % et 100 %.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($budgets as $b):
        $montant = (float)$b['montant']; $conso = (float)$b['consomme'];
        $pct = $montant > 0 ? ($conso / $montant) * 100 : 0;
        $classe = $pct >= 100 ? 'danger' : ($pct >= 80 ? 'warn' : 'ok');
        $largeur = min(100, $pct);
    ?>
    <div class="budget-card budget-<?php echo $classe; ?>">
        <div class="budget-head">
            <h3><i class="fas fa-tag"></i> <?php echo htmlspecialchars($b['categorie']); ?></h3>
            <span class="budget-pct"><?php echo round($pct); ?> %</span>
        </div>
        <div class="budget-bar"><span class="<?php echo $classe; ?>" style="width: <?php echo $largeur; ?>%"></span></div>
        <div class="budget-nums">
            <span><strong><?php echo number_format($conso, 0, ',', ' '); ?></strong> dépensé</span>
            <span>sur <?php echo number_format($montant, 0, ',', ' '); ?> FCFA</span>
        </div>
        <div class="budget-foot">
            <small>
                <?php if ($pct >= 100): ?>
                    <i class="fas fa-exclamation-triangle"></i> Budget dépassé de <?php echo number_format($conso - $montant, 0, ',', ' '); ?> FCFA
                <?php elseif ($pct >= 80): ?>
                    <i class="fas fa-exclamation-circle"></i> Reste <?php echo number_format($montant - $conso, 0, ',', ' '); ?> FCFA
                <?php else: ?>
                    <i class="fas fa-check-circle"></i> Reste <?php echo number_format($montant - $conso, 0, ',', ' '); ?> FCFA
                <?php endif; ?>
            </small>
            <?php if ($peutGerer): ?>
            <form method="POST" onsubmit="return confirm('Supprimer ce budget ?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                <button class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>
