<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$coaches = db()->query('SELECT * FROM coaches WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$heroBg = setting('img_about_hero', 'assets/images/algrenta-hero-1.jpg');
$aboutMainImg = setting('img_about_main', 'assets/images/algrenta-about-pitch.jpg');
$facilityImg = setting('img_about_facility', 'assets/images/algrenta-facility.jpg');
$brandImg = setting('img_about_brand', 'assets/images/brand-board.jpg');

$rawPlayers = preg_replace('/[^\d]/', '', setting('stat_players', '650')) ?: '650';
$rawCoaches = preg_replace('/[^\d]/', '', setting('stat_coaches', '18')) ?: '18';
$rawVenues = preg_replace('/[^\d]/', '', setting('stat_venues', '6')) ?: '6';

$pageTitle = 'من نحن';
$activeNav = 'about';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(image_url($heroBg, 'assets/images/algrenta-hero-1.jpg')) ?>" alt="ملعب أكاديمية القرينتا" class="hero-ken-burns parallax-bg absolute inset-0 w-full h-full object-cover opacity-40">
      <div class="absolute inset-0 bg-stadium-dark/75"></div>
      <?php render_site_header('about'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-20 text-center flex flex-col items-center gap-4">
        <span class="hero-enter inline-flex rounded-full bg-primary/90 border border-on-stadium/20 px-4 py-1 font-headline text-label-sm text-on-primary">تأسست عام 2014 • Play • Develop • Excel</span>
        <div class="hero-enter hero-enter-delay-1">
          <?= render_brush_heading('عن أكاديمية القرينتا', 'h1', 'text-display-lg-mobile md:text-headline-lg', '360') ?>
        </div>
        <p class="hero-enter hero-enter-delay-2 font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          أكثر من عقد من الخبرة في اكتشاف وتطوير المواهب الكروية العربية بمنهجية تجمع بين دقة كرة الصالات وإبداع كرة الشوارع.
        </p>
      </section>
    </div>

    <main class="flex-1">
      <!-- Story & Animated Stats -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div class="lg:col-span-6 flex flex-col gap-5" data-reveal>
            <h2 class="font-headline text-headline-lg text-light-on-surface">
              قصتنا ورؤيتنا في <span class="text-primary">تطوير المواهب</span>
            </h2>
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">
              تأسست أكاديمية القرينتا عام 2014 انطلاقاً من إيمان راسخ بأن كل لاعب شاب يمتلك موهبة فريدة تستحق بيئة تدريبية احترافية ومنهجية علمية حديثة تُطلق قدراته داخل الملعب وخارجه.
            </p>
            <p class="font-body text-body-md text-light-on-surface-variant text-pretty">
              نجمع في برامجنا بين سرعة ودقة كرة الصالات وحرية وإبداع كرة الشوارع، مما يمنح اللاعب أكثر من 3 أضعاف لمسات الكرة مقارنة بالتدريبات التقليدية. نعمل في مجموعات صغيرة لا تتجاوز 8 لاعبين لكل مدرب لضمان التوجيه الشخصي، مع تقارير تقييم فنية وبدنية فصلية تتابع التقدم خطوة بخطوة وتُعد المتميزين لاختبارات الأندية الرسمية.
            </p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
              <div class="card-athletic rounded-lg bg-light-surface-container-low border border-light-outline-variant p-4 text-center">
                <span class="block font-headline text-headline-md text-primary tabular-nums" dir="ltr" data-count="<?= (int)$rawPlayers ?>" data-prefix="+">+<?= (int)$rawPlayers ?></span>
                <span class="font-body text-label-sm text-light-on-surface-variant">لاعب مسجل</span>
              </div>
              <div class="card-athletic rounded-lg bg-light-surface-container-low border border-light-outline-variant p-4 text-center">
                <span class="block font-headline text-headline-md text-primary tabular-nums" data-count="<?= (int)$rawCoaches ?>"><?= (int)$rawCoaches ?></span>
                <span class="font-body text-label-sm text-light-on-surface-variant">مدرباً معتمداً</span>
              </div>
              <div class="card-athletic rounded-lg bg-light-surface-container-low border border-light-outline-variant p-4 text-center">
                <span class="block font-headline text-headline-md text-primary tabular-nums" data-count="<?= (int)$rawVenues ?>"><?= (int)$rawVenues ?></span>
                <span class="font-body text-label-sm text-light-on-surface-variant">ملاعب مجهزة</span>
              </div>
              <div class="card-athletic rounded-lg bg-light-surface-container-low border border-light-outline-variant p-4 text-center">
                <span class="block font-headline text-headline-md text-primary tabular-nums" dir="ltr" data-count="94" data-suffix="%">94%</span>
                <span class="font-body text-label-sm text-light-on-surface-variant">رضا الأهالي</span>
              </div>
            </div>
          </div>
          <div class="lg:col-span-6" data-reveal="left">
            <img src="<?= e(image_url($aboutMainImg, 'assets/images/algrenta-about-pitch.jpg')) ?>" alt="تدريب في أكاديمية القرينتا" class="w-full h-[380px] md:h-[430px] object-cover rounded-xl shadow-lg border border-light-outline-variant">
          </div>
        </div>
      </section>

      <!-- Mission, Vision & Values -->
      <section class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
          <article class="card-athletic rounded-2xl bg-light-surface border border-light-outline-variant shadow-sm p-7 flex flex-col gap-4">
            <span class="icon-squircle icon-squircle-burgundy"><i data-lucide="telescope" class="w-7 h-7"></i></span>
            <h3 class="font-headline text-title-lg text-light-on-surface">رؤيتنا</h3>
            <p class="font-body text-body-md text-light-on-surface-variant">أن نكون المجمع والأكاديمية الرياضية الرائدة في تخريج أبطال كرة القدم والبادل والسلة والسباحة بمواصفات تنافسية عالمية.</p>
          </article>
          <article class="card-athletic rounded-2xl bg-light-surface border border-light-outline-variant shadow-sm p-7 flex flex-col gap-4">
            <span class="icon-squircle icon-squircle-dark"><i data-lucide="target" class="w-7 h-7"></i></span>
            <h3 class="font-headline text-title-lg text-light-on-surface">رسالتنا</h3>
            <p class="font-body text-body-md text-light-on-surface-variant">توفير بيئة تدريبية آمنة ومحفزة تعتمد على أحدث المناهج الأوروبية ومدربين مؤهلين من عمر 3 إلى 23 سنة مع شراكة مستمرة مع أولياء الأمور.</p>
          </article>
          <article class="card-athletic rounded-2xl bg-light-surface border border-light-outline-variant shadow-sm p-7 flex flex-col gap-4">
            <span class="icon-squircle icon-squircle-soft"><i data-lucide="gem" class="w-7 h-7"></i></span>
            <h3 class="font-headline text-title-lg text-light-on-surface">قيمنا الأساسية</h3>
            <p class="font-body text-body-md text-light-on-surface-variant">الانضباط والالتزام • الشغف والروح القتالية (القرينتا) • الاحترام واللعب النظيف • التطور المستمر والشفافية في تقييم كل لاعب.</p>
          </article>
        </div>
      </section>

      <!-- Coaching Methodology -->
      <section id="methodology" class="bg-stadium-dark text-on-stadium py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="text-center flex flex-col items-center gap-3">
            <?= render_brush_heading('أركان منهجنا التدريبي', 'h2') ?>
            <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl">أربع ركائز متكاملة تصنع الفارق في أداء اللاعب داخل الملعب وخارجه.</p>
          </div>
          <div class="w-full grid grid-cols-1 md:grid-cols-4 gap-6 items-stretch">
            <article class="card-athletic rounded-lg bg-stadium-surface border border-primary-container/50 p-6 flex flex-col gap-3">
              <span class="material-symbols-outlined text-headline-lg text-primary-container">sports_soccer</span>
              <h3 class="font-headline text-title-md">التحكم بالكرة</h3>
              <p class="font-body text-body-sm text-on-stadium-muted">تدريبات مكثفة على اللمسة الأولى والمراوغة في المساحات الضيقة بأسلوب الصالات.</p>
            </article>
            <article class="card-athletic rounded-lg bg-stadium-surface border border-primary-container/50 p-6 flex flex-col gap-3">
              <span class="material-symbols-outlined text-headline-lg text-primary-container">psychology</span>
              <h3 class="font-headline text-title-md">الذكاء الميداني</h3>
              <p class="font-body text-body-sm text-on-stadium-muted">تنمية سرعة اتخاذ القرار والمسح البصري وقراءة تحركات الزملاء والخصوم.</p>
            </article>
            <article class="card-athletic rounded-lg bg-stadium-surface border border-primary-container/50 p-6 flex flex-col gap-3">
              <span class="material-symbols-outlined text-headline-lg text-primary-container">bolt</span>
              <h3 class="font-headline text-title-md">الرشاقة واللياقة</h3>
              <p class="font-body text-body-sm text-on-stadium-muted">تمارين سرعة وتوازن ووقاية من الإصابات متدرجة تناسب كل مرحلة عمرية.</p>
            </article>
            <article class="card-athletic rounded-lg bg-stadium-surface border border-primary-container/50 p-6 flex flex-col gap-3">
              <span class="material-symbols-outlined text-headline-lg text-primary-container">groups</span>
              <h3 class="font-headline text-title-md">الروح الجماعية</h3>
              <p class="font-body text-body-sm text-on-stadium-muted">تعزيز القيادة والاحترام المتبادل والانضباط الرياضي داخل وخارج المستطيل الأخضر.</p>
            </article>
          </div>
        </div>
      </section>

      <!-- Timeline Journey -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col gap-10">
          <div class="text-center flex flex-col items-center gap-3">
            <h2 class="font-headline text-headline-lg text-light-on-surface">مسيرة الأكاديمية عبر السنوات</h2>
            <p class="font-body text-body-md text-light-on-surface-variant">محطات رئيسية صنعت مكانة أكاديمية القرينتا منذ انطلاقتها.</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="card-athletic rounded-xl border border-light-outline-variant bg-light-surface-container-low p-6 space-y-2">
              <span class="font-headline text-headline-md text-primary tabular-nums" data-count="2014">2014</span>
              <h3 class="font-headline text-title-md">التأسيس والانطلاقة</h3>
              <p class="text-body-sm text-light-on-surface-variant">افتتاح أول ملعب تدريبي بمشاركة 45 لاعباً و3 مدربين متخصصين.</p>
            </div>
            <div class="card-athletic rounded-xl border border-light-outline-variant bg-light-surface-container-low p-6 space-y-2">
              <span class="font-headline text-headline-md text-primary tabular-nums" data-count="2018">2018</span>
              <h3 class="font-headline text-title-md">إطلاق منهج الصالات</h3>
              <p class="text-body-sm text-light-on-surface-variant">دمج تقنيات كرة الصالات الإبداعية وتوسيع الفئات العمرية حتى 17 سنة.</p>
            </div>
            <div class="card-athletic rounded-xl border border-light-outline-variant bg-light-surface-container-low p-6 space-y-2">
              <span class="font-headline text-headline-md text-primary tabular-nums" data-count="2022">2022</span>
              <h3 class="font-headline text-title-md">التوسع وافتتاح الفروع</h3>
              <p class="text-body-sm text-light-on-surface-variant">تجهيز 6 ملاعب داخلية وخارجية مع إطلاق بوابة اللاعب لتقارير التطور.</p>
            </div>
            <div class="card-athletic rounded-xl border border-primary-container bg-primary text-on-primary p-6 space-y-2 shadow-md">
              <span class="font-headline text-headline-md tabular-nums" data-count="2026">2026</span>
              <h3 class="font-headline text-title-md">أكثر من 650 بطلاً</h3>
              <p class="text-body-sm text-on-primary/90">أكاديمية رقمية متكاملة وتأهيل عشرات اللاعبين لتجارب الأندية الرسمية.</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Facilities Showcase (All 4 Sports) -->
      <section class="bg-stadium-dark text-on-stadium py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col gap-10">
          <div class="text-center flex flex-col items-center gap-3">
            <span class="inline-flex rounded-full bg-primary-container px-4 py-1 font-headline text-label-sm">مجمع رياضي متكامل</span>
            <h2 class="font-headline text-headline-lg">4 رياضات عالمية تحت سقف واحد</h2>
            <p class="font-body text-body-md text-on-stadium-muted max-w-2xl">ملاعب كرة القدم، ملاعب البادل البانورامية، صالات كرة السلة المكيفة، والمسابح الداخلية الدافئة.</p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <article class="card-athletic rounded-xl overflow-hidden bg-stadium-surface border border-primary-container/40"><img src="<?= e(image_url(setting('img_sport_football', 'assets/images/algrenta-hero-1.jpg'))) ?>" alt="كرة القدم" class="w-full h-44 object-cover"><div class="p-4"><h3 class="font-headline text-title-md">ملاعب كرة القدم</h3><p class="text-body-sm text-on-stadium-muted mt-1">عشب صناعي معتمد FIFA وإضاءة ليلية.</p></div></article>
            <article class="card-athletic rounded-xl overflow-hidden bg-stadium-surface border border-primary-container/40"><img src="<?= e(image_url(setting('img_sport_padel', 'assets/images/algrenta-padel.jpg'))) ?>" alt="البادل" class="w-full h-44 object-cover"><div class="p-4"><h3 class="font-headline text-title-md">ملاعب البادل</h3><p class="text-body-sm text-on-stadium-muted mt-1">ملاعب زجاجية بانورامية وحصص تدريبية.</p></div></article>
            <article class="card-athletic rounded-xl overflow-hidden bg-stadium-surface border border-primary-container/40"><img src="<?= e(image_url(setting('img_sport_basketball', 'assets/images/algrenta-basketball.jpg'))) ?>" alt="كرة السلة" class="w-full h-44 object-cover"><div class="p-4"><h3 class="font-headline text-title-md">صالات كرة السلة</h3><p class="text-body-sm text-on-stadium-muted mt-1">أرضية خشبية احترافية وتكييف مركزي.</p></div></article>
            <article class="card-athletic rounded-xl overflow-hidden bg-stadium-surface border border-primary-container/40"><img src="<?= e(image_url(setting('img_sport_pool', 'assets/images/algrenta-pool.jpg'))) ?>" alt="المسابح والسباحة" class="w-full h-44 object-cover"><div class="p-4"><h3 class="font-headline text-title-md">المسابح والسباحة</h3><p class="text-body-sm text-on-stadium-muted mt-1">مسابح داخلية دافئة ومنقذون معتمدون.</p></div></article>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center pt-4">
            <div class="lg:col-span-7" data-reveal>
              <img src="<?= e(image_url($facilityImg, 'assets/images/algrenta-facility.jpg')) ?>" alt="مرافق وملاعب أكاديمية القرينتا" class="w-full h-[340px] object-cover rounded-xl shadow-2xl border border-primary-container/40">
            </div>
            <div class="lg:col-span-5 flex flex-col gap-4" data-reveal="left">
              <h3 class="font-headline text-headline-md">تجهيزات سلامة وراحة على أعلى مستوى</h3>
              <p class="font-body text-body-md text-on-stadium-muted">مواقف مجانية، مناطق انتظار عائلية، غرف تبديل ملابس حديثة، وإشراف طبي وإنقاذ معتمد لجميع المرافق.</p>
              <div class="grid grid-cols-2 gap-3 text-body-sm">
                <div class="rounded-lg bg-stadium-surface border border-dark-outline-variant p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary-container">verified</span><span>معايير دولية</span></div>
                <div class="rounded-lg bg-stadium-surface border border-dark-outline-variant p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary-container">ac_unit</span><span>صالات مكيفة</span></div>
                <div class="rounded-lg bg-stadium-surface border border-dark-outline-variant p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary-container">light_mode</span><span>إضاءة ليلية</span></div>
                <div class="rounded-lg bg-stadium-surface border border-dark-outline-variant p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary-container">medical_services</span><span>سلامة وإنقاذ</span></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Coaching Team -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-col items-center gap-10">
          <div class="text-center flex flex-col gap-3">
            <h2 class="font-headline text-headline-lg text-light-on-surface">طاقم التدريب المعتمد</h2>
            <p class="font-body text-body-lg text-light-on-surface-variant max-w-2xl">نخبة من المدربين الحاصلين على رخص تدريبية دولية وخبرة واسعة في تطوير الناشئين.</p>
          </div>
          <div class="w-full grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            <?php foreach ($coaches as $coach): ?>
              <article class="card-athletic rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4">
                <div class="flex items-center gap-4">
                  <span class="w-14 h-14 rounded-full <?= e($coach['color_class']) ?> font-headline text-title-lg flex items-center justify-center shrink-0"><?= e($coach['avatar_initial']) ?></span>
                  <div>
                    <h3 class="font-headline text-title-md text-light-on-surface"><?= e($coach['name']) ?></h3>
                    <span class="font-body text-body-sm text-primary"><?= e($coach['title']) ?><?= $coach['license'] ? ' • ' . e($coach['license']) : '' ?></span>
                  </div>
                </div>
                <p class="font-body text-body-md text-light-on-surface-variant"><?= e($coach['bio']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- Brand Identity Showcase -->
      <section class="bg-light-surface-container-low py-16 px-6">
        <div class="max-w-[1200px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-5 flex flex-col gap-4">
            <span class="inline-flex w-fit rounded-full bg-primary text-on-primary px-4 py-1 font-headline text-label-sm">هوية القرينتا • EST. 2014</span>
            <h2 class="font-headline text-headline-md text-light-on-surface">Play • Develop • Excel</h2>
            <p class="font-body text-body-md text-light-on-surface-variant text-pretty">نلتزم بهوية احترافية متكاملة تجمع بين الشعار الرسمي، الأطقم المعتمدة، ومعايير التدريب العالمية لصناعة جيل واثق من اللاعبين العرب.</p>
            <a href="<?= e(url('shop.php')) ?>" class="btn-sheen w-fit inline-flex items-center gap-2 rounded-full bg-primary text-on-primary px-6 py-3 font-headline text-label-md hover:bg-primary-container transition-colors">
              <span>تصفح أطقم الأكاديمية</span>
              <span class="material-symbols-outlined text-title-md">arrow_back</span>
            </a>
          </div>
          <div class="lg:col-span-7">
            <img src="<?= e(image_url($brandImg, 'assets/images/brand-board.jpg')) ?>" alt="هوية أكاديمية القرينتا الرياضية" class="w-full rounded-xl shadow-md border border-light-outline-variant">
          </div>
        </div>
      </section>

      <!-- FAQ Accordion -->
      <section class="bg-light-surface py-16 px-6">
        <div class="max-w-[880px] mx-auto flex flex-col gap-6">
          <div class="text-center">
            <h2 class="font-headline text-headline-lg text-light-on-surface">الأسئلة الشائعة</h2>
            <p class="font-body text-body-md text-light-on-surface-variant mt-2">كل ما تود معرفته قبل حجز أول حصة تجريبية.</p>
          </div>
          <div class="flex flex-col gap-3">
            <?php
            $faqs = [
                ['ما الفئات العمرية المقبولة في أكاديمية القرينتا؟', 'نستقبل اللاعبين من عمر 3 سنوات وحتى 23 سنة موزعين على 4 مسارات تدريبية متدرجة تناسب كل عمر ومستوى مهاري.'],
                ['هل توجد حصة تجريبية مجانية قبل التسجيل؟', 'نعم بالتأكيد! نقدم حصة تقييم تجريبية مجانية ليتعرف اللاعب وولي الأمر على المدربين وأجواء التدريب قبل الاشتراك.'],
                ['كم عدد اللاعبين في كل مجموعة تدريبية؟', 'نلتزم بعدد صغير لا يتجاوز 8 لاعبين لكل مدرب لضمان أقصى استفادة وتوجيه فردي دقيق لكل لاعب.'],
                ['كيف يمكنني متابعة تطور مستوى ابني؟', 'من خلال بوابة اللاعب وولي الأمر، يمكنك الاطلاع على نسبة الحضور، تقييم المهارات الأربع، وملاحظات المدرب الشهرية.'],
                ['هل يلزم شراء طقم الأكاديمية الرسمي عند التسجيل؟', 'طقم الأكاديمية متوفر بخصم خاص للأعضاء في المتجر الرسمي، ويُفضل ارتداؤه لتعزيز روح الفريق والانضباط.'],
            ];
            foreach ($faqs as [$q, $a]): ?>
              <details class="rounded-xl border border-light-outline-variant bg-light-surface-container-low overflow-hidden group">
                <summary class="cursor-pointer p-5 font-headline text-title-md text-light-on-surface flex items-center justify-between gap-4 hover:text-primary">
                  <span><?= e($q) ?></span>
                  <span class="material-symbols-outlined text-primary transition-transform group-open:rotate-180">expand_more</span>
                </summary>
                <div class="px-5 pb-5 font-body text-body-md text-light-on-surface-variant border-t border-light-outline-variant pt-4"><?= e($a) ?></div>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- CTA Banner -->
      <section class="bg-primary text-on-primary py-14 px-6">
        <div class="max-w-[1200px] mx-auto flex flex-wrap items-center justify-between gap-6">
          <div>
            <h2 class="font-headline text-headline-md">جاهز لبدء رحلتك في أكاديمية القرينتا؟</h2>
            <p class="font-body text-body-md text-on-primary/85 mt-1">احجز حصتك التجريبية المجانية اليوم واكتشف الفرق بنفسك.</p>
          </div>
          <a href="<?= e(url('contact.php?subject=trial')) ?>" class="btn-sheen rounded-full bg-stadium-dark text-on-stadium px-8 py-3.5 font-headline text-label-lg hover:bg-stadium-surface transition-colors">احجز الآن مجاناً</a>
        </div>
      </section>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
