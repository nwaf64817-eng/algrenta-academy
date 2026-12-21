<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$posts = db()->query('SELECT * FROM posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC')->fetchAll();

$pageTitle = 'المدونة والنصائح';
$activeNav = 'blog';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="مدونة أكاديمية القرينتا" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('blog'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <?= render_brush_heading('أحدث الأخبار والنصائح', 'h1', 'text-display-lg-mobile md:text-headline-lg', '340') ?>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          مقالات إرشادية من مدربينا في التكتيك، التغذية الرياضية، والإعداد الذهني للاعبين.
        </p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface py-14 px-6">
      <div class="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
        <?php foreach ($posts as $post): ?>
          <article class="h-full rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
              <a href="<?= e(url('post.php?slug=' . urlencode($post['slug']))) ?>">
                <img src="<?= e(image_url($post['image'], 'assets/images/news-1.png')) ?>" alt="<?= e($post['title']) ?>" class="w-full h-52 object-cover">
              </a>
              <div class="p-5 flex flex-col gap-2.5">
                <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= e(format_arabic_date($post['published_at'])) ?> • <?= e($post['category']) ?></span>
                <h2 class="font-headline text-title-lg text-light-on-surface">
                  <a href="<?= e(url('post.php?slug=' . urlencode($post['slug']))) ?>" class="hover:text-primary transition-colors"><?= e($post['title']) ?></a>
                </h2>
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
      </div>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
