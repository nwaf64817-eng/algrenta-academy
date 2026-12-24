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
    $upsert = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

    if ($action === 'save_logo') {
        $size = (string)max(40, min(180, (int)($_POST['logo_size'] ?? 72)));
        $upsert->execute(['logo_size', $size]);
        try {
            if (!empty($_FILES['logo_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['logo_file'], 'logo');
                if ($uploaded) {
                    $upsert->execute(['logo_image', $uploaded]);
                }
            } else {
                $manualUrl = trim((string)($_POST['logo_url'] ?? ''));
                if ($manualUrl !== '') {
                    if ((str_starts_with($manualUrl, 'https://') || str_starts_with($manualUrl, 'assets/')) && !preg_match('/^(javascript|data|vbscript):/i', $manualUrl)) {
                        $upsert->execute(['logo_image', $manualUrl]);
                    } else {
                        set_flash('error', 'رابط الشعار غير صالح (يجب أن يبدأ بـ https:// أو assets/).');
                        redirect('admin/media.php#logo-settings');
                    }
                }
            }
            set_flash('success', 'تم تحديث الشعار وحجمه بنجاح!');
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
        redirect('admin/media.php#logo-settings');
    } elseif ($action === 'reset_logo') {
        $upsert->execute(['logo_image', '']);
        $upsert->execute(['logo_size', '72']);
        set_flash('success', 'تمت استعادة الشعار الافتراضي وحجمه القياسي.');
        redirect('admin/media.php#logo-settings');
    }

    if (!isset($imageSlots[$slotKey])) {
        set_flash('error', 'خانة الصورة غير صالحة.');
        redirect('admin/media.php');
    }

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

$currentLogoImg = trim(setting('logo_image', ''));
$currentLogoSize = max(40, min(180, (int)setting('logo_size', '72')));
render_admin_header('media', 'مكتبة صور الموقع والتحكم في الشعار');
?>
        <!-- Site Logo & Size Control -->
        <form id="logo-settings" method="POST" enctype="multipart/form-data" class="rounded-xl bg-light-surface border-2 border-primary/25 shadow-sm p-6 flex flex-col lg:flex-row gap-6 items-center">
          <?= csrf_field() ?>
          <div class="w-full lg:w-72 min-h-[150px] rounded-xl bg-stadium-dark flex items-center justify-center p-5 shrink-0 border border-dark-outline-variant">
            <div id="logo-live-preview" class="flex items-center justify-center">
              <?= render_algrenta_logo('w-20 h-20', true) ?>
            </div>
          </div>
          <div class="flex-1 w-full flex flex-col gap-4">
            <div>
              <h2 class="font-headline text-title-lg text-light-on-surface">التحكم في شعار الموقع وحجمه</h2>
              <p class="font-body text-body-sm text-light-on-surface-variant">ارفع شعارك الجديد (PNG شفاف أو JPG أو WEBP) واضبط حجمه ليظهر فوراً في الهيدر والفوتر وصفحات الدخول.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <label class="flex items-center gap-2 rounded-full border-2 border-dashed border-primary/40 bg-light-surface-container-low hover:border-primary px-4 py-2 text-label-sm cursor-pointer">
                <span class="material-symbols-outlined text-primary text-title-md">upload</span>
                <span id="logo-file-name" class="truncate">اختر صورة الشعار من جهازك</span>
                <input id="logo-file-input" type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="hidden">
              </label>
              <input type="text" name="logo_url" placeholder="أو رابط الشعار https://..." class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            </div>
            <div class="flex flex-col gap-1.5">
              <div class="flex items-center justify-between font-headline text-label-sm">
                <span>حجم الشعار في الموقع</span>
                <span class="text-primary tabular-nums"><strong id="logo-size-val"><?= $currentLogoSize ?></strong> px</span>
              </div>
              <input id="logo-size-slider" type="range" name="logo_size" min="40" max="180" value="<?= $currentLogoSize ?>" class="w-full accent-primary cursor-pointer">
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
              <button type="submit" name="action" value="save_logo" class="rounded-full bg-primary text-on-primary px-7 py-2.5 font-headline text-label-md hover:bg-primary-container">حفظ الشعار والحجم</button>
              <button type="submit" name="action" value="reset_logo" class="rounded-full bg-light-surface-container text-light-on-surface px-5 py-2.5 font-headline text-label-sm hover:bg-light-surface-container-high">استعادة الشعار الافتراضي</button>
            </div>
          </div>
        </form>
        <script>
          (function () {
            var slider = document.getElementById('logo-size-slider');
            var val = document.getElementById('logo-size-val');
            var box = document.getElementById('logo-live-preview');
            var fileInp = document.getElementById('logo-file-input');
            var fileLbl = document.getElementById('logo-file-name');
            function applySize(sz) {
              if (val) val.textContent = sz;
              if (!box) return;
              var wrap = box.firstElementChild;
              if (wrap) {
                wrap.style.height = sz + 'px';
                wrap.style.minWidth = sz + 'px';
                wrap.style.width = 'auto';
              }
              var media = box.querySelector('img, svg');
              if (media) {
                media.style.height = sz + 'px';
                if (media.tagName.toLowerCase() === 'svg') media.style.width = sz + 'px';
                else { media.style.width = 'auto'; media.style.maxWidth = Math.round(sz * 2.4) + 'px'; }
              }
            }
            if (slider) slider.addEventListener('input', function () { applySize(parseInt(slider.value, 10) || 72); });
            if (fileInp) fileInp.addEventListener('change', function () {
              var f = fileInp.files && fileInp.files[0];
              if (!f) return;
              if (fileLbl) fileLbl.textContent = f.name;
              var r = new FileReader();
              r.onload = function () {
                var sz = parseInt(slider ? slider.value : '72', 10) || 72;
                box.innerHTML = '';
                var img = document.createElement('img');
                img.src = String(r.result);
                img.className = 'object-contain drop-shadow-md';
                img.style.height = sz + 'px';
                img.style.width = 'auto';
                img.style.maxWidth = Math.round(sz * 2.4) + 'px';
                box.appendChild(img);
              };
              r.readAsDataURL(f);
            });
          })();
        </script>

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
