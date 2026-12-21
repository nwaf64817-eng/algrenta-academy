<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$spotlight = db()->query('SELECT * FROM testimonials WHERE is_active = 1 AND is_spotlight = 1 ORDER BY sort_order ASC LIMIT 1')->fetch();
$testimonials = db()->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle = 'قصص النجاح';
$activeNav = 'stories';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/algrenta-champions.jpg')) ?>" alt="أبطال أكاديمية القرينتا" class="hero-ken-burns parallax-bg absolute inset-0 w-full h-full object-cover opacity-45">
      <div class="absolute inset-0 bg-stadium-dark/70"></div>
      <?php render_site_header('stories'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-20 text-center flex flex-col items-center gap-4">
        <span class="hero-enter inline-flex items-center gap-2 rounded-full bg-primary/90 border border-on-stadium/20 px-4 py-1 font-headline text-label-sm text-on-primary">
          <i data-lucide="trophy" class="w-4 h-4"></i><span>أبطالنا هم فخرنا الحقيقي</span>
        </span>
        <div class="hero-enter hero-enter-delay-1"><?= render_brush_heading('قصص النجاح والإنجازات', 'h1', 'text-display-lg-mobile md:text-headline-lg', '380') ?></div>
        <p class="hero-enter hero-enter-delay-2 font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          رحلات ملهمة للاعبين وأولياء أمور انطلقوا من ملاعبنا في كرة القدم والبادل وكرة السلة والسباحة نحو منصات التتويج والأندية الرسمية.
        </p>
      </section>
    </div>

    <main class="flex-1">
      <!-- Animated Impact Numbers -->
      <section class="bg-light-surface border-b border-light-outline-variant py-12 px-6">
        <div class="max-w-[1200px] mx-auto grid grid-cols-2 lg:grid-cols-4 gap-5">
          <div class="card-athletic rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-6 text-center flex flex-col items-center gap-2">
            <span class="icon-squircle icon-squircle-burgundy"><i data-lucide="award" class="w-6 h-6"></i></span>
            <span class="font-headline text-headline-lg text-primary tabular-nums" dir="ltr" data-count="48" data-prefix="+">+48</span>
            <span class="font-body text-body-sm text-light-on-surface-variant">لاعب انضم لأندية رسمية</span>
          </div>
          <div class="card-athletic rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-6 text-center flex flex-col items-center gap-2">
            <span class="icon-squircle icon-squircle-dark"><i data-lucide="trophy" class="w-6 h-6"></i></span>
            <span class="font-headline text-headline-lg text-light-on-surface tabular-nums" dir="ltr" data-count="120" data-prefix="+">+120</span>
            <span class="font-body text-body-sm text-light-on-surface-variant">بطولة وميدالية محققة</span>
          </div>
          <div class="card-athletic rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-6 text-center flex flex-col items-center gap-2">
            <span class="icon-squircle icon-squircle-soft"><i data-lucide="heart-handshake" class="w-6 h-6"></i></span>
            <span class="font-headline text-headline-lg text-primary tabular-nums" dir="ltr" data-count="94" data-suffix="%">94%</span>
            <span class="font-body text-body-sm text-light-on-surface-variant">نسبة رضا أولياء الأمور</span>
          </div>
          <div class="card-athletic rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-6 text-center flex flex-col items-center gap-2">
            <span class="icon-squircle icon-squircle-burgundy"><i data-lucide="sparkles" class="w-6 h-6"></i></span>
            <span class="font-headline text-headline-lg text-primary tabular-nums" data-count="4">4</span>
            <span class="font-body text-body-sm text-light-on-surface-variant">رياضات احترافية متكاملة</span>
          </div>
        </div>
      </section>

      <!-- Featured Spotlight -->
      <?php if ($spotlight): ?>
        <section class="bg-light-surface py-16 px-6">
          <div class="max-w-[1200px] mx-auto rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-sm">
            <div class="lg:col-span-5">
              <img src="<?= e(asset('images/algrenta-champions.jpg')) ?>" alt="<?= e($spotlight['player_name']) ?>" class="w-full h-80 object-cover rounded-xl shadow-md">
            </div>
            <div class="lg:col-span-7 flex flex-col gap-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-primary text-on-primary px-4 py-1 font-headline text-label-sm"><i data-lucide="crown" class="w-4 h-4"></i>قصة نجم الشهر</span>
                <span class="inline-flex rounded-full bg-light-surface border border-light-outline px-3 py-1 font-label text-label-sm text-primary">⭐⭐⭐⭐⭐ 5.0</span>
              </div>
              <h2 class="font-headline text-headline-md text-light-on-surface"><?= e($spotlight['spotlight_title'] ?: $spotlight['achievement']) ?></h2>
              <p class="font-body text-body-lg text-light-on-surface-variant leading-relaxed">
                "<?= e($spotlight['quote']) ?> — كانت رحلة مليئة بالانضباط، العمل اليومي في التمارين، ومتابعة مستمرة من المدربين حتى تحقّق الحلم."
              </p>
              <div class="flex flex-wrap items-center gap-4 pt-2">
                <span class="font-headline text-title-md text-light-on-surface"><?= e($spotlight['player_name']) ?></span>
                <span class="text-light-on-surface-variant">•</span>
                <span class="font-body text-body-sm text-primary"><?= (int)$spotlight['age'] ?> سنة • <?= e($spotlight['city']) ?></span>
              </div>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <!-- All Testimonials Grid -->
      <section class="bg-stadium-dark py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <?= render_brush_heading('آراء لاعبينا وأولياء الأمور', 'h2', 'text-headline-lg-mobile md:text-headline-lg', '360') ?>
          <div class="w-full grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch pt-4">
            <?php foreach ($testimonials as $item): ?>
              <article class="card-athletic relative h-full rounded-2xl bg-light-surface text-light-on-surface p-6 pt-10 flex flex-col justify-between gap-4 shadow-md">
                <div class="absolute -top-5 right-5 icon-squircle icon-squircle-burgundy" style="width:44px;height:44px;border-radius:14px;">
                  <i data-lucide="quote" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col gap-3">
                  <div class="flex items-center justify-between text-label-sm">
                    <span class="text-amber-500">★★★★★</span>
                    <span class="rounded-full bg-light-surface-container px-2.5 py-0.5 text-primary font-headline"><?= e($item['city']) ?></span>
                  </div>
                  <p class="font-body text-body-md text-light-on-surface-variant leading-relaxed">"<?= e($item['quote']) ?>"</p>
                </div>
                <div class="border-t border-light-outline-variant pt-4 flex items-center justify-between gap-3">
                  <div class="flex items-center gap-2.5">
                    <span class="w-10 h-10 rounded-full <?= e($item['color_class']) ?> font-headline text-label-md flex items-center justify-center shrink-0"><?= e($item['avatar_initial']) ?></span>
                    <div>
                      <div class="font-headline text-label-md text-light-on-surface"><?= e($item['player_name']) ?></div>
                      <div class="font-body text-label-sm text-light-on-surface-variant"><?= (int)$item['age'] ?> سنة</div>
                    </div>
                  </div>
                  <span class="font-headline text-label-sm text-primary text-left"><?= e($item['achievement']) ?></span>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- CTA Banner -->
      <section class="bg-primary text-on-primary py-14 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-wrap items-center justify-between gap-6">
          <div>
            <h2 class="font-headline text-headline-md">هل أنت مستعد لتكتب قصة نجاحك القادمة معنا؟</h2>
            <p class="font-body text-body-md text-on-primary/85 mt-1">اختر رياضتك (كرة قدم • بادل • كرة سلة • سباحة) واحجز حصتك التجريبية اليوم.</p>
          </div>
          <a href="<?= e(url('contact.php?subject=trial')) ?>" class="btn-sheen rounded-full bg-stadium-dark text-on-stadium px-8 py-3.5 font-headline text-label-lg hover:bg-stadium-surface">احجز الآن مجاناً</a>
        </div>
      </section>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
