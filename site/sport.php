<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM sports WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$id]);
$sport = $stmt->fetch();

if (!$sport) {
    http_response_code(404);
    $pageTitle = 'الرياضة غير موجودة';
    require __DIR__ . '/includes/head.php';
    echo '<body class="bg-light-surface text-light-on-surface font-body">';
    require __DIR__ . '/includes/header.php';
    echo '<div class="bg-stadium-dark">';
    render_site_header('programs');
    echo '</div><main class="max-w-xl mx-auto px-6 py-24 text-center flex flex-col items-center gap-4">';
    echo '<h1 class="font-headline text-headline-lg">الرياضة أو المرفق غير موجود</h1>';
    echo '<a href="' . e(url('')) . '" class="rounded-full bg-primary text-on-primary px-7 py-3 font-headline text-label-lg">العودة للرئيسية</a></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$features = json_decode((string)$sport['features_json'], true);
if (!is_array($features)) {
    $features = [];
}
$otherStmt = db()->prepare('SELECT * FROM sports WHERE is_active = 1 AND id != ? ORDER BY sort_order ASC, id ASC');
$otherStmt->execute([(int)$sport['id']]);
$others = $otherStmt->fetchAll();

$pageTitle = (string)$sport['title'];
$pageDescription = (string)$sport['short_desc'];
$activeNav = 'programs';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(image_url((string)$sport['image'])) ?>" alt="<?= e($sport['title']) ?>" class="hero-ken-burns parallax-bg absolute inset-0 w-full h-full object-cover opacity-50">
      <div class="absolute inset-0 bg-gradient-to-t from-stadium-dark via-stadium-dark/70 to-stadium-dark/50"></div>
      <?php render_site_header('programs'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-20 flex flex-col items-start gap-4">
        <?php if (!empty($sport['badge'])): ?>
          <span class="inline-flex rounded-full bg-primary text-on-primary px-4 py-1 font-headline text-label-sm"><?= e($sport['badge']) ?></span>
        <?php endif; ?>
        <div class="flex items-center gap-3 text-white">
          <span class="w-12 h-12 rounded-xl bg-primary-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-headline-md" aria-hidden="true"><?= e($sport['icon'] ?: 'sports_soccer') ?></span>
          </span>
          <h1 class="font-display text-display-lg-mobile md:text-headline-lg"><?= e($sport['title']) ?></h1>
        </div>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl"><?= e($sport['short_desc']) ?></p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface py-14 px-6">
      <div class="max-w-[1200px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-6">
          <div class="rounded-2xl overflow-hidden shadow-md border border-light-outline-variant">
            <img src="<?= e(image_url((string)$sport['image'])) ?>" alt="<?= e($sport['title']) ?>" class="w-full h-80 md:h-[400px] object-cover">
          </div>
          <div class="rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-7 space-y-3">
            <h2 class="font-headline text-headline-sm text-light-on-surface">نبذة وتفاصيل <?= e($sport['title']) ?></h2>
            <p class="font-body text-body-lg text-light-on-surface-variant leading-relaxed"><?= nl2br(e((string)$sport['full_desc'])) ?></p>
          </div>
          <?php if (!empty($features)): ?>
            <div class="rounded-2xl bg-white border border-light-outline-variant p-7 space-y-4">
              <h2 class="font-headline text-title-lg text-primary">المميزات والتجهيزات</h2>
              <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 font-body text-body-md text-light-on-surface">
                <?php foreach ($features as $feat): ?>
                  <li class="flex items-start gap-2.5 bg-light-surface-container-low rounded-xl p-3.5">
                    <span class="material-symbols-outlined text-primary text-title-md shrink-0">check_circle</span>
                    <span><?= e($feat) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>

        <aside class="lg:col-span-5 flex flex-col gap-5 lg:sticky lg:top-24">
          <div class="rounded-2xl bg-stadium-dark text-white p-7 space-y-5 shadow-lg border border-primary-container/50">
            <h2 class="font-headline text-title-lg border-b border-white/15 pb-3">معلومات الحجز والاشتراك</h2>
            <div class="space-y-3.5 font-body text-body-md">
              <div class="flex items-center justify-between gap-3"><span class="text-on-stadium-muted">الفئة العمرية</span><strong class="font-headline"><?= e($sport['age_range'] ?: 'جميع الأعمار') ?></strong></div>
              <div class="flex items-center justify-between gap-3"><span class="text-on-stadium-muted">المواعيد</span><strong class="font-headline text-left"><?= e($sport['schedule_text'] ?: 'يومياً') ?></strong></div>
              <div class="flex items-center justify-between gap-3"><span class="text-on-stadium-muted">الموقع</span><strong class="font-headline">جدة — حي أبرق الرغامة</strong></div>
              <div class="pt-3 border-t border-white/15 flex items-center justify-between gap-3">
                <span class="text-on-stadium-muted">السعر / الباقة</span>
                <strong class="font-headline text-title-md text-white bg-primary px-4 py-1 rounded-full"><?= e($sport['price_label'] ?: 'تواصل للسعر') ?></strong>
              </div>
            </div>
            <a href="<?= e(url('contact.php?subject=' . urlencode((string)$sport['title']))) ?>" class="btn-sheen w-full inline-flex items-center justify-center gap-2 rounded-full bg-primary hover:bg-primary-container text-white py-3.5 font-headline text-label-lg transition-colors">
              <span>احجز حصتك أو ملعبك الآن</span>
            </a>
            <a href="<?= e(url('')) ?>#sports" class="w-full inline-flex items-center justify-center rounded-full border border-white/30 hover:bg-white/10 text-white py-2.5 font-headline text-label-sm transition-colors">العودة لجميع الرياضات</a>
          </div>
        </aside>
      </div>

      <?php if (!empty($others)): ?>
        <section class="max-w-[1200px] mx-auto mt-16 pt-12 border-t border-light-outline-variant space-y-6">
          <h2 class="font-headline text-headline-md text-light-on-surface">استكشف باقي الرياضات والمرافق</h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($others as $os): ?>
              <a href="<?= e(url('sport.php?id=' . (int)$os['id'])) ?>" class="card-athletic rounded-xl bg-light-surface border border-light-outline-variant overflow-hidden shadow-sm hover:border-primary transition-colors">
                <img src="<?= e(image_url((string)$os['image'])) ?>" alt="<?= e($os['title']) ?>" class="w-full h-44 object-cover">
                <div class="p-4 space-y-1">
                  <div class="font-headline text-title-md text-light-on-surface"><?= e($os['title']) ?></div>
                  <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($os['short_desc']) ?></p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
