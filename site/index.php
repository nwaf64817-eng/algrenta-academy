<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$slides = db()->query('SELECT * FROM hero_slides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$firstSlide = $slides[0] ?? [
    'badge_text' => 'أكاديمية القرينتا لكرة القدم',
    'title' => 'ابدأ رحلتك الكروية معنا!',
    'subtitle' => 'تدريب احترافي عالمي المستوى للاعبين من جميع الأعمار والمستويات. ننمّي المهارات الفنية، الثقة بالنفس، وروح الفريق الواحد.',
    'image' => 'assets/images/hero-match.png',
    'cta_primary_text' => 'احجز حصة مجانية',
    'cta_primary_url' => 'contact.php?subject=trial',
    'cta_secondary_text' => 'تصفح جميع البرامج',
    'cta_secondary_url' => 'programs.php',
];

$programs = db()->query('SELECT * FROM programs WHERE is_active = 1 AND is_featured = 1 ORDER BY sort_order ASC, id ASC LIMIT 3')->fetchAll();
$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY is_featured DESC, sort_order ASC, id ASC LIMIT 4')->fetchAll();
$testimonials = db()->query('SELECT * FROM testimonials WHERE is_active = 1 AND is_featured = 1 ORDER BY sort_order ASC, id ASC LIMIT 4')->fetchAll();
$featuredPosts = db()->query('SELECT * FROM posts WHERE is_published = 1 ORDER BY is_featured DESC, published_at DESC, id DESC LIMIT 6')->fetchAll();
$mainPosts = array_slice($featuredPosts, 0, 2);
$sidePosts = array_slice($featuredPosts, 2, 4);
$allPrograms = db()->query('SELECT id, title, age_range FROM programs WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$branches = db()->query('SELECT id, name FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$slidesForJs = array_map(static function (array $s): array {
    return [
        'badge_text' => $s['badge_text'],
        'title' => $s['title'],
        'subtitle' => $s['subtitle'],
        'image' => image_url($s['image']),
        'cta_primary_text' => $s['cta_primary_text'],
        'cta_primary_url' => url($s['cta_primary_url']),
        'cta_secondary_text' => $s['cta_secondary_text'],
        'cta_secondary_url' => url($s['cta_secondary_url']),
    ];
}, $slides);

$pageTitle = 'الرئيسية';
$activeNav = 'home';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <!-- Header & Full-Bleed Hero Wrapper -->
    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img id="hero-bg-img" src="<?= e(image_url($firstSlide['image'])) ?>" alt="مباراة ناشئين في أكاديمية القرينتا لكرة القدم" class="hero-ken-burns parallax-bg absolute inset-0 w-full h-full object-cover object-center opacity-70 transition-opacity duration-surface-enter">
      <div class="absolute inset-0 bg-stadium-dark/55"></div>

      <?php render_site_header('home', true); ?>

      <!-- Hero Content -->
      <section id="hero" class="relative z-10 max-w-[1200px] mx-auto px-6 py-20 lg:py-28 flex flex-col items-start gap-6">
        <div class="hero-enter inline-flex items-center bg-primary-container text-on-primary-container px-5 py-1.5 rounded-sm -skew-x-6">
          <span id="hero-badge" class="font-headline text-label-md skew-x-6"><?= e($firstSlide['badge_text']) ?></span>
        </div>

        <h1 id="hero-title" class="hero-enter hero-enter-delay-1 font-display text-display-lg-mobile md:text-display-lg text-on-stadium max-w-2xl text-balance">
          <?= e($firstSlide['title']) ?>
        </h1>

        <p id="hero-subtitle" class="hero-enter hero-enter-delay-2 font-body text-body-lg text-on-stadium-muted max-w-xl text-pretty">
          <?= e($firstSlide['subtitle']) ?>
        </p>

        <div class="hero-enter hero-enter-delay-3 flex flex-wrap items-center gap-4 pt-2">
          <a id="hero-cta-primary" href="<?= e(url($firstSlide['cta_primary_url'])) ?>" class="btn-sheen inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-7 py-3.5 font-headline text-label-lg transition-colors duration-state-change ease-state-change hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-on-primary">
            <?= e($firstSlide['cta_primary_text']) ?>
          </a>
          <a id="hero-cta-secondary" href="<?= e(url($firstSlide['cta_secondary_url'])) ?>" class="inline-flex items-center justify-center rounded-full border border-on-stadium/40 bg-stadium-dark text-on-stadium px-7 py-3.5 font-headline text-label-lg transition-colors duration-state-change ease-state-change hover:bg-stadium-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-on-stadium">
            <?= e($firstSlide['cta_secondary_text']) ?>
          </a>
        </div>

        <!-- Hero Carousel Dots -->
        <div class="w-full flex items-center justify-center gap-2 pt-8" role="tablist" aria-label="شرائح العرض">
          <?php foreach ($slides as $idx => $s): ?>
            <button type="button" data-slide="<?= (int)$idx ?>" aria-label="الشريحة <?= (int)($idx + 1) ?>" class="hero-dot <?= $idx === 0 ? 'w-7 bg-primary-container' : 'w-2 bg-on-stadium/40 hover:bg-on-stadium/70' ?> h-2 rounded-full transition-all duration-state-change"></button>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

    <main class="flex-1">
      <!-- SECTION 1: About Algrenta -->
      <section id="about" class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('عن أكاديمية القرينتا', 'h2') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl text-pretty">
              تدريب احترافي لكرة القدم يجمع بين أساليب كرة الصالات الحديثة وكرة الشوارع الإبداعية لتطوير المهارات الفنية والثقة لدى اللاعبين من عمر 3 إلى 23 سنة.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch pt-4">
            <!-- Card 1 -->
            <article class="relative h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-7 pt-10 flex flex-col justify-between gap-6">
              <div class="absolute -top-6 right-6 w-12 h-12 rounded-full bg-light-surface border-2 border-primary-container flex items-center justify-center shadow-sm">
                <span class="material-symbols-outlined text-primary-container text-title-lg" aria-hidden="true">sports_soccer</span>
              </div>
              <div class="flex flex-col gap-3">
                <h3 class="font-headline text-title-lg text-light-on-surface">
                  عن <span class="text-primary">القرينتا</span>
                </h3>
                <p class="font-body text-body-md text-light-on-surface-variant text-pretty">
                  نقدم بيئة تدريبية آمنة ومحفزة تركز على التحكم بالكرة، السرعة الذهنية، والعمل الجماعي تحت إشراف نخبة من المدربين المعتمدين منذ عام 2014.
                </p>
              </div>
              <div>
                <a href="<?= e(url('contact.php?subject=trial')) ?>" class="w-full inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-6 py-3 font-headline text-label-lg transition-colors duration-state-change hover:bg-primary-container">
                  احجز حصة مجانية
                </a>
              </div>
            </article>

            <!-- Card 2 -->
            <article class="relative h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-7 pt-10 flex flex-col gap-4">
              <div class="absolute -top-6 right-6 w-12 h-12 rounded-full bg-light-surface border-2 border-primary-container flex items-center justify-center shadow-sm">
                <span class="material-symbols-outlined text-primary-container text-title-lg" aria-hidden="true">target</span>
              </div>
              <h3 class="font-headline text-title-lg text-light-on-surface">
                فلسفتنا <span class="text-primary">التدريبية</span>
              </h3>
              <ul class="flex flex-col gap-2.5 font-body text-body-md text-light-on-surface-variant">
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>التميز الفني والتحكم الدقيق بالكرة</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>خطة تطوير فردية لكل لاعب</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>تنمية الروح التنافسية الشريفة</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>الإعداد الذهني وبناء الشخصية</span></li>
              </ul>
            </article>

            <!-- Card 3 -->
            <article class="relative h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-7 pt-10 flex flex-col gap-4">
              <div class="absolute -top-6 right-6 w-12 h-12 rounded-full bg-light-surface border-2 border-primary-container flex items-center justify-center shadow-sm">
                <span class="material-symbols-outlined text-primary-container text-title-lg" aria-hidden="true">emoji_events</span>
              </div>
              <h3 class="font-headline text-title-lg text-light-on-surface">
                لماذا <span class="text-primary">القرينتا؟</span>
              </h3>
              <ul class="flex flex-col gap-2.5 font-body text-body-md text-light-on-surface-variant">
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>مدربون معتمدون ومؤهلون دولياً</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>مجموعات صغيرة (بحد أقصى 8 لاعبين)</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>مناهج مخصصة لكل فئة عمرية</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>حصص تجريبية مجانية قبل التسجيل</span></li>
                <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span><span>تقارير دورية لمتابعة تطور اللاعب</span></li>
              </ul>
            </article>
          </div>
        </div>
      </section>

      <!-- SECTION 1.5: 4 Sports & Facilities Showcase -->
      <section id="sports" class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('رياضاتنا ومرافقنا', 'h2') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl text-pretty">
              مجمع رياضي متكامل يضم أكاديميات كرة القدم، ملاعب البادل البانورامية، صالات كرة السلة المكيفة، والمسابح الداخلية الحديثة.
            </p>
          </div>
          <div class="w-full grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            <?php
            $sportsCards = [];
            try {
                $sportsCards = db()->query('SELECT * FROM sports WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
            } catch (Throwable $e) {
            }
            if (empty($sportsCards)) {
                $sportsCards = [
                    ['id' => 1, 'title' => 'كرة القدم', 'short_desc' => 'ملاعب عشب صناعي معتمد وبرامج من البراعم حتى المحترفين.', 'image' => setting('img_sport_football', 'assets/images/algrenta-hero-1.jpg'), 'icon' => 'sports_soccer', 'badge' => 'ملاعب FIFA'],
                    ['id' => 2, 'title' => 'ملاعب البادل', 'short_desc' => 'ملاعب زجاجية بانورامية بإضاءة ليلية وتدريب وحجز مباشر.', 'image' => setting('img_sport_padel', 'assets/images/algrenta-padel.jpg'), 'icon' => 'sports_tennis', 'badge' => 'بانورامية'],
                    ['id' => 3, 'title' => 'كرة السلة', 'short_desc' => 'صالة داخلية مكيفة بأرضية خشبية معتمدة ومدربين متخصصين.', 'image' => setting('img_sport_basketball', 'assets/images/algrenta-basketball.jpg'), 'icon' => 'sports_basketball', 'badge' => 'صالة مكيفة'],
                    ['id' => 4, 'title' => 'المسابح والسباحة', 'short_desc' => 'مسابح داخلية دافئة ومنظمة لتعليم السباحة وتطوير اللياقة.', 'image' => setting('img_sport_pool', 'assets/images/algrenta-pool.jpg'), 'icon' => 'pool', 'badge' => 'أولمبية دافئة'],
                ];
            }
            foreach ($sportsCards as $sc):
                $sUrl = url('sport.php?id=' . (int)$sc['id']);
            ?>
              <article class="card-athletic rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                  <a href="<?= e($sUrl) ?>" class="block relative h-48 overflow-hidden bg-stadium-dark group">
                    <img src="<?= e(image_url((string)$sc['image'])) ?>" alt="<?= e($sc['title']) ?>" class="w-full h-full object-cover">
                    <span class="absolute top-3 right-3 rounded-full bg-primary text-on-primary px-3 py-1 font-headline text-label-sm"><?= e((string)$sc['badge']) ?></span>
                    <span class="absolute bottom-2.5 left-2.5 rounded-full bg-stadium-dark/80 text-white px-3 py-1 font-headline text-[11px] opacity-90 group-hover:bg-primary transition-colors">اضغط للتفاصيل ←</span>
                  </a>
                  <div class="p-5 flex flex-col gap-2">
                    <a href="<?= e($sUrl) ?>" class="flex items-center gap-2 text-primary hover:underline">
                      <span class="material-symbols-outlined text-title-lg" aria-hidden="true"><?= e((string)($sc['icon'] ?: 'sports_soccer')) ?></span>
                      <h3 class="font-headline text-title-lg text-light-on-surface"><?= e($sc['title']) ?></h3>
                    </a>
                    <p class="font-body text-body-sm text-light-on-surface-variant"><?= e((string)$sc['short_desc']) ?></p>
                  </div>
                </div>
                <div class="px-5 pb-5 flex items-center gap-2">
                  <a href="<?= e(url('contact.php?subject=' . urlencode((string)$sc['title']))) ?>" class="btn-sheen flex-1 inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-4 py-2.5 font-headline text-label-sm hover:bg-primary-container">احجز الآن</a>
                  <a href="<?= e($sUrl) ?>" class="inline-flex items-center justify-center rounded-full border border-light-outline hover:border-primary hover:text-primary px-3.5 py-2.5 font-headline text-label-sm transition-colors">التفاصيل</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- SECTION 2: Our Programs (Dark Stadium Band) -->
      <section id="services" class="relative bg-stadium-dark py-16 px-6 overflow-hidden">
        <img src="<?= e(image_url(setting('img_services_bg', 'assets/images/algrenta-facility.jpg'))) ?>" alt="خلفية ملعب ليلي مضاء" class="parallax-bg absolute inset-0 w-full h-full object-cover opacity-25">
        <div class="absolute inset-0 bg-gradient-to-b from-stadium-dark/85 via-stadium-dark/80 to-stadium-dark/90"></div>

        <div class="relative z-10 max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('برامجنا التدريبية', 'h2') ?>
            <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
              مسارات تدريبية احترافية بإشراف مدربين مرخصين — اختر الباقة المناسبة لعمر اللاعب وطموحه.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 md:grid-cols-3 gap-7 items-stretch pt-2">
            <?php foreach ($programs as $idx => $prog):
                $features = json_decode((string)$prog['features_json'], true);
                if (!is_array($features)) $features = [];
                $isMid = ($idx === 1 || strpos((string)$prog['title'], 'ناشئو') !== false);
                $cap = max(1, (int)($prog['capacity'] ?? 100));
                $enr = (int)($prog['enrolled_count'] ?? 0);
                $pct = min(100, (int)round(($enr / $cap) * 100));
                $dotClr = $pct >= 90 ? 'bg-amber-400' : 'bg-emerald-400';
                $pImg = !empty($prog['image']) ? image_url((string)$prog['image']) : asset('images/algrenta-hero-1.jpg');
            ?>
              <article class="group relative h-full rounded-2xl bg-stadium-surface <?= $isMid ? 'ring-2 ring-primary-container shadow-[0_14px_40px_-8px_rgba(122,19,48,0.6)] md:-translate-y-1.5' : 'border border-white/12 hover:border-primary-container/70 shadow-lg' ?> text-on-stadium overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl">
                <div>
                  <div class="relative h-52 overflow-hidden bg-stadium-dark">
                    <img src="<?= e($pImg) ?>" alt="<?= e($prog['title']) ?>" class="w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-stadium-surface via-stadium-surface/35 to-black/20"></div>
                    <?php if ($isMid): ?>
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
                      <?php foreach (array_slice($features, 0, 4) as $feat): ?>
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
                  <a href="<?= e(url('contact.php?program=' . (int)$prog['id'])) ?>" class="btn-sheen w-full inline-flex items-center justify-center gap-2 rounded-full <?= $isMid ? 'bg-gradient-to-l from-primary to-primary-container' : 'bg-primary hover:bg-primary-container' ?> text-on-primary px-6 py-3 font-headline text-label-md transition-all shadow-md">
                    <span>سجل الآن</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                  </a>
                </footer>
              </article>
            <?php endforeach; ?>
          </div>

          <a href="<?= e(url('programs.php')) ?>" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/5 hover:bg-primary hover:border-primary px-7 py-3 font-headline text-label-lg text-on-stadium transition-all">
            <span>عرض جميع الباقات (كرة القدم • البادل • السلة • السباحة)</span>
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_back</span>
          </a>
        </div>
      </section>

      <!-- SECTION 3: Algrenta Shop -->
      <section id="shop" class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('متجر القرينتا', 'h2') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl text-pretty">
              المعدات والأطقم الرسمية لأكاديمية القرينتا لتتدرب باحترافية داخل الملعب وخارجه.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            <?php foreach ($products as $product):
                $pUrl = url('product.php?id=' . (int)$product['id']);
            ?>
              <article class="group h-full rounded-xl bg-light-surface border border-light-outline-variant shadow-sm p-4 flex flex-col justify-between gap-4 hover:shadow-md hover:border-primary/40 transition-all">
                <div class="flex flex-col gap-3">
                  <a href="<?= e($pUrl) ?>" class="block relative w-full aspect-square rounded-lg bg-light-surface-container-low overflow-hidden flex items-center justify-center p-3">
                    <img src="<?= e(image_url($product['image'], 'assets/images/product-ball.png')) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105">
                    <span class="absolute bottom-2 left-2 rounded-full bg-stadium-dark/80 text-white px-2.5 py-1 font-headline text-[11px] opacity-90 group-hover:bg-primary transition-colors">المقاسات والتفاصيل ←</span>
                  </a>
                  <a href="<?= e($pUrl) ?>" class="font-headline text-title-md text-light-on-surface hover:text-primary transition-colors"><?= e($product['name']) ?></a>
                  <div class="flex items-center gap-2">
                    <span class="font-headline text-title-md text-primary tabular-nums"><?= e(format_price($product['price'])) ?></span>
                    <?php if ((int)$product['discount_percent'] > 0): ?>
                      <span class="font-label text-label-sm text-light-on-surface-variant bg-light-surface-container px-2 py-0.5 rounded-sm tabular-nums">خصم <?= (int)$product['discount_percent'] ?>%</span>
                    <?php endif; ?>
                  </div>
                </div>
                <a href="<?= e($pUrl) ?>" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-primary text-on-primary px-4 py-2.5 font-headline text-label-md transition-colors duration-state-change hover:bg-primary-container">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">tune</span>
                  <span>اختر المقاس وأضف للسلة</span>
                </a>
              </article>
            <?php endforeach; ?>
          </div>

          <a href="<?= e(url('shop.php')) ?>" class="inline-flex items-center gap-2 rounded-full bg-light-surface-container text-light-on-surface px-7 py-2.5 font-headline text-label-md hover:bg-light-surface-container-high transition-colors">
            <span>تصفح جميع منتجات المتجر</span>
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_back</span>
          </a>
        </div>
      </section>

      <!-- SECTION 4: Success Stories (Dark Band) -->
      <section id="success" class="relative bg-stadium-dark py-16 px-6 overflow-hidden">
        <div class="relative z-10 max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('قصص النجاح', 'h2') ?>
            <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
              نتائج حقيقية وتجارب ملهمة من لاعبينا وأولياء الأمور الذين لمسوا تطوراً فارقاً في مستواهم.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch pt-4">
            <?php foreach ($testimonials as $item): ?>
              <article class="relative h-full rounded-lg bg-light-surface text-light-on-surface p-6 pt-8 flex flex-col justify-between gap-4">
                <div class="absolute -top-4 right-5 w-9 h-9 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shadow-sm">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">format_quote</span>
                </div>
                <p class="font-body text-body-sm text-light-on-surface-variant text-pretty">
                  "<?= e($item['quote']) ?>"
                </p>
                <div class="flex flex-col gap-3">
                  <div class="border-t border-light-outline-variant pt-3">
                    <span class="block font-headline text-label-sm text-light-on-surface">الإنجاز:</span>
                    <span class="font-body text-body-sm text-primary"><?= e($item['achievement']) ?></span>
                  </div>
                  <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-full <?= e($item['color_class']) ?> font-headline text-label-md flex items-center justify-center shrink-0"><?= e($item['avatar_initial']) ?></span>
                    <div class="flex flex-col">
                      <span class="font-headline text-label-md text-light-on-surface"><?= e($item['player_name']) ?></span>
                      <span class="font-body text-label-sm text-light-on-surface-variant"><?= (int)$item['age'] ?> سنة • <?= e($item['city']) ?></span>
                    </div>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <a href="<?= e(url('stories.php')) ?>" class="inline-flex items-center gap-2 rounded-full border border-on-stadium/35 text-on-stadium px-7 py-2.5 font-headline text-label-md hover:bg-primary hover:border-primary transition-colors">
            <span>اقرأ جميع قصص النجاح</span>
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
        </div>
      </section>

      <!-- SECTION 4.5: Complex Photo Gallery (Multi-Photo Facilities Tour) -->
      <section id="facilities-tour" class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="text-center flex flex-col items-center gap-3">
            <?= render_brush_heading('جولة في مرافقنا', 'h2') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl">لقطات حقيقية من ملاعب كرة القدم، البادل، صالة كرة السلة، المسابح، وتتويج أبطالنا — اضغط على أي مرفق لاستعراض جميع صوره.</p>
          </div>
          <div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php
            $facilitiesList = [];
            try {
                $facilitiesList = db()->query('SELECT f.*, (SELECT COUNT(*) FROM facility_images fi WHERE fi.facility_id = f.id) AS img_count FROM facilities f WHERE f.is_active = 1 ORDER BY f.sort_order ASC, f.id ASC')->fetchAll();
            } catch (Throwable $e) {
            }
            if (empty($facilitiesList)) {
                $facilitiesList = [
                    ['id' => 1, 'title' => 'ملاعب كرة القدم الخارجية', 'cover_image' => 'assets/images/algrenta-hero-1.jpg', 'img_count' => 1],
                    ['id' => 2, 'title' => 'ملاعب البادل البانورامية', 'cover_image' => 'assets/images/algrenta-padel.jpg', 'img_count' => 1],
                    ['id' => 3, 'title' => 'صالة كرة السلة المكيفة', 'cover_image' => 'assets/images/algrenta-basketball.jpg', 'img_count' => 1],
                    ['id' => 4, 'title' => 'المسبح الداخلي الدافئ', 'cover_image' => 'assets/images/algrenta-pool.jpg', 'img_count' => 1],
                    ['id' => 5, 'title' => 'تتويج أبطال القرينتا', 'cover_image' => 'assets/images/algrenta-champions.jpg', 'img_count' => 1],
                    ['id' => 6, 'title' => 'المجمع الرياضي المتكامل', 'cover_image' => 'assets/images/algrenta-facility.jpg', 'img_count' => 1],
                ];
            }
            foreach ($facilitiesList as $fac):
                $fCnt = max(1, (int)($fac['img_count'] ?? 1));
                $fUrl = url('facility.php?id=' . (int)$fac['id']);
            ?>
              <a href="<?= e($fUrl) ?>" class="card-athletic group relative h-60 rounded-2xl overflow-hidden shadow-md bg-stadium-dark block">
                <img src="<?= e(image_url((string)$fac['cover_image'], 'assets/images/algrenta-facility.jpg')) ?>" alt="<?= e($fac['title']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-black/65 backdrop-blur-sm text-white px-2.5 py-1 font-headline text-[11px] group-hover:bg-primary transition-colors">
                  <span class="material-symbols-outlined text-[14px]" aria-hidden="true">collections</span>
                  <span><?= $fCnt ?> <?= $fCnt === 1 ? 'صورة' : ($fCnt === 2 ? 'صورتان' : 'صور') ?></span>
                </span>
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-stadium-dark/90 via-stadium-dark/40 to-transparent p-4 text-on-stadium font-headline text-title-md flex items-center justify-between gap-2">
                  <span><?= e($fac['title']) ?></span>
                  <span class="material-symbols-outlined text-title-sm opacity-80 group-hover:translate-x-[-4px] transition-transform" aria-hidden="true">arrow_back</span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- SECTION 5: Latest News & Tips -->
      <section id="news" class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('أحدث الأخبار والنصائح', 'h2', 'text-headline-lg-mobile md:text-headline-lg', '340') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl text-pretty">
              تابع أحدث نصائح التدريب، مقالات التغذية الرياضية، وأخبار الأكاديمية من خبرائنا.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
            <?php foreach ($mainPosts as $post): ?>
              <article class="h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                  <img src="<?= e(image_url($post['image'], 'assets/images/news-1.png')) ?>" alt="<?= e($post['title']) ?>" class="w-full h-52 object-cover">
                  <div class="p-5 flex flex-col gap-2.5">
                    <div class="flex items-center gap-1.5 text-light-on-surface-variant">
                      <span class="material-symbols-outlined text-body-md" aria-hidden="true">calendar_today</span>
                      <span class="font-body text-body-sm tabular-nums"><?= e(format_arabic_date($post['published_at'])) ?></span>
                    </div>
                    <h3 class="font-headline text-title-lg text-light-on-surface"><?= e($post['title']) ?></h3>
                    <p class="font-body text-body-md text-light-on-surface-variant text-pretty"><?= e($post['excerpt']) ?></p>
                  </div>
                </div>
                <div class="px-5 pb-5">
                  <a href="<?= e(url('post.php?slug=' . urlencode($post['slug']))) ?>" class="inline-flex items-center gap-1.5 font-headline text-label-md text-primary hover:underline">
                    <span>اقرأ المزيد</span>
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_back</span>
                  </a>
                </div>
              </article>
            <?php endforeach; ?>

            <!-- Side Compact News Items -->
            <div class="flex flex-col justify-between gap-3">
              <?php foreach ($sidePosts as $sp): ?>
                <a href="<?= e(url('post.php?slug=' . urlencode($sp['slug']))) ?>" class="rounded-md bg-light-surface border border-light-outline-variant p-3 flex items-center gap-3 hover:bg-light-surface-container-low transition-colors duration-state-change">
                  <img src="<?= e(image_url($sp['image'], 'assets/images/news-1.png')) ?>" alt="<?= e($sp['title']) ?>" class="w-20 h-16 rounded-sm object-cover shrink-0">
                  <div class="flex flex-col gap-1">
                    <span class="font-body text-label-sm text-light-on-surface-variant tabular-nums"><?= e(format_arabic_date($sp['published_at'])) ?></span>
                    <h4 class="font-headline text-label-lg text-light-on-surface"><?= e($sp['title']) ?></h4>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 6: Get In Touch -->
      <section id="contact" class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
          <div class="lg:col-span-7">
            <?php $formPrograms = $allPrograms; $formBranches = $branches; require __DIR__ . '/includes/booking_form.php'; ?>
          </div>

          <!-- Contact Info & Player Portrait -->
          <div class="lg:col-span-5 grid grid-cols-1 gap-6 items-start">
            <div class="flex flex-col gap-6 self-center">
              <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-lg" aria-hidden="true">location_on</span>
                </span>
                <div class="flex flex-col gap-1">
                  <h3 class="font-headline text-title-md text-light-on-surface">الموقع</h3>
                  <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(setting('branches_summary', 'فرع جدة — حي أبرق الرغامة')) ?></p>
                  <p class="font-body text-body-sm text-light-on-surface-variant">ملاعب داخلية وخارجية مجهزة</p>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-lg" aria-hidden="true">call</span>
                </span>
                <div class="flex flex-col gap-1">
                  <h3 class="font-headline text-title-md text-light-on-surface">الهاتف</h3>
                  <p class="font-mono text-mono-md text-light-on-surface-variant tabular-nums" dir="ltr"><?= e(setting('phone', '+966 50 123 4567')) ?></p>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-title-lg" aria-hidden="true">mail</span>
                </span>
                <div class="flex flex-col gap-1">
                  <h3 class="font-headline text-title-md text-light-on-surface">البريد الإلكتروني</h3>
                  <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(setting('email', 'coach@algrenta-academy.sa')) ?></p>
                </div>
              </div>
            </div>

            <div class="h-full min-h-[320px] rounded-xl overflow-hidden shadow-md">
              <img src="<?= e(image_url(setting('img_contact_player', 'assets/images/algrenta-about-pitch.jpg'))) ?>" alt="لاعبو ومدرب أكاديمية القرينتا" class="w-full h-full object-cover object-center">
            </div>
          </div>
        </div>

        <!-- Interactive Google Map Location -->
        <div class="max-w-[1200px] mx-auto mt-10">
          <?= render_location_map('h-[340px] md:h-[400px]') ?>
        </div>
      </section>
    </main>

    <script>
      window.HERO_SLIDES = <?= json_encode($slidesForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <?php require __DIR__ . '/includes/footer.php'; ?>
