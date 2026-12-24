<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY is_featured DESC, sort_order ASC, id ASC')->fetchAll();

$pageTitle = 'المتجر';
$activeNav = 'shop';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="متجر أكاديمية القرينتا" class="absolute inset-0 w-full h-full object-cover opacity-35">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('shop'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-16 text-center flex flex-col items-center gap-4">
        <?= render_brush_heading('متجر القرينتا', 'h1', 'text-display-lg-mobile md:text-headline-lg', '320') ?>
        <p class="font-body text-body-lg text-on-stadium-muted max-w-2xl text-pretty">
          الأطقم الرسمية وأدوات التدريب المعتمدة للاعبي الأكاديمية بخصومات حصرية للأعضاء.
        </p>
      </section>
    </div>

    <main class="flex-1 bg-light-surface py-14 px-6">
      <div class="max-w-[1200px] mx-auto flex flex-col gap-10">
        <!-- Category Filter Tabs + Cart Shortcut -->
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div class="flex flex-wrap items-center gap-3">
            <button type="button" data-filter="all" class="shop-tab rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md transition-colors">جميع المنتجات</button>
            <button type="button" data-filter="apparel" class="shop-tab rounded-full bg-light-surface-container text-light-on-surface px-6 py-2 font-headline text-label-md hover:bg-light-surface-container-high transition-colors">الملابس والأطقم</button>
            <button type="button" data-filter="gear" class="shop-tab rounded-full bg-light-surface-container text-light-on-surface px-6 py-2 font-headline text-label-md hover:bg-light-surface-container-high transition-colors">معدات التدريب</button>
          </div>

          <a href="<?= e(url('cart.php')) ?>" class="inline-flex items-center gap-2 rounded-full border border-primary text-primary px-5 py-2 font-headline text-label-md hover:bg-primary hover:text-on-primary transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_cart</span>
            <span>عرض السلة (<span class="cart-badge-count tabular-nums"><?= (int)cart_count() ?></span>)</span>
          </a>
        </div>

        <!-- Product Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
          <?php foreach ($products as $product):
              $pUrl = url('product.php?id=' . (int)$product['id']);
          ?>
            <article data-cat="<?= e($product['category']) ?>" class="shop-item group h-full rounded-xl bg-light-surface border border-light-outline-variant shadow-sm p-4 flex flex-col justify-between gap-4 hover:shadow-md hover:border-primary/40 transition-all">
              <div class="flex flex-col gap-3">
                <a href="<?= e($pUrl) ?>" class="block relative w-full aspect-square rounded-lg bg-light-surface-container-low overflow-hidden flex items-center justify-center p-3">
                  <img src="<?= e(image_url($product['image'], 'assets/images/product-ball.png')) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105">
                  <span class="absolute bottom-2 left-2 rounded-full bg-stadium-dark/80 text-white px-2.5 py-1 font-headline text-[11px] opacity-90 group-hover:bg-primary transition-colors">المقاسات والتفاصيل ←</span>
                </a>
                <div class="flex flex-col gap-1.5">
                  <a href="<?= e($pUrl) ?>" class="font-headline text-title-md text-light-on-surface hover:text-primary transition-colors"><?= e($product['name']) ?></a>
                  <p class="font-body text-body-sm text-light-on-surface-variant line-clamp-2"><?= e($product['description']) ?></p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-headline text-title-md text-primary tabular-nums"><?= e(format_price($product['price'])) ?></span>
                  <?php if ((int)$product['discount_percent'] > 0): ?>
                    <span class="font-label text-label-sm text-light-on-surface-variant bg-light-surface-container px-2 py-0.5 rounded-sm tabular-nums">خصم <?= (int)$product['discount_percent'] ?>%</span>
                  <?php endif; ?>
                  <?php if ((int)$product['stock'] <= 0): ?>
                    <span class="font-label text-label-sm text-error">نفدت الكمية</span>
                  <?php endif; ?>
                </div>
              </div>
              <a href="<?= e($pUrl) ?>" class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-primary text-on-primary px-4 py-2.5 font-headline text-label-md hover:bg-primary-container transition-colors duration-state-change">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">tune</span>
                <span><?= (int)$product['stock'] <= 0 ? 'عرض التفاصيل' : 'اختر المقاس وأضف للسلة' ?></span>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
