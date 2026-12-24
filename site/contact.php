<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$programs = db()->query('SELECT id, title, age_range FROM programs WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$branches = db()->query('SELECT id, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$selectedProgram = (int)($_GET['program'] ?? 0);
$selectedBranch = (int)($_GET['branch'] ?? 0);
$selectedSubject = trim((string)($_GET['subject'] ?? ''));

$pageTitle = 'تواصل معنا';
$activeNav = 'contact';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="تواصل معنا" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('contact'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <?= render_brush_heading('تواصل معنا واحجز حصتك', 'h1', 'text-display-lg-mobile md:text-headline-lg', '360') ?>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          فريقنا جاهز للإجابة عن استفساراتك وتنسيق الحصة التجريبية المجانية في أقرب فرع إليك.
        </p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface-container-low py-16 px-6">
      <div class="max-w-[1200px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        <!-- Pro Client Form -->
        <div class="lg:col-span-7">
          <?php $formPrograms = $programs; $formBranches = $branches; require __DIR__ . '/includes/booking_form.php'; ?>
        </div>

        <!-- Info & Player Portrait -->
        <div class="lg:col-span-5 grid grid-cols-1 gap-6 items-start">
          <div class="flex flex-col gap-6 self-center">
            <div class="flex items-start gap-4">
              <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">location_on</span>
              </span>
              <div>
                <h3 class="font-headline text-title-md text-light-on-surface">الموقع</h3>
                <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(setting('branches_summary', 'فرع جدة — حي أبرق الرغامة')) ?></p>
              </div>
            </div>
            <div class="flex items-start gap-4">
              <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">call</span>
              </span>
              <div>
                <h3 class="font-headline text-title-md text-light-on-surface">الهاتف</h3>
                <p class="font-mono text-mono-md text-light-on-surface-variant tabular-nums" dir="ltr"><?= e(setting('phone', '+966 50 123 4567')) ?></p>
              </div>
            </div>
            <div class="flex items-start gap-4">
              <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">mail</span>
              </span>
              <div>
                <h3 class="font-headline text-title-md text-light-on-surface">البريد الإلكتروني</h3>
                <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(setting('email', 'coach@algrenta-academy.sa')) ?></p>
              </div>
            </div>
          </div>
          <div class="h-full min-h-[340px] rounded-xl overflow-hidden shadow-md">
            <img src="<?= e(image_url(setting('img_contact_player', 'assets/images/algrenta-about-pitch.jpg'))) ?>" alt="تدريب في أكاديمية القرينتا" class="w-full h-full object-cover object-center">
          </div>
        </div>
      </div>

      <!-- Interactive Google Map Location -->
      <div class="max-w-[1200px] mx-auto mt-10">
        <?= render_location_map('h-[380px] md:h-[450px]') ?>
      </div>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
