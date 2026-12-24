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

        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'program');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/programs.php');
        }

        if ($title !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE programs SET title=?, age_range=?, price=?, billing_period=?, capacity=?, enrolled_count=?, features_json=?, is_featured=?, image=? WHERE id=?')
                        ->execute([$title, $age, $price, $period, $cap, $enr, $featuresJson, $featured, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE programs SET title=?, age_range=?, price=?, billing_period=?, capacity=?, enrolled_count=?, features_json=?, is_featured=? WHERE id=?')
                        ->execute([$title, $age, $price, $period, $cap, $enr, $featuresJson, $featured, $id]);
                }
                set_flash('success', 'تم تحديث البرنامج التدريبي بنجاح.');
            } else {
                $slug = make_slug($title) . '-' . random_int(10, 99);
                $img = $uploaded ?: 'assets/images/algrenta-hero-1.jpg';
                db()->prepare('INSERT INTO programs (title, slug, age_range, price, billing_period, capacity, enrolled_count, image, features_json, is_featured) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $slug, $age, $price, $period, $cap, $enr, $img, $featuresJson, $featured]);
                set_flash('success', 'تمت إضافة البرنامج الجديد مع صورته.');
            }
        }
        redirect('admin/programs.php');
    } elseif ($action === 'delete_program') {
        db()->prepare('DELETE FROM programs WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف البرنامج.');
        redirect('admin/programs.php');
    } elseif ($action === 'save_service') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $priceLabel = trim((string)($_POST['price_label'] ?? ''));
        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'service');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/programs.php#services-mgr');
        }
        if ($title !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE services SET title=?, description=?, price_label=?, image=? WHERE id=?')
                        ->execute([$title, $desc, $priceLabel, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE services SET title=?, description=?, price_label=? WHERE id=?')
                        ->execute([$title, $desc, $priceLabel, $id]);
                }
                set_flash('success', 'تم تحديث الخدمة بنجاح.');
            } else {
                $img = $uploaded ?: 'assets/images/algrenta-gym-service.jpg';
                db()->prepare('INSERT INTO services (title, description, price_label, image) VALUES (?,?,?,?)')
                    ->execute([$title, $desc, $priceLabel, $img]);
                set_flash('success', 'تمت إضافة الخدمة الجديدة.');
            }
        }
        redirect('admin/programs.php#services-mgr');
    } elseif ($action === 'delete_service') {
        db()->prepare('DELETE FROM services WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف الخدمة.');
        redirect('admin/programs.php#services-mgr');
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
$services = [];
try {
    $services = db()->query('SELECT * FROM services ORDER BY sort_order ASC, id ASC')->fetchAll();
} catch (Throwable $e) {
}
$coaches = db()->query('SELECT * FROM coaches ORDER BY sort_order ASC, id ASC')->fetchAll();

render_admin_header('programs', 'إدارة البرامج التدريبية والخدمات والمدربين');
?>
        <!-- Add New Program -->
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة برنامج جديد (مع صورته)</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_program">
            <input type="text" name="title" required placeholder="اسم البرنامج" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="age_range" required placeholder="الفئة العمرية (مثال: 6–12 سنة)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" step="0.01" name="price" required placeholder="السعر" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="billing_period" value="شهرياً" placeholder="شهرياً" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="capacity" value="100" placeholder="السعة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="enrolled_count" value="0" placeholder="عدد المسجلين" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <label class="md:col-span-2 flex items-center gap-2 rounded-full border-2 border-dashed border-primary/40 bg-light-surface-container-low px-4 py-1.5 text-label-sm cursor-pointer">
              <span class="material-symbols-outlined text-primary text-title-md">add_photo_alternate</span>
              <span class="truncate">رفع صورة البرنامج من جهازك (JPG / PNG / WEBP)</span>
              <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden">
            </label>
            <textarea name="features" rows="2" placeholder="مزايا البرنامج (ميزة في كل سطر)" class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <div class="flex flex-col gap-2">
              <label class="flex items-center gap-2 font-label text-label-md">
                <input type="checkbox" name="is_featured" checked class="rounded text-primary focus:ring-primary">
                <span>إظهار بالرئيسية</span>
              </label>
              <button type="submit" class="w-full rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">إضافة البرنامج</button>
            </div>
          </form>
        </section>

        <!-- Existing Programs -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <?php foreach ($programs as $p):
              $feats = json_decode((string)$p['features_json'], true);
              $featsText = is_array($feats) ? implode("\n", $feats) : '';
          ?>
            <form method="POST" enctype="multipart/form-data" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_program">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <div class="relative h-40 bg-stadium-dark overflow-hidden">
                <img src="<?= e(image_url((string)($p['image'] ?? 'assets/images/algrenta-hero-1.jpg'))) ?>" alt="<?= e($p['title']) ?>" class="w-full h-full object-cover">
                <label class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-stadium-dark/85 hover:bg-primary text-white px-3 py-1 font-headline text-label-sm cursor-pointer transition-colors">
                  <span class="material-symbols-outlined text-body-md">photo_camera</span>
                  <span>تغيير الصورة</span>
                  <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden">
                </label>
              </div>
              <div class="p-6 flex flex-col gap-3">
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
              </div>
            </form>
          <?php endforeach; ?>
        </section>

        <!-- Additional Services Manager -->
        <section id="services-mgr" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <div>
            <h2 class="font-headline text-title-lg text-light-on-surface">خدمات الأكاديمية الإضافية</h2>
            <p class="font-body text-body-sm text-light-on-surface-variant">أضف وعدّل خدمات مثل التدريب الفردي، اللياقة، الاستشفاء، أو حجز الملاعب بالساعة.</p>
          </div>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center bg-light-surface-container-low p-4 rounded-xl">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_service">
            <input type="text" name="title" required placeholder="اسم الخدمة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="price_label" placeholder="السعر / الملاحظة (مثال: 150 ر.س)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <label class="flex items-center gap-2 rounded-full border border-dashed border-primary/40 bg-white px-4 py-1.5 text-label-sm cursor-pointer">
              <span class="material-symbols-outlined text-primary text-title-md">upload</span>
              <span class="truncate">صورة الخدمة</span>
              <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden">
            </label>
            <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-md hover:bg-primary-container">إضافة خدمة</button>
            <input type="text" name="description" required placeholder="وصف مختصر للخدمة..." class="md:col-span-4 rounded-full border-light-outline px-4 py-2 text-body-sm">
          </form>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($services as $sv): ?>
              <form method="POST" enctype="multipart/form-data" class="rounded-xl border border-light-outline-variant overflow-hidden flex flex-col sm:flex-row">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" name="id" value="<?= (int)$sv['id'] ?>">
                <div class="relative sm:w-40 h-36 sm:h-auto shrink-0 bg-stadium-dark">
                  <img src="<?= e(image_url((string)($sv['image'] ?? 'assets/images/algrenta-gym-service.jpg'))) ?>" alt="" class="w-full h-full object-cover">
                  <label class="absolute bottom-2 right-2 rounded-full bg-stadium-dark/80 text-white px-2.5 py-0.5 text-[11px] font-headline cursor-pointer hover:bg-primary">تغيير<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden"></label>
                </div>
                <div class="p-4 flex-1 flex flex-col gap-2">
                  <input type="text" name="title" value="<?= e($sv['title']) ?>" class="rounded-full border-light-outline px-3 py-1 text-body-sm font-headline">
                  <input type="text" name="price_label" value="<?= e((string)$sv['price_label']) ?>" class="rounded-full border-light-outline px-3 py-1 text-body-sm">
                  <input type="text" name="description" value="<?= e($sv['description']) ?>" class="rounded-full border-light-outline px-3 py-1 text-body-sm">
                  <div class="flex justify-between pt-1">
                    <button type="submit" name="action" value="delete_service" onclick="return confirm('حذف هذه الخدمة؟');" class="text-error text-label-sm hover:underline">حذف</button>
                    <button type="submit" class="rounded-full bg-primary text-on-primary px-4 py-1 font-headline text-label-sm">حفظ</button>
                  </div>
                </div>
              </form>
            <?php endforeach; ?>
          </div>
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
