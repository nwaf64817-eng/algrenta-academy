<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$imageSlots = [
    'img_about_hero' => ['label' => 'خلفية هيدر الصفحات الداخلية', 'default' => 'assets/images/algrenta-hero-1.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
    'img_services_bg' => ['label' => 'خلفية قسم البرامج التدريبية (الملعب الليلي)', 'default' => 'assets/images/algrenta-facility.jpg', 'hint' => 'يُفضّل مقاس 16:9 داكن'],
    'img_about_main' => ['label' => 'صورة التدريب الرئيسية في صفحة (من نحن)', 'default' => 'assets/images/algrenta-about-pitch.jpg', 'hint' => 'يُفضّل مقاس 4:3'],
    'img_about_facility' => ['label' => 'صورة المرافق والملاعب في صفحة (من نحن)', 'default' => 'assets/images/algrenta-facility.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
    'img_about_brand' => ['label' => 'صورة لوحة الهوية البصرية (من نحن)', 'default' => 'assets/images/brand-board.jpg', 'hint' => 'صورة عرضية'],
    'img_contact_player' => ['label' => 'صورة اللاعب في قسم التواصل والحجز', 'default' => 'assets/images/algrenta-about-pitch.jpg', 'hint' => 'صورة واضحة'],
    'img_sport_football' => ['label' => 'صورة قسم رياضة كرة القدم', 'default' => 'assets/images/algrenta-hero-1.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
    'img_sport_padel' => ['label' => 'صورة قسم ملاعب البادل', 'default' => 'assets/images/algrenta-padel.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
    'img_sport_basketball' => ['label' => 'صورة قسم صالة كرة السلة', 'default' => 'assets/images/algrenta-basketball.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
    'img_sport_pool' => ['label' => 'صورة قسم المسابح والسباحة', 'default' => 'assets/images/algrenta-pool.jpg', 'hint' => 'يُفضّل مقاس 16:9'],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    $slotKey = (string)($_POST['slot_key'] ?? '');
    if (!isset($imageSlots[$slotKey])) {
        set_flash('error', 'خانة الصورة غير صالحة.');
        redirect('admin/media.php');
    }

    $upsert = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

    if ($action === 'upload') {
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'site');
                if ($uploaded) {
                    $upsert->execute([$slotKey, $uploaded]);
                    set_flash('success', 'تم تحديث الصورة بنجاح!');
                }
            } else {
                $manualUrl = trim((string)($_POST['image_url'] ?? ''));
                if ($manualUrl !== '' && (str_starts_with($manualUrl, 'https://') || str_starts_with($manualUrl, 'assets/'))) {
                    $upsert->execute([$slotKey, $manualUrl]);
                    set_flash('success', 'تم حفظ رابط الصورة بنجاح!');
                } else {
                    set_flash('error', 'يرجى رفع صورة أو إدخال رابط صحيح يبدأ بـ https:// أو assets/.');
                }
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
    } elseif ($action === 'reset') {
        $upsert->execute([$slotKey, $imageSlots[$slotKey]['default']]);
        set_flash('success', 'تمت استعادة الصورة الافتراضية.');
    }
    redirect('admin/media.php');
}

render_admin_header('media', 'مكتبة صور الموقع والتحكم الكامل بالصور');
?>
        <!-- Quick Jump Cards -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <a href="<?= e(url('admin/slides.php')) ?>" class="rounded-lg bg-stadium-dark text-on-stadium p-5 flex items-center justify-between hover:bg-primary transition-colors">
            <div>
              <div class="font-headline text-title-md">سلايدر الهيرو (متعدد الصور)</div>
              <span class="text-label-sm text-on-stadium-muted">أضف وعدّل ورتّب عدة صور للهيرو الرئيسي</span>
            </div>
            <span class="material-symbols-outlined text-headline-md">view_carousel</span>
          </a>
          <a href="<?= e(url('admin/products.php')) ?>" class="rounded-lg bg-light-surface border border-light-outline-variant p-5 flex items-center justify-between hover:border-primary transition-colors">
            <div>
              <div class="font-headline text-title-md">صور منتجات المتجر</div>
              <span class="text-label-sm text-light-on-surface-variant">ارفع أو غيّر صورة كل منتج</span>
            </div>
            <span class="material-symbols-outlined text-headline-md text-primary">inventory_2</span>
          </a>
          <a href="<?= e(url('admin/posts.php')) ?>" class="rounded-lg bg-light-surface border border-light-outline-variant p-5 flex items-center justify-between hover:border-primary transition-colors">
            <div>
              <div class="font-headline text-title-md">صور المدونة والمقالات</div>
              <span class="text-label-sm text-light-on-surface-variant">ارفع أو غيّر صورة كل مقال</span>
            </div>
            <span class="material-symbols-outlined text-headline-md text-primary">article</span>
          </a>
        </section>

        <!-- Global Site Image Slots -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php foreach ($imageSlots as $key => $info):
              $currentImg = setting($key, $info['default']);
          ?>
            <form method="POST" enctype="multipart/form-data" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
              <?= csrf_field() ?>
              <input type="hidden" name="slot_key" value="<?= e($key) ?>">
              <div>
                <div class="h-44 bg-light-surface-container-low overflow-hidden">
                  <img src="<?= e(image_url($currentImg, $info['default'])) ?>" alt="<?= e($info['label']) ?>" class="w-full h-full object-cover">
                </div>
                <div class="p-4 flex flex-col gap-2">
                  <h2 class="font-headline text-title-md text-light-on-surface"><?= e($info['label']) ?></h2>
                  <span class="font-body text-label-sm text-light-on-surface-variant"><?= e($info['hint']) ?></span>
                  <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="mt-1 text-label-sm">
                  <input type="text" name="image_url" placeholder="أو الصق رابط صورة https://..." class="rounded-full border-light-outline px-3 py-1.5 text-label-sm">
                </div>
              </div>
              <div class="px-4 pb-4 flex items-center justify-between gap-2">
                <button type="submit" name="action" value="upload" class="rounded-full bg-primary text-on-primary px-5 py-1.5 font-headline text-label-sm hover:bg-primary-container">تحديث الصورة</button>
                <button type="submit" name="action" value="reset" class="rounded-full bg-light-surface-container px-3 py-1.5 font-label text-label-sm hover:bg-light-surface-container-high">استعادة</button>
              </div>
            </form>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
