<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

/**
 * Start a hardened PHP session.
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    session_name('ALGRENTA_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape HTML output safely.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate an internal application URL (works at root or subfolder).
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if (BASE_PATH === '') {
        return '/' . $clean;
    }
    return BASE_PATH . ($clean === '' ? '/' : '/' . $clean);
}

/**
 * Generate a URL for static assets (css/js/images).
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Redirect cleanly and exit.
 */
function redirect(string $path)
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

/**
 * Send JSON response and exit.
 */
function json_response(array $payload, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * CSRF protection helpers.
 */
function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    start_app_session();
    $provided = $token ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $expected = $_SESSION['_csrf_token'] ?? '';
    return is_string($provided) && $expected !== '' && hash_equals($expected, $provided);
}

/**
 * Flash messages stored in session.
 */
function set_flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    start_app_session();
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Format currency price using site settings.
 */
function format_price(float|int|string $amount, ?string $currency = null): string
{
    $cur = $currency ?? setting('currency', 'ر.س');
    $num = (float)$amount;
    $formatted = ($num == (int)$num) ? number_format($num, 0) : number_format($num, 2);
    return $formatted . ' ' . $cur;
}

/**
 * Retrieve cached site settings from DB.
 */
function settings_all(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $defaults = [
        'site_name' => 'أكاديمية القرينتا الرياضية',
        'site_short_name' => 'أكاديمية القرينتا',
        'logo_image' => '',
        'logo_size' => '72',
        'announcement_text' => 'كرة القدم • البادل • كرة السلة • المسابح — احجز حصتك التجريبية المجانية الآن!',
        'announcement_cta' => 'احجز الآن',
        'phone' => '+966 50 123 4567',
        'email' => 'coach@algrenta-academy.sa',
        'address' => 'جدة — حي أبرق الرغامة، المملكة العربية السعودية',
        'branches_summary' => 'فرع جدة — حي أبرق الرغامة',
        'currency' => 'ر.س',
        'footer_bio' => 'وجهة رياضية متكاملة تجمع بين أكاديميات كرة القدم، ملاعب البادل، صالات كرة السلة، والمسابح الأولمبية منذ 2014.',
        'copyright_text' => '© 2026 أكاديمية القرينتا الرياضية. جميع الحقوق محفوظة.',
        'map_title' => 'مجمع وملاعب أكاديمية القرينتا الرياضية',
        'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3712.2330144000066!2d39.3002864!3d21.4985911!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x15c3cd821d5d5b47%3A0x98a3c28e079b0ada!2z2YXYs9io2K0g2KfZhNmC2LHZitmG2KrYpyDYp9mE2KrYudmE2YrZhdmK!5e0!3m2!1sar!2ssa!4v1797879795952!5m2!1sar!2ssa',
        'map_share_url' => 'https://share.google/7cgsrtng9QThzbzFa',
        'ticker_enabled' => '1',
        'ticker_text' => 'التسجيل مفتوح لموسم 2026 في كرة القدم والبادل وكرة السلة والسباحة | احجز ملعب بادل بانورامي أو صالة سلة أو حصة سباحة الآن | خصم 15% على باقات الاشتراك الشامل للأعضاء | مسابح داخلية مكيفة ومدربون معتمدون',
        'ticker_bg' => '#5B0E24',
        'ticker_color' => '#FFFFFF',
        'ticker_speed' => '28',
        'ticker_link' => 'contact.php?subject=trial',
        'whatsapp' => '+966501234567',
        'instagram' => '',
        'twitter' => '',
        'tiktok' => '',
        'snapchat' => '',
        'youtube' => '',
    ];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback to defaults if settings table not yet seeded
    }
    $cache = $defaults;
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return (string)($all[$key] ?? $default);
}

/**
 * Smart default product options (size, color/spec) based on product name/category.
 * Returns ['size_label' => string, 'sizes' => string[], 'color_label' => string, 'colors' => string[]].
 */
function product_options(array $product): array
{
    $name = (string)($product['name'] ?? '');
    $cat = (string)($product['category'] ?? '');

    if (mb_strpos($name, 'حذاء', 0, 'UTF-8') !== false) {
        return [
            'size_label' => 'المقاس (أوروبي)',
            'sizes' => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45'],
            'default_size' => '41',
            'color_label' => 'اللون',
            'colors' => ['أحمر / أبيض', 'عنابي / أسود', 'أسود بالكامل'],
            'default_color' => 'أحمر / أبيض',
        ];
    }
    if (mb_strpos($name, 'كرة', 0, 'UTF-8') !== false) {
        return [
            'size_label' => 'مقاس الكرة',
            'sizes' => ['مقاس 3 (أطفال)', 'مقاس 4 (صالات/ناشئين)', 'مقاس 5 (رسمي)'],
            'default_size' => 'مقاس 4 (صالات/ناشئين)',
            'color_label' => 'التصميم',
            'colors' => ['أبيض / أسود كلاسيكي', 'عنابي القرينتا'],
            'default_color' => 'أبيض / أسود كلاسيكي',
        ];
    }
    if (mb_strpos($name, 'مضرب', 0, 'UTF-8') !== false) {
        return [
            'size_label' => 'الوزن',
            'sizes' => ['355 جم (خفيف)', '365 جم (متوازن)', '375 جم (قوة)'],
            'default_size' => '365 جم (متوازن)',
            'color_label' => 'القبضة',
            'colors' => ['قياسي', 'مع غريب إضافي'],
            'default_color' => 'قياسي',
        ];
    }
    if (mb_strpos($name, 'أقماع', 0, 'UTF-8') !== false) {
        return [
            'size_label' => 'عدد القطع',
            'sizes' => ['20 قطعة', '40 قطعة', '60 قطعة'],
            'default_size' => '20 قطعة',
            'color_label' => 'الألوان',
            'colors' => ['متعدد الألوان', 'أحمر / أبيض', 'عنابي / أسود'],
            'default_color' => 'متعدد الألوان',
        ];
    }
    if ($cat === 'apparel' || mb_strpos($name, 'قميص', 0, 'UTF-8') !== false || mb_strpos($name, 'باقة', 0, 'UTF-8') !== false) {
        return [
            'size_label' => 'المقاس',
            'sizes' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            'default_size' => 'M',
            'color_label' => 'اللون',
            'colors' => ['عنابي رسمي', 'أسود', 'أبيض'],
            'default_color' => 'عنابي رسمي',
        ];
    }
    return [
        'size_label' => 'الخيار',
        'sizes' => ['قياسي'],
        'default_size' => 'قياسي',
        'color_label' => 'اللون',
        'colors' => ['عنابي رسمي', 'أسود'],
        'default_color' => 'عنابي رسمي',
    ];
}

/**
 * Shopping cart helpers (session-backed, supports variants: size & color).
 */
function cart_items_raw(): array
{
    start_app_session();
    $items = $_SESSION['cart'] ?? [];
    return is_array($items) ? $items : [];
}

function cart_entry_normalize($key, $val): ?array
{
    if (is_array($val)) {
        $pid = (int)($val['product_id'] ?? 0);
        $qty = max(0, (int)($val['qty'] ?? 0));
        $size = trim((string)($val['size'] ?? ''));
        $color = trim((string)($val['color'] ?? ''));
        if ($pid <= 0 || $qty <= 0) {
            return null;
        }
        return [
            'cart_key' => (string)$key,
            'product_id' => $pid,
            'qty' => $qty,
            'size' => $size,
            'color' => $color,
        ];
    }
    $pid = (int)$key;
    $qty = max(0, (int)$val);
    if ($pid <= 0 || $qty <= 0) {
        return null;
    }
    return [
        'cart_key' => (string)$pid,
        'product_id' => $pid,
        'qty' => $qty,
        'size' => '',
        'color' => '',
    ];
}

function cart_count(): int
{
    $total = 0;
    foreach (cart_items_raw() as $k => $v) {
        $norm = cart_entry_normalize($k, $v);
        if ($norm) {
            $total += $norm['qty'];
        }
    }
    return $total;
}

function cart_details(): array
{
    $raw = cart_items_raw();
    if (empty($raw)) {
        return ['items' => [], 'subtotal' => 0.0, 'count' => 0];
    }
    $normalized = [];
    $idsMap = [];
    foreach ($raw as $k => $v) {
        $norm = cart_entry_normalize($k, $v);
        if ($norm) {
            $normalized[] = $norm;
            $idsMap[$norm['product_id']] = true;
        }
    }
    if (empty($idsMap)) {
        return ['items' => [], 'subtotal' => 0.0, 'count' => 0];
    }
    $ids = array_keys($idsMap);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, name, slug, category, price, original_price, discount_percent, stock, image FROM products WHERE id IN ($placeholders) AND is_active = 1");
    $stmt->execute($ids);
    $byId = [];
    foreach ($stmt->fetchAll() as $row) {
        $byId[(int)$row['id']] = $row;
    }

    $items = [];
    $subtotal = 0.0;
    $count = 0;
    foreach ($normalized as $entry) {
        $pid = $entry['product_id'];
        if (!isset($byId[$pid])) {
            continue;
        }
        $p = $byId[$pid];
        $qty = max(1, min(99, $entry['qty']));
        $lineTotal = (float)$p['price'] * $qty;
        $parts = [];
        if ($entry['size'] !== '') {
            $parts[] = 'المقاس/الخيار: ' . $entry['size'];
        }
        if ($entry['color'] !== '') {
            $parts[] = 'اللون: ' . $entry['color'];
        }
        $p['cart_key'] = $entry['cart_key'];
        $p['size'] = $entry['size'];
        $p['color'] = $entry['color'];
        $p['variant_label'] = implode(' • ', $parts);
        $p['qty'] = $qty;
        $p['line_total'] = $lineTotal;
        $items[] = $p;
        $subtotal += $lineTotal;
        $count += $qty;
    }

    return ['items' => $items, 'subtotal' => $subtotal, 'count' => $count];
}

/**
 * Arabic date formatting helper.
 */
function format_arabic_date(?string $dateStr): string
{
    if (!$dateStr) {
        return '';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];
    return (int)date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Arabic full today header string.
 */
function arabic_today(): string
{
    $days = [
        'Sunday' => 'الأحد', 'Monday' => 'الاثنين', 'Tuesday' => 'الثلاثاء',
        'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة',
        'Saturday' => 'السبت',
    ];
    $dayName = $days[date('l')] ?? '';
    return $dayName . '، ' . format_arabic_date(date('Y-m-d'));
}

/**
 * Safe image upload handler (returns relative path like 'uploads/xyz.png' or null).
 */
function handle_image_upload(array $file, string $prefix = 'img'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('حدث خطأ أثناء رفع الصورة.');
    }
    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('حجم الصورة يجب ألا يتجاوز 3 ميجابايت.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
        throw new RuntimeException('ملف الرفع غير صالح.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('نوع الصورة غير مدعوم. يُسمح فقط بـ JPG أو PNG أو WEBP.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('الملف المرفوع ليس صورة صالحة.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $target = UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('تعذر حفظ الصورة المرفوعة.');
    }

    return 'uploads/' . $filename;
}

/**
 * Return safe image src for local asset/upload or external URL.
 */
function image_url(?string $path, string $fallback = 'assets/images/hero-match.png'): string
{
    $val = trim((string)($path ?? ''));
    if ($val === '' || preg_match('/^(javascript|data|vbscript):/i', $val) || str_starts_with($val, '//')) {
        return url($fallback);
    }
    if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
        return $val;
    }
    return url(ltrim($val, '/'));
}

/**
 * Create a clean Arabic/ASCII slug.
 */
function make_slug(string $text): string
{
    $slug = trim($text);
    $slug = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', $slug) ?? '';
    $slug = preg_replace('/[\s-]+/u', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? mb_strtolower($slug, 'UTF-8') : ('item-' . bin2hex(random_bytes(3)));
}

/**
 * Strip dangerous tags/attributes from rich HTML article content (XSS protection).
 */
function sanitize_rich_html(string $html): string
{
    $allowedTags = '<p><br><h2><h3><h4><strong><b><em><i><ul><ol><li><blockquote><a>';
    $clean = strip_tags($html, $allowedTags);
    // Remove inline event handlers (on*) and style attributes
    $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
    $clean = preg_replace('/\s+style\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
    // Neutralize javascript:/data:/vbscript: hrefs
    $clean = preg_replace('/href\s*=\s*(["\'])\s*(?:javascript|data|vbscript):[^"\']*\1/i', 'href="#"', $clean) ?? $clean;
    return $clean;
}

/**
 * Validates that an embed URL is strictly an HTTPS Google Maps embed URL.
 */
function safe_map_embed_url(string $url): string
{
    $trimmed = trim($url);
    if (str_starts_with($trimmed, 'https://www.google.com/maps/embed') || str_starts_with($trimmed, 'https://maps.google.com/')) {
        return $trimmed;
    }
    return 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3712.2330144000066!2d39.3002864!3d21.4985911!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x15c3cd821d5d5b47%3A0x98a3c28e079b0ada!2z2YXYs9io2K0g2KfZhNmC2LHZitmG2KrYpyDYp9mE2KrYudmE2YrZhdmK!5e0!3m2!1sar!2ssa!4v1797879795952!5m2!1sar!2ssa';
}

/**
 * Validate hex color strictly (#RRGGBB) to prevent CSS injection.
 */
function safe_hex_color(string $color, string $fallback = '#5B0E24'): string
{
    $c = trim($color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) === 1 ? strtoupper($c) : $fallback;
}

/**
 * Render the customizable scrolling news ticker bar.
 */
function render_news_ticker(): string
{
    if (setting('ticker_enabled', '1') !== '1') {
        return '';
    }
    $rawText = trim(setting('ticker_text', 'التسجيل مفتوح لموسم 2026 — احجز حصتك التجريبية المجانية الآن'));
    if ($rawText === '') {
        return '';
    }
    $bg = safe_hex_color(setting('ticker_bg', '#5B0E24'), '#5B0E24');
    $color = safe_hex_color(setting('ticker_color', '#FFFFFF'), '#FFFFFF');
    $speed = max(10, min(60, (int)setting('ticker_speed', '28')));
    $link = trim(setting('ticker_link', 'contact.php?subject=trial'));
    $items = array_values(array_filter(array_map('trim', explode('|', $rawText))));
    if (empty($items)) {
        $items = [$rawText];
    }
    $htmlItems = '';
    for ($rep = 0; $rep < 4; $rep++) {
        foreach ($items as $it) {
            $inner = '<span class="ticker-dot" aria-hidden="true"></span><span>' . e($it) . '</span>';
            if ($link !== '' && !preg_match('/^(javascript|data|vbscript):/i', $link) && !str_starts_with($link, '//')) {
                $href = str_starts_with($link, 'https://') ? $link : url($link);
                $htmlItems .= '<a href="' . e($href) . '" class="ticker-item hover:underline">' . $inner . '</a>';
            } else {
                $htmlItems .= '<span class="ticker-item">' . $inner . '</span>';
            }
        }
    }
    return '<div class="news-ticker" style="background:' . e($bg) . ';color:' . e($color) . ';--ticker-speed:' . $speed . 's;" role="region" aria-label="شريط أخبار الأكاديمية">'
        . '<div class="ticker-track">' . $htmlItems . '</div>'
        . '</div>';
}

/**
 * Render social media links bar (only renders links configured by admin).
 */
function render_social_links(): string
{
    $waRaw = preg_replace('/[^\d]/', '', setting('whatsapp', ''));
    $items = [
        ['label' => 'Instagram', 'icon' => 'instagram', 'url' => trim(setting('instagram', ''))],
        ['label' => 'X / Twitter', 'icon' => 'twitter', 'url' => trim(setting('twitter', ''))],
        ['label' => 'TikTok', 'icon' => 'music-2', 'url' => trim(setting('tiktok', ''))],
        ['label' => 'Snapchat', 'icon' => 'ghost', 'url' => trim(setting('snapchat', ''))],
        ['label' => 'YouTube', 'icon' => 'youtube', 'url' => trim(setting('youtube', ''))],
        ['label' => 'WhatsApp', 'icon' => 'message-circle', 'url' => $waRaw !== '' ? ('https://wa.me/' . $waRaw) : ''],
    ];
    $out = '';
    foreach ($items as $it) {
        $u = $it['url'];
        if ($u === '' || $u === '#' || !preg_match('/^https?:\/\//i', $u)) {
            continue;
        }
        $out .= '<a href="' . e($u) . '" target="_blank" rel="noopener noreferrer" aria-label="' . e($it['label']) . '" title="' . e($it['label']) . '"'
            . ' class="w-9 h-9 rounded-full bg-stadium-surface hover:bg-primary text-on-stadium flex items-center justify-center transition-colors border border-on-stadium/15">'
            . '<i data-lucide="' . e($it['icon']) . '" class="w-4 h-4"></i></a>';
    }
    return $out !== '' ? '<div class="flex flex-wrap items-center gap-2 pt-2">' . $out . '</div>' : '';
}

/**
 * Render the interactive Google Maps location card.
 */
function render_location_map(string $heightClass = 'h-[360px] md:h-[420px]'): string
{
    $title = setting('map_title', 'ملعب أكاديمية القرينتا التعليمي');
    $embed = safe_map_embed_url(setting('map_embed_url', ''));
    $share = setting('map_share_url', 'https://share.google/7cgsrtng9QThzbzFa');
    if (!str_starts_with($share, 'https://')) {
        $share = 'https://share.google/7cgsrtng9QThzbzFa';
    }
    return '<div data-reveal class="rounded-xl bg-light-surface border border-light-outline-variant shadow-md overflow-hidden">'
        . '<div class="px-6 py-4 bg-stadium-dark text-on-stadium flex flex-wrap items-center justify-between gap-3">'
        . '<div class="flex items-center gap-3">'
        . '<span class="pulse-badge w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">'
        . '<span class="material-symbols-outlined text-title-md" aria-hidden="true">location_on</span>'
        . '</span>'
        . '<div>'
        . '<h3 class="font-headline text-title-md text-on-stadium">' . e($title) . '</h3>'
        . '<span class="font-body text-label-sm text-on-stadium-muted">خريطة تفاعلية مباشرة • اضغط للحصول على الاتجاهات</span>'
        . '</div></div>'
        . '<a href="' . e($share) . '" target="_blank" rel="noopener noreferrer" class="btn-sheen inline-flex items-center gap-2 rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-sm hover:bg-primary-container transition-colors">'
        . '<span class="material-symbols-outlined text-body-md" aria-hidden="true">directions</span>'
        . '<span>افتح في خرائط Google</span>'
        . '</a></div>'
        . '<div class="relative w-full ' . e($heightClass) . ' bg-light-surface-container">'
        . '<iframe src="' . e($embed) . '" class="w-full h-full border-0" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" title="' . e($title) . '"></iframe>'
        . '</div></div>';
}
