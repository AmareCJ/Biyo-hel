<?php
// ============================================================
// BIYO-HELL WATER MANAGEMENT SYSTEM - Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Bedel username-kaaga
define('DB_PASS', '');           // Bedel password-kaaga
define('DB_NAME', 'biyo_hell_db');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Biyo-Hell Water Management');
define('APP_VERSION', '1.0.0');
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';
// Always resolve to the project root, not the current page's dir
$docRoot  = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$projPath = str_replace('\\', '/', __DIR__);          // config/ folder
$projRoot = dirname($projPath);                        // project root folder
$projectDir = str_replace($docRoot, '', $projRoot);    // e.g. /water tunker
define('APP_URL', $protocol . $domainName . $projectDir);
define('APP_LANG', 'so'); // Somali

// Security
define('SESSION_TIMEOUT', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('SALT', 'BiyoHell@2024#SecureKey!');

// Pagination
define('RECORDS_PER_PAGE', 15);

// Timezone
date_default_timezone_set('Africa/Mogadishu');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
