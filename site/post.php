<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = db()->prepare('SELECT * FROM posts WHERE slug = ? AND is_published = 1 LIMIT 1');
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    $pageTitle = 'المقال غير موجود';
    require __DIR__ . '/includes/head.php';
    echo '<body class="bg-light-surface text-light-on-surface font-body">';
    require __DIR__ . '/includes/header.php';
    echo '<div class="bg-stadium-dark">';
    render_site_header('blog');
    echo '</div><main class="max-w-xl mx-auto px-6 py-24 text-center flex flex-col items-center gap-4">';
    echo '<h1 class="font-headline text-headline-lg">المقال غير موجود</h1>';
    echo '<a href="' . e(url('blog.php')) . '" class="rounded-full bg-primary text-on-primary px-7 py-3 font-headline text-label-lg">العودة للمدونة</a></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

db()->prepare('UPDATE posts SET views_count = views_count + 1 WHERE id = ?')->execute([(int)$post['id']]);
$relatedStmt = db()->prepare('SELECT title, slug, image, published_at FROM posts WHERE is_published = 1 AND id != ? ORDER BY published_at DESC LIMIT 3');
$relatedStmt->execute([(int)$post['id']]);
$related = $relatedStmt->fetchAll();

$pageTitle = $post['title'];
$pageDescription = $post['excerpt'];
$activeNav = 'blog';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(image_url($post['image'])) ?>" alt="<?= e($post['title']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('blog'); ?>
      <section class="relative z-10 max-w-[900px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <span class="inline-flex rounded-full bg-primary-container text-on-primary-container px-4 py-1 font-headline text-label-sm"><?= e($post['category']) ?></span>
        <h1 class="font-display text-display-lg-mobile md:text-headline-lg text-on-stadium text-balance"><?= e($post['title']) ?></h1>
        <p class="font-body text-body-md text-on-stadium-muted tabular-nums">
          <?= e($post['author_name']) ?> • <?= e(format_arabic_date($post['published_at'])) ?>
        </p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface py-14 px-6">
      <article class="max-w-[820px] mx-auto flex flex-col gap-8">
        <img src="<?= e(image_url($post['image'])) ?>" alt="<?= e($post['title']) ?>" class="w-full h-80 md:h-[420px] object-cover rounded-xl shadow-md">
        <div class="prose max-w-none font-body text-body-lg text-light-on-surface-variant leading-relaxed space-y-5">
          <?= sanitize_rich_html((string)$post['content']) ?>
        </div>
        <div class="pt-6 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-4">
          <a href="<?= e(url('blog.php')) ?>" class="inline-flex items-center gap-2 font-headline text-label-lg text-primary hover:underline">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
            <span>العودة إلى جميع المقالات</span>
          </a>
          <a href="<?= e(url('contact.php?subject=trial')) ?>" class="rounded-full bg-primary text-on-primary px-7 py-2.5 font-headline text-label-md hover:bg-primary-container">احجز حصة تجريبية مجانية</a>
        </div>
      </article>

      <?php if (!empty($related)): ?>
        <section class="max-w-[1200px] mx-auto mt-16 pt-12 border-t border-light-outline-variant">
          <h2 class="font-headline text-headline-md text-light-on-surface mb-6">مقالات ذات صلة</h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($related as $r): ?>
              <a href="<?= e(url('post.php?slug=' . urlencode($r['slug']))) ?>" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden hover:border-primary transition-colors">
                <img src="<?= e(image_url($r['image'])) ?>" alt="<?= e($r['title']) ?>" class="w-full h-44 object-cover">
                <div class="p-4 flex flex-col gap-1.5">
                  <span class="font-body text-label-sm text-light-on-surface-variant tabular-nums"><?= e(format_arabic_date($r['published_at'])) ?></span>
                  <h3 class="font-headline text-title-md text-light-on-surface"><?= e($r['title']) ?></h3>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
