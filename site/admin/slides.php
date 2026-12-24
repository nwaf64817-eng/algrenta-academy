<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $badge = trim((string)($_POST['badge_text'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $subtitle = trim((string)($_POST['subtitle'] ?? ''));
        $cta1Text = trim((string)($_POST['cta_primary_text'] ?? 'احجز حصة مجانية'));
        $cta1Url = trim((string)($_POST['cta_primary_url'] ?? 'contact.php?subject=trial'));
        if ($cta1Url === '' || preg_match('/^(javascript|data|vbscript):/i', $cta1Url) || str_starts_with($cta1Url, '//')) {
            $cta1Url = 'contact.php?subject=trial';
        }
        $cta2Text = trim((string)($_POST['cta_secondary_text'] ?? 'تصفح جميع البرامج'));
        $cta2Url = trim((string)($_POST['cta_secondary_url'] ?? 'programs.php'));
        if ($cta2Url === '' || preg_match('/^(javascript|data|vbscript):/i', $cta2Url) || str_starts_with($cta2Url, '//')) {
            $cta2Url = 'programs.php';
        }
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'slide');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/slides.php');
        }

        if ($title !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE hero_slides SET badge_text=?, title=?, subtitle=?, cta_primary_text=?, cta_primary_url=?, cta_secondary_text=?, cta_secondary_url=?, sort_order=?, is_active=?, image=? WHERE id=?')
                        ->execute([$badge, $title, $subtitle, $cta1Text, $cta1Url, $cta2Text, $cta2Url, $sortOrder, $isActive, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE hero_slides SET badge_text=?, title=?, subtitle=?, cta_primary_text=?, cta_primary_url=?, cta_secondary_text=?, cta_secondary_url=?, sort_order=?, is_active=? WHERE id=?')
                        ->execute([$badge, $title, $subtitle, $cta1Text, $cta1Url, $cta2Text, $cta2Url, $sortOrder, $isActive, $id]);
                }
                set_flash('success', 'تم تحديث الشريحة بنجاح.');
            } else {
                $img = $uploaded ?: 'assets/images/hero-match.png';
                db()->prepare('INSERT INTO hero_slides (badge_text, title, subtitle, image, cta_primary_text, cta_primary_url, cta_secondary_text, cta_secondary_url, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$badge, $title, $subtitle, $img, $cta1Text, $cta1Url, $cta2Text, $cta2Url, $sortOrder, $isActive]);
                set_flash('success', 'تمت إضافة الشريحة الجديدة.');
            }
        }
        redirect('admin/slides.php');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM hero_slides WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف الشريحة.');
        redirect('admin/slides.php');
    }
}

$slides = db()->query('SELECT * FROM hero_slides ORDER BY sort_order ASC, id ASC')->fetchAll();
render_admin_header('slides', 'إدارة سلايدر الصفحة الرئيسية');
?>
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة شريحة جديدة</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="text" name="badge_text" placeholder="الشارة العلوية" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="title" required placeholder="العنوان الرئيسي" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="sort_order" value="0" placeholder="الترتيب" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="subtitle" placeholder="الوصف المختصر" class="md:col-span-2 rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="rounded-full border border-light-outline px-3 py-1.5 text-body-sm bg-light-surface-container-low">
            <input type="text" name="cta_primary_text" value="احجز حصة مجانية" placeholder="نص الزر الأول" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="cta_primary_url" value="contact.php?subject=trial" placeholder="رابط الزر الأول" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="cta_secondary_text" value="تصفح جميع البرامج" placeholder="نص الزر الثاني" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="cta_secondary_url" value="programs.php" placeholder="رابط الزر الثاني" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <label class="flex items-center gap-2 font-label text-label-md">
              <input type="checkbox" name="is_active" checked class="rounded text-primary">
              <span>مفعّلة</span>
            </label>
            <div class="flex justify-end">
              <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">إضافة الشريحة</button>
            </div>
          </form>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <?php foreach ($slides as $sl): ?>
            <form method="POST" enctype="multipart/form-data" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id" value="<?= (int)$sl['id'] ?>">
              <img src="<?= e(image_url($sl['image'])) ?>" alt="<?= e($sl['title']) ?>" class="w-full h-44 object-cover">
              <div class="p-5 flex flex-col gap-3">
                <input type="text" name="badge_text" value="<?= e($sl['badge_text']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="title" value="<?= e($sl['title']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm font-headline">
                <textarea name="subtitle" rows="2" class="rounded-lg border-light-outline px-3 py-1.5 text-body-sm"><?= e($sl['subtitle']) ?></textarea>
                <div class="grid grid-cols-2 gap-2">
                  <input type="text" name="cta_primary_text" value="<?= e($sl['cta_primary_text']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                  <input type="text" name="cta_primary_url" value="<?= e($sl['cta_primary_url']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                  <input type="text" name="cta_secondary_text" value="<?= e($sl['cta_secondary_text']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                  <input type="text" name="cta_secondary_url" value="<?= e($sl['cta_secondary_url']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="text-label-sm">
                  <input type="number" name="sort_order" value="<?= (int)$sl['sort_order'] ?>" class="w-20 rounded-full border-light-outline px-3 py-1 text-body-sm" title="الترتيب">
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-light-outline-variant">
                  <label class="flex items-center gap-1.5 font-label text-label-sm">
                    <input type="checkbox" name="is_active" <?= $sl['is_active'] ? 'checked' : '' ?> class="rounded text-primary">
                    <span>مفعّلة</span>
                  </label>
                  <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-1.5 font-headline text-label-sm hover:bg-primary-container">حفظ</button>
                    <button type="submit" name="action" value="delete" onclick="return confirm('حذف هذه الشريحة؟');" class="rounded-full bg-light-surface-container hover:bg-error hover:text-on-error px-3 py-1.5 font-label text-label-sm">حذف</button>
                  </div>
                </div>
              </div>
            </form>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
