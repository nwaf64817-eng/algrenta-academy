<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/' : 'portal/');
}

$branches = db()->query('SELECT id, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$programs = db()->query('SELECT id, title, age_range FROM programs WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$error = '';
$form = ['name' => '', 'email' => '', 'phone' => '', 'branch_id' => 0, 'program_id' => 0];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $error = 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $form['name'] = trim((string)($_POST['name'] ?? ''));
        $form['email'] = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
        $form['phone'] = trim((string)($_POST['phone'] ?? ''));
        $form['branch_id'] = (int)($_POST['branch_id'] ?? 0) ?: null;
        $form['program_id'] = (int)($_POST['program_id'] ?? 0) ?: null;
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        if ($form['name'] === '' || $form['email'] === '' || $password === '') {
            $error = 'يرجى تعبئة جميع الحقول المطلوبة.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'يرجى إدخال بريد إلكتروني صحيح.';
        } elseif (strlen($password) < 6) {
            $error = 'كلمة المرور يجب أن لا تقل عن 6 أحرف.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'كلمتا المرور غير متطابقتين.';
        } else {
            $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$form['email']]);
            if ($check->fetch()) {
                $error = 'هذا البريد الإلكتروني مسجل مسبقاً.';
            } else {
                // Validate optional foreign keys so tampered IDs cannot trigger a 500 error
                if ($form['program_id'] !== null) {
                    $chkP = db()->prepare('SELECT id FROM programs WHERE id = ? LIMIT 1');
                    $chkP->execute([$form['program_id']]);
                    if (!$chkP->fetchColumn()) {
                        $form['program_id'] = null;
                    }
                }
                if ($form['branch_id'] !== null) {
                    $chkB = db()->prepare('SELECT id FROM branches WHERE id = ? LIMIT 1');
                    $chkB->execute([$form['branch_id']]);
                    if (!$chkB->fetchColumn()) {
                        $form['branch_id'] = null;
                    }
                }
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $initial = first_initial($form['name']);
                    $ins = $pdo->prepare(
                        'INSERT INTO users (name, email, phone, password_hash, role, avatar_initial, branch_id, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
                    );
                    $ins->execute([$form['name'], $form['email'], $form['phone'], $hash, 'player', $initial, $form['branch_id']]);
                    $newUserId = (int)$pdo->lastInsertId();

                    // Create starter player profile
                    $pdo->prepare(
                        'INSERT INTO player_profiles (user_id, program_id, branch_id, subscription_status, renewal_date, attended_sessions, total_sessions, rating, rating_delta, skill_control, skill_passing, skill_speed, skill_tactics, coach_note)
                         VALUES (?, ?, ?, ?, ?, 0, 24, 7.5, ?, 75, 72, 78, 70, ?)'
                    )->execute([
                        $newUserId,
                        $form['program_id'],
                        $form['branch_id'],
                        'active',
                        date('Y-m-d', strtotime('+30 days')),
                        'تقييم مبدئي',
                        'مرحباً بك في أكاديمية القرينتا! سيقوم المدرب بتحديث تقريرك الفني بعد أول حصة تقييمية.',
                    ]);

                    // Add a starter welcome session
                    $pdo->prepare(
                        'INSERT INTO session_attendance (user_id, session_title, session_meta, session_date, status)
                         VALUES (?, ?, ?, ?, ?)'
                    )->execute([
                        $newUserId,
                        'حصة التقييم التعريفية الأولى',
                        'السبت القادم • 4:00 – 5:00 م • حسب الفرع المختار',
                        date('Y-m-d', strtotime('next saturday')),
                        'pending',
                    ]);

                    $pdo->commit();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $newUserId;
                    $_SESSION['user_role'] = 'player';
                    set_flash('success', 'تم إنشاء حسابك بنجاح! مرحباً بك في أكاديمية القرينتا.');
                    redirect('portal/');
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    error_log('Register failed: ' . $e->getMessage());
                    $error = 'تعذر إنشاء الحساب، يرجى المحاولة لاحقاً.';
                }
            }
        }
    }
}

$pageTitle = 'إنشاء حساب لاعب';
require __DIR__ . '/includes/head.php';
?>
<body class="min-h-screen bg-stadium-dark text-on-stadium font-body antialiased flex flex-col">
  <div class="relative flex-1 flex items-center justify-center p-6 overflow-hidden">
    <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-25">
    <div class="absolute inset-0 bg-stadium-dark/80"></div>

    <div class="relative z-10 w-full max-w-lg rounded-xl bg-light-surface text-light-on-surface shadow-xl p-8 flex flex-col gap-5">
      <div class="flex flex-col items-center text-center gap-2">
        <a href="<?= e(url('')) ?>"><?= render_algrenta_logo('w-16 h-16') ?></a>
        <h1 class="font-headline text-headline-md text-light-on-surface">إنشاء حساب لاعب جديد</h1>
        <p class="font-body text-body-sm text-light-on-surface-variant">تابع جدول تدريباتك وتقارير التطور وطلبات المتجر من مكان واحد.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="rounded-lg bg-error text-on-error px-4 py-3 font-headline text-label-md"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="flex flex-col gap-3.5">
        <?= csrf_field() ?>
        <input type="text" name="name" required value="<?= e($form['name']) ?>" placeholder="اسم اللاعب / ولي الأمر" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <input type="email" name="email" required value="<?= e($form['email']) ?>" placeholder="البريد الإلكتروني" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
          <input type="tel" name="phone" required value="<?= e($form['phone']) ?>" placeholder="رقم الجوال" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <select name="program_id" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
            <option value="">اختر البرنامج</option>
            <?php foreach ($programs as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?> (<?= e($p['age_range']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <select name="branch_id" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
            <option value="">اختر الفرع</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <input type="password" name="password" required minlength="6" placeholder="كلمة المرور (6+ أحرف)" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
          <input type="password" name="password_confirm" required minlength="6" placeholder="تأكيد كلمة المرور" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary">
        </div>
        <button type="submit" class="w-full rounded-full bg-primary text-on-primary py-3.5 font-headline text-label-lg hover:bg-primary-container transition-colors mt-1">
          تسجيل الحساب
        </button>
      </form>

      <div class="pt-3 border-t border-light-outline-variant text-center font-body text-body-sm text-light-on-surface-variant">
        لديك حساب بالفعل؟ <a href="<?= e(url('login.php')) ?>" class="font-headline text-primary hover:underline">تسجيل الدخول</a>
      </div>
    </div>
  </div>
</body>
</html>
