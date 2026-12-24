<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM facilities WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$id]);
$facility = $stmt->fetch();

if (!$facility) {
    http_response_code(404);
    set_flash('error', 'المرفق غير موجود.');
    redirect('');
}

$imgStmt = db()->prepare('SELECT * FROM facility_images WHERE facility_id = ? ORDER BY sort_order ASC, id ASC');
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();

if (empty($images) && !empty($facility['cover_image'])) {
    $images = [['id' => 0, 'image_path' => $facility['cover_image'], 'caption' => $facility['title']]];
}

$otherStmt = db()->prepare('SELECT f.*, (SELECT COUNT(*) FROM facility_images fi WHERE fi.facility_id = f.id) AS img_count FROM facilities f WHERE f.is_active = 1 AND f.id <> ? ORDER BY f.sort_order ASC, f.id ASC LIMIT 6');
$otherStmt->execute([$id]);
$others = $otherStmt->fetchAll();

$pageTitle = $facility['title'] . ' — جولة في مرافقنا';
$activeNav = 'home';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(image_url((string)$facility['cover_image'], 'assets/images/algrenta-facility.jpg')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-30">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('home'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-12 space-y-3 text-white">
        <div class="flex flex-wrap items-center gap-2 text-label-sm text-on-stadium-muted">
          <a href="<?= e(url('')) ?>" class="hover:text-white">الرئيسية</a>
          <span>/</span>
          <a href="<?= e(url('#facilities-tour')) ?>" class="hover:text-white">جولة في مرافقنا</a>
          <span>/</span>
          <span class="text-white font-headline"><?= e($facility['title']) ?></span>
        </div>
        <h1 class="font-headline text-headline-md md:text-headline-lg"><?= e($facility['title']) ?></h1>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-3xl"><?= e((string)$facility['description']) ?></p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface-container-low py-12 px-6">
      <div class="max-w-[1200px] mx-auto space-y-12">
        <!-- Interactive Multi-Photo Gallery -->
        <?php if (!empty($images)): ?>
        <section class="space-y-4">
          <div class="relative rounded-2xl overflow-hidden bg-stadium-dark shadow-xl h-[340px] sm:h-[460px] lg:h-[540px]">
            <img id="fac-main-img" src="<?= e(image_url((string)$images[0]['image_path'])) ?>" alt="<?= e($facility['title']) ?>" class="w-full h-full object-cover transition-opacity duration-300">
            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent p-5 flex flex-wrap items-center justify-between gap-3 text-white">
              <span id="fac-main-caption" class="font-headline text-title-md"><?= e((string)($images[0]['caption'] ?: $facility['title'])) ?></span>
              <span id="fac-counter" class="rounded-full bg-white/15 backdrop-blur-sm px-3.5 py-1 font-mono text-label-sm">1 / <?= count($images) ?></span>
            </div>
            <?php if (count($images) > 1): ?>
              <button type="button" id="fac-prev" aria-label="الصورة السابقة" class="absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/55 hover:bg-primary text-white flex items-center justify-center transition-colors"><span class="material-symbols-outlined">chevron_right</span></button>
              <button type="button" id="fac-next" aria-label="الصورة التالية" class="absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/55 hover:bg-primary text-white flex items-center justify-center transition-colors"><span class="material-symbols-outlined">chevron_left</span></button>
            <?php endif; ?>
          </div>

          <?php if (count($images) > 1): ?>
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
              <?php foreach ($images as $idx => $im): ?>
                <button type="button" data-fac-thumb="<?= $idx ?>" class="fac-thumb relative h-20 sm:h-24 rounded-xl overflow-hidden border-2 <?= $idx === 0 ? 'border-primary' : 'border-transparent opacity-75 hover:opacity-100' ?> bg-stadium-dark transition-all">
                  <img src="<?= e(image_url((string)$im['image_path'])) ?>" alt="<?= e((string)($im['caption'] ?: $facility['title'])) ?>" class="w-full h-full object-cover">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="rounded-2xl bg-white border border-light-outline-variant p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
              <h2 class="font-headline text-title-lg text-light-on-surface">احجز زيارتك أو حصتك في <?= e($facility['title']) ?></h2>
              <p class="text-body-sm text-light-on-surface-variant"><?= e(setting('branches_summary', 'فرع جدة — حي أبرق الرغامة')) ?></p>
            </div>
            <a href="<?= e(url('contact.php?subject=' . urlencode((string)$facility['title']))) ?>" class="btn-sheen inline-flex items-center gap-2 rounded-full bg-primary text-white px-7 py-3 font-headline text-label-md hover:bg-primary-container">
              <span class="material-symbols-outlined text-title-sm">event_available</span>
              <span>احجز الآن</span>
            </a>
          </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($others)): ?>
        <section class="space-y-6 pt-4 border-t border-light-outline-variant">
          <h2 class="font-headline text-headline-sm text-light-on-surface">استكشف باقي مرافقنا</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($others as $of): ?>
              <a href="<?= e(url('facility.php?id=' . (int)$of['id'])) ?>" class="card-athletic group relative h-56 rounded-2xl overflow-hidden shadow-md bg-stadium-dark block">
                <img src="<?= e(image_url((string)$of['cover_image'], 'assets/images/algrenta-facility.jpg')) ?>" alt="<?= e($of['title']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                <span class="absolute top-3 left-3 rounded-full bg-black/65 text-white px-2.5 py-1 font-headline text-[11px]"><?= max(1, (int)$of['img_count']) ?> صور</span>
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-stadium-dark/90 via-stadium-dark/40 to-transparent p-4 text-white font-headline text-title-md"><?= e($of['title']) ?></div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </main>

    <script>
    (function () {
      var pics = <?= json_encode(array_map(static function (array $im) use ($facility): array {
          return ['src' => image_url((string)$im['image_path']), 'caption' => (string)($im['caption'] ?: $facility['title'])];
      }, $images), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      if (!pics.length) return;
      var idx = 0;
      var mainImg = document.getElementById('fac-main-img');
      var capEl = document.getElementById('fac-main-caption');
      var cntEl = document.getElementById('fac-counter');
      var thumbs = document.querySelectorAll('.fac-thumb');
      function show(i) {
        idx = (i + pics.length) % pics.length;
        mainImg.src = pics[idx].src;
        capEl.textContent = pics[idx].caption;
        cntEl.textContent = (idx + 1) + ' / ' + pics.length;
        thumbs.forEach(function (t, ti) {
          t.classList.toggle('border-primary', ti === idx);
          t.classList.toggle('opacity-100', ti === idx);
          t.classList.toggle('border-transparent', ti !== idx);
          t.classList.toggle('opacity-75', ti !== idx);
        });
      }
      thumbs.forEach(function (t) {
        t.addEventListener('click', function () { show(parseInt(t.getAttribute('data-fac-thumb') || '0', 10)); });
      });
      var prev = document.getElementById('fac-prev');
      var next = document.getElementById('fac-next');
      if (prev) prev.addEventListener('click', function () { show(idx - 1); });
      if (next) next.addEventListener('click', function () { show(idx + 1); });
    })();
    </script>

    <?php require __DIR__ . '/includes/footer.php'; ?>
