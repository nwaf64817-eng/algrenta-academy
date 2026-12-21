<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/' : 'portal/');
}

$error = '';
$emailVal = '';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $error = 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $emailVal = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if ($emailVal === '' || $password === '') {
            $error = 'يرجى إدخال البريد الإلكتروني أو اسم المستخدم وكلمة المرور.';
        } elseif (($wait = login_lock_seconds($emailVal)) > 0) {
            $mins = max(1, (int)ceil($wait / 60));
            $error = "تم إيقاف المحاولات مؤقتاً لأسباب أمنية. يرجى المحاولة بعد {$mins} دقيقة.";
        } else {
            $user = attempt_login($emailVal, $password);
            if ($user) {
                set_flash('success', 'مرحباً بعودتك، ' . $user['name'] . '!');
                $safeNext = ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//') && !str_contains($next, '\\') && !preg_match('/[\r\n]/', $next));
                if ($safeNext) {
                    redirect($next);
                }
                redirect(in_array($user['role'], ['admin', 'coach'], true) ? 'admin/' : 'portal/');
            } else {
                $error = 'بيانات الدخول غير صحيحة، يرجى التحقق من البريد/اسم المستخدم وكلمة المرور.';
            }
        }
    }
}

$flashes = get_flashes();
$pageTitle = 'تسجيل الدخول';
require __DIR__ . '/includes/head.php';
?>
<body class="min-h-screen bg-stadium-dark text-on-stadium font-body antialiased flex flex-col">
  <div class="relative flex-1 flex items-center justify-center p-6 overflow-hidden">
    <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-25">
    <div class="absolute inset-0 bg-stadium-dark/80"></div>

    <div class="relative z-10 w-full max-w-md rounded-xl bg-light-surface text-light-on-surface shadow-xl p-8 flex flex-col gap-6">
      <div class="flex flex-col items-center text-center gap-3">
        <a href="<?= e(url('')) ?>"><?= render_algrenta_logo('w-20 h-20') ?></a>
        <h1 class="font-headline text-headline-md text-light-on-surface">تسجيل الدخول</h1>
        <p class="font-body text-body-sm text-light-on-surface-variant">ادخل إلى بوابة اللاعب وولي الأمر لمتابعة تدريباتك وتقاريرك.</p>
      </div>

      <?php foreach ($flashes as $fl): ?>
        <div class="rounded-lg px-4 py-3 font-headline text-label-md <?= $fl['type'] === 'error' ? 'bg-error text-on-error' : 'bg-success text-on-success' ?>">
          <?= e($fl['message']) ?>
        </div>
      <?php endforeach; ?>

      <?php if ($error !== ''): ?>
        <div class="rounded-lg bg-error text-on-error px-4 py-3 font-headline text-label-md"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="flex flex-col gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="flex flex-col gap-1.5">
          <label for="login-email" class="font-headline text-label-md text-light-on-surface">البريد الإلكتروني أو اسم المستخدم</label>
          <input id="login-email" type="text" name="email" required autocomplete="username" value="<?= e($emailVal) ?>" placeholder="admin@algrenta-academy.sa أو algrenta_admin" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary focus:border-primary">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="login-password" class="font-headline text-label-md text-light-on-surface">كلمة المرور</label>
          <input id="login-password" type="password" name="password" required placeholder="••••••••" class="w-full rounded-full bg-light-surface-container-low border border-light-outline px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-primary focus:border-primary">
        </div>
        <button type="submit" class="w-full rounded-full bg-primary text-on-primary py-3.5 font-headline text-label-lg hover:bg-primary-container transition-colors mt-1">
          دخول
        </button>
      </form>

      <div class="pt-4 border-t border-light-outline-variant text-center flex flex-col gap-2 font-body text-body-sm text-light-on-surface-variant">
        <span>ليس لديك حساب لاعب بعد؟ <a href="<?= e(url('register.php')) ?>" class="font-headline text-primary hover:underline">إنشاء حساب جديد</a></span>
        <a href="<?= e(url('')) ?>" class="inline-flex items-center justify-center gap-1 text-light-on-surface-variant hover:text-primary mt-1">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
          <span>العودة إلى الموقع الرئيسي</span>
        </a>
      </div>
    </div>
  </div>
</body>
</html>
