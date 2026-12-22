-- Schéma de la base de données SmartFinanceManager (multi-entreprises)
CREATE DATABASE smart_finance_manager;
\c smart_finance_manager;

-- Table entreprises (chaque entreprise a son propre espace + compte)
CREATE TABLE entreprises (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(200) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(50),
    adresse TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table users (admin créé à l'inscription, puis comptable / assistante ajoutés par l'admin)
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'assistante',
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table factures (toutes les données sont isolées par entreprise_id)
CREATE TABLE factures (
    id SERIAL PRIMARY KEY,
    fournisseur VARCHAR(200) NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date_facture DATE NOT NULL,
    type_paiement VARCHAR(20) CHECK (type_paiement IN ('espèces', 'chèque', 'traite', 'effet')),
    statut VARCHAR(20) DEFAULT 'non payé' CHECK (statut IN ('payé', 'non payé')),
    date_echeance DATE NOT NULL,
    numero_cheque VARCHAR(50),
    numero_traite VARCHAR(50),
    numero_effet VARCHAR(50),
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table depenses
CREATE TABLE depenses (
    id SERIAL PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date DATE NOT NULL,
    description TEXT,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table revenus
CREATE TABLE revenus (
    id SERIAL PRIMARY KEY,
    montant DECIMAL(15,2) NOT NULL,
    date DATE NOT NULL,
    description TEXT,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table logs
CREATE TABLE logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    action VARCHAR(255) NOT NULL,
    ip VARCHAR(45),
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index pour l'isolation rapide par entreprise
CREATE INDEX idx_users_entreprise ON users(entreprise_id);
CREATE INDEX idx_factures_entreprise ON factures(entreprise_id);
CREATE INDEX idx_depenses_entreprise ON depenses(entreprise_id);
CREATE INDEX idx_revenus_entreprise ON revenus(entreprise_id);
CREATE INDEX idx_logs_entreprise ON logs(entreprise_id);