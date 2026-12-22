<?php
// includes/tokens.php — génération et vérification des jetons (hashé en base)

require_once __DIR__ . '/../config/database.php';

/** Génère un jeton aléatoire cryptographiquement sûr (64 caractères hex). */
function generateToken() {
    return bin2hex(random_bytes(32));
}

/** Empreinte SHA-256 du jeton (c'est elle qui est stockée en base). */
function hashToken($token) {
    return hash('sha256', $token);
}

/** Durée de validité : 24 heures. */
function tokenExpiry($hours = 24) {
    return date('Y-m-d H:i:s', time() + $hours * 3600);
}

/**
 * Vérifie un jeton dans une table (activations ou invitations).
 * Retourne la ligne si valide, sinon false.
 */
function verifyToken($conn, $table, $token) {
    if (!in_array($table, ['activations', 'invitations'], true)) {
        return false;
    }
    $hash = hashToken($token);
    $stmt = $conn->prepare("SELECT * FROM $table 
                            WHERE token_hash = :h AND utilise_le IS NULL AND expire_le > NOW()");
    $stmt->execute([':h' => $hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: false;
}

/** Marque un jeton comme utilisé. */
function consumeToken($conn, $table, $id) {
    $stmt = $conn->prepare("UPDATE $table SET utilise_le = NOW() WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}
