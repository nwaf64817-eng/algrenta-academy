<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$programs = db()->query('SELECT id, title, age_range FROM programs ORDER BY sort_order ASC')->fetchAll();
$branches = db()->query('SELECT id, name FROM branches ORDER BY sort_order ASC')->fetchAll();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'upload_avatar') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0 && !empty($_FILES['avatar_file']['name'])) {
            try {
                $uploaded = handle_image_upload($_FILES['avatar_file'], 'player');
                if ($uploaded) {
                    db()->prepare('UPDATE users SET avatar_image = ? WHERE id = ?')->execute([$uploaded, $uid]);
                    set_flash('success', 'تم رفع صورة اللاعب بنجاح.');
                }
            } catch (Throwable $e) {
                set_flash('error', $e->getMessage());
            }
        }
        redirect('admin/players.php');
    } elseif ($action === 'update_profile') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            $exists = db()->prepare('SELECT id FROM player_profiles WHERE user_id = ?');
            $exists->execute([$uid]);
            $data = [
                (int)($_POST['program_id'] ?? 0) ?: null,
                (int)($_POST['branch_id'] ?? 0) ?: null,
                (string)($_POST['subscription_status'] ?? 'active'),
                (string)($_POST['renewal_date'] ?? '') ?: null,
                (int)($_POST['attended_sessions'] ?? 0),
                max(1, (int)($_POST['total_sessions'] ?? 24)),
                (float)($_POST['rating'] ?? 8.0),
                trim((string)($_POST['rating_delta'] ?? '+0.5 تحسن')),
                trim((string)($_POST['next_session_time'] ?? '')),
                trim((string)($_POST['next_session_venue'] ?? '')),
                max(0, min(100, (int)($_POST['skill_control'] ?? 80))),
                max(0, min(100, (int)($_POST['skill_passing'] ?? 80))),
                max(0, min(100, (int)($_POST['skill_speed'] ?? 80))),
                max(0, min(100, (int)($_POST['skill_tactics'] ?? 80))),
                trim((string)($_POST['coach_note'] ?? '')),
            ];
            if ($exists->fetch()) {
                $data[] = $uid;
                db()->prepare(
                    'UPDATE player_profiles SET program_id=?, branch_id=?, subscription_status=?, renewal_date=?, attended_sessions=?, total_sessions=?, rating=?, rating_delta=?, next_session_time=?, next_session_venue=?, skill_control=?, skill_passing=?, skill_speed=?, skill_tactics=?, coach_note=? WHERE user_id=?'
                )->execute($data);
            } else {
                array_unshift($data, $uid);
                db()->prepare(
                    'INSERT INTO player_profiles (user_id, program_id, branch_id, subscription_status, renewal_date, attended_sessions, total_sessions, rating, rating_delta, next_session_time, next_session_venue, skill_control, skill_passing, skill_speed, skill_tactics, coach_note)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute($data);
            }
            set_flash('success', 'تم تحديث ملف وتقييم اللاعب بنجاح.');
        }
        redirect('admin/players.php');
    } elseif ($action === 'add_session') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $title = trim((string)($_POST['session_title'] ?? ''));
        $meta = trim((string)($_POST['session_meta'] ?? ''));
        if ($uid > 0 && $title !== '') {
            db()->prepare('INSERT INTO session_attendance (user_id, session_title, session_meta, session_date, status) VALUES (?,?,?,?,?)')
                ->execute([$uid, $title, $meta, date('Y-m-d'), 'pending']);
            set_flash('success', 'تمت إضافة الحصة لجدول اللاعب.');
        }
        redirect('admin/players.php');
    } elseif ($action === 'add_invoice') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $title = trim((string)($_POST['invoice_title'] ?? ''));
        $amount = (float)($_POST['amount'] ?? 0);
        $status = in_array($_POST['inv_status'] ?? 'paid', ['paid', 'pending', 'delivered', 'cancelled'], true) ? $_POST['inv_status'] : 'paid';
        if ($uid > 0 && $title !== '') {
            $num = '#INV-' . date('ym') . '-' . random_int(100, 999);
            db()->prepare('INSERT INTO invoices (invoice_number, user_id, title, amount, issued_at, status, invoice_type) VALUES (?,?,?,?,?,?,?)')
                ->execute([$num, $uid, $title, $amount, date('Y-m-d'), $status, 'subscription']);
            set_flash('success', 'تم إصدار الفاتورة وحفظها في حساب اللاعب.');
        }
        redirect('admin/players.php');
    } elseif ($action === 'delete_player') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            db()->prepare("DELETE FROM users WHERE id = ? AND role = 'player'")->execute([$uid]);
            set_flash('success', 'تم حذف حساب اللاعب.');
        }
        redirect('admin/players.php');
    } elseif ($action === 'create_player') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
        $phone = trim((string)($_POST['phone'] ?? ''));
        $rawPass = trim((string)($_POST['password'] ?? ''));
        $generatedPass = null;
        if ($rawPass === '') {
            $generatedPass = 'Ag-' . bin2hex(random_bytes(5));
            $pass = $generatedPass;
        } elseif (strlen($rawPass) < 6) {
            set_flash('error', 'كلمة مرور اللاعب يجب أن لا تقل عن 6 أحرف.');
            redirect('admin/players.php');
        } else {
            $pass = $rawPass;
        }
        $progId = (int)($_POST['program_id'] ?? 0) ?: null;
        $branchId = (int)($_POST['branch_id'] ?? 0) ?: null;
        $avatarImg = null;
        try {
            if (!empty($_FILES['avatar_file']['name'])) {
                $avatarImg = handle_image_upload($_FILES['avatar_file'], 'player');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/players.php');
        }
        if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $dup = db()->prepare('SELECT id FROM users WHERE email = ?');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                set_flash('error', 'البريد الإلكتروني مستخدم مسبقاً.');
            } else {
                db()->prepare('INSERT INTO users (name, email, phone, password_hash, role, avatar_initial, avatar_image, branch_id) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT), 'player', first_initial($name), $avatarImg, $branchId]);
                $newUid = (int)db()->lastInsertId();
                db()->prepare('INSERT INTO player_profiles (user_id, program_id, branch_id, renewal_date) VALUES (?,?,?,?)')
                    ->execute([$newUid, $progId, $branchId, date('Y-m-d', strtotime('+30 days'))]);
                $msg = $generatedPass !== null
                    ? 'تمت إضافة اللاعب بنجاح. كلمة المرور المؤقتة (احفظها الآن): ' . $generatedPass
                    : 'تمت إضافة اللاعب بنجاح.';
                set_flash('success', $msg);
            }
        }
        redirect('admin/players.php');
    }
}

$players = db()->query(
    "SELECT u.id, u.name, u.email, u.phone, u.avatar_initial, u.avatar_image, u.created_at,
            pp.program_id, pp.branch_id, pp.subscription_status, pp.renewal_date, pp.attended_sessions, pp.total_sessions,
            pp.rating, pp.rating_delta, pp.next_session_time, pp.next_session_venue,
            pp.skill_control, pp.skill_passing, pp.skill_speed, pp.skill_tactics, pp.coach_note,
            p.title AS program_title, b.name AS branch_name
     FROM users u
     LEFT JOIN player_profiles pp ON pp.user_id = u.id
     LEFT JOIN programs p ON p.id = pp.program_id
     LEFT JOIN branches b ON b.id = pp.branch_id
     WHERE u.role = 'player'
     ORDER BY u.id DESC"
)->fetchAll();

render_admin_header('players', 'اللاعبون والأعضاء والتقييمات والحصص والفواتير');
?>
        <!-- Add Player Form -->
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة لاعب جديد</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3 items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_player">
            <input type="text" name="name" required placeholder="اسم اللاعب" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="email" name="email" required placeholder="البريد الإلكتروني" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="tel" name="phone" placeholder="رقم الجوال" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="password" name="password" minlength="6" placeholder="كلمة المرور (تُترك فارغة لتوليد عشوائية)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <select name="program_id" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
              <option value="">البرنامج</option>
              <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?>
            </select>
            <select name="branch_id" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
              <option value="">الفرع</option>
              <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
            </select>
            <label class="flex items-center gap-2 rounded-full border border-light-outline bg-light-surface-container-low px-4 py-1.5 text-label-sm cursor-pointer">
              <span class="material-symbols-outlined text-primary text-title-md">upload</span>
              <span class="truncate">صورة اللاعب (من الجهاز)</span>
              <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp" class="hidden">
            </label>
            <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-md hover:bg-primary-container">إضافة لاعب</button>
          </form>
        </section>

        <!-- Players List -->
        <section class="flex flex-col gap-4">
          <?php if (empty($players)): ?>
            <div class="rounded-lg bg-light-surface border border-light-outline-variant p-10 text-center text-light-on-surface-variant">لا يوجد لاعبون مسجلون حالياً.</div>
          <?php endif; ?>
          <?php foreach ($players as $pl): ?>
            <details class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
              <summary class="cursor-pointer p-5 flex flex-wrap items-center justify-between gap-4 hover:bg-light-surface-container-low">
                <div class="flex items-center gap-3">
                  <?php if (!empty($pl['avatar_image'])): ?>
                    <img src="<?= e(image_url($pl['avatar_image'])) ?>" alt="<?= e($pl['name']) ?>" class="w-12 h-12 rounded-full object-cover border-2 border-primary shrink-0">
                  <?php else: ?>
                    <span class="w-12 h-12 rounded-full bg-primary text-on-primary font-headline text-label-lg flex items-center justify-center shrink-0"><?= e($pl['avatar_initial']) ?></span>
                  <?php endif; ?>
                  <div>
                    <div class="font-headline text-title-md text-light-on-surface"><?= e($pl['name']) ?></div>
                    <div class="font-body text-body-sm text-light-on-surface-variant"><?= e($pl['email']) ?> • <?= e($pl['program_title'] ?: 'بدون برنامج') ?> • <?= e($pl['branch_name'] ?: 'غير محدد') ?></div>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <span class="font-headline text-label-md text-primary tabular-nums">تقييم <?= e(number_format((float)($pl['rating'] ?? 8.0), 1)) ?>/10</span>
                  <span class="inline-flex rounded-full bg-success text-on-success px-3 py-1 font-label text-label-sm"><?= e($pl['subscription_status'] ?: 'active') ?></span>
                  <span class="font-label text-label-sm text-light-on-surface-variant">إدارة الملف ▼</span>
                </div>
              </summary>
              <div class="p-6 border-t border-light-outline-variant bg-light-surface-container-low space-y-6">
                <!-- Player Photo Upload -->
                <form method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-4 bg-light-surface p-4 rounded-xl border border-light-outline-variant">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="upload_avatar">
                  <input type="hidden" name="user_id" value="<?= (int)$pl['id'] ?>">
                  <?php if (!empty($pl['avatar_image'])): ?>
                    <img src="<?= e(image_url($pl['avatar_image'])) ?>" alt="" class="w-16 h-16 rounded-full object-cover border-2 border-primary">
                  <?php else: ?>
                    <span class="w-16 h-16 rounded-full bg-primary text-on-primary font-headline text-title-lg flex items-center justify-center"><?= e($pl['avatar_initial']) ?></span>
                  <?php endif; ?>
                  <div class="flex-1 min-w-[200px]">
                    <div class="font-headline text-label-md mb-1">صورة اللاعب (رفع مباشر من الجهاز)</div>
                    <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp" required class="text-label-sm">
                  </div>
                  <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-sm hover:bg-primary-container">رفع وحفظ الصورة</button>
                </form>

                <!-- Evaluation Form -->
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_profile">
                  <input type="hidden" name="user_id" value="<?= (int)$pl['id'] ?>">
                  <div><label class="block font-label text-label-sm mb-1">البرنامج</label><select name="program_id" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"><option value="">—</option><?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$pl['program_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?></select></div>
                  <div><label class="block font-label text-label-sm mb-1">الفرع</label><select name="branch_id" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"><option value="">—</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$pl['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
                  <div><label class="block font-label text-label-sm mb-1">حالة الاشتراك</label><select name="subscription_status" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"><option value="active" <?= $pl['subscription_status'] === 'active' ? 'selected' : '' ?>>نشط</option><option value="expiring" <?= $pl['subscription_status'] === 'expiring' ? 'selected' : '' ?>>قريب الانتهاء</option><option value="paused" <?= $pl['subscription_status'] === 'paused' ? 'selected' : '' ?>>موقوف</option><option value="expired" <?= $pl['subscription_status'] === 'expired' ? 'selected' : '' ?>>منتهي</option></select></div>
                  <div><label class="block font-label text-label-sm mb-1">تاريخ التجديد</label><input type="date" name="renewal_date" value="<?= e($pl['renewal_date'] ?? '') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">التقييم العام</label><input type="number" step="0.1" min="0" max="10" name="rating" value="<?= e($pl['rating'] ?? '8.0') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">مؤشر التحسن</label><input type="text" name="rating_delta" value="<?= e($pl['rating_delta'] ?? '+0.5 تحسن') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">الحضور</label><input type="number" name="attended_sessions" value="<?= (int)($pl['attended_sessions'] ?? 0) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">إجمالي الحصص</label><input type="number" name="total_sessions" value="<?= (int)($pl['total_sessions'] ?? 24) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">موعد الحصة القادمة</label><input type="text" name="next_session_time" value="<?= e($pl['next_session_time'] ?? '') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">ملعب الحصة القادمة</label><input type="text" name="next_session_venue" value="<?= e($pl['next_session_venue'] ?? '') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">التحكم %</label><input type="number" min="0" max="100" name="skill_control" value="<?= (int)($pl['skill_control'] ?? 80) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">التمرير %</label><input type="number" min="0" max="100" name="skill_passing" value="<?= (int)($pl['skill_passing'] ?? 80) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">السرعة %</label><input type="number" min="0" max="100" name="skill_speed" value="<?= (int)($pl['skill_speed'] ?? 80) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div><label class="block font-label text-label-sm mb-1">التكتيك %</label><input type="number" min="0" max="100" name="skill_tactics" value="<?= (int)($pl['skill_tactics'] ?? 80) ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div class="md:col-span-2"><label class="block font-label text-label-sm mb-1">ملاحظة المدرب</label><input type="text" name="coach_note" value="<?= e($pl['coach_note'] ?? '') ?>" class="w-full rounded-full border-light-outline px-4 py-2 text-body-sm"></div>
                  <div class="md:col-span-4 flex flex-wrap justify-between items-center gap-3">
                    <button type="submit" name="action" value="delete_player" onclick="return confirm('هل تريد حذف حساب هذا اللاعب نهائياً؟');" class="rounded-full bg-light-surface border border-error text-error px-5 py-2 font-headline text-label-sm hover:bg-error hover:text-on-error">حذف اللاعب</button>
                    <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">حفظ التقييم والبيانات</button>
                  </div>
                </form>

                <!-- Quick Assign Session & Invoice -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-4 border-t border-light-outline-variant">
                  <form method="POST" class="flex flex-wrap gap-2 items-center bg-light-surface p-4 rounded-lg border border-light-outline-variant">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_session">
                    <input type="hidden" name="user_id" value="<?= (int)$pl['id'] ?>">
                    <span class="w-full font-headline text-label-md">إضافة حصة لجدول اللاعب:</span>
                    <input type="text" name="session_title" required placeholder="عنوان الحصة" class="flex-1 min-w-[140px] rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                    <input type="text" name="session_meta" required placeholder="الموعد والملعب" class="flex-1 min-w-[140px] rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                    <button type="submit" class="rounded-full bg-stadium-dark text-on-stadium px-4 py-1.5 font-headline text-label-sm">إضافة</button>
                  </form>
                  <form method="POST" class="flex flex-wrap gap-2 items-center bg-light-surface p-4 rounded-lg border border-light-outline-variant">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_invoice">
                    <input type="hidden" name="user_id" value="<?= (int)$pl['id'] ?>">
                    <span class="w-full font-headline text-label-md">إصدار فاتورة للاعب:</span>
                    <input type="text" name="invoice_title" required placeholder="وصف الفاتورة" class="flex-1 min-w-[140px] rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                    <input type="number" step="0.01" name="amount" required placeholder="المبلغ" class="w-24 rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                    <select name="inv_status" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm"><option value="paid">مدفوع</option><option value="pending">معلق</option></select>
                    <button type="submit" class="rounded-full bg-primary text-on-primary px-4 py-1.5 font-headline text-label-sm">إصدار</button>
                  </form>
                </div>
              </div>
            </details>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
