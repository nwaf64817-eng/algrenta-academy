<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/logo.php';

$user = require_login();
$programs = db()->query('SELECT id, title, age_range FROM programs WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$branches = db()->query('SELECT id, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

// Handle profile updates / password change / book extra session
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $branchId = (int)($_POST['branch_id'] ?? 0) ?: null;
        if ($name !== '') {
            db()->prepare('UPDATE users SET name = ?, phone = ?, avatar_initial = ?, branch_id = ? WHERE id = ?')
                ->execute([$name, $phone, first_initial($name), $branchId, (int)$user['id']]);
            set_flash('success', 'تم تحديث بيانات حسابك بنجاح.');
        }
        redirect('portal/#settings');
    } elseif ($action === 'change_password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $newP = (string)($_POST['new_password'] ?? '');
        $rowStmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $rowStmt->execute([(int)$user['id']]);
        $row = $rowStmt->fetch();
        if (!$row || !password_verify($curr, (string)$row['password_hash'])) {
            set_flash('error', 'كلمة المرور الحالية غير صحيحة.');
        } elseif (strlen($newP) < 6) {
            set_flash('error', 'كلمة المرور الجديدة يجب أن لا تقل عن 6 أحرف.');
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newP, PASSWORD_DEFAULT), (int)$user['id']]);
            set_flash('success', 'تم تغيير كلمة المرور بنجاح.');
        }
        redirect('portal/#settings');
    } elseif ($action === 'book_extra_session') {
        $progId = (int)($_POST['program_id'] ?? 0) ?: null;
        $branchId = (int)($_POST['branch_id'] ?? 0) ?: null;
        $note = trim((string)($_POST['message'] ?? ''));
        db()->prepare(
            'INSERT INTO trial_bookings (user_id, name, email, phone, program_id, branch_id, subject, message, status)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            (int)$user['id'],
            $user['name'],
            $user['email'],
            $user['phone'],
            $progId,
            $branchId,
            'طلب حصة تدريبية إضافية (عضو حالي)',
            $note ?: 'طلب حجز حصة تدريبية إضافية عبر بوابة اللاعب.',
            'pending',
        ]);
        set_flash('success', 'تم إرسال طلب الحصة الإضافية بنجاح! سيتم تأكيده من إدارة الأكاديمية.');
        redirect('portal/#schedule');
    }
}

// Fetch player profile
$profileStmt = db()->prepare(
    'SELECT pp.*, p.title AS program_title, p.age_range AS program_age, b.name AS branch_name
     FROM player_profiles pp
     LEFT JOIN programs p ON p.id = pp.program_id
     LEFT JOIN branches b ON b.id = pp.branch_id
     WHERE pp.user_id = ? LIMIT 1'
);
$profileStmt->execute([(int)$user['id']]);
$profile = $profileStmt->fetch() ?: [
    'program_title' => 'برنامج نخبة القرينتا',
    'program_age' => '13–17 سنة',
    'branch_name' => 'فرع الرياض',
    'subscription_status' => 'active',
    'renewal_date' => date('Y-m-d', strtotime('+30 days')),
    'attended_sessions' => 0,
    'total_sessions' => 24,
    'rating' => 8.0,
    'rating_delta' => '+0.0',
    'next_session_time' => 'الثلاثاء 6:30 م',
    'next_session_venue' => 'ملعب النرجس',
    'skill_control' => 80,
    'skill_passing' => 75,
    'skill_speed' => 80,
    'skill_tactics' => 75,
    'evaluation_month' => 'ديسمبر 2026',
    'coach_note' => 'سيتم تحديث التقرير الفني من قبل المدرب قريباً.',
];

$totalSess = max(1, (int)$profile['total_sessions']);
$attendancePct = min(100, (int)round(((int)$profile['attended_sessions'] / $totalSess) * 100));

$sessionsStmt = db()->prepare('SELECT * FROM session_attendance WHERE user_id = ? ORDER BY id DESC');
$sessionsStmt->execute([(int)$user['id']]);
$sessions = $sessionsStmt->fetchAll();

$invStmt = db()->prepare('SELECT * FROM invoices WHERE user_id = ? ORDER BY issued_at DESC, id DESC');
$invStmt->execute([(int)$user['id']]);
$invoices = $invStmt->fetchAll();

$ordersStmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? OR customer_email = ? ORDER BY id DESC');
$ordersStmt->execute([(int)$user['id'], $user['email']]);
$myOrders = $ordersStmt->fetchAll();
$orderItemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');

$myBookingsStmt = db()->prepare('SELECT tb.*, p.title AS program_title FROM trial_bookings tb LEFT JOIN programs p ON p.id = tb.program_id WHERE tb.user_id = ? ORDER BY tb.id DESC');
$myBookingsStmt->execute([(int)$user['id']]);
$myBookings = $myBookingsStmt->fetchAll();

$statusMap = [
    'active' => ['label' => 'نشط', 'class' => 'bg-success text-on-success'],
    'expiring' => ['label' => 'قريب الانتهاء', 'class' => 'bg-primary-container text-on-primary-container'],
    'paused' => ['label' => 'موقوف مؤقتاً', 'class' => 'bg-light-surface-container text-light-on-surface'],
    'expired' => ['label' => 'منتهي', 'class' => 'bg-error text-on-error'],
];
$subBadge = $statusMap[$profile['subscription_status']] ?? $statusMap['active'];

$invStatusMap = [
    'paid' => ['label' => 'مدفوع', 'class' => 'bg-success text-on-success'],
    'delivered' => ['label' => 'تم التوصيل', 'class' => 'bg-success text-on-success'],
    'pending' => ['label' => 'قيد المراجعة', 'class' => 'bg-light-surface-container text-primary'],
    'cancelled' => ['label' => 'ملغي', 'class' => 'bg-error text-on-error'],
];
$orderStatusMap = [
    'pending' => ['label' => 'جديد', 'class' => 'bg-light-surface-container text-primary'],
    'processing' => ['label' => 'قيد التجهيز', 'class' => 'bg-primary-container text-on-primary-container'],
    'shipped' => ['label' => 'تم الشحن', 'class' => 'bg-stadium-dark text-on-stadium'],
    'delivered' => ['label' => 'تم التوصيل', 'class' => 'bg-success text-on-success'],
    'cancelled' => ['label' => 'ملغي', 'class' => 'bg-error text-on-error'],
];

$flashes = get_flashes();
$pageTitle = 'بوابة اللاعب وولي الأمر';
require __DIR__ . '/../includes/head.php';
?>
<body class="min-h-screen bg-light-surface-container-low text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="min-h-screen flex flex-col lg:flex-row">

    <!-- Persistent Player / Parent Sidebar -->
    <aside class="w-full lg:w-72 shrink-0 bg-stadium-dark text-on-stadium flex flex-col justify-between border-l border-dark-outline-variant">
      <div class="p-6 flex flex-col gap-6">
        <div class="flex items-center gap-3 pb-4 border-b border-dark-outline-variant">
          <?= render_algrenta_logo('w-14 h-14') ?>
          <div class="flex flex-col">
            <span class="font-headline text-title-md text-on-stadium"><?= e(setting('site_short_name', 'أكاديمية القرينتا')) ?></span>
            <span class="font-label text-label-sm text-on-stadium-muted">بوابة اللاعب وولي الأمر</span>
          </div>
        </div>

        <nav aria-label="قائمة العميل" class="flex flex-col gap-1">
          <a href="#profile" class="portal-nav flex items-center gap-3 rounded-lg bg-primary text-on-primary px-4 py-2.5 font-headline text-label-lg">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">person</span>
            <span>ملفي الشخصي</span>
          </a>
          <a href="#schedule" class="portal-nav flex items-center gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">calendar_month</span>
            <span>جدول التدريبات</span>
          </a>
          <a href="#progress" class="portal-nav flex items-center gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">monitoring</span>
            <span>تقارير التطور</span>
          </a>
          <a href="#orders" class="portal-nav flex items-center justify-between gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="flex items-center gap-3"><span class="material-symbols-outlined text-title-md" aria-hidden="true">local_shipping</span><span>طلبات المتجر</span></span>
            <?php if (count($myOrders) > 0): ?><span class="min-w-5 h-5 px-1.5 rounded-full bg-stadium-surface text-on-stadium font-mono text-label-sm flex items-center justify-center tabular-nums"><?= count($myOrders) ?></span><?php endif; ?>
          </a>
          <a href="#billing" class="portal-nav flex items-center gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
            <span>الاشتراكات والفواتير</span>
          </a>
          <a href="#settings" class="portal-nav flex items-center gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">settings</span>
            <span>إعدادات الحساب</span>
          </a>
          <a href="<?= e(url('shop.php')) ?>" class="flex items-center gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">storefront</span>
            <span>تسوق من المتجر</span>
          </a>
        </nav>
      </div>

      <div class="p-6 border-t border-dark-outline-variant flex flex-col gap-2.5">
        <a href="<?= e(url('')) ?>" class="flex items-center justify-center gap-2 rounded-full border border-on-stadium/30 text-on-stadium px-4 py-2.5 font-headline text-label-md hover:bg-stadium-surface transition-colors">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">open_in_new</span>
          <span>العودة للموقع</span>
        </a>
        <a href="<?= e(url('logout.php')) ?>" class="flex items-center justify-center gap-2 rounded-full bg-stadium-surface text-on-stadium-muted px-4 py-2 font-headline text-label-sm hover:text-on-stadium transition-colors">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">logout</span>
          <span>تسجيل الخروج</span>
        </a>
      </div>
    </aside>

    <!-- Main Client Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
      <header class="bg-light-surface border-b border-light-outline-variant px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
          <?php if (!empty($user['avatar_image'])): ?>
            <img src="<?= e(image_url($user['avatar_image'])) ?>" alt="<?= e($user['name']) ?>" class="w-14 h-14 rounded-full object-cover border-2 border-primary shrink-0">
          <?php else: ?>
            <span class="w-12 h-12 rounded-full bg-primary text-on-primary font-headline text-title-lg flex items-center justify-center shrink-0"><?= e($user['avatar_initial']) ?></span>
          <?php endif; ?>
          <div class="flex flex-col">
            <h1 class="font-headline text-headline-md text-light-on-surface">مرحباً، <?= e($user['name']) ?></h1>
            <span class="font-body text-body-sm text-light-on-surface-variant">
              <?= e($profile['program_title'] ?: 'برامج الأكاديمية') ?><?= $profile['program_age'] ? ' (' . e($profile['program_age']) . ')' : '' ?> • <?= e($profile['branch_name'] ?: 'جميع الفروع') ?>
            </span>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <a href="#book-extra" class="rounded-full bg-primary text-on-primary px-5 py-2.5 font-headline text-label-md hover:bg-primary-container transition-colors">حجز حصة إضافية</a>
          <a href="<?= e(url('cart.php')) ?>" class="rounded-full bg-light-surface-container text-light-on-surface px-4 py-2.5 font-headline text-label-md hover:bg-light-surface-container-high">السلة (<?= (int)cart_count() ?>)</a>
        </div>
      </header>

      <main class="p-6 lg:p-8 flex flex-col gap-8">
        <?php foreach ($flashes as $fl): ?>
          <div class="rounded-lg px-5 py-3 font-headline text-label-md <?= $fl['type'] === 'error' ? 'bg-error text-on-error' : 'bg-success text-on-success' ?>"><?= e($fl['message']) ?></div>
        <?php endforeach; ?>

        <!-- KPIs -->
        <section id="profile" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-3">
            <span class="font-label text-label-md text-light-on-surface-variant">حالة الاشتراك</span>
            <div class="flex items-center justify-between gap-2">
              <span class="inline-flex rounded-full <?= e($subBadge['class']) ?> px-3 py-1 font-headline text-label-md"><?= e($subBadge['label']) ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">يتجدد <?= e(format_arabic_date($profile['renewal_date'])) ?></span>
            </div>
          </article>
          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-3">
            <span class="font-label text-label-md text-light-on-surface-variant">نسبة الحضور</span>
            <div class="flex items-baseline justify-between gap-2">
              <span class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= $attendancePct ?>%</span>
              <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= (int)$profile['attended_sessions'] ?> / <?= (int)$profile['total_sessions'] ?> حصة</span>
            </div>
          </article>
          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-3">
            <span class="font-label text-label-md text-light-on-surface-variant">التقييم الفني</span>
            <div class="flex items-center justify-between gap-2">
              <span class="font-headline text-headline-lg text-primary tabular-nums"><?= e(number_format((float)$profile['rating'], 1)) ?> / 10</span>
              <span class="font-label text-label-sm text-success tabular-nums"><?= e($profile['rating_delta']) ?></span>
            </div>
          </article>
          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-3">
            <span class="font-label text-label-md text-light-on-surface-variant">الحصة القادمة</span>
            <div class="flex items-baseline justify-between gap-2">
              <span class="font-headline text-title-lg text-light-on-surface tabular-nums"><?= e($profile['next_session_time']) ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($profile['next_session_venue']) ?></span>
            </div>
          </article>
        </section>

        <!-- Progress & Schedule -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <article id="progress" class="xl:col-span-6 rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-6">
            <div class="flex items-center justify-between">
              <h2 class="font-headline text-title-lg">تقرير التطور الفني والبدني</h2>
              <span class="font-body text-body-sm text-light-on-surface-variant">تقييم <?= e($profile['evaluation_month']) ?></span>
            </div>
            <div class="flex flex-col gap-4">
              <?php foreach ([['التحكم بالكرة واللمسة الأولى', (int)$profile['skill_control']], ['التمرير والرؤية الميدانية', (int)$profile['skill_passing']], ['السرعة والرشاقة', (int)$profile['skill_speed']], ['الوعي التكتيكي', (int)$profile['skill_tactics']]] as [$label, $val]): $c = max(0, min(100, $val)); ?>
                <div class="flex flex-col gap-1.5">
                  <div class="flex justify-between font-label text-label-md"><span><?= e($label) ?></span><span class="tabular-nums text-primary"><?= $c ?>%</span></div>
                  <div class="w-full h-2.5 rounded-full bg-light-surface-container overflow-hidden"><div class="h-full bg-primary-container rounded-full" style="width: <?= $c ?>%"></div></div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant p-4">
              <span class="font-headline text-label-md block mb-1">ملاحظة المدرب:</span>
              <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($profile['coach_note']) ?></p>
            </div>
          </article>

          <article id="schedule" class="xl:col-span-6 rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
            <h2 class="font-headline text-title-lg">جدول الحصص القادمة</h2>
            <div class="flex flex-col divide-y divide-light-outline-variant">
              <?php if (empty($sessions)): ?>
                <p class="py-6 text-center text-body-sm text-light-on-surface-variant">لا توجد حصص مجدولة حالياً.</p>
              <?php endif; ?>
              <?php foreach ($sessions as $sess): ?>
                <div class="py-4 flex flex-wrap items-center justify-between gap-4">
                  <div>
                    <div class="font-headline text-title-md"><?= e($sess['session_title']) ?></div>
                    <div class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= e($sess['session_meta']) ?></div>
                  </div>
                  <?php if ($sess['status'] === 'confirmed' || $sess['status'] === 'attended'): ?>
                    <span class="inline-flex rounded-full bg-success text-on-success px-3 py-1 font-label text-label-sm">تم التأكيد</span>
                  <?php else: ?>
                    <button type="button" data-attend-btn data-id="<?= (int)$sess['id'] ?>" class="rounded-full bg-primary text-on-primary px-4 py-2 font-headline text-label-sm hover:bg-primary-container transition-colors">تأكيد الحضور</button>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <form id="book-extra" method="POST" class="pt-4 border-t border-light-outline-variant grid grid-cols-1 sm:grid-cols-2 gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="book_extra_session">
              <div class="sm:col-span-2 font-headline text-label-lg text-primary">طلب حصة تدريبية إضافية</div>
              <select name="program_id" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
                <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?>
              </select>
              <select name="branch_id" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
                <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
              </select>
              <input type="text" name="message" placeholder="اليوم أو الوقت المفضل (مثال: الجمعة 5 م)" class="sm:col-span-2 rounded-full border-light-outline px-4 py-2 text-body-sm">
              <button type="submit" class="sm:col-span-2 rounded-full bg-stadium-dark text-on-stadium py-2.5 font-headline text-label-md hover:bg-stadium-surface">إرسال طلب الحصة</button>
            </form>

            <?php if (!empty($myBookings)): ?>
              <div class="pt-3 border-t border-light-outline-variant">
                <div class="font-headline text-label-md mb-2">حالة طلبات الحجز الخاصة بك:</div>
                <div class="space-y-2">
                  <?php foreach (array_slice($myBookings, 0, 3) as $mb): ?>
                    <div class="flex items-center justify-between text-body-sm bg-light-surface-container-low rounded-lg px-3 py-2">
                      <span><?= e($mb['program_title'] ?: $mb['subject']) ?></span>
                      <span class="rounded-full px-2.5 py-0.5 text-label-sm <?= $mb['status'] === 'confirmed' ? 'bg-success text-on-success' : 'bg-light-surface border border-light-outline text-primary' ?>"><?= $mb['status'] === 'confirmed' ? 'مؤكد' : 'قيد المراجعة' ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </article>
        </section>

        <!-- Store Orders Tracking -->
        <section id="orders" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
          <div class="p-6 border-b border-light-outline-variant flex items-center justify-between">
            <h2 class="font-headline text-title-lg">تتبع طلبات المتجر</h2>
            <a href="<?= e(url('shop.php')) ?>" class="font-headline text-label-md text-primary hover:underline">طلب جديد ←</a>
          </div>
          <div class="p-6 flex flex-col gap-4">
            <?php if (empty($myOrders)): ?>
              <p class="text-center text-light-on-surface-variant py-4">لا توجد طلبات متجر مسجلة لحسابك بعد.</p>
            <?php endif; ?>
            <?php foreach ($myOrders as $ord):
                $orderItemsStmt->execute([(int)$ord['id']]);
                $oItems = $orderItemsStmt->fetchAll();
                $ost = $orderStatusMap[$ord['status']] ?? $orderStatusMap['pending'];
            ?>
              <div class="rounded-lg border border-light-outline-variant p-4 flex flex-col gap-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="font-mono text-mono-md text-primary tabular-nums">#<?= e($ord['order_number']) ?></span>
                  <span class="inline-flex rounded-full <?= e($ost['class']) ?> px-3 py-1 font-label text-label-sm"><?= e($ost['label']) ?></span>
                </div>
                <div class="text-body-sm text-light-on-surface-variant">
                  <?php foreach ($oItems as $oi): ?><span class="ml-3"><?= e($oi['product_name']) ?> ×<?= (int)$oi['quantity'] ?></span><?php endforeach; ?>
                </div>
                <div class="font-headline text-label-md"><?= e(format_price($ord['total_amount'])) ?> • <?= e($ord['shipping_city']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- Billing & Invoices -->
        <section id="billing" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
          <div class="p-6 border-b border-light-outline-variant flex items-center justify-between">
            <h2 class="font-headline text-title-lg">سجل الفواتير والاشتراكات</h2>
            <button type="button" onclick="window.print()" class="rounded-full bg-light-surface-container px-4 py-1.5 font-headline text-label-sm hover:bg-light-surface-container-high">طباعة الكشف</button>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead class="bg-light-surface-container-low font-headline text-label-md text-light-on-surface-variant">
                <tr><th class="py-3.5 px-5">رقم العملية</th><th class="py-3.5 px-5">التفاصيل</th><th class="py-3.5 px-5">التاريخ</th><th class="py-3.5 px-5">المبلغ</th><th class="py-3.5 px-5">الحالة</th></tr>
              </thead>
              <tbody class="divide-y divide-light-outline-variant font-body text-body-md">
                <?php if (empty($invoices)): ?>
                  <tr><td colspan="5" class="py-8 text-center text-light-on-surface-variant">لا توجد فواتير مسجلة حتى الآن.</td></tr>
                <?php endif; ?>
                <?php foreach ($invoices as $inv): $st = $invStatusMap[$inv['status']] ?? $invStatusMap['pending']; ?>
                  <tr>
                    <td class="py-4 px-5 font-mono text-mono-md tabular-nums"><?= e($inv['invoice_number']) ?></td>
                    <td class="py-4 px-5 font-headline"><?= e($inv['title']) ?></td>
                    <td class="py-4 px-5 text-light-on-surface-variant tabular-nums"><?= e(format_arabic_date($inv['issued_at'])) ?></td>
                    <td class="py-4 px-5 font-headline tabular-nums"><?= e(format_price($inv['amount'])) ?></td>
                    <td class="py-4 px-5"><span class="inline-flex rounded-full <?= e($st['class']) ?> px-3 py-1 font-label text-label-sm"><?= e($st['label']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Account Settings -->
        <section id="settings" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <form method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <h2 class="font-headline text-title-lg">تحديث البيانات الشخصية</h2>
            <input type="text" name="name" required value="<?= e($user['name']) ?>" placeholder="الاسم الكامل" class="w-full rounded-full border-light-outline px-5 py-2.5">
            <input type="tel" name="phone" value="<?= e($user['phone']) ?>" placeholder="رقم الجوال" class="w-full rounded-full border-light-outline px-5 py-2.5">
            <select name="branch_id" class="w-full rounded-full border-light-outline px-5 py-2.5">
              <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$user['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="w-fit rounded-full bg-primary text-on-primary px-6 py-2.5 font-headline text-label-md hover:bg-primary-container">حفظ التغييرات</button>
          </form>

          <form method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <h2 class="font-headline text-title-lg">تغيير كلمة المرور</h2>
            <input type="password" name="current_password" required placeholder="كلمة المرور الحالية" class="w-full rounded-full border-light-outline px-5 py-2.5">
            <input type="password" name="new_password" required minlength="6" placeholder="كلمة المرور الجديدة (6+ أحرف)" class="w-full rounded-full border-light-outline px-5 py-2.5">
            <button type="submit" class="w-fit rounded-full bg-stadium-dark text-on-stadium px-6 py-2.5 font-headline text-label-md hover:bg-stadium-surface">تحديث كلمة المرور</button>
          </form>
        </section>
      </main>
    </div>
  </div>

  <div id="toast-container" class="fixed bottom-5 left-5 z-50 flex flex-col gap-2 max-w-xs w-full pointer-events-none"></div>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
  <script>
    (function () {
      document.querySelectorAll('.portal-nav').forEach(function (link) {
        link.addEventListener('click', function () {
          document.querySelectorAll('.portal-nav').forEach(function (a) {
            a.classList.remove('bg-primary', 'text-on-primary', 'font-headline');
            a.classList.add('text-on-stadium-muted', 'font-label');
          });
          link.classList.add('bg-primary', 'text-on-primary', 'font-headline');
          link.classList.remove('text-on-stadium-muted', 'font-label');
        });
      });

      document.querySelectorAll('[data-attend-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var id = parseInt(btn.getAttribute('data-id') || '0', 10);
          btn.disabled = true;
          fetch(<?= json_encode(url('api/portal/attendance.php')) ?>, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.APP_CONFIG.csrfToken },
            body: JSON.stringify({ id: id })
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (data.ok) {
                btn.outerHTML = '<span class="inline-flex rounded-full bg-success text-on-success px-3 py-1 font-label text-label-sm">تم التأكيد</span>';
                if (window.showToast) window.showToast(data.message, 'success');
              } else {
                btn.disabled = false;
                if (window.showToast) window.showToast(data.message || 'حدث خطأ', 'error');
              }
            })
            .catch(function () { btn.disabled = false; });
        });
      });
    })();
  </script>
</body>
</html>
