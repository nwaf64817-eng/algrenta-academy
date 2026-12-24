<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    set_flash('error', 'المنتج غير موجود.');
    redirect('shop.php');
}

$opts = product_options($product);
$otherStmt = db()->prepare('SELECT * FROM products WHERE is_active = 1 AND id <> ? ORDER BY is_featured DESC, sort_order ASC, id ASC LIMIT 4');
$otherStmt->execute([$id]);
$related = $otherStmt->fetchAll();

$stock = max(0, (int)$product['stock']);
$pageTitle = $product['name'] . ' — متجر القرينتا';
$activeNav = 'shop';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-25">
      <div class="absolute inset-0 bg-stadium-dark/85"></div>
      <?php render_site_header('shop'); ?>
      <div class="relative z-10 max-w-[1200px] mx-auto px-6 py-6 flex flex-wrap items-center gap-2 text-label-sm text-on-stadium-muted">
        <a href="<?= e(url('')) ?>" class="hover:text-white">الرئيسية</a>
        <span>/</span>
        <a href="<?= e(url('shop.php')) ?>" class="hover:text-white">متجر القرينتا</a>
        <span>/</span>
        <span class="text-white font-headline"><?= e($product['name']) ?></span>
      </div>
    </div>

    <main class="flex-1 bg-light-surface py-12 px-6">
      <div class="max-w-[1200px] mx-auto space-y-14">
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          <!-- Product Image -->
          <div class="lg:col-span-6 rounded-2xl bg-light-surface-container-low border border-light-outline-variant p-8 flex items-center justify-center relative aspect-square shadow-sm">
            <?php if ((int)$product['discount_percent'] > 0): ?>
              <span class="absolute top-4 right-4 rounded-full bg-primary text-on-primary px-3.5 py-1 font-headline text-label-sm tabular-nums shadow">خصم <?= (int)$product['discount_percent'] ?>%</span>
            <?php endif; ?>
            <img src="<?= e(image_url((string)$product['image'], 'assets/images/product-ball.png')) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-contain">
          </div>

          <!-- Product Details & Variant Picker -->
          <div class="lg:col-span-6 space-y-6">
            <div class="space-y-3">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-light-surface-container px-3 py-1 font-headline text-label-sm text-primary">
                  <?= $product['category'] === 'apparel' ? 'الملابس والأطقم' : 'معدات التدريب' ?>
                </span>
                <?php if ($stock > 0): ?>
                  <span class="inline-flex items-center gap-1 rounded-full bg-success/15 text-success px-3 py-1 font-headline text-label-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                    <span>متوفر في المخزون (<?= $stock ?>)</span>
                  </span>
                <?php else: ?>
                  <span class="rounded-full bg-error/15 text-error px-3 py-1 font-headline text-label-sm">نفدت الكمية</span>
                <?php endif; ?>
              </div>

              <h1 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface"><?= e($product['name']) ?></h1>

              <div class="flex items-baseline gap-3">
                <span class="font-headline text-headline-lg text-primary tabular-nums"><?= e(format_price($product['price'])) ?></span>
                <?php if (!empty($product['original_price']) && (float)$product['original_price'] > (float)$product['price']): ?>
                  <span class="font-body text-title-md text-light-on-surface-variant line-through tabular-nums"><?= e(format_price($product['original_price'])) ?></span>
                <?php endif; ?>
              </div>

              <p class="font-body text-body-lg text-light-on-surface-variant leading-relaxed">
                <?= e((string)$product['description']) ?>
              </p>
            </div>

            <!-- Interactive Options -->
            <form id="product-order-form" class="space-y-5 pt-4 border-t border-light-outline-variant">
              <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                  <span class="font-headline text-label-lg text-light-on-surface"><?= e($opts['size_label']) ?>:</span>
                  <span id="chosen-size-lbl" class="font-headline text-label-md text-primary"><?= e($opts['default_size']) ?></span>
                </div>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($opts['sizes'] as $sz): ?>
                    <label class="cursor-pointer">
                      <input type="radio" name="size" value="<?= e($sz) ?>" <?= $sz === $opts['default_size'] ? 'checked' : '' ?> class="sr-only peer">
                      <span class="block rounded-full border border-light-outline bg-white px-4 py-2 font-headline text-label-md text-light-on-surface transition-all peer-checked:bg-primary peer-checked:border-primary peer-checked:text-white hover:border-primary"><?= e($sz) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                  <span class="font-headline text-label-lg text-light-on-surface"><?= e($opts['color_label']) ?>:</span>
                  <span id="chosen-color-lbl" class="font-headline text-label-md text-primary"><?= e($opts['default_color']) ?></span>
                </div>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($opts['colors'] as $cl): ?>
                    <label class="cursor-pointer">
                      <input type="radio" name="color" value="<?= e($cl) ?>" <?= $cl === $opts['default_color'] ? 'checked' : '' ?> class="sr-only peer">
                      <span class="block rounded-full border border-light-outline bg-white px-4 py-2 font-headline text-label-md text-light-on-surface transition-all peer-checked:bg-stadium-dark peer-checked:border-stadium-dark peer-checked:text-white hover:border-stadium-dark"><?= e($cl) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-4 pt-2">
                <div class="inline-flex items-center rounded-full border border-light-outline bg-white overflow-hidden">
                  <button type="button" id="qty-minus" class="w-11 h-11 font-headline text-title-lg hover:bg-light-surface-container">−</button>
                  <input id="qty-input" type="number" name="quantity" min="1" max="<?= max(1, min(99, $stock)) ?>" value="1" class="w-14 text-center font-mono text-title-md border-0 focus:ring-0">
                  <button type="button" id="qty-plus" class="w-11 h-11 font-headline text-title-lg hover:bg-light-surface-container">+</button>
                </div>

                <button type="submit" id="add-variant-btn" <?= $stock <= 0 ? 'disabled' : '' ?> class="btn-sheen flex-1 min-w-[200px] inline-flex items-center justify-center gap-2 rounded-full bg-primary text-on-primary px-7 py-3.5 font-headline text-label-lg hover:bg-primary-container transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                  <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_cart</span>
                  <span id="add-variant-label"><?= $stock <= 0 ? 'غير متوفر' : ('أضف إلى السلة — ' . format_price($product['price'])) ?></span>
                </button>
              </div>
            </form>

            <!-- Quick Highlights -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-light-outline-variant text-label-sm">
              <div class="rounded-xl bg-light-surface-container-low p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary">verified</span><span>أصلي ومعتمد من الأكاديمية</span></div>
              <div class="rounded-xl bg-light-surface-container-low p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary">swap_horiz</span><span>استبدال المقاس خلال 7 أيام</span></div>
              <div class="rounded-xl bg-light-surface-container-low p-3 flex items-center gap-2"><span class="material-symbols-outlined text-primary">local_shipping</span><span>توصيل أو استلام من جدة</span></div>
            </div>
          </div>
        </section>

        <?php if (!empty($related)): ?>
        <section class="space-y-6 pt-6 border-t border-light-outline-variant">
          <div class="flex items-center justify-between">
            <h2 class="font-headline text-headline-sm text-light-on-surface">منتجات أخرى قد تعجبك</h2>
            <a href="<?= e(url('shop.php')) ?>" class="font-headline text-label-md text-primary hover:underline">عرض كل المتجر ←</a>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            <?php foreach ($related as $rp): ?>
              <article class="card-athletic rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-4 flex flex-col justify-between gap-3">
                <a href="<?= e(url('product.php?id=' . (int)$rp['id'])) ?>" class="block space-y-3">
                  <div class="aspect-square rounded-md bg-light-surface-container-low p-3 flex items-center justify-center">
                    <img src="<?= e(image_url((string)$rp['image'], 'assets/images/product-ball.png')) ?>" alt="<?= e($rp['name']) ?>" class="w-full h-full object-contain">
                  </div>
                  <h3 class="font-headline text-title-md text-light-on-surface hover:text-primary"><?= e($rp['name']) ?></h3>
                  <div class="font-headline text-primary tabular-nums"><?= e(format_price($rp['price'])) ?></div>
                </a>
                <a href="<?= e(url('product.php?id=' . (int)$rp['id'])) ?>" class="w-full text-center rounded-full bg-light-surface-container hover:bg-primary hover:text-white py-2 font-headline text-label-sm transition-colors">عرض التفاصيل والمقاسات</a>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </main>

    <script>
    (function () {
      var unitPrice = <?= json_encode((float)$product['price']) ?>;
      var currency = <?= json_encode((string)setting('currency', 'ر.س')) ?>;
      var maxStock = <?= (int)max(1, min(99, $stock)) ?>;
      var productId = <?= (int)$product['id'] ?>;
      var qtyEl = document.getElementById('qty-input');
      var btnLbl = document.getElementById('add-variant-label');
      var sizeLbl = document.getElementById('chosen-size-lbl');
      var colorLbl = document.getElementById('chosen-color-lbl');
      var form = document.getElementById('product-order-form');
      var btn = document.getElementById('add-variant-btn');

      function updateTotal() {
        var q = Math.max(1, Math.min(maxStock, parseInt(qtyEl.value || '1', 10) || 1));
        qtyEl.value = q;
        if (btnLbl && !btn.disabled) {
          btnLbl.textContent = 'أضف إلى السلة — ' + (unitPrice * q).toLocaleString('en-US') + ' ' + currency;
        }
      }
      document.getElementById('qty-minus').addEventListener('click', function () { qtyEl.value = Math.max(1, (parseInt(qtyEl.value, 10) || 1) - 1); updateTotal(); });
      document.getElementById('qty-plus').addEventListener('click', function () { qtyEl.value = Math.min(maxStock, (parseInt(qtyEl.value, 10) || 1) + 1); updateTotal(); });
      qtyEl.addEventListener('change', updateTotal);

      form.querySelectorAll('input[name="size"]').forEach(function (el) {
        el.addEventListener('change', function () { sizeLbl.textContent = el.value; });
      });
      form.querySelectorAll('input[name="color"]').forEach(function (el) {
        el.addEventListener('change', function () { colorLbl.textContent = el.value; });
      });

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (btn.disabled) return;
        var fd = new FormData(form);
        var cfg = window.APP_CONFIG || { csrfToken: '', cartApi: '/api/cart.php' };
        btn.disabled = true;
        fetch(cfg.cartApi, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrfToken },
          body: JSON.stringify({
            action: 'add',
            product_id: productId,
            quantity: parseInt(fd.get('quantity') || '1', 10) || 1,
            size: String(fd.get('size') || ''),
            color: String(fd.get('color') || '')
          })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data.ok) {
              document.querySelectorAll('#cart-badge, .cart-badge-count').forEach(function (b) { b.textContent = String(data.count); });
              if (window.showToast) window.showToast(data.message || 'تمت الإضافة إلى السلة', 'success');
              btnLbl.textContent = '✓ تمت الإضافة إلى السلة';
              setTimeout(function () { btn.disabled = false; updateTotal(); }, 1300);
            } else {
              if (window.showToast) window.showToast(data.message || 'تعذرت الإضافة', 'error');
              btn.disabled = false;
            }
          })
          .catch(function () {
            if (window.showToast) window.showToast('حدث خطأ في الاتصال', 'error');
            btn.disabled = false;
          });
      });
    })();
    </script>

    <?php require __DIR__ . '/includes/footer.php'; ?>
