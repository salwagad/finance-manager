-- Migration multi-entreprises 2026
-- Ajoute une table entreprises + isole les données par entreprise.

CREATE TABLE entreprises (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(200) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(50),
    adresse TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users ADD COLUMN entreprise_id INTEGER REFERENCES entreprises(id) ON DELETE CASCADE;
ALTER TABLE factures ADD COLUMN entreprise_id INTEGER REFERENCES entreprises(id) ON DELETE CASCADE;
ALTER TABLE depenses ADD COLUMN entreprise_id INTEGER REFERENCES entreprises(id) ON DELETE CASCADE;
ALTER TABLE revenus ADD COLUMN entreprise_id INTEGER REFERENCES entreprises(id) ON DELETE CASCADE;
ALTER TABLE logs ADD COLUMN entreprise_id INTEGER REFERENCES entreprises(id) ON DELETE CASCADE;

-- Backfill: les données existantes rejoignent l'entreprise "Mon Entreprise"
INSERT INTO entreprises (nom, email, password)
VALUES ('Mon Entreprise', 'admin@gmail.com', 'PLACEHOLDER_HASH');
-- Le mot de passe de cette entreprise est administrable par l'admin
-- admin@gmail.com / admin123 (l'admin peut le modifier via sa session).

UPDATE users SET entreprise_id = 1 WHERE entreprise_id IS NULL;
UPDATE factures SET entreprise_id = 1 WHERE entreprise_id IS NULL;
UPDATE depenses SET entreprise_id = 1 WHERE entreprise_id IS NULL;
UPDATE revenus SET entreprise_id = 1 WHERE entreprise_id IS NULL;
UPDATE logs SET entreprise_id = 1 WHERE entreprise_id IS NULL;

ALTER TABLE users ALTER COLUMN entreprise_id SET NOT NULL;
ALTER TABLE factures ALTER COLUMN entreprise_id SET NOT NULL;
ALTER TABLE depenses ALTER COLUMN entreprise_id SET NOT NULL;
ALTER TABLE revenus ALTER COLUMN entreprise_id SET NOT NULL;
ALTER TABLE logs ALTER COLUMN entreprise_id SET NOT NULL;

CREATE INDEX idx_users_entreprise ON users(entreprise_id);
CREATE INDEX idx_factures_entreprise ON factures(entreprise_id);
CREATE INDEX idx_depenses_entreprise ON depenses(entreprise_id);
CREATE INDEX idx_revenus_entreprise ON revenus(entreprise_id);
CREATE INDEX idx_logs_entreprise ON logs(entreprise_id);