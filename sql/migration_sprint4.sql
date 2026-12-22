-- ============================================================
-- Migration Sprint 4 — Alertes intelligentes, budgets et évaluation
-- Tables : alertes, budgets, taches_planifiees
-- ============================================================

BEGIN;

-- 1. Alertes (US 26) : une alerte par événement et par entreprise (déduplication via "cle")
CREATE TABLE IF NOT EXISTS alertes (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    type VARCHAR(20) NOT NULL CHECK (type IN ('echeance','retard','anomalie','budget')),
    niveau VARCHAR(10) NOT NULL DEFAULT 'warning' CHECK (niveau IN ('info','warning','danger')),
    titre VARCHAR(200) NOT NULL,
    message TEXT,
    cle VARCHAR(120) NOT NULL,
    lien VARCHAR(200),
    lu BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (entreprise_id, cle)
);

-- 2. Budgets mensuels par catégorie (US 27) : un seul budget par catégorie et par entreprise
CREATE TABLE IF NOT EXISTS budgets (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    categorie VARCHAR(100) NOT NULL,
    montant NUMERIC(15,2) NOT NULL CHECK (montant > 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (entreprise_id, categorie)
);

-- 3. Tâches planifiées (génération quotidienne des alertes, purge des conversations à 90 jours)
CREATE TABLE IF NOT EXISTS taches_planifiees (
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    nom VARCHAR(50) NOT NULL,
    derniere_execution DATE,
    PRIMARY KEY (entreprise_id, nom)
);

-- 4. Index
CREATE INDEX IF NOT EXISTS idx_alertes_entreprise_date ON alertes(entreprise_id, created_at);
CREATE INDEX IF NOT EXISTS idx_alertes_entreprise_lu ON alertes(entreprise_id, lu);
CREATE INDEX IF NOT EXISTS idx_budgets_entreprise ON budgets(entreprise_id);

COMMIT;
