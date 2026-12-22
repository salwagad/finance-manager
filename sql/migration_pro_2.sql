-- ============================================================
-- Migration PRO (suite) : retirer l'ancienne colonne users.entreprise_id
-- Le lien utilisateur <-> entreprise se fait maintenant via company_users.
-- Les tables métier (factures, depenses, revenues, logs) gardent
-- entreprise_id qui pointe désormais vers companies(id).
-- ============================================================

BEGIN;

ALTER TABLE users DROP COLUMN IF EXISTS entreprise_id;

-- Vue de compatibilité : garde le nom "entreprise_id" lisible pour le code existant
CREATE OR REPLACE VIEW v_company_of AS
SELECT c.id AS company_id, c.nom, c.matricule_fiscal, c.secteur_activite, c.statut
FROM companies c;

COMMIT;
