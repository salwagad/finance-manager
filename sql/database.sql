-- Création de la base de données
CREATE DATABASE smart_finance_manager;
\c smart_finance_manager;

-- Table users
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'assistante',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table factures
CREATE TABLE factures (
    id SERIAL PRIMARY KEY,
    fournisseur VARCHAR(200) NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date_facture DATE NOT NULL,
    type_paiement VARCHAR(20) CHECK (type_paiement IN ('espèces', 'chèque', 'traite')),
    statut VARCHAR(20) DEFAULT 'non payé' CHECK (statut IN ('payé', 'non payé')),
    date_echeance DATE NOT NULL,
    numero_cheque VARCHAR(50),
    numero_traite VARCHAR(50),
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table revenus
CREATE TABLE revenus (
    id SERIAL PRIMARY KEY,
    montant DECIMAL(15,2) NOT NULL,
    date DATE NOT NULL,
    description TEXT,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table logs
CREATE TABLE logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    action VARCHAR(255) NOT NULL,
    ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertion d'un admin par défaut
INSERT INTO users (nom, email, password, role) 
VALUES ('Admin', 'admin@gmail.com', '$2y$10$YourHashedPasswordHere', 'admin');
-- Mot de passe: admin123
