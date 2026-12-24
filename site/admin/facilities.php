<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

/**
 * Helper to process multi-file upload input (name="images[]").
 */
function handle_multi_image_upload(array $files, string $prefix = 'fac'): array
{
    $uploaded = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $uploaded;
    }
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        $err = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $single = [
            'name' => $files['name'][$i] ?? '',
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $err,
            'size' => $files['size'][$i] ?? 0,
        ];
        $path = handle_image_upload($single, $prefix);
        if ($path !== null) {
            $uploaded[] = $path;
        }
    }
    return $uploaded;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.');
        redirect('admin/facilities.php');
    }

    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'add_facility') {
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($title === '') {
                throw new RuntimeException('يرجى إدخال اسم المرفق.');
            }
            $paths = handle_multi_image_upload($_FILES['images'] ?? [], 'fac');
            $cover = $paths[0] ?? 'assets/images/algrenta-facility.jpg';

            db()->prepare('INSERT INTO facilities (title, description, cover_image, sort_order) VALUES (?, ?, ?, ?)')
                ->execute([$title, $description, $cover, (int)($_POST['sort_order'] ?? 0)]);
            $facId = (int)db()->lastInsertId();

            if (!empty($paths)) {
                $insImg = db()->prepare('INSERT INTO facility_images (facility_id, image_path, caption, sort_order) VALUES (?, ?, ?, ?)');
                foreach ($paths as $idx => $p) {
                    $insImg->execute([$facId, $p, $title, $idx + 1]);
                }
            }
            set_flash('success', 'تمت إضافة المرفق مع ' . count($paths) . ' صورة بنجاح!');
        } elseif ($action === 'update_facility') {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($id > 0 && $title !== '') {
                db()->prepare('UPDATE facilities SET title = ?, description = ? WHERE id = ?')
                    ->execute([$title, $description, $id]);
                set_flash('success', 'تم تحديث بيانات المرفق!');
            }
        } elseif ($action === 'add_images') {
            $facId = (int)($_POST['facility_id'] ?? 0);
            $caption = trim((string)($_POST['caption'] ?? ''));
            if ($facId <= 0) {
                throw new RuntimeException('معرف المرفق غير صالح.');
            }
            $paths = handle_multi_image_upload($_FILES['images'] ?? [], 'fac');
            if (empty($paths)) {
                throw new RuntimeException('يرجى اختيار صورة واحدة على الأقل للرفع.');
            }
            $insImg = db()->prepare('INSERT INTO facility_images (facility_id, image_path, caption, sort_order) VALUES (?, ?, ?, ?)');
            foreach ($paths as $idx => $p) {
                $insImg->execute([$facId, $p, $caption, $idx + 1]);
            }
            // If facility had default cover, set first new image as cover
            $cur = db()->prepare('SELECT cover_image FROM facilities WHERE id = ? LIMIT 1');
            $cur->execute([$facId]);
            if ((string)$cur->fetchColumn() === '') {
                db()->prepare('UPDATE facilities SET cover_image = ? WHERE id = ?')->execute([$paths[0], $facId]);
            }
            set_flash('success', 'تم رفع ' . count($paths) . ' صورة إضافية للمرفق بنجاح!');
        } elseif ($action === 'set_cover') {
            $facId = (int)($_POST['facility_id'] ?? 0);
            $imgId = (int)($_POST['image_id'] ?? 0);
            $st = db()->prepare('SELECT image_path FROM facility_images WHERE id = ? AND facility_id = ? LIMIT 1');
            $st->execute([$imgId, $facId]);
            $p = $st->fetchColumn();
            if ($p) {
                db()->prepare('UPDATE facilities SET cover_image = ? WHERE id = ?')->execute([(string)$p, $facId]);
                set_flash('success', 'تم تعيين الصورة كغلاف رئيسي للمرفق!');
            }
        } elseif ($action === 'delete_image') {
            $facId = (int)($_POST['facility_id'] ?? 0);
            $imgId = (int)($_POST['image_id'] ?? 0);
            $st = db()->prepare('SELECT image_path FROM facility_images WHERE id = ? AND facility_id = ? LIMIT 1');
            $st->execute([$imgId, $facId]);
            $deletedPath = (string)$st->fetchColumn();
            db()->prepare('DELETE FROM facility_images WHERE id = ? AND facility_id = ?')->execute([$imgId, $facId]);

            // Update cover if deleted image was the cover
            if ($deletedPath !== '') {
                $cSt = db()->prepare('SELECT cover_image FROM facilities WHERE id = ? LIMIT 1');
                $cSt->execute([$facId]);
                if ((string)$cSt->fetchColumn() === $deletedPath) {
                    $nextSt = db()->prepare('SELECT image_path FROM facility_images WHERE facility_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1');
                    $nextSt->execute([$facId]);
                    $nextPath = (string)($nextSt->fetchColumn() ?: 'assets/images/algrenta-facility.jpg');
                    db()->prepare('UPDATE facilities SET cover_image = ? WHERE id = ?')->execute([$nextPath, $facId]);
                }
            }
            set_flash('success', 'تم حذف الصورة من المرفق.');
        } elseif ($action === 'delete_facility') {
            $id = (int)($_POST['id'] ?? 0);
            db()->prepare('DELETE FROM facilities WHERE id = ?')->execute([$id]);
            set_flash('success', 'تم حذف المرفق وجميع صوره.');
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('admin/facilities.php');
}

$facilities = db()->query('SELECT * FROM facilities ORDER BY sort_order ASC, id ASC')->fetchAll();
$imgsAll = db()->query('SELECT * FROM facility_images ORDER BY sort_order ASC, id ASC')->fetchAll();
$imgsByFac = [];
foreach ($imgsAll as $im) {
    $imgsByFac[(int)$im['facility_id']][] = $im;
}

render_admin_header('facilities', 'المرافق ومعرض الصور', 'أضف مرافق جديدة وارفع عدة صور لكل مرفق تظهر في قسم «جولة في مرافقنا».');
?>
<!-- Add New Facility Form -->
<form method="POST" enctype="multipart/form-data" class="rounded-xl bg-light-surface border border-light-outline-variant p-6 shadow-sm space-y-4">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add_facility">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div>
      <h2 class="font-headline text-title-lg">إضافة مرفق جديد (مع عدة صور دفعة واحدة)</h2>
      <p class="text-body-sm text-light-on-surface-variant">يمكنك تحديد أكثر من صورة معاً بالضغط مع الاستمرار على Ctrl أو Shift أثناء الاختيار.</p>
    </div>
    <a href="<?= e(url('#facilities-tour')) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-light-surface-container px-4 py-2 font-headline text-label-sm hover:bg-stadium-dark hover:text-white transition-colors">
      <span class="material-symbols-outlined text-body-md">open_in_new</span>
      <span>معاينة القسم</span>
    </a>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
    <input name="title" required placeholder="اسم المرفق (مثال: صالة الألعاب الرياضية VIP)" class="rounded-full border-light-outline px-4 py-2.5 text-body-sm">
    <input name="description" placeholder="وصف مختصر للمرفق وتجهيزاته..." class="rounded-full border-light-outline px-4 py-2.5 text-body-sm">
    <label class="inline-flex items-center justify-center gap-2 rounded-full border-2 border-dashed border-primary/50 bg-light-surface-container-low hover:bg-primary/5 px-4 py-2 font-headline text-label-sm text-primary cursor-pointer">
      <span class="material-symbols-outlined text-title-md">add_photo_alternate</span>
      <span>اختر صورة أو عدة صور</span>
      <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="hidden">
    </label>
  </div>
  <div class="flex justify-end">
    <button type="submit" class="rounded-full bg-primary text-on-primary px-7 py-2.5 font-headline text-label-md hover:bg-primary-container">إضافة المرفق</button>
  </div>
</form>

<!-- Existing Facilities List -->
<div class="space-y-6">
  <?php foreach ($facilities as $fac):
      $fImgs = $imgsByFac[(int)$fac['id']] ?? [];
  ?>
    <article class="rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
      <div class="p-5 bg-light-surface-container-low border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <img src="<?= e(image_url((string)$fac['cover_image'], 'assets/images/algrenta-facility.jpg')) ?>" alt="<?= e($fac['title']) ?>" class="w-16 h-12 rounded-lg object-cover border border-light-outline-variant shrink-0">
          <div>
            <h3 class="font-headline text-title-md"><?= e($fac['title']) ?></h3>
            <span class="text-label-sm text-light-on-surface-variant"><?= count($fImgs) ?> صورة في المعرض</span>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <a href="<?= e(url('facility.php?id=' . (int)$fac['id'])) ?>" target="_blank" rel="noopener" class="rounded-full bg-white border border-light-outline px-4 py-1.5 font-headline text-label-sm hover:border-primary hover:text-primary">عرض الصفحة ↗</a>
          <form method="POST" onsubmit="return confirm('حذف هذا المرفق وجميع صوره؟')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_facility">
            <input type="hidden" name="id" value="<?= (int)$fac['id'] ?>">
            <button type="submit" class="rounded-full border border-error text-error px-4 py-1.5 font-headline text-label-sm hover:bg-error hover:text-white">حذف المرفق</button>
          </form>
        </div>
      </div>

      <div class="p-5 space-y-5">
        <!-- Edit title/desc -->
        <form method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_facility">
          <input type="hidden" name="id" value="<?= (int)$fac['id'] ?>">
          <input name="title" required value="<?= e($fac['title']) ?>" class="md:col-span-4 rounded-full border-light-outline px-4 py-2 text-body-sm font-headline">
          <input name="description" value="<?= e((string)$fac['description']) ?>" placeholder="وصف المرفق..." class="md:col-span-6 rounded-full border-light-outline px-4 py-2 text-body-sm">
          <button type="submit" class="md:col-span-2 rounded-full bg-stadium-dark text-white py-2 font-headline text-label-sm hover:bg-primary">حفظ النص</button>
        </form>

        <!-- Multi-photo Gallery Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
          <?php foreach ($fImgs as $im):
              $isCover = ((string)$im['image_path'] === (string)$fac['cover_image']);
          ?>
            <div class="relative rounded-xl overflow-hidden border-2 <?= $isCover ? 'border-primary' : 'border-light-outline-variant' ?> bg-stadium-dark group">
              <img src="<?= e(image_url((string)$im['image_path'])) ?>" alt="<?= e((string)$im['caption']) ?>" class="w-full h-28 object-cover">
              <?php if ($isCover): ?>
                <span class="absolute top-1.5 right-1.5 rounded-full bg-primary text-white px-2 py-0.5 text-[10px] font-headline">الغلاف</span>
              <?php endif; ?>
              <div class="absolute inset-x-0 bottom-0 bg-black/75 p-1.5 flex items-center justify-between gap-1">
                <?php if (!$isCover): ?>
                  <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_cover">
                    <input type="hidden" name="facility_id" value="<?= (int)$fac['id'] ?>">
                    <input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                    <button type="submit" class="rounded bg-white/20 hover:bg-primary text-white px-2 py-0.5 text-[10px] font-headline">تعيين غلاف</button>
                  </form>
                <?php else: ?>
                  <span class="text-[10px] text-white/75 px-1">رئيسية</span>
                <?php endif; ?>
                <form method="POST" onsubmit="return confirm('حذف هذه الصورة؟')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_image">
                  <input type="hidden" name="facility_id" value="<?= (int)$fac['id'] ?>">
                  <input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                  <button type="submit" class="rounded bg-error/85 hover:bg-error text-white px-2 py-0.5 text-[10px] font-headline">حذف</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Upload more photos to this facility -->
        <form method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3 bg-light-surface-container-low border border-dashed border-primary/40 rounded-xl p-3.5">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_images">
          <input type="hidden" name="facility_id" value="<?= (int)$fac['id'] ?>">
          <label class="inline-flex items-center gap-1.5 rounded-full bg-white border border-primary/50 hover:bg-primary hover:text-white text-primary px-4 py-1.5 font-headline text-label-sm cursor-pointer transition-colors">
            <span class="material-symbols-outlined text-body-md">add_photo_alternate</span>
            <span>رفع صور إضافية (متعددة)</span>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required class="hidden">
          </label>
          <input name="caption" placeholder="تعليق اختياري للصور المرفوعة..." class="flex-1 min-w-[180px] rounded-full border-light-outline px-4 py-1.5 text-body-sm bg-white">
          <button type="submit" class="rounded-full bg-primary text-white px-5 py-1.5 font-headline text-label-sm hover:bg-primary-container">رفع الآن</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php render_admin_footer(); ?>
