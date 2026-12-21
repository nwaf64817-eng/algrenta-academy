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
            $sportsCards = [
                ['title' => 'كرة القدم', 'desc' => 'ملاعب عشب صناعي معتمد وبرامج من البراعم حتى المحترفين.', 'img' => setting('img_sport_football', 'assets/images/algrenta-hero-1.jpg'), 'icon' => 'sports_soccer', 'badge' => 'ملاعب FIFA'],
                ['title' => 'ملاعب البادل', 'desc' => 'ملاعب زجاجية بانورامية بإضاءة ليلية وتدريب وحجز مباشر.', 'img' => setting('img_sport_padel', 'assets/images/algrenta-padel.jpg'), 'icon' => 'sports_tennis', 'badge' => 'بانورامية'],
                ['title' => 'كرة السلة', 'desc' => 'صالة داخلية مكيفة بأرضية خشبية معتمدة ومدربين متخصصين.', 'img' => setting('img_sport_basketball', 'assets/images/algrenta-basketball.jpg'), 'icon' => 'sports_basketball', 'badge' => 'صالة مكيفة'],
                ['title' => 'المسابح والسباحة', 'desc' => 'مسابح داخلية دافئة ومنظمة لتعليم السباحة وتطوير اللياقة.', 'img' => setting('img_sport_pool', 'assets/images/algrenta-pool.jpg'), 'icon' => 'pool', 'badge' => 'أولمبية دافئة'],
            ];
            foreach ($sportsCards as $sc): ?>
              <article class="card-athletic rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                  <div class="relative h-48 overflow-hidden bg-stadium-dark">
                    <img src="<?= e(image_url($sc['img'])) ?>" alt="<?= e($sc['title']) ?>" class="w-full h-full object-cover">
                    <span class="absolute top-3 right-3 rounded-full bg-primary text-on-primary px-3 py-1 font-headline text-label-sm"><?= e($sc['badge']) ?></span>
                  </div>
                  <div class="p-5 flex flex-col gap-2">
                    <div class="flex items-center gap-2 text-primary">
                      <span class="material-symbols-outlined text-title-lg" aria-hidden="true"><?= e($sc['icon']) ?></span>
                      <h3 class="font-headline text-title-lg text-light-on-surface"><?= e($sc['title']) ?></h3>
                    </div>
                    <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($sc['desc']) ?></p>
                  </div>
                </div>
                <div class="px-5 pb-5">
                  <a href="<?= e(url('contact.php?subject=trial')) ?>" class="btn-sheen w-full inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-4 py-2.5 font-headline text-label-sm hover:bg-primary-container">احجز الآن</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- SECTION 2: Our Programs (Dark Stadium Band) -->
      <section id="services" class="relative bg-stadium-dark py-16 px-6 overflow-hidden">
        <img src="<?= e(image_url(setting('img_services_bg', 'assets/images/algrenta-facility.jpg'))) ?>" alt="خلفية ملعب ليلي مضاء" class="parallax-bg absolute inset-0 w-full h-full object-cover opacity-30">
        <div class="absolute inset-0 bg-stadium-dark/75"></div>

        <div class="relative z-10 max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="flex flex-col items-center gap-4 text-center">
            <?= render_brush_heading('برامجنا التدريبية', 'h2') ?>
            <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
              برامج تدريبية متكاملة مصممة بعناية لتناسب كل فئة عمرية ومستوى مهاري، من البراعم وحتى فئة الشباب.
            </p>
          </div>

          <div class="w-full grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            <?php foreach ($programs as $idx => $prog):
                $features = json_decode((string)$prog['features_json'], true);
                if (!is_array($features)) $features = [];
                $isMid = ($idx === 1);
            ?>
              <article class="h-full rounded-lg bg-stadium-surface border <?= $isMid ? 'border-primary-container shadow-lg' : 'border-primary-container/60' ?> text-on-stadium overflow-hidden flex flex-col justify-between">
                <div>
                  <header class="bg-primary-container text-on-primary-container px-6 py-4 text-center">
                    <h3 class="font-headline text-title-lg"><?= e($prog['title']) ?></h3>
                  </header>
                  <div class="p-6 flex flex-col gap-4">
                    <p class="font-headline text-title-md text-on-stadium">الفئة العمرية <?= e($prog['age_range']) ?></p>
                    <ul class="flex flex-col gap-2.5 font-body text-body-md text-on-stadium-muted">
                      <?php foreach (array_slice($features, 0, 4) as $feat): ?>
                        <li class="flex items-center gap-2">
                          <span class="w-1.5 h-1.5 rounded-full bg-primary-container shrink-0"></span>
                          <span><?= e($feat) ?></span>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                </div>
                <footer class="p-6 pt-2 flex flex-col gap-4">
                  <div class="flex items-baseline gap-1.5">
                    <span class="font-headline text-headline-lg text-on-stadium tabular-nums"><?= e(format_price($prog['price'])) ?></span>
                    <span class="font-body text-body-sm text-on-stadium-muted">/ <?= e($prog['billing_period']) ?></span>
                  </div>
                  <a href="<?= e(url('contact.php?program=' . (int)$prog['id'])) ?>" class="w-full inline-flex items-center justify-center rounded-full bg-primary text-on-primary px-6 py-3 font-headline text-label-lg transition-colors duration-state-change hover:bg-primary-container">
                    سجل الآن
                  </a>
                </footer>
              </article>
            <?php endforeach; ?>
          </div>

          <a href="<?= e(url('programs.php')) ?>" class="inline-flex items-center gap-2 font-headline text-label-lg text-on-stadium hover:text-primary-container transition-colors">
            <span>عرض جميع البرامج والتفاصيل</span>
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
            <?php foreach ($products as $product): ?>
              <article class="h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-4 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                  <div class="w-full aspect-square rounded-md bg-light-surface-container-low overflow-hidden flex items-center justify-center p-3">
                    <img src="<?= e(image_url($product['image'], 'assets/images/product-ball.png')) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-contain">
                  </div>
                  <h3 class="font-headline text-title-md text-light-on-surface"><?= e($product['name']) ?></h3>
                  <div class="flex items-center gap-2">
                    <span class="font-headline text-title-md text-primary tabular-nums"><?= e(format_price($product['price'])) ?></span>
                    <?php if ((int)$product['discount_percent'] > 0): ?>
                      <span class="font-label text-label-sm text-light-on-surface-variant bg-light-surface-container px-2 py-0.5 rounded-sm tabular-nums">خصم <?= (int)$product['discount_percent'] ?>%</span>
                    <?php endif; ?>
                  </div>
                </div>
                <button type="button" data-add-cart data-product-id="<?= (int)$product['id'] ?>" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-primary text-on-primary px-4 py-2.5 font-headline text-label-lg transition-colors duration-state-change hover:bg-primary-container">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_cart</span>
                  <span>أضف إلى السلة</span>
                </button>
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

      <!-- SECTION 4.5: Complex Photo Gallery -->
      <section class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="text-center flex flex-col items-center gap-3">
            <?= render_brush_heading('جولة في مرافقنا', 'h2') ?>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl">لقطات حقيقية من ملاعب كرة القدم، البادل، صالة كرة السلة، المسابح، وتتويج أبطالنا.</p>
          </div>
          <div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ([
                ['assets/images/algrenta-hero-1.jpg', 'ملاعب كرة القدم الخارجية'],
                ['assets/images/algrenta-padel.jpg', 'ملاعب البادل البانورامية'],
                ['assets/images/algrenta-basketball.jpg', 'صالة كرة السلة المكيفة'],
                ['assets/images/algrenta-pool.jpg', 'المسبح الداخلي الدافئ'],
                ['assets/images/algrenta-champions.jpg', 'تتويج أبطال القرينتا'],
                ['assets/images/algrenta-facility.jpg', 'المجمع الرياضي المتكامل'],
            ] as [$gImg, $gLabel]): ?>
              <figure class="card-athletic group relative h-60 rounded-2xl overflow-hidden shadow-md bg-stadium-dark">
                <img src="<?= e(url($gImg)) ?>" alt="<?= e($gLabel) ?>" class="w-full h-full object-cover">
                <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-stadium-dark/90 via-stadium-dark/40 to-transparent p-4 text-on-stadium font-headline text-title-md"><?= e($gLabel) ?></figcaption>
              </figure>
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
                  <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(setting('branches_summary', 'الرياض • جدة • الدمام')) ?></p>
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
