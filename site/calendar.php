<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$schedule = db()->query('SELECT * FROM sessions_schedule WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$branches = db()->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle = 'التقويم والملاعب';
$activeNav = 'calendar';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="التقويم والملاعب" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('calendar'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <?= render_brush_heading('التقويم والملاعب', 'h1', 'text-display-lg-mobile md:text-headline-lg', '320') ?>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          جدول الحصص الأسبوعي وموقع مجمعنا المعتمد في فرع جدة — حي أبرق الرغامة.
        </p>
      </section>
    </div>

    <main class="flex-1">
      <!-- Weekly Schedule Table -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col gap-6">
          <h2 class="font-headline text-headline-md text-light-on-surface">الجدول الأسبوعي للتدريبات</h2>
          <div class="overflow-x-auto rounded-lg border border-light-outline-variant shadow-sm">
            <table class="w-full text-right border-collapse">
              <thead class="bg-stadium-dark text-on-stadium font-headline text-label-lg">
                <tr>
                  <th class="p-4">اليوم</th>
                  <th class="p-4">الفترة المسائية الأولى</th>
                  <th class="p-4">الفترة المسائية الثانية</th>
                  <th class="p-4">الملعب</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-light-outline-variant font-body text-body-md text-light-on-surface">
                <?php foreach ($schedule as $i => $row): ?>
                  <tr class="<?= $i % 2 === 0 ? 'bg-light-surface' : 'bg-light-surface-container-low' ?>">
                    <td class="p-4 font-headline"><?= e($row['day_of_week']) ?></td>
                    <td class="p-4 tabular-nums"><?= e($row['slot_one']) ?></td>
                    <td class="p-4 tabular-nums"><?= e($row['slot_two']) ?></td>
                    <td class="p-4 text-light-on-surface-variant"><?= e($row['venue_label']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- Venues Cards -->
      <section id="venues" class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col gap-8">
          <h2 class="font-headline text-headline-md text-light-on-surface">ملاعبنا المعتمدة</h2>
          <div class="<?= count($branches) === 1 ? 'max-w-2xl mx-auto w-full' : 'grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch' ?>">
            <?php foreach ($branches as $branch): ?>
              <article class="card-athletic rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                  <span class="material-symbols-outlined text-headline-md text-primary" aria-hidden="true">stadium</span>
                  <h3 class="font-headline text-title-lg text-light-on-surface">فرع <?= e($branch['name']) ?></h3>
                  <p class="font-body text-body-md text-light-on-surface-variant"><?= e($branch['description']) ?></p>
                  <?php if ($branch['address']): ?>
                    <p class="font-body text-body-sm text-light-on-surface-variant flex items-center gap-1.5">
                      <span class="material-symbols-outlined text-body-md text-primary" aria-hidden="true">location_on</span>
                      <span><?= e($branch['address']) ?></span>
                    </p>
                  <?php endif; ?>
                </div>
                <div class="pt-3 border-t border-light-outline-variant flex items-center justify-between gap-2">
                  <span class="font-label text-label-sm text-light-on-surface-variant"><?= e($branch['facilities']) ?></span>
                  <a href="<?= e(url('contact.php?branch=' . (int)$branch['id'])) ?>" class="font-headline text-label-sm text-primary hover:underline shrink-0">احجز هنا</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <!-- Interactive Google Map Location -->
          <div class="pt-4">
            <?= render_location_map('h-[380px] md:h-[440px]') ?>
          </div>
        </div>
      </section>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
