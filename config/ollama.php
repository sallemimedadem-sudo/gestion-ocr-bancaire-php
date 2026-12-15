<?php
/**
 * config/ollama.php — Réglages de connexion au serveur Ollama local.
 * Modifiez ces constantes si votre installation Ollama diffère.
 */

// Adresse du serveur Ollama local (jamais d'API externe).
define('OLLAMA_HOST', 'http://localhost:11434');

// Nom exact du modèle installé localement (voir `ollama list`).
define('OLLAMA_MODEL', 'qwen2.5');

// Délai maximum (secondes) accordé à Ollama pour répondre.
// Un modèle local peut être lent selon le matériel : on laisse une marge.
define('OLLAMA_TIMEOUT', 60);

// Délai maximum (secondes) pour établir la connexion (Ollama non lancé = échec rapide).
define('OLLAMA_CONNECT_TIMEOUT', 3);

// Nombre de messages précédents (user + assistant) réinjectés comme contexte
// à chaque nouvelle question, pour garder une conversation cohérente sans
// envoyer un historique illimité au modèle.
define('OLLAMA_HISTORY_LIMIT', 10);

// Longueur maximale (caractères) acceptée pour un message utilisateur.
define('CHATBOT_MAX_MESSAGE_LENGTH', 1000);

// Longueur maximale (tokens) de la réponse générée par le modèle.
// Évite les réponses interminables et accélère l'affichage.
define('OLLAMA_MAX_TOKENS', 450);

// --- Limitation des requêtes (anti-spam) --------------------------------
// Nombre maximum de messages qu'un même utilisateur peut envoyer pendant
// la fenêtre ci-dessous. Protège Ollama (ressources locales limitées) et
// évite les abus.
define('CHATBOT_RATE_LIMIT_MAX', 15);
define('CHATBOT_RATE_LIMIT_WINDOW_SECONDS', 120);
