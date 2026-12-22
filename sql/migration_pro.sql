-- ============================================================
-- Migration PRO : entreprise + admin + rôles par entreprise
-- Base : smart_finance_manager
-- ============================================================

BEGIN;

-- 1) L'entreprise devient "companies" (les FK existantes suivent le RENAME)
ALTER TABLE entreprises RENAME TO companies;

-- 2) Nouveaux champs entreprise
ALTER TABLE companies
    ADD COLUMN matricule_fiscal VARCHAR(50),
    ADD COLUMN secteur_activite VARCHAR(150),
    ADD COLUMN statut VARCHAR(20) DEFAULT 'active',
    ADD COLUMN email_verifie BOOLEAN DEFAULT TRUE;

-- valeurs pour les données existantes (à remplacer par le vrai matricule)
UPDATE companies SET matricule_fiscal = 'LEGACY-' || LPAD(id::text, 6, '0') WHERE matricule_fiscal IS NULL;
ALTER TABLE companies ALTER COLUMN matricule_fiscal SET NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_companies_matricule ON companies(matricule_fiscal);

-- plus de mot de passe sur l'entreprise (on se connecte toujours en tant que personne)
ALTER TABLE companies DROP COLUMN password;

-- 3) Nouveaux champs utilisateur
ALTER TABLE users
    ADD COLUMN statut VARCHAR(20) DEFAULT 'active',
    ADD COLUMN email_verifie BOOLEAN DEFAULT TRUE,
    ADD COLUMN must_change_password BOOLEAN DEFAULT FALSE;
UPDATE users SET statut = 'active', email_verifie = TRUE;

-- 4) Table de liaison : un utilisateur a un rôle DANS une entreprise
CREATE TABLE company_users (
    id SERIAL PRIMARY KEY,
    company_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin','comptable','secretaire','employe')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(company_id, user_id)
);

-- migration des rôles existants (assistante -> secrétaire)
INSERT INTO company_users (company_id, user_id, role)
SELECT entreprise_id, id,
       CASE WHEN role = 'assistante' THEN 'secretaire' ELSE role END
FROM users;

-- le rôle ne vit plus dans users
ALTER TABLE users DROP COLUMN role;

-- 5) Jetons d'activation (création entreprise)
CREATE TABLE activations (
    id SERIAL PRIMARY KEY,
    company_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expire_le TIMESTAMP NOT NULL,
    utilise_le TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6) Jetons d'invitation (création personnel)
CREATE TABLE invitations (
    id SERIAL PRIMARY KEY,
    company_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    email VARCHAR(100) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('comptable','secretaire','employe')),
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expire_le TIMESTAMP NOT NULL,
    utilise_le TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7) Index
CREATE INDEX IF NOT EXISTS idx_company_users_company ON company_users(company_id);
CREATE INDEX IF NOT EXISTS idx_company_users_user   ON company_users(user_id);
CREATE INDEX IF NOT EXISTS idx_invitations_token    ON invitations(token_hash);
CREATE INDEX IF NOT EXISTS idx_activations_token    ON activations(token_hash);

COMMIT;
