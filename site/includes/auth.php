<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);
}

require_once __DIR__ . '/helpers.php';

/**
 * Returns the currently authenticated user row, or null.
 */
function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    start_app_session();
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        $cached = null;
        return null;
    }
    try {
        $stmt = db()->prepare('SELECT id, name, username, email, phone, role, avatar_initial, avatar_image, branch_id, is_active, created_at FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            $cached = null;
            return null;
        }
        $cached = $user;
        return $cached;
    } catch (Throwable $e) {
        $cached = null;
        return null;
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], ['admin', 'coach'], true);
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'يرجى تسجيل الدخول للوصول إلى حسابك.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'portal/'));
    }
    return $user;
}

/**
 * Stealth admin guard: returns HTTP 404 to non-admins so probing /admin/
 * does not reveal that a dashboard exists.
 */
function require_admin(): array
{
    $user = current_user();
    if ($user === null || !in_array($user['role'], ['admin', 'coach'], true)) {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="robots" content="noindex,nofollow"><title>404 — الصفحة غير موجودة</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#0E0E10;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}'
            . '.b{text-align:center;max-width:420px;}h1{font-size:64px;margin:0;color:#7D293C;}p{color:#D4D4D8;}a{display:inline-block;margin-top:16px;background:#5B0E24;color:#fff;padding:10px 26px;border-radius:9999px;text-decoration:none;font-weight:700;}</style></head>'
            . '<body><div class="b"><h1>404</h1><p>الصفحة المطلوبة غير موجودة.</p><a href="' . e(url('')) . '">العودة للرئيسية</a></div></body></html>';
        exit;
    }
    return $user;
}

/**
 * Simple file-backed brute-force rate limiter (5 failed attempts / 15 min).
 */
function _ratelimit_file(): string
{
    return dirname(__DIR__) . '/config/.login.ratelimit';
}

function _ratelimit_key(string $email): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return hash('sha256', $ip . '|' . mb_strtolower(trim($email), 'UTF-8'));
}

function _ratelimit_load(): array
{
    $file = _ratelimit_file();
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : [];
    return is_array($data) ? $data : [];
}

function _ratelimit_save(array $data): void
{
    $file = _ratelimit_file();
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

function login_lock_seconds(string $email): int
{
    $key = _ratelimit_key($email);
    $data = _ratelimit_load();
    $entry = $data[$key] ?? null;
    if (!is_array($entry)) {
        return 0;
    }
    $until = (int)($entry['lock_until'] ?? 0);
    return max(0, $until - time());
}

function record_failed_login(string $email): void
{
    $key = _ratelimit_key($email);
    $now = time();
    $data = _ratelimit_load();
    // Prune stale records
    foreach ($data as $k => $v) {
        if (($v['last'] ?? 0) < $now - 3600) {
            unset($data[$k]);
        }
    }
    $count = (int)($data[$key]['count'] ?? 0) + 1;
    $lockUntil = ($count >= 5) ? ($now + 900) : 0; // 15 minutes lockout
    $data[$key] = ['count' => $count, 'last' => $now, 'lock_until' => $lockUntil];
    _ratelimit_save($data);
}

function clear_failed_logins(string $email): void
{
    $key = _ratelimit_key($email);
    $data = _ratelimit_load();
    if (isset($data[$key])) {
        unset($data[$key]);
        _ratelimit_save($data);
    }
}

/**
 * Attempt login with email or username and password.
 */
function attempt_login(string $identifier, string $password): ?array
{
    $normalized = mb_strtolower(trim($identifier), 'UTF-8');
    $stmt = db()->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1');
    $stmt->execute([$normalized, $normalized]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        record_failed_login($normalized);
        return null;
    }
    clear_failed_logins($normalized);
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    return $user;
}

function logout_user(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function first_initial(string $name): string
{
    $trimmed = trim($name);
    if ($trimmed === '') {
        return 'أ';
    }
    return mb_substr($trimmed, 0, 1, 'UTF-8');
}
