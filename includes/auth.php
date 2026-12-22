<?php
// includes/auth.php — authentification et création professionnelle des comptes

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/tokens.php';
require_once __DIR__ . '/mailer.php';

/** Connexion d'une PERSONNE (admin, comptable, secrétaire, employé). */
function authenticate($conn, $email, $password) {
    $sql = "SELECT u.*, c.nom as entreprise_nom, c.statut as company_statut
            FROM users u
            JOIN company_users cu ON cu.user_id = u.id
            JOIN companies c ON c.id = cu.company_id
            WHERE u.email = :email AND u.statut = 'active' AND c.statut = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['entreprise_id'] = $user['company_id'] ?? null;
        $_SESSION['entreprise_nom'] = $user['entreprise_nom'];
        // récupérer le company_id (la requête ci-dessus ne le sélectionne pas explicitement)
        $st = $conn->prepare("SELECT company_id, role FROM company_users WHERE user_id = :u LIMIT 1");
        $st->execute([':u' => $user['id']]);
        $link = $st->fetch(PDO::FETCH_ASSOC);
        $_SESSION['entreprise_id'] = $link['company_id'] ?? null;
        $_SESSION['role'] = $link['role'] ?? null;

        logAction($conn, $user['id'], 'Connexion', $_SERVER['REMOTE_ADDR']);
        return true;
    }
    return false;
}

/** Ancienne fonction supprimée : authenticateEntreprise(). */

/** Inscription : crée l'entreprise + son admin + le jeton d'activation. */
function registerEntreprise($conn, $data) {
    try {
        $conn->beginTransaction();

        // 1) entreprise (en attente d'activation)
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO companies
            (nom, matricule_fiscal, secteur_activite, email, telephone, adresse, statut, email_verifie)
            VALUES (:nom, :mat, :secteur, :email, :tel, :adr, 'en_attente', FALSE) RETURNING id");
        $stmt->execute([
            ':nom' => $data['nom_entreprise'],
            ':mat' => $data['matricule_fiscal'],
            ':secteur' => $data['secteur_activite'],
            ':email' => $data['email'],
            ':tel' => !empty($data['telephone']) ? $data['telephone'] : null,
            ':adr' => !empty($data['adresse']) ? $data['adresse'] : null,
        ]);
        $companyId = $stmt->fetchColumn();

        // 2) compte personnel du responsable (admin), en attente
        $stmt = $conn->prepare("INSERT INTO users (nom, email, password, statut, email_verifie, must_change_password)
                                VALUES (:nom, :email, :pwd, 'en_attente', FALSE, FALSE) RETURNING id");
        $stmt->execute([':nom' => $data['nom_admin'], ':email' => $data['email'], ':pwd' => $hash]);
        $userId = $stmt->fetchColumn();

        // 3) appartenance avec rôle admin
        $stmt = $conn->prepare("INSERT INTO company_users (company_id, user_id, role)
                                VALUES (:c, :u, 'admin')");
        $stmt->execute([':c' => $companyId, ':u' => $userId]);

        // 4) jeton d'activation
        $token = generateToken();
        $stmt = $conn->prepare("INSERT INTO activations (company_id, user_id, token_hash, expire_le)
                                VALUES (:c, :u, :h, :e)");
        $stmt->execute([':c' => $companyId, ':u' => $userId, ':h' => hashToken($token), ':e' => tokenExpiry()]);

        $conn->commit();

        // 5) e-mail d'activation
        mailActivation($data['email'], $data['nom_admin'], $token);
        return ['ok' => true, 'company_id' => $companyId, 'user_id' => $userId];
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/** Active un compte entreprise à partir du jeton. */
function activateAccount($conn, $token) {
    $row = verifyToken($conn, 'activations', $token);
    if (!$row) { return false; }
    try {
        $conn->beginTransaction();
        $conn->prepare("UPDATE companies SET statut='active', email_verifie=TRUE WHERE id=:id")
             ->execute([':id' => $row['company_id']]);
        $conn->prepare("UPDATE users SET statut='active', email_verifie=TRUE WHERE id=:id")
             ->execute([':id' => $row['user_id']]);
        consumeToken($conn, 'activations', $row['id']);
        $conn->commit();
        return true;
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        return false;
    }
}

/** Invitation d'un collaborateur par l'admin. */
function inviteUser($conn, $email, $role, $prenom) {
    if (!isLoggedIn() || !isAdmin()) { return ['ok' => false, 'error' => 'Accès refusé']; }
    $cid = getEntrepriseId();
    $allowed = ['comptable', 'secretaire', 'employe'];
    if (!in_array($role, $allowed, true)) { return ['ok' => false, 'error' => 'Rôle invalide']; }

    // email déjà membre de cette entreprise ?
    $st = $conn->prepare("SELECT u.id FROM users u JOIN company_users cu ON cu.user_id=u.id
                          WHERE u.email=:e AND cu.company_id=:c");
    $st->execute([':e' => $email, ':c' => $cid]);
    if ($st->fetchColumn()) { return ['ok' => false, 'error' => 'Cet email est déjà membre de votre entreprise']; }

    try {
        $conn->beginTransaction();
        // utilisateur existant ailleurs ? on le réutilise, sinon on le crée
        $st = $conn->prepare("SELECT id FROM users WHERE email = :e");
        $st->execute([':e' => $email]);
        $uid = $st->fetchColumn();
        if (!$uid) {
            $tmp = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
            $st = $conn->prepare("INSERT INTO users (nom, email, password, statut, email_verifie, must_change_password)
                                  VALUES (:n, :e, :p, 'en_attente', FALSE, TRUE) RETURNING id");
            $st->execute([':n' => $prenom, ':e' => $email, ':p' => $tmp]);
            $uid = $st->fetchColumn();
        }
        $st = $conn->prepare("INSERT INTO company_users (company_id, user_id, role) VALUES (:c, :u, :r)");
        $st->execute([':c' => $cid, ':u' => $uid, ':r' => $role]);

        $token = generateToken();
        $st = $conn->prepare("INSERT INTO invitations (company_id, email, role, token_hash, expire_le)
                              VALUES (:c, :e, :r, :h, :x)");
        $st->execute([':c' => $cid, ':e' => $email, ':r' => $role, ':h' => hashToken($token), ':x' => tokenExpiry()]);
        $conn->commit();

        mailInvitation($email, $prenom, $role, $token);
        return ['ok' => true];
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/** Accepte une invitation : change le mot de passe puis active l'accès. */
function acceptInvitation($conn, $token, $newPassword) {
    $row = verifyToken($conn, 'invitations', $token);
    if (!$row) { return false; }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    try {
        $conn->beginTransaction();
        $st = $conn->prepare("UPDATE users SET password=:p, statut='active', email_verifie=TRUE, must_change_password=FALSE WHERE email=:e");
        $st->execute([':p' => $hash, ':e' => $row['email']]);
        consumeToken($conn, 'invitations', $row['id']);
        $conn->commit();
        return true;
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        return false;
    }
}

function logout() {
    session_destroy();
    redirect('login.php');
}
