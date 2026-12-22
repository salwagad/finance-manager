-- Ajout du type de paiement 'effet' et du n° effet pour les factures
ALTER TABLE factures DROP CONSTRAINT factures_type_paiement_check;
ALTER TABLE factures ADD CONSTRAINT factures_type_paiement_check
    CHECK (type_paiement IN ('espèces', 'chèque', 'traite', 'effet'));
ALTER TABLE factures ADD COLUMN numero_effet VARCHAR(50);