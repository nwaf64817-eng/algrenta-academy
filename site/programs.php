<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$programs = db()->query('SELECT * FROM programs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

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
      <!-- All Programs Grid -->
      <section class="bg-stadium-dark py-16 px-6 border-t border-on-stadium/10">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
          <?php foreach ($programs as $idx => $prog):
              $features = json_decode((string)$prog['features_json'], true);
              if (!is_array($features)) $features = [];
              $highlight = ($idx === 1);
              $cap = max(1, (int)$prog['capacity']);
              $pct = min(100, (int)round(((int)$prog['enrolled_count'] / $cap) * 100));
          ?>
            <article class="h-full rounded-lg bg-stadium-surface border <?= $highlight ? 'border-primary-container shadow-lg' : 'border-primary-container/60' ?> text-on-stadium overflow-hidden flex flex-col justify-between">
              <div>
                <header class="bg-primary-container text-on-primary-container px-5 py-4 text-center">
                  <h2 class="font-headline text-title-lg"><?= e($prog['title']) ?></h2>
                </header>
                <div class="p-5 flex flex-col gap-4">
                  <div class="flex items-center justify-between">
                    <span class="font-headline text-title-md text-on-stadium"><?= e($prog['age_range']) ?></span>
                    <span class="font-label text-label-sm text-on-stadium-muted tabular-nums"><?= $pct ?>% إشغال</span>
                  </div>
                  <ul class="flex flex-col gap-2 font-body text-body-sm text-on-stadium-muted">
                    <?php foreach ($features as $feat): ?>
                      <li class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span>
                        <span><?= e($feat) ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
              <footer class="p-5 pt-2 flex flex-col gap-4">
                <div class="flex items-baseline gap-1.5">
                  <span class="font-headline text-headline-md text-on-stadium tabular-nums"><?= e(format_price($prog['price'])) ?></span>
                  <span class="font-body text-body-sm text-on-stadium-muted">/ <?= e($prog['billing_period']) ?></span>
                </div>
                <a href="<?= e(url('contact.php?program=' . (int)$prog['id'])) ?>" class="w-full inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-5 py-2.5 font-headline text-label-lg hover:bg-primary-container transition-colors duration-state-change">
                  سجل الآن
                </a>
              </footer>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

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
