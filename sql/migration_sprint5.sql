-- ============================================================
-- Migration Sprint 5 — Scan intelligent de documents (Computer Vision)
-- Table : documents_scannes
-- ============================================================

BEGIN;

CREATE TABLE IF NOT EXISTS documents_scannes (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    fichier VARCHAR(255) NOT NULL,              -- nom aléatoire stocké hors racine web
    nom_original VARCHAR(255),
    mime VARCHAR(50) NOT NULL,                  -- image/jpeg, image/png, application/pdf
    taille INTEGER NOT NULL,                   -- octets
    sha256 VARCHAR(64) NOT NULL,                -- empreinte du fichier (doublons)
    type VARCHAR(10) NOT NULL DEFAULT 'facture' CHECK (type IN ('facture','ticket')),
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente','analyse','valide','rejete','echec')),
    champs_extraits TEXT,                      -- JSON des champs reconnus
    scores TEXT,                              -- JSON des scores de confiance par champ
    texte_ocr TEXT,                           -- texte brut reconnu
    temps_traitement NUMERIC(8,2),             -- secondes
    facture_id INTEGER REFERENCES factures(id) ON DELETE SET NULL,
    depense_id INTEGER REFERENCES depenses(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_documents_entreprise ON documents_scannes(entreprise_id);
CREATE INDEX IF NOT EXISTS idx_documents_sha ON documents_scannes(entreprise_id, sha256);
CREATE INDEX IF NOT EXISTS idx_documents_statut ON documents_scannes(entreprise_id, statut);

COMMIT;
