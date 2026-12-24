<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $badge = trim((string)($_POST['badge'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? 'sports_soccer'));
        $shortDesc = trim((string)($_POST['short_desc'] ?? ''));
        $fullDesc = trim((string)($_POST['full_desc'] ?? ''));
        $ageRange = trim((string)($_POST['age_range'] ?? 'جميع الأعمار'));
        $scheduleText = trim((string)($_POST['schedule_text'] ?? ''));
        $priceLabel = trim((string)($_POST['price_label'] ?? ''));
        $featuresRaw = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST['features'] ?? '')))));
        $featuresJson = json_encode($featuresRaw, JSON_UNESCAPED_UNICODE);
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'sport');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/sports.php');
        }

        if ($title !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE sports SET title=?, badge=?, icon=?, short_desc=?, full_desc=?, age_range=?, schedule_text=?, price_label=?, features_json=?, sort_order=?, image=? WHERE id=?')
                        ->execute([$title, $badge, $icon, $shortDesc, $fullDesc, $ageRange, $scheduleText, $priceLabel, $featuresJson, $sortOrder, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE sports SET title=?, badge=?, icon=?, short_desc=?, full_desc=?, age_range=?, schedule_text=?, price_label=?, features_json=?, sort_order=? WHERE id=?')
                        ->execute([$title, $badge, $icon, $shortDesc, $fullDesc, $ageRange, $scheduleText, $priceLabel, $featuresJson, $sortOrder, $id]);
                }
                set_flash('success', 'تم تحديث بيانات الرياضة بنجاح.');
            } else {
                $img = $uploaded ?: 'assets/images/algrenta-hero-1.jpg';
                db()->prepare('INSERT INTO sports (title, badge, icon, short_desc, full_desc, age_range, schedule_text, price_label, features_json, image, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $badge, $icon, $shortDesc, $fullDesc, $ageRange, $scheduleText, $priceLabel, $featuresJson, $img, $sortOrder]);
                set_flash('success', 'تمت إضافة الرياضة الجديدة بنجاح.');
            }
        }
        redirect('admin/sports.php');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM sports WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف الرياضة.');
        redirect('admin/sports.php');
    }
}

$sports = db()->query('SELECT * FROM sports ORDER BY sort_order ASC, id ASC')->fetchAll();
render_admin_header('sports', 'إدارة الرياضات والمرافق وتفاصيلها');
?>
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة رياضة أو مرفق جديد</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="text" name="title" required placeholder="اسم الرياضة (مثال: الكيك بوكسينج)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="badge" placeholder="الشارة (مثال: صالة مجهزة)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="age_range" value="جميع الأعمار" placeholder="الفئة العمرية" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="price_label" placeholder="السعر (مثال: 220 ر.س / شهرياً)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="schedule_text" placeholder="المواعيد (مثال: يومياً 4–9 م)" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="icon" value="sports_soccer" placeholder="أيقونة (sports_soccer)" class="rounded-full border-light-outline px-4 py-2 text-body-sm" dir="ltr">
            <label class="md:col-span-2 flex items-center gap-2 rounded-full border-2 border-dashed border-primary/40 bg-light-surface-container-low px-4 py-1.5 text-label-sm cursor-pointer">
              <span class="material-symbols-outlined text-primary text-title-md">add_photo_alternate</span>
              <span class="truncate">رفع صورة الرياضة من الجهاز</span>
              <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden">
            </label>
            <input type="text" name="short_desc" required placeholder="وصف مختصر يظهر على البطاقة..." class="md:col-span-4 rounded-full border-light-outline px-4 py-2 text-body-sm">
            <textarea name="full_desc" rows="2" placeholder="الوصف التفصيلي الكامل عند الضغط على الصورة..." class="md:col-span-2 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <textarea name="features" rows="2" placeholder="المميزات والتجهيزات (ميزة في كل سطر)" class="md:col-span-2 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <div class="md:col-span-4 flex justify-end">
              <button type="submit" class="rounded-full bg-primary text-on-primary px-7 py-2.5 font-headline text-label-md hover:bg-primary-container">إضافة الرياضة</button>
            </div>
          </form>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <?php foreach ($sports as $sp):
              $feats = json_decode((string)$sp['features_json'], true);
              $featsTxt = is_array($feats) ? implode("\n", $feats) : '';
          ?>
            <form method="POST" enctype="multipart/form-data" class="rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
              <div class="relative h-48 bg-stadium-dark overflow-hidden">
                <img src="<?= e(image_url((string)$sp['image'])) ?>" alt="<?= e($sp['title']) ?>" class="w-full h-full object-cover">
                <span class="absolute top-3 right-3 rounded-full bg-primary text-white px-3 py-1 font-headline text-label-sm"><?= e((string)$sp['badge']) ?></span>
                <label class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-full bg-stadium-dark/85 hover:bg-primary text-white px-3.5 py-1.5 font-headline text-label-sm cursor-pointer transition-colors">
                  <span class="material-symbols-outlined text-body-md">photo_camera</span>
                  <span>تغيير الصورة</span>
                  <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden">
                </label>
              </div>
              <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input type="text" name="title" required value="<?= e($sp['title']) ?>" class="rounded-full border-light-outline px-3 py-1.5 font-headline text-body-sm">
                <input type="text" name="badge" value="<?= e((string)$sp['badge']) ?>" placeholder="الشارة" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="age_range" value="<?= e((string)$sp['age_range']) ?>" placeholder="الفئة العمرية" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="price_label" value="<?= e((string)$sp['price_label']) ?>" placeholder="السعر" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="schedule_text" value="<?= e((string)$sp['schedule_text']) ?>" placeholder="المواعيد" class="sm:col-span-2 rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="hidden" name="icon" value="<?= e((string)$sp['icon']) ?>">
                <input type="hidden" name="sort_order" value="<?= (int)$sp['sort_order'] ?>">
                <input type="text" name="short_desc" value="<?= e((string)$sp['short_desc']) ?>" placeholder="وصف مختصر" class="sm:col-span-2 rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <textarea name="full_desc" rows="3" placeholder="التفاصيل الكاملة" class="sm:col-span-2 rounded-lg border-light-outline px-3 py-2 text-body-sm"><?= e((string)$sp['full_desc']) ?></textarea>
                <textarea name="features" rows="3" placeholder="المميزات (سطر لكل ميزة)" class="sm:col-span-2 rounded-lg border-light-outline px-3 py-2 text-body-sm"><?= e($featsTxt) ?></textarea>
                <div class="sm:col-span-2 flex flex-wrap justify-between items-center gap-2 pt-2 border-t border-light-outline-variant">
                  <div class="flex items-center gap-3">
                    <a href="<?= e(url('sport.php?id=' . (int)$sp['id'])) ?>" target="_blank" rel="noopener" class="text-primary font-headline text-label-sm hover:underline">معاينة الصفحة ↗</a>
                    <button type="submit" name="action" value="delete" onclick="return confirm('حذف هذه الرياضة؟');" class="text-error font-label text-label-sm hover:underline">حذف</button>
                  </div>
                  <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-1.5 font-headline text-label-sm hover:bg-primary-container">حفظ التعديلات</button>
                </div>
              </div>
            </form>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
