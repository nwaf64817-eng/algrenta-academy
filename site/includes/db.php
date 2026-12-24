<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);
}

require_once __DIR__ . '/../config/config.php';

/**
 * Returns a shared PDO database connection (MySQL/MariaDB).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        $isInstalled = is_file(__DIR__ . '/../config/config.local.php');
        if (!$isInstalled && is_file(__DIR__ . '/../install.php') && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
            header('Location: ' . url('install.php'));
            exit;
        }
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>خطأ في الاتصال بقاعدة البيانات</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#0E0E10;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}';
        echo '.box{max-width:520px;background:#191617;border:1px solid #7D293C;border-radius:16px;padding:32px;text-align:center;}a{display:inline-block;margin-top:16px;background:#5B0E24;color:#fff;padding:12px 28px;border-radius:9999px;text-decoration:none;font-weight:700;}</style></head>';
        echo '<body><div class="box"><h1>تعذر الاتصال بقاعدة البيانات</h1>';
        echo '<p style="color:#D4D4D8;line-height:1.8;">تأكد من إعداد بيانات قاعدة البيانات بشكل صحيح في <code>config/config.local.php</code> أو قم بتشغيل معالج التثبيت.</p>';
        if (!$isInstalled && is_file(__DIR__ . '/../install.php')) {
            echo '<a href="' . e(url('install.php')) . '">فتح معالج التثبيت</a>';
        }
        echo '</div></body></html>';
        exit;
    }

    return $pdo;
}
