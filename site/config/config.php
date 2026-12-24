<?php
/**
 * Algrenta Football Academy — Core Configuration
 * Compatible with Hostinger Shared / Business Hosting (PHP 8.0+ recommended 8.1/8.2/8.3 & MySQL/MariaDB)
 */
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);
}

// Load local overrides created by install.php if present
$localConfigFile = __DIR__ . '/config.local.php';
$localConfig = is_file($localConfigFile) ? (require $localConfigFile) : [];

define('APP_NAME', $localConfig['app_name'] ?? 'أكاديمية القرينتا لكرة القدم');
define('APP_BRAND_EN', 'ALGRENTA');
define('APP_URL', rtrim($localConfig['app_url'] ?? '', '/'));
define('APP_ENV', $localConfig['app_env'] ?? 'production');
define('APP_TIMEZONE', $localConfig['timezone'] ?? 'Asia/Riyadh');

// Database Credentials (Hostinger hPanel -> Databases -> MySQL Databases)
define('DB_HOST', $localConfig['db_host'] ?? 'localhost');
define('DB_PORT', (string)($localConfig['db_port'] ?? '3306'));
define('DB_NAME', $localConfig['db_name'] ?? 'u123456789_algrenta');
define('DB_USER', $localConfig['db_user'] ?? 'u123456789_algrenta');
define('DB_PASS', $localConfig['db_pass'] ?? '');
define('DB_CHARSET', 'utf8mb4');

// File Uploads
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024); // 3 MB

// Base path auto-detection (works at domain root OR inside a subfolder)
if (!defined('BASE_PATH')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $appRoot = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
    if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $detected = rtrim(substr($appRoot, strlen($docRoot)), '/');
    } else {
        $detected = '';
    }
    define('BASE_PATH', $detected);
}

date_default_timezone_set(APP_TIMEZONE);

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
