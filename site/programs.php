<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$programs = db()->query('SELECT * FROM programs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$services = [];
try {
    $services = db()->query('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
} catch (Throwable $e) {
}

$pageTitle = 'البرامج التدريبية';
$activeNav = 'programs';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="برامج أكاديمية القرينتا" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('programs'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <?= render_brush_heading('برامجنا التدريبية', 'h1', 'text-display-lg-mobile md:text-headline-lg', '320') ?>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          اختر المسار التدريبي الأنسب لعمر اللاعب ومستواه المهاري مع مرونة كاملة في المواعيد.
        </p>
      </section>
    </div>

    <main class="flex-1">
      <!-- All Programs Grid (Balanced Football 4-col + Multi-Sport 3-col) -->
      <?php
      $footballProgs = [];
      $multiProgs = [];
      foreach ($programs as $pRow) {
          $t = (string)$pRow['title'];
          if (preg_match('/بادل|سلة|سباحة|مسابح/u', $t)) {
              $multiProgs[] = $pRow;
          } else {
              $footballProgs[] = $pRow;
          }
      }
      $renderProgCard = static function (array $prog, int $idx): void {
          $features = json_decode((string)$prog['features_json'], true);
          if (!is_array($features)) $features = [];
          $isPopular = ($idx === 1 || strpos((string)$prog['title'], 'ناشئو') !== false);
          $cap = max(1, (int)$prog['capacity']);
          $enr = (int)$prog['enrolled_count'];
          $pct = min(100, (int)round(($enr / $cap) * 100));
          $dotClr = $pct >= 90 ? 'bg-amber-400' : 'bg-emerald-400';
          $pImg = !empty($prog['image']) ? image_url((string)$prog['image']) : asset('images/algrenta-hero-1.jpg');
          ?>
          <article class="group relative h-full rounded-2xl bg-stadium-surface <?= $isPopular ? 'ring-2 ring-primary-container shadow-[0_14px_40px_-8px_rgba(122,19,48,0.6)] md:-translate-y-1.5' : 'border border-white/12 hover:border-primary-container/70 shadow-lg' ?> text-on-stadium overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl">
            <div>
              <div class="relative h-52 overflow-hidden bg-stadium-dark">
                <img src="<?= e($pImg) ?>" alt="<?= e($prog['title']) ?>" class="w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-105">
                <div class="absolute inset-0 bg-gradient-to-t from-stadium-surface via-stadium-surface/35 to-black/20"></div>
                <?php if ($isPopular): ?>
                  <span class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-full bg-gradient-to-l from-primary to-primary-container text-white px-3 py-1 font-headline text-label-sm shadow-lg"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">star</span><span>الأكثر طلباً</span></span>
                <?php else: ?>
                  <span class="absolute top-3 right-3 rounded-full bg-black/55 backdrop-blur-sm border border-white/15 text-white px-3 py-1 font-headline text-label-sm"><?= e($prog['age_range']) ?></span>
                <?php endif; ?>
                <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-black/60 backdrop-blur-sm border border-white/15 text-white/95 px-2.5 py-1 font-mono text-[11px] tabular-nums"><span class="w-1.5 h-1.5 rounded-full <?= $dotClr ?>"></span><span><?= $pct ?>% إشغال</span></span>
                <div class="absolute inset-x-0 bottom-0 px-5 pb-3 pt-6">
                  <h3 class="font-headline text-title-lg text-white leading-tight drop-shadow"><?= e($prog['title']) ?></h3>
                  <span class="inline-flex items-center gap-1 text-label-sm text-white/80 mt-0.5"><span class="material-symbols-outlined text-[14px] text-primary-container" aria-hidden="true">groups</span><span><?= e($prog['age_range']) ?></span></span>
                </div>
              </div>
              <div class="px-5 pt-3 pb-4 flex flex-col gap-4">
                <div>
                  <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-l from-primary-container to-primary" style="width:<?= $pct ?>%"></div></div>
                  <div class="mt-1.5 flex justify-between text-[11px] text-on-stadium-muted"><span>المقاعد المحجوزة</span><span class="font-mono text-white/80 tabular-nums"><?= $enr ?> / <?= $cap ?></span></div>
                </div>
                <ul class="flex flex-col gap-2.5 font-body text-body-sm text-on-stadium-muted">
                  <?php foreach ($features as $feat): ?>
                    <li class="flex items-start gap-2">
                      <span class="material-symbols-outlined text-[17px] text-primary-container shrink-0 mt-0.5" aria-hidden="true">check_circle</span>
                      <span class="leading-snug"><?= e($feat) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
            <footer class="px-5 pb-5 pt-4 border-t border-white/10 flex flex-col gap-3.5 bg-white/[0.02]">
              <div class="flex items-end justify-between gap-2">
                <div class="flex items-baseline gap-1.5">
                  <span class="font-headline text-headline-md text-on-stadium tabular-nums"><?= e(format_price($prog['price'])) ?></span>
                  <span class="font-body text-label-sm text-on-stadium-muted">/ <?= e($prog['billing_period']) ?></span>
                </div>
                <span class="rounded-full bg-primary/20 border border-primary-container/40 text-white/90 px-2.5 py-0.5 text-[11px] font-headline">تقييم مجاني</span>
              </div>
              <a href="<?= e(url('contact.php?program=' . (int)$prog['id'])) ?>" class="btn-sheen w-full inline-flex items-center justify-center gap-2 rounded-full <?= $isPopular ? 'bg-gradient-to-l from-primary to-primary-container' : 'bg-primary hover:bg-primary-container' ?> text-on-primary px-5 py-3 font-headline text-label-md transition-all shadow-md">
                <span>سجل الآن</span>
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
              </a>
            </footer>
          </article>
          <?php
      };
      ?>
      <section class="relative bg-stadium-dark py-16 px-6 border-t border-on-stadium/10 overflow-hidden">
        <div class="max-w-[1200px] mx-auto space-y-14">
          <?php if (!empty($footballProgs)):
              $fbCols = count($footballProgs) === 3 ? 'md:grid-cols-3' : (count($footballProgs) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-4');
          ?>
            <div class="space-y-6">
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">
                <h2 class="font-headline text-headline-sm text-white flex items-center gap-2.5"><span class="w-9 h-9 rounded-xl bg-primary/25 border border-primary-container/50 flex items-center justify-center"><span class="material-symbols-outlined text-primary-container text-[20px]" aria-hidden="true">sports_soccer</span></span><span>مسارات أكاديمية كرة القدم</span></h2>
                <span class="text-label-sm text-on-stadium-muted"><?= count($footballProgs) ?> باقات متدرجة</span>
              </div>
              <div class="grid grid-cols-1 <?= $fbCols ?> gap-6 items-stretch">
                <?php foreach ($footballProgs as $i => $prog) { $renderProgCard($prog, $i); } ?>
              </div>
            </div>
          <?php endif; ?>

          <?php if (!empty($multiProgs)):
              $msCols = count($multiProgs) === 3 ? 'md:grid-cols-3' : (count($multiProgs) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-4');
          ?>
            <div class="space-y-6">
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">
                <h2 class="font-headline text-headline-sm text-white flex items-center gap-2.5"><span class="w-9 h-9 rounded-xl bg-primary/25 border border-primary-container/50 flex items-center justify-center"><span class="material-symbols-outlined text-primary-container text-[20px]" aria-hidden="true">pool</span></span><span>ملاعب البادل • كرة السلة • السباحة</span></h2>
                <span class="text-label-sm text-on-stadium-muted"><?= count($multiProgs) ?> أكاديميات رياضية</span>
              </div>
              <div class="grid grid-cols-1 <?= $msCols ?> gap-6 items-stretch">
                <?php foreach ($multiProgs as $i => $prog) { $renderProgCard($prog, $i + 10); } ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <?php if (!empty($services)): ?>
      <!-- Additional Academy Services -->
      <section id="extra-services" class="bg-light-surface-container-low py-16 px-6 border-t border-light-outline-variant">
        <div class="max-w-[1200px] mx-auto space-y-10">
          <div class="text-center space-y-3">
            <?= render_brush_heading('خدماتنا ومرافقنا الإضافية', 'h2', 'text-headline-md md:text-headline-lg', '380') ?>
            <p class="font-body text-body-md text-light-on-surface-variant max-w-2xl mx-auto">خدمات رياضية متكاملة مصممة لدعم تطور اللاعبين وتوفير تجربة مريحة لجميع الأعضاء.</p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            <?php foreach ($services as $sv): ?>
              <article class="card-athletic rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                  <div class="h-44 overflow-hidden bg-stadium-dark">
                    <img src="<?= e(image_url((string)($sv['image'] ?? 'assets/images/algrenta-facility.jpg'))) ?>" alt="<?= e($sv['title']) ?>" class="w-full h-full object-cover">
                  </div>
                  <div class="p-5 space-y-2">
                    <h3 class="font-headline text-title-md text-light-on-surface"><?= e($sv['title']) ?></h3>
                    <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($sv['description']) ?></p>
                  </div>
                </div>
                <div class="px-5 pb-5 flex items-center justify-between gap-2">
                  <span class="font-headline text-label-sm text-primary"><?= e((string)($sv['price_label'] ?? '')) ?></span>
                  <a href="<?= e(url('contact.php?subject=' . urlencode((string)$sv['title']))) ?>" class="rounded-full bg-primary text-on-primary px-4 py-1.5 font-headline text-label-sm hover:bg-primary-container">احجز</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <!-- Private Training & Free Trial Banner -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto rounded-xl bg-light-surface-container-low border border-light-outline-variant p-8 lg:p-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-8 flex flex-col gap-3">
            <h2 class="font-headline text-headline-md text-light-on-surface">هل تفضل التدريب الفردي المكثف (1 على 1)؟</h2>
            <p class="font-body text-body-md text-light-on-surface-variant text-pretty">
              نوفر حصصاً فردية مخصصة لتطوير نقاط القوة ومعالجة الجوانب الفنية والبدنية وفق جدولك الخاص. ابدأ بحصة تقييم مجانية لتحديد المستوى.
            </p>
          </div>
          <div class="lg:col-span-4 flex justify-start lg:justify-end">
            <a href="<?= e(url('contact.php?subject=trial')) ?>" class="inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-8 py-3.5 font-headline text-label-lg hover:bg-primary-container transition-colors duration-state-change">
              احجز حصة تقييم مجانية
            </a>
          </div>
        </div>
      </section>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
