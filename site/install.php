<?php
declare(strict_types=1);
/**
 * Algrenta Football Academy — Hostinger One-Click Web Installer
 * IMPORTANT: Delete this file from public_html/ immediately after successful setup!
 */

$localConfigPath = __DIR__ . '/config/config.local.php';
$schemaPath = __DIR__ . '/database/schema.sql';
$alreadyInstalled = is_file($localConfigPath);

$checks = [
    ['label' => 'إصدار PHP (مطلوب 8.0+)', 'ok' => version_compare(PHP_VERSION, '8.0.0', '>='), 'val' => PHP_VERSION],
    ['label' => 'إضافة PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'val' => extension_loaded('pdo_mysql') ? 'مفعلة' : 'غير مفعلة'],
    ['label' => 'إضافة mbstring (العربية)', 'ok' => extension_loaded('mbstring'), 'val' => extension_loaded('mbstring') ? 'مفعلة' : 'غير مفعلة'],
    ['label' => 'ملف قاعدة البيانات schema.sql', 'ok' => is_file($schemaPath), 'val' => is_file($schemaPath) ? 'موجود' : 'مفقود'],
    ['label' => 'صلاحية الكتابة في config/', 'ok' => is_writable(__DIR__ . '/config'), 'val' => is_writable(__DIR__ . '/config') ? 'قابلة للكتابة' : 'غير قابلة'],
    ['label' => 'صلاحية الكتابة في uploads/', 'ok' => is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads'), 'val' => (is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads')) ? 'قابلة للكتابة' : 'سيتم إنشاؤها'],
];

$error = '';
$installedNow = false;
$installedSummary = [];

if (!$alreadyInstalled && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $dbHost = trim((string)($_POST['db_host'] ?? 'localhost'));
    $dbPort = trim((string)($_POST['db_port'] ?? '3306'));
    $dbName = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminName = trim((string)($_POST['admin_name'] ?? 'خالد السبيعي'));
    $adminUsername = mb_strtolower(trim((string)($_POST['admin_username'] ?? 'algrenta_admin')), 'UTF-8');
    $adminEmail = mb_strtolower(trim((string)($_POST['admin_email'] ?? '')), 'UTF-8');
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $seedDemoPlayer = isset($_POST['seed_demo_player']);

    if ($dbName === '' || $dbUser === '' || $adminUsername === '' || $adminEmail === '' || $adminPass === '') {
        $error = 'يرجى تعبئة جميع الحقول المطلوبة.';
    } elseif (!preg_match('/^[a-z0-9._-]{3,50}$/', $adminUsername)) {
        $error = 'اسم المستخدم يجب أن يكون 3 إلى 50 حرفاً إنجليزياً أو أرقاماً (بدون مسافات).';
    } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'يرجى إدخال بريد إلكتروني صحيح للمدير.';
    } elseif (strlen($adminPass) < 8) {
        $error = 'كلمة مرور المدير يجب أن لا تقل عن 8 أحرف.';
    } elseif (!is_file($schemaPath)) {
        $error = 'ملف database/schema.sql غير موجود.';
    } else {
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);

            // Execute schema.sql statements cleanly
            $sql = (string)file_get_contents($schemaPath);
            $lines = preg_split('/\R/', $sql) ?: [];
            $cleanSql = '';
            foreach ($lines as $line) {
                $trimmed = ltrim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $cleanSql .= $line . "\n";
            }
            $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
            foreach ($statements as $stmtSql) {
                if ($stmtSql !== '') {
                    $pdo->exec($stmtSql);
                }
            }

            // Create/Update Admin User
            $adminHash = password_hash($adminPass, PASSWORD_DEFAULT);
            $adminInit = mb_substr($adminName, 0, 1, 'UTF-8') ?: 'م';
            $checkAdmin = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
            $checkAdmin->execute([$adminEmail, $adminUsername]);
            $existingAdmin = $checkAdmin->fetch();
            if ($existingAdmin) {
                $pdo->prepare('UPDATE users SET name = ?, username = ?, email = ?, password_hash = ?, role = ?, is_active = 1 WHERE id = ?')
                    ->execute([$adminName, $adminUsername, $adminEmail, $adminHash, 'admin', (int)$existingAdmin['id']]);
            } else {
                $pdo->prepare('INSERT INTO users (name, username, email, phone, password_hash, role, avatar_initial, branch_id, is_active) VALUES (?,?,?,?,?,?,?,1,1)')
                    ->execute([$adminName, $adminUsername, $adminEmail, '+966 50 123 4567', $adminHash, 'admin', $adminInit]);
            }

            // Optional Demo Player Account matching _10 screen
            $demoInfo = null;
            if ($seedDemoPlayer) {
                $demoUsername = 'tariq_player';
                $demoEmail = 'player@algrenta-academy.sa';
                $demoPass = 'Player@2026';
                $demoHash = password_hash($demoPass, PASSWORD_DEFAULT);
                $checkDemo = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $checkDemo->execute([$demoEmail]);
                $demoRow = $checkDemo->fetch();
                if ($demoRow) {
                    $demoId = (int)$demoRow['id'];
                } else {
                    $pdo->prepare('INSERT INTO users (name, username, email, phone, password_hash, role, avatar_initial, branch_id, is_active) VALUES (?,?,?,?,?,?,?,1,1)')
                        ->execute(['طارق الدوسري', $demoUsername, $demoEmail, '0554443322', $demoHash, 'player', 'ط']);
                    $demoId = (int)$pdo->lastInsertId();
                }

                $pdo->prepare(
                    'INSERT IGNORE INTO player_profiles (user_id, program_id, branch_id, subscription_status, renewal_date, attended_sessions, total_sessions, rating, rating_delta, next_session_time, next_session_venue, skill_control, skill_passing, skill_speed, skill_tactics, evaluation_month, coach_note)
                     VALUES (?, 3, 1, ?, ?, 22, 24, 8.7, ?, ?, ?, 90, 85, 88, 82, ?, ?)'
                )->execute([
                    $demoId,
                    'active',
                    date('Y-m-d', strtotime('+45 days')),
                    '+0.6 تحسن',
                    'الثلاثاء 6:30 م',
                    'ملعب النرجس',
                    'ديسمبر 2026',
                    'تطور ملحوظ في سرعة التمرير تحت الضغط. نركز في الأسابيع القادمة على التسديد بالقدم اليسرى والتمركز الدفاعي.',
                ]);

                $cStmt = $pdo->prepare('SELECT COUNT(*) FROM session_attendance WHERE user_id = ?');
                $cStmt->execute([$demoId]);
                if ((int)$cStmt->fetchColumn() === 0) {
                    $sa = $pdo->prepare('INSERT INTO session_attendance (user_id, session_title, session_meta, session_date, status) VALUES (?,?,?,?,?)');
                    $sa->execute([$demoId, 'تدريب النخبة التكتيكي', 'الثلاثاء 22 ديسمبر • 6:30 – 7:45 م • ملعب النرجس', date('Y-m-d', strtotime('+2 days')), 'pending']);
                    $sa->execute([$demoId, 'تحديات كرة الصالات', 'الخميس 24 ديسمبر • 4:30 – 5:45 م • الصالة الداخلية', date('Y-m-d', strtotime('+4 days')), 'pending']);
                    $sa->execute([$demoId, 'مباراة ودية تقييمية', 'السبت 26 ديسمبر • 5:30 – 7:00 م • ملعب النرجس', date('Y-m-d', strtotime('+6 days')), 'confirmed']);
                }

                $inv = $pdo->prepare('INSERT IGNORE INTO invoices (invoice_number, user_id, title, amount, issued_at, status, invoice_type) VALUES (?,?,?,?,?,?,?)');
                $inv->execute(['#INV-2026-08', $demoId, 'اشتراك شهري — نخبة القرينتا', 250.00, '2026-12-01', 'paid', 'subscription']);
                $inv->execute(['#ORD-4088', $demoId, 'قميص تدريب القرينتا الرسمي', 95.00, '2026-11-18', 'delivered', 'order']);

                $demoInfo = ['email' => $demoEmail, 'password' => $demoPass];
            }

            // Ensure uploads folder exists
            if (!is_dir(__DIR__ . '/uploads')) {
                mkdir(__DIR__ . '/uploads', 0755, true);
            }

            // Write config/config.local.php
            $configArr = [
                'app_name' => 'أكاديمية القرينتا لكرة القدم',
                'app_env' => 'production',
                'timezone' => 'Asia/Riyadh',
                'db_host' => $dbHost,
                'db_port' => $dbPort,
                'db_name' => $dbName,
                'db_user' => $dbUser,
                'db_pass' => $dbPass,
            ];
            $phpConfig = "<?php\nreturn " . var_export($configArr, true) . ";\n";
            if (file_put_contents($localConfigPath, $phpConfig, LOCK_EX) === false) {
                throw new RuntimeException('تعذر كتابة ملف config/config.local.php — تحقق من صلاحيات المجلد.');
            }

            $installedNow = true;
            $installedSummary = [
                'admin_username' => $adminUsername,
                'admin_email' => $adminEmail,
                'demo' => $demoInfo,
            ];
        } catch (Throwable $e) {
            $error = 'فشل التثبيت: ' . $e->getMessage();
        }
    }
}

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تثبيت أكاديمية القرينتا — معالج Hostinger</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Tajawal', sans-serif; }
    h1, h2, h3, button { font-family: 'Cairo', sans-serif; }
  </style>
</head>
<body class="min-h-screen bg-[#0E0E10] text-white flex items-center justify-center p-6">
  <div class="w-full max-w-2xl rounded-2xl bg-[#191617] border border-[#7D293C]/60 shadow-2xl overflow-hidden">
    <div class="bg-[#5B0E24] px-8 py-6 text-center">
      <h1 class="text-2xl font-extrabold">معالج تثبيت أكاديمية القرينتا (Hostinger)</h1>
      <p class="text-sm text-white/85 mt-1">إعداد قاعدة بيانات MySQL وإنشاء حساب الإدارة في خطوة واحدة</p>
    </div>

    <div class="p-8 space-y-6">
      <?php if ($alreadyInstalled && !$installedNow): ?>
        <div class="rounded-xl bg-[#15803D]/20 border border-[#15803D] p-6 text-center space-y-3">
          <h2 class="text-xl font-bold">الموقع مثبت بالفعل!</h2>
          <p class="text-sm text-[#D4D4D8]">تم العثور على ملف <code>config/config.local.php</code>. لأمان موقعك، يرجى حذف ملف <code>install.php</code> من مدير الملفات في هوستنجر.</p>
          <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="./" class="rounded-full bg-[#5B0E24] hover:bg-[#7D293C] px-6 py-2.5 text-sm font-bold">فتح الموقع</a>
            <a href="admin/" class="rounded-full border border-white/30 hover:bg-white/10 px-6 py-2.5 text-sm font-bold">لوحة الإدارة</a>
          </div>
        </div>
      <?php elseif ($installedNow): ?>
        <div class="rounded-xl bg-[#15803D]/20 border border-[#15803D] p-6 space-y-4">
          <h2 class="text-xl font-bold text-center">تم تثبيت الموقع بنجاح 🎉</h2>
          <div class="text-sm space-y-2 bg-[#0E0E10] rounded-xl p-4">
            <p><strong>اسم مستخدم المدير:</strong> <code><?= h($installedSummary['admin_username']) ?></code></p>
            <p><strong>بريد المدير:</strong> <code><?= h($installedSummary['admin_email']) ?></code> (كلمة المرور التي أدخلتها)</p>
            <?php if (!empty($installedSummary['demo'])): ?>
              <p><strong>حساب اللاعب التجريبي:</strong> <code><?= h($installedSummary['demo']['email']) ?></code> | كلمة المرور: <code><?= h($installedSummary['demo']['password']) ?></code></p>
            <?php endif; ?>
          </div>
          <div class="rounded-lg bg-[#BA1A1A]/20 border border-[#BA1A1A] p-3 text-sm text-center">
            ⚠️ <strong>خطوة أمان مهمة:</strong> احذف ملف <code>install.php</code> الآن من مدير الملفات في هوستنجر!
          </div>
          <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="./" class="rounded-full bg-[#5B0E24] hover:bg-[#7D293C] px-7 py-2.5 text-sm font-bold">زيارة الموقع</a>
            <a href="login.php" class="rounded-full border border-white/30 hover:bg-white/10 px-7 py-2.5 text-sm font-bold">تسجيل الدخول</a>
          </div>
        </div>
      <?php else: ?>
        <!-- Requirements check -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <?php foreach ($checks as $c): ?>
            <div class="flex items-center justify-between rounded-lg bg-[#0E0E10] px-4 py-2.5 text-sm border <?= $c['ok'] ? 'border-[#15803D]/40' : 'border-[#BA1A1A]' ?>">
              <span class="text-[#D4D4D8]"><?= h($c['label']) ?></span>
              <span class="font-bold <?= $c['ok'] ? 'text-green-400' : 'text-red-400' ?>"><?= h($c['val']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($error !== ''): ?>
          <div class="rounded-lg bg-[#BA1A1A] px-4 py-3 text-sm font-bold"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
          <div>
            <h2 class="text-lg font-bold mb-3 border-b border-white/10 pb-2">1. بيانات قاعدة البيانات (MySQL من Hostinger hPanel)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-xs text-[#D4D4D8] mb-1">مضيف قاعدة البيانات (Host)</label>
                <input type="text" name="db_host" value="<?= h((string)($_POST['db_host'] ?? 'localhost')) ?>" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">المنفذ (Port)</label>
                <input type="text" name="db_port" value="<?= h((string)($_POST['db_port'] ?? '3306')) ?>" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">اسم قاعدة البيانات *</label>
                <input type="text" name="db_name" value="<?= h((string)($_POST['db_name'] ?? '')) ?>" placeholder="u123456_algrenta" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">اسم المستخدم *</label>
                <input type="text" name="db_user" value="<?= h((string)($_POST['db_user'] ?? '')) ?>" placeholder="u123456_user" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">كلمة المرور</label>
                <input type="password" name="db_pass" placeholder="••••••••" class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
            </div>
          </div>

          <div>
            <h2 class="text-lg font-bold mb-3 border-b border-white/10 pb-2">2. إنشاء حساب المدير العام</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">الاسم *</label>
                <input type="text" name="admin_name" value="<?= h((string)($_POST['admin_name'] ?? 'خالد السبيعي')) ?>" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">اسم المستخدم (للدخول) *</label>
                <input type="text" name="admin_username" value="<?= h((string)($_POST['admin_username'] ?? 'algrenta_admin')) ?>" required pattern="[a-zA-Z0-9._-]{3,50}" placeholder="algrenta_admin" class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">البريد الإلكتروني *</label>
                <input type="email" name="admin_email" value="<?= h((string)($_POST['admin_email'] ?? 'admin@algrenta-academy.sa')) ?>" required class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs text-[#D4D4D8] mb-1">كلمة المرور (8+ أحرف) *</label>
                <input type="password" name="admin_pass" required minlength="8" placeholder="••••••••" class="w-full rounded-full bg-white text-[#111113] px-4 py-2.5 text-sm">
              </div>
            </div>
          </div>

          <label class="flex items-center gap-2.5 text-sm text-[#D4D4D8]">
            <input type="checkbox" name="seed_demo_player" checked class="rounded text-[#5B0E24]">
            <span>إنشاء حساب لاعب تجريبي (<code>player@algrenta-academy.sa</code> / <code>Player@2026</code>)</span>
          </label>

          <button type="submit" class="w-full rounded-full bg-[#5B0E24] hover:bg-[#7D293C] py-3.5 text-base font-bold transition-colors">
            تثبيت الموقع الآن وإنشاء الجداول
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
