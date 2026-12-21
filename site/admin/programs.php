<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save_program') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $age = trim((string)($_POST['age_range'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $period = trim((string)($_POST['billing_period'] ?? 'شهرياً'));
        $cap = max(1, (int)($_POST['capacity'] ?? 100));
        $enr = max(0, (int)($_POST['enrolled_count'] ?? 0));
        $featuresRaw = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST['features'] ?? '')))));
        $featuresJson = json_encode($featuresRaw, JSON_UNESCAPED_UNICODE);
        $featured = isset($_POST['is_featured']) ? 1 : 0;

        if ($title !== '') {
            if ($id > 0) {
                db()->prepare('UPDATE programs SET title=?, age_range=?, price=?, billing_period=?, capacity=?, enrolled_count=?, features_json=?, is_featured=? WHERE id=?')
                    ->execute([$title, $age, $price, $period, $cap, $enr, $featuresJson, $featured, $id]);
                set_flash('success', 'تم تحديث البرنامج التدريبي.');
            } else {
                $slug = make_slug($title) . '-' . random_int(10, 99);
                db()->prepare('INSERT INTO programs (title, slug, age_range, price, billing_period, capacity, enrolled_count, features_json, is_featured) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $slug, $age, $price, $period, $cap, $enr, $featuresJson, $featured]);
                set_flash('success', 'تمت إضافة البرنامج الجديد.');
            }
        }
        redirect('admin/programs.php');
    } elseif ($action === 'delete_program') {
        db()->prepare('DELETE FROM programs WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف البرنامج.');
        redirect('admin/programs.php');
    } elseif ($action === 'save_coach') {
        $name = trim((string)($_POST['name'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $license = trim((string)($_POST['license'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        if ($name !== '') {
            db()->prepare('INSERT INTO coaches (name, title, license, bio, avatar_initial) VALUES (?,?,?,?,?)')
                ->execute([$name, $title, $license, $bio, first_initial(preg_replace('/^كابتن\s+/u', '', $name) ?? $name)]);
            set_flash('success', 'تمت إضافة المدرب.');
        }
        redirect('admin/programs.php#coaches');
    } elseif ($action === 'delete_coach') {
        db()->prepare('DELETE FROM coaches WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف المدرب.');
        redirect('admin/programs.php#coaches');
    }
}

$programs = db()->query('SELECT * FROM programs ORDER BY sort_order ASC, id ASC')->fetchAll();
$coaches = db()->query('SELECT * FROM coaches ORDER BY sort_order ASC, id ASC')->fetchAll();

render_admin_header('programs', 'إدارة البرامج التدريبية والمدربين');
?>
        <!-- Add New Program -->
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة برنامج جديد</h2>
          <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_program">
            <input type="text" name="title" required placeholder="اسم البرنامج" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="age_range" required placeholder="الفئة العمرية (مثال: 6–12 سنة)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" step="0.01" name="price" required placeholder="السعر" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="billing_period" value="شهرياً" placeholder="شهرياً" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="capacity" value="100" placeholder="السعة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="enrolled_count" value="0" placeholder="عدد المسجلين" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <textarea name="features" rows="2" placeholder="مزايا البرنامج (ميزة في كل سطر)" class="md:col-span-2 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <label class="flex items-center gap-2 font-label text-label-md">
              <input type="checkbox" name="is_featured" checked class="rounded text-primary focus:ring-primary">
              <span>إظهار في الصفحة الرئيسية</span>
            </label>
            <div class="md:col-span-3 flex justify-end">
              <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">إضافة البرنامج</button>
            </div>
          </form>
        </section>

        <!-- Existing Programs -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <?php foreach ($programs as $p):
              $feats = json_decode((string)$p['features_json'], true);
              $featsText = is_array($feats) ? implode("\n", $feats) : '';
          ?>
            <form method="POST" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_program">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <div class="flex items-center justify-between gap-2">
                <h3 class="font-headline text-title-md text-primary"><?= e($p['title']) ?></h3>
                <label class="flex items-center gap-1.5 font-label text-label-sm">
                  <input type="checkbox" name="is_featured" <?= $p['is_featured'] ? 'checked' : '' ?> class="rounded text-primary">
                  <span>مميز</span>
                </label>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <input type="text" name="title" value="<?= e($p['title']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="age_range" value="<?= e($p['age_range']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="number" step="0.01" name="price" value="<?= e($p['price']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="billing_period" value="<?= e($p['billing_period']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="number" name="capacity" value="<?= (int)$p['capacity'] ?>" placeholder="السعة" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="number" name="enrolled_count" value="<?= (int)$p['enrolled_count'] ?>" placeholder="المسجلون" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
              </div>
              <textarea name="features" rows="3" class="rounded-lg border-light-outline px-3 py-2 text-body-sm"><?= e($featsText) ?></textarea>
              <div class="flex items-center justify-between gap-2 pt-1">
                <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-sm hover:bg-primary-container">حفظ التعديلات</button>
                <button type="submit" name="action" value="delete_program" onclick="return confirm('حذف هذا البرنامج؟');" class="rounded-full bg-light-surface-container hover:bg-error hover:text-on-error px-4 py-2 font-label text-label-sm transition-colors">حذف</button>
              </div>
            </form>
          <?php endforeach; ?>
        </section>

        <!-- Coaches -->
        <section id="coaches" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <h2 class="font-headline text-title-lg text-light-on-surface">طاقم التدريب</h2>
          <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_coach">
            <input type="text" name="name" required placeholder="اسم المدرب" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="title" required placeholder="المسمى الوظيفي" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="license" placeholder="الرخصة (UEFA A)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="bio" placeholder="نبذة مختصرة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-md hover:bg-primary-container">إضافة مدرب</button>
          </form>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($coaches as $c): ?>
              <div class="rounded-lg border border-light-outline-variant p-4 flex items-start justify-between gap-3">
                <div>
                  <h3 class="font-headline text-title-md"><?= e($c['name']) ?></h3>
                  <span class="font-body text-body-sm text-primary"><?= e($c['title']) ?> <?= $c['license'] ? '• ' . e($c['license']) : '' ?></span>
                  <p class="font-body text-body-sm text-light-on-surface-variant mt-1"><?= e($c['bio']) ?></p>
                </div>
                <form method="POST" onsubmit="return confirm('حذف هذا المدرب؟');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_coach">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button type="submit" class="text-error hover:underline font-label text-label-sm">حذف</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
<?php render_admin_footer(); ?>
