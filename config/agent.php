<?php
// config/agent.php — configuration du service IA (Sprint 3)

if (!function_exists('agent_config')) {
    function agent_config() {
        return [
            // Secret HMAC : en production, mettre dans une variable d'environnement
            'secret'    => getenv('AGENT_SECRET') ?: 'smartfinance_agent_secret_2026_changez_moi',
            'token_ttl' => 300,   // 5 minutes
            'max_req_h' => 20,    // limite de requêtes par heure et par utilisateur
            'max_len'   => 2000,  // longueur max d'un message
            // Mode LLM : 'local' (moteur d'intentions PHP) ou 'api' (nécessite une clé)
            'mode'      => getenv('AGENT_MODE') ?: 'api',   // 'local' = moteur PHP, 'api' = service Python + Groq
            'llm_url'   => getenv('AGENT_LLM_URL') ?: 'http://127.0.0.1:8001/v1/chat',
            'llm_key'   => getenv('AGENT_LLM_KEY') ?: '',
        ];
    }
}
