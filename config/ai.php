<?php
declare(strict_types=1);

/**
 * WISATARA AI Configuration
 * Reads external LLM credentials strictly from server-side .env, environment variables,
 * or optional config/ai_secrets.php. Never expose keys to frontend JavaScript.
 */

require_once __DIR__ . '/database.php';

$secretsFile = __DIR__ . '/ai_secrets.php';
if (is_file($secretsFile)) {
    require_once $secretsFile;
}

define('WISATARA_AI_PROVIDER', wisataraEnv('WISATARA_AI_PROVIDER') ?: (defined('WISATARA_SECRET_PROVIDER') ? WISATARA_SECRET_PROVIDER : 'gemini'));
define('WISATARA_AI_MODEL', wisataraEnv('WISATARA_AI_MODEL') ?: (defined('WISATARA_SECRET_MODEL') ? WISATARA_SECRET_MODEL : 'gemini-2.5-flash'));

$resolvedApiKey = wisataraEnv('WISATARA_AI_API_KEY')
    ?: wisataraEnv('GEMINI_API_KEY')
    ?: wisataraEnv('OPENAI_API_KEY')
    ?: (defined('WISATARA_SECRET_KEY') ? WISATARA_SECRET_KEY : '');

define('WISATARA_AI_API_KEY', trim((string)$resolvedApiKey));
define('WISATARA_AI_ENABLED', WISATARA_AI_API_KEY !== '');
define('WISATARA_AI_RATE_LIMIT_PER_MIN', 20);
