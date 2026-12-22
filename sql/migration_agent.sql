-- ============================================================
-- Migration Sprint 3 — Agent IA financier
-- Tables : conversations, messages, pending_actions, ai_usages
-- ============================================================

BEGIN;

-- 1. Conversations
CREATE TABLE IF NOT EXISTS conversations (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    titre VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Messages
CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    conversation_id INTEGER NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL CHECK (role IN ('user','assistant')),
    contenu TEXT NOT NULL,
    outils_utilises TEXT,
    periode VARCHAR(100),
    filtres TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Actions en attente de confirmation
CREATE TABLE IF NOT EXISTS pending_actions (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    outil VARCHAR(50) NOT NULL,
    parametres TEXT NOT NULL,
    description TEXT NOT NULL,
    statut VARCHAR(20) DEFAULT 'en_attente' CHECK (statut IN ('en_attente','confirmee','refusee')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    traitee_at TIMESTAMP
);

-- 4. Journal des usages IA (limite de requetes + tracabilite)
CREATE TABLE IF NOT EXISTS ai_usages (
    id SERIAL PRIMARY KEY,
    entreprise_id INTEGER NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    question TEXT,
    outils TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Index
CREATE INDEX IF NOT EXISTS idx_conversations_entreprise ON conversations(entreprise_id);
CREATE INDEX IF NOT EXISTS idx_messages_conversation ON messages(conversation_id);
CREATE INDEX IF NOT EXISTS idx_pending_entreprise ON pending_actions(entreprise_id);
CREATE INDEX IF NOT EXISTS idx_ai_usages_entreprise_date ON ai_usages(entreprise_id, created_at);

COMMIT;
