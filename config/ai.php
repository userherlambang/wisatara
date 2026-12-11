<?php
declare(strict_types=1);

/**
 * WISATARA AI Configuration
 * Reads optional external LLM credentials strictly from environment variables
 * or an optional untracked server-side file (config/ai_secrets.php).
 * Never expose keys to frontend JavaScript.
 */

require_once __DIR__ . '/database.php';

$secretsFile = __DIR__ . '/ai_secrets.php';
if (is_file($secretsFile)) {
    require_once $secretsFile;
}

define('WISATARA_AI_PROVIDER', getenv('WISATARA_AI_PROVIDER') ?: (defined('WISATARA_SECRET_PROVIDER') ? WISATARA_SECRET_PROVIDER : 'gemini'));
define('WISATARA_AI_MODEL', getenv('WISATARA_AI_MODEL') ?: (defined('WISATARA_SECRET_MODEL') ? WISATARA_SECRET_MODEL : 'gemini-2.5-flash'));

$resolvedApiKey = getenv('WISATARA_AI_API_KEY')
    ?: getenv('GEMINI_API_KEY')
    ?: getenv('OPENAI_API_KEY')
    ?: (defined('WISATARA_SECRET_KEY') ? WISATARA_SECRET_KEY : '');

define('WISATARA_AI_API_KEY', trim((string)$resolvedApiKey));
define('WISATARA_AI_ENABLED', WISATARA_AI_API_KEY !== '');
define('WISATARA_AI_RATE_LIMIT_PER_MIN', 20);
