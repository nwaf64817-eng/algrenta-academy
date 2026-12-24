<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$editableKeys = [
    'site_name' => 'اسم الأكاديمية الكامل',
    'site_short_name' => 'الاسم المختصر',
    'phone' => 'رقم الهاتف',
    'whatsapp' => 'رقم الواتساب (بدون +، مثال: 966501234567)',
    'email' => 'البريد الإلكتروني الرسمي',
    'address' => 'العنوان النصي للموقع',
    'branches_summary' => 'ملخص الفرع / الفروع',
    'instagram' => 'رابط إنستغرام (https://instagram.com/...)',
    'twitter' => 'رابط إكس / تويتر (https://x.com/...)',
    'tiktok' => 'رابط تيك توك (https://tiktok.com/@...)',
    'snapchat' => 'رابط سناب شات (https://snapchat.com/add/...)',
    'youtube' => 'رابط يوتيوب (https://youtube.com/...)',
    'currency' => 'العملة (مثال: ر.س)',
    'stat_players' => 'إحصائية عدد اللاعبين',
    'stat_coaches' => 'إحصائية عدد المدربين',
    'stat_venues' => 'إحصائية عدد الملاعب',
    'footer_bio' => 'نبذة الفوتر',
    'copyright_text' => 'نص حقوق النشر',
    'map_title' => 'عنوان الخريطة التفاعلية',
    'map_embed_url' => 'رابط تضمين خرائط Google (Embed URL)',
    'map_share_url' => 'رابط مشاركة الموقع على خرائط Google',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? 'save_settings');
    $upsert = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

    if ($action === 'save_ticker') {
        $enabled = isset($_POST['ticker_enabled']) ? '1' : '0';
        $text = mb_substr(trim((string)($_POST['ticker_text'] ?? '')), 0, 1000, 'UTF-8');
        $bg = safe_hex_color((string)($_POST['ticker_bg'] ?? '#5B0E24'), '#5B0E24');
        $color = safe_hex_color((string)($_POST['ticker_color'] ?? '#FFFFFF'), '#FFFFFF');
        $speed = (string)max(10, min(60, (int)($_POST['ticker_speed'] ?? 28)));
        $link = trim((string)($_POST['ticker_link'] ?? ''));
        if ($link !== '' && preg_match('/^(javascript|data|vbscript):/i', $link)) {
            $link = 'contact.php?subject=trial';
        }
        $upsert->execute(['ticker_enabled', $enabled]);
        $upsert->execute(['ticker_text', $text]);
        $upsert->execute(['ticker_bg', $bg]);
        $upsert->execute(['ticker_color', $color]);
        $upsert->execute(['ticker_speed', $speed]);
        $upsert->execute(['ticker_link', $link]);
        set_flash('success', 'تم تحديث شريط الأخبار المتحرك بنجاح!');
        redirect('admin/settings.php#ticker');
    } elseif ($action === 'save_settings') {
        foreach ($editableKeys as $key => $label) {
            if (isset($_POST[$key])) {
                $val = trim((string)$_POST[$key]);
                if ($key === 'map_embed_url' && $val !== '') {
                    $val = safe_map_embed_url($val);
                } elseif (in_array($key, ['map_share_url', 'instagram', 'twitter', 'tiktok', 'snapchat', 'youtube'], true) && $val !== '' && $val !== '#') {
                    if (!str_starts_with($val, 'https://') && !str_starts_with($val, 'http://')) {
                        $val = 'https://' . ltrim($val, '/');
                    }
                    if (preg_match('/^(javascript|data|vbscript):/i', $val)) {
                        $val = '';
                    }
                } elseif ($key === 'whatsapp') {
                    $val = preg_replace('/[^\d+]/', '', $val) ?? '';
                }
                $upsert->execute([$key, $val]);
            }
        }
        set_flash('success', 'تم حفظ إعدادات الموقع بنجاح.');
        redirect('admin/settings.php');
    } elseif ($action === 'change_password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $newUsername = mb_strtolower(trim((string)($_POST['admin_username'] ?? '')), 'UTF-8');
        $newEmail = mb_strtolower(trim((string)($_POST['admin_email'] ?? '')), 'UTF-8');
        $newP = (string)($_POST['new_password'] ?? '');
        $uStmt = db()->prepare('SELECT password_hash, username, email FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([(int)$adminUser['id']]);
        $row = $uStmt->fetch();
        if (!$row || !password_verify($curr, (string)$row['password_hash'])) {
            set_flash('error', 'كلمة المرور الحالية غير صحيحة.');
        } elseif ($newUsername !== '' && !preg_match('/^[a-z0-9._-]{3,50}$/', $newUsername)) {
            set_flash('error', 'اسم المستخدم يجب أن يكون 3 إلى 50 حرفاً إنجليزياً أو أرقاماً.');
        } elseif ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'صيغة البريد الإلكتروني غير صحيحة.');
        } elseif ($newP !== '' && strlen($newP) < 8) {
            set_flash('error', 'كلمة المرور الجديدة يجب أن لا تقل عن 8 أحرف.');
        } else {
            try {
                $finalUsername = $newUsername !== '' ? $newUsername : ($row['username'] ?: null);
                $finalEmail = $newEmail !== '' ? $newEmail : (string)$row['email'];
                if ($newP !== '') {
                    db()->prepare('UPDATE users SET username = ?, email = ?, password_hash = ? WHERE id = ?')
                        ->execute([$finalUsername, $finalEmail, password_hash($newP, PASSWORD_DEFAULT), (int)$adminUser['id']]);
                } else {
                    db()->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?')
                        ->execute([$finalUsername, $finalEmail, (int)$adminUser['id']]);
                }
                set_flash('success', 'تم تحديث بيانات أمان حساب المدير بنجاح.');
            } catch (Throwable $e) {
                set_flash('error', 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل لحساب آخر.');
            }
        }
        redirect('admin/settings.php#security');
    }
}

$tickerEnabled = setting('ticker_enabled', '1') === '1';
$tickerText = setting('ticker_text', '');
$tickerBg = safe_hex_color(setting('ticker_bg', '#5B0E24'), '#5B0E24');
$tickerColor = safe_hex_color(setting('ticker_color', '#FFFFFF'), '#FFFFFF');
$tickerSpeed = max(10, min(60, (int)setting('ticker_speed', '28')));
$tickerLink = setting('ticker_link', 'contact.php?subject=trial');

render_admin_header('settings', 'إعدادات الموقع وشريط الأخبار المتحرك');
?>
        <!-- News Ticker Control Panel -->
        <form id="ticker" method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_ticker">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="font-headline text-title-lg text-light-on-surface">التحكم في شريط الأخبار المتحرك</h2>
              <p class="font-body text-body-sm text-light-on-surface-variant">افصل بين كل خبر وآخر بعلامة <code>|</code> — يتحرك الشريط تلقائياً ويتوقف عند تمرير الماوس.</p>
            </div>
            <label class="inline-flex items-center gap-2 font-headline text-label-md bg-light-surface-container-low px-4 py-2 rounded-full">
              <input type="checkbox" name="ticker_enabled" <?= $tickerEnabled ? 'checked' : '' ?> class="rounded text-primary focus:ring-primary">
              <span>تفعيل الشريط</span>
            </label>
          </div>

          <!-- Live Preview -->
          <div class="rounded-lg overflow-hidden border border-light-outline-variant">
            <div id="ticker-preview-box" class="news-ticker" style="background:<?= e($tickerBg) ?>;color:<?= e($tickerColor) ?>;--ticker-speed:<?= $tickerSpeed ?>s;">
              <div id="ticker-preview-track" class="ticker-track">
                <span class="ticker-item"><span class="ticker-dot"></span><?= e(explode('|', $tickerText)[0] ?? 'معاينة شريط الأخبار') ?></span>
                <span class="ticker-item"><span class="ticker-dot"></span><?= e(explode('|', $tickerText)[1] ?? 'أكاديمية القرينتا') ?></span>
              </div>
            </div>
          </div>

          <textarea id="t-text" name="ticker_text" rows="2" class="w-full rounded-lg border-light-outline px-4 py-2.5 text-body-md"><?= e($tickerText) ?></textarea>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-center">
            <label class="flex flex-col gap-1.5 font-headline text-label-sm">
              <span>لون خلفية الشريط</span>
              <input id="t-bg" type="color" name="ticker_bg" value="<?= e($tickerBg) ?>" class="w-full h-11 rounded-lg border border-light-outline cursor-pointer p-1">
            </label>
            <label class="flex flex-col gap-1.5 font-headline text-label-sm">
              <span>لون النص</span>
              <input id="t-color" type="color" name="ticker_color" value="<?= e($tickerColor) ?>" class="w-full h-11 rounded-lg border border-light-outline cursor-pointer p-1">
            </label>
            <label class="flex flex-col gap-1.5 font-headline text-label-sm">
              <span>السرعة: <strong id="t-speed-val" class="text-primary tabular-nums"><?= $tickerSpeed ?></strong> ثانية/دورة (أقل = أسرع)</span>
              <input id="t-speed" type="range" name="ticker_speed" min="10" max="60" value="<?= $tickerSpeed ?>" class="w-full accent-primary">
            </label>
            <label class="flex flex-col gap-1.5 font-headline text-label-sm">
              <span>الرابط عند الضغط</span>
              <input type="text" name="ticker_link" value="<?= e($tickerLink) ?>" placeholder="contact.php?subject=trial" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm">
            </label>
          </div>
          <div class="flex justify-end">
            <button type="submit" class="rounded-full bg-primary text-on-primary px-8 py-2.5 font-headline text-label-md hover:bg-primary-container">حفظ شريط الأخبار</button>
          </div>
        </form>

        <form method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_settings">
          <h2 class="font-headline text-title-lg">الإعدادات العامة للأكاديمية</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($editableKeys as $key => $label): ?>
              <div class="<?= in_array($key, ['footer_bio', 'copyright_text', 'map_embed_url', 'map_share_url'], true) ? 'md:col-span-2' : '' ?>">
                <label for="set-<?= e($key) ?>" class="block font-headline text-label-sm text-light-on-surface-variant mb-1.5"><?= e($label) ?></label>
                <input id="set-<?= e($key) ?>" type="text" name="<?= e($key) ?>" value="<?= e(setting($key)) ?>" class="w-full rounded-full border-light-outline px-4 py-2.5 text-body-md">
              </div>
            <?php endforeach; ?>
          </div>
          <div class="flex justify-end">
            <button type="submit" class="rounded-full bg-primary text-on-primary px-8 py-3 font-headline text-label-lg hover:bg-primary-container">حفظ الإعدادات</button>
          </div>
        </form>

        <form id="security" method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4 max-w-xl">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">
          <div>
            <h2 class="font-headline text-title-lg">بيانات دخول وأمان حساب المدير</h2>
            <p class="font-body text-body-sm text-light-on-surface-variant">يمكنك تحديث اسم المستخدم أو البريد الإلكتروني أو كلمة المرور (أدخل كلمة المرور الحالية للتأكيد).</p>
          </div>
          <label class="flex flex-col gap-1 font-headline text-label-sm text-light-on-surface-variant">
            <span>اسم المستخدم (للدخول)</span>
            <input type="text" name="admin_username" value="<?= e((string)($adminUser['username'] ?? '')) ?>" pattern="[a-zA-Z0-9._-]{3,50}" placeholder="algrenta_admin" class="w-full rounded-full border-light-outline px-4 py-2.5 text-light-on-surface">
          </label>
          <label class="flex flex-col gap-1 font-headline text-label-sm text-light-on-surface-variant">
            <span>البريد الإلكتروني للمدير</span>
            <input type="email" name="admin_email" value="<?= e((string)($adminUser['email'] ?? '')) ?>" placeholder="admin@algrenta-academy.sa" class="w-full rounded-full border-light-outline px-4 py-2.5 text-light-on-surface">
          </label>
          <input type="password" name="current_password" required placeholder="كلمة المرور الحالية (مطلوبة للتأكيد)" class="w-full rounded-full border-light-outline px-4 py-2.5">
          <input type="password" name="new_password" minlength="8" placeholder="كلمة المرور الجديدة (اتركها فارغة إن لم ترغب بتغييرها)" class="w-full rounded-full border-light-outline px-4 py-2.5">
          <button type="submit" class="w-fit rounded-full bg-stadium-dark text-on-stadium px-6 py-2.5 font-headline text-label-md hover:bg-stadium-surface">تحديث بيانات الدخول</button>
        </form>

        <script>
          (function () {
            var box = document.getElementById('ticker-preview-box');
            var track = document.getElementById('ticker-preview-track');
            var bg = document.getElementById('t-bg');
            var col = document.getElementById('t-color');
            var spd = document.getElementById('t-speed');
            var spdVal = document.getElementById('t-speed-val');
            var txt = document.getElementById('t-text');
            function syncPreview() {
              if (!box || !track) return;
              box.style.background = bg.value;
              box.style.color = col.value;
              box.style.setProperty('--ticker-speed', spd.value + 's');
              spdVal.textContent = spd.value;
              var parts = txt.value.split('|').map(function (s) { return s.trim(); }).filter(Boolean);
              if (!parts.length) parts = ['معاينة شريط الأخبار'];
              track.innerHTML = '';
              for (var r = 0; r < 3; r++) {
                parts.forEach(function (it) {
                  var sp = document.createElement('span');
                  sp.className = 'ticker-item';
                  var dot = document.createElement('span');
                  dot.className = 'ticker-dot';
                  var label = document.createElement('span');
                  label.textContent = it;
                  sp.appendChild(dot);
                  sp.appendChild(label);
                  track.appendChild(sp);
                });
              }
            }
            [bg, col, spd, txt].forEach(function (el) { if (el) el.addEventListener('input', syncPreview); });
          })();
        </script>
<?php render_admin_footer(); ?>
