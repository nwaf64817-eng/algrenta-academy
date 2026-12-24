<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/logo.php';

$user = current_user();
$orderSuccess = null;
$errorMsg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مجدداً.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        start_app_session();
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        if ($action === 'update_qty') {
            $ck = trim((string)($_POST['cart_key'] ?? (string)(int)($_POST['product_id'] ?? 0)));
            $qty = (int)($_POST['quantity'] ?? 1);
            if ($ck !== '' && isset($_SESSION['cart'][$ck])) {
                $norm = cart_entry_normalize($ck, $_SESSION['cart'][$ck]);
                if (!$norm || $qty <= 0) {
                    unset($_SESSION['cart'][$ck]);
                } else {
                    $stStmt = db()->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
                    $stStmt->execute([$norm['product_id']]);
                    $avail = (int)$stStmt->fetchColumn();
                    if ($avail <= 0) {
                        unset($_SESSION['cart'][$ck]);
                        set_flash('error', 'المنتج غير متوفر في المخزون حالياً.');
                    } else {
                        $finalQty = min(99, min($avail, $qty));
                        if ($norm['size'] !== '' || $norm['color'] !== '') {
                            $_SESSION['cart'][$ck] = [
                                'product_id' => $norm['product_id'],
                                'qty' => $finalQty,
                                'size' => $norm['size'],
                                'color' => $norm['color'],
                            ];
                        } else {
                            $_SESSION['cart'][$ck] = $finalQty;
                        }
                    }
                }
            }
            redirect('cart.php');
        } elseif ($action === 'remove') {
            $ck = trim((string)($_POST['cart_key'] ?? (string)(int)($_POST['product_id'] ?? 0)));
            unset($_SESSION['cart'][$ck]);
            redirect('cart.php');
        } elseif ($action === 'clear') {
            $_SESSION['cart'] = [];
            redirect('cart.php');
        } elseif ($action === 'checkout') {
            $cart = cart_details();
            $customerName = trim((string)($_POST['customer_name'] ?? ''));
            $customerEmail = trim((string)($_POST['customer_email'] ?? ''));
            $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
            $shippingCity = trim((string)($_POST['shipping_city'] ?? 'جدة'));
            $shippingAddress = trim((string)($_POST['shipping_address'] ?? ''));
            $paymentMethod = (string)($_POST['payment_method'] ?? 'cod');
            $notes = trim((string)($_POST['notes'] ?? ''));

            if (empty($cart['items'])) {
                $errorMsg = 'سلة التسوق فارغة حالياً.';
            } elseif ($customerName === '' || $customerPhone === '') {
                $errorMsg = 'يرجى إدخال الاسم الكامل ورقم الجوال لإتمام الطلب.';
            } elseif ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                $errorMsg = 'يرجى إدخال بريد إلكتروني صحيح.';
            } else {
                if (!in_array($paymentMethod, ['cod', 'bank_transfer', 'card'], true)) {
                    $paymentMethod = 'cod';
                }
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $orderNumber = 'ORD-' . date('ymd') . '-' . random_int(100, 999);
                    $stmt = $pdo->prepare(
                        'INSERT INTO orders (order_number, user_id, customer_name, customer_email, customer_phone, shipping_city, shipping_address, payment_method, total_amount, status, notes)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $orderNumber,
                        $user ? (int)$user['id'] : null,
                        $customerName,
                        $customerEmail,
                        $customerPhone,
                        $shippingCity,
                        $shippingAddress,
                        $paymentMethod,
                        $cart['subtotal'],
                        'pending',
                        $notes,
                    ]);
                    $orderId = (int)$pdo->lastInsertId();

                    $itemStmt = $pdo->prepare(
                        'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stockCheck = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
                    $stockStmt = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?');
                    $summaryNames = [];

                    foreach ($cart['items'] as $ci) {
                        $stockCheck->execute([(int)$ci['id']]);
                        $avail = (int)$stockCheck->fetchColumn();
                        if ($avail < (int)$ci['qty']) {
                            throw new RuntimeException('الكمية المطلوبة غير متوفرة حالياً للمنتج: ' . $ci['name']);
                        }
                        $fullItemName = $ci['name'] . (!empty($ci['variant_label']) ? ' (' . $ci['variant_label'] . ')' : '');
                        $itemStmt->execute([
                            $orderId,
                            (int)$ci['id'],
                            $fullItemName,
                            (float)$ci['price'],
                            (int)$ci['qty'],
                            (float)$ci['line_total'],
                        ]);
                        $stockStmt->execute([(int)$ci['qty'], (int)$ci['id']]);
                        $summaryNames[] = $fullItemName . ($ci['qty'] > 1 ? ' ×' . $ci['qty'] : '');
                    }

                    // Also record an invoice for logged-in player portal
                    if ($user) {
                        $invStmt = $pdo->prepare(
                            'INSERT INTO invoices (invoice_number, user_id, title, amount, issued_at, status, invoice_type)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $invStmt->execute([
                            '#' . $orderNumber,
                            (int)$user['id'],
                            mb_substr(implode(' + ', $summaryNames), 0, 190, 'UTF-8'),
                            $cart['subtotal'],
                            date('Y-m-d'),
                            'pending',
                            'order',
                        ]);
                    }

                    $pdo->commit();
                    $_SESSION['cart'] = [];
                    $orderSuccess = [
                        'order_number' => $orderNumber,
                        'total' => $cart['subtotal'],
                        'customer_name' => $customerName,
                    ];
                } catch (RuntimeException $e) {
                    $pdo->rollBack();
                    $errorMsg = $e->getMessage();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    error_log('Checkout failed: ' . $e->getMessage());
                    $errorMsg = 'حدث خطأ أثناء حفظ الطلب، يرجى المحاولة مرة أخرى.';
                }
            }
        }
    }
}

$cart = cart_details();
$pageTitle = 'سلة التسوق وإتمام الطلب';
$activeNav = 'shop';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-light-surface-container-low text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="flex flex-col min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="relative w-full bg-stadium-dark overflow-hidden">
      <img src="<?= e(asset('images/stadium-night.png')) ?>" alt="سلة التسوق" class="absolute inset-0 w-full h-full object-cover opacity-30">
      <div class="absolute inset-0 bg-stadium-dark/80"></div>
      <?php render_site_header('shop'); ?>
      <section class="relative z-10 max-w-[1200px] mx-auto px-6 py-12 text-center flex flex-col items-center gap-3">
        <?= render_brush_heading('سلة التسوق', 'h1', 'text-display-lg-mobile md:text-headline-lg', '280') ?>
      </section>
    </div>

    <main class="flex-1 py-12 px-6">
      <div class="max-w-[1200px] mx-auto">
        <?php if ($orderSuccess): ?>
          <div class="max-w-xl mx-auto rounded-xl bg-light-surface border border-light-outline-variant shadow-sm p-10 text-center flex flex-col items-center gap-4">
            <span class="w-16 h-16 rounded-full bg-success text-on-success flex items-center justify-center">
              <span class="material-symbols-outlined text-headline-lg" aria-hidden="true">check_circle</span>
            </span>
            <h2 class="font-headline text-headline-md text-light-on-surface">تم تسجيل طلبك بنجاح!</h2>
            <p class="font-body text-body-md text-light-on-surface-variant">
              شكراً لك <strong><?= e($orderSuccess['customer_name']) ?></strong>. رقم طلبك هو:
            </p>
            <div class="rounded-lg bg-light-surface-container-low px-6 py-3 font-mono text-title-lg text-primary tabular-nums">
              <?= e($orderSuccess['order_number']) ?>
            </div>
            <p class="font-body text-body-md text-light-on-surface-variant">
              الإجمالي: <strong class="text-light-on-surface tabular-nums"><?= e(format_price($orderSuccess['total'])) ?></strong> — سنتواصل معك هاتفياً لتأكيد التوصيل.
            </p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
              <a href="<?= e(url('shop.php')) ?>" class="rounded-full bg-primary text-on-primary px-7 py-3 font-headline text-label-md hover:bg-primary-container">العودة للمتجر</a>
              <?php if ($user): ?>
                <a href="<?= e(url('portal/#billing')) ?>" class="rounded-full border border-light-outline text-light-on-surface px-7 py-3 font-headline text-label-md hover:bg-light-surface-container">متابعة الطلب في حسابي</a>
              <?php endif; ?>
            </div>
          </div>
        <?php elseif (empty($cart['items'])): ?>
          <div class="max-w-xl mx-auto rounded-xl bg-light-surface border border-light-outline-variant shadow-sm p-12 text-center flex flex-col items-center gap-4">
            <span class="w-16 h-16 rounded-full bg-light-surface-container text-light-on-surface-variant flex items-center justify-center">
              <span class="material-symbols-outlined text-headline-lg" aria-hidden="true">shopping_cart</span>
            </span>
            <h2 class="font-headline text-headline-md text-light-on-surface">سلة التسوق فارغة</h2>
            <p class="font-body text-body-md text-light-on-surface-variant">تصفح متجر أكاديمية القرينتا واختر أطقم التدريب والمعدات المناسبة لك.</p>
            <a href="<?= e(url('shop.php')) ?>" class="rounded-full bg-primary text-on-primary px-8 py-3 font-headline text-label-lg hover:bg-primary-container">تصفح المتجر</a>
          </div>
        <?php else: ?>
          <?php if ($errorMsg !== ''): ?>
            <div class="mb-6 rounded-lg bg-error text-on-error px-5 py-3 font-headline text-label-md"><?= e($errorMsg) ?></div>
          <?php endif; ?>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Cart Items -->
            <div class="lg:col-span-7 rounded-xl bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
              <div class="p-6 border-b border-light-outline-variant flex items-center justify-between">
                <h2 class="font-headline text-title-lg text-light-on-surface">المنتجات المختارة (<?= (int)$cart['count'] ?>)</h2>
                <form method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="clear">
                  <button type="submit" class="font-label text-label-sm text-error hover:underline">تفريغ السلة</button>
                </form>
              </div>
              <div class="divide-y divide-light-outline-variant">
                <?php foreach ($cart['items'] as $ci): ?>
                  <div class="p-5 flex flex-wrap sm:flex-nowrap items-center gap-4">
                    <div class="w-20 h-20 rounded-md bg-light-surface-container-low p-2 flex items-center justify-center shrink-0">
                      <img src="<?= e(image_url($ci['image'])) ?>" alt="<?= e($ci['name']) ?>" class="w-full h-full object-contain">
                    </div>
                    <div class="flex-1 min-w-[160px]">
                      <a href="<?= e(url('product.php?id=' . (int)$ci['id'])) ?>" class="font-headline text-title-md text-light-on-surface hover:text-primary"><?= e($ci['name']) ?></a>
                      <?php if (!empty($ci['variant_label'])): ?>
                        <div class="mt-1"><span class="inline-block rounded-full bg-light-surface-container px-2.5 py-0.5 text-[11px] font-headline text-light-on-surface-variant"><?= e($ci['variant_label']) ?></span></div>
                      <?php endif; ?>
                      <span class="block mt-0.5 font-body text-body-sm text-primary tabular-nums"><?= e(format_price($ci['price'])) ?> للقطعة</span>
                    </div>
                    <form method="POST" class="flex items-center gap-2">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_qty">
                      <input type="hidden" name="cart_key" value="<?= e($ci['cart_key']) ?>">
                      <input type="hidden" name="product_id" value="<?= (int)$ci['id'] ?>">
                      <input type="number" name="quantity" min="1" max="<?= max(1, min(99, (int)$ci['stock'])) ?>" value="<?= (int)$ci['qty'] ?>" class="w-16 rounded-full border-light-outline text-center font-mono text-body-md py-1.5">
                      <button type="submit" class="rounded-full bg-light-surface-container px-3 py-1.5 font-label text-label-sm hover:bg-light-surface-container-high">تحديث</button>
                    </form>
                    <div class="font-headline text-title-md text-light-on-surface tabular-nums min-w-[85px] text-left">
                      <?= e(format_price($ci['line_total'])) ?>
                    </div>
                    <form method="POST">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="cart_key" value="<?= e($ci['cart_key']) ?>">
                      <input type="hidden" name="product_id" value="<?= (int)$ci['id'] ?>">
                      <button type="submit" aria-label="حذف" class="w-8 h-8 rounded-full text-light-on-surface-variant hover:bg-light-surface-container hover:text-error flex items-center justify-center">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">delete</span>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="p-6 bg-light-surface-container-low border-t border-light-outline-variant flex items-center justify-between">
                <span class="font-headline text-title-md text-light-on-surface">الإجمالي الكلي</span>
                <span class="font-headline text-headline-md text-primary tabular-nums"><?= e(format_price($cart['subtotal'])) ?></span>
              </div>
            </div>

            <!-- Checkout Form -->
            <div class="lg:col-span-5 rounded-xl bg-primary-container text-on-primary-container p-7 shadow-md flex flex-col gap-5">
              <div>
                <h2 class="font-headline text-headline-md">إتمام الطلب</h2>
                <p class="font-body text-body-sm text-on-primary-container/90">أدخل بيانات التوصيل لتأكيد طلبك من متجر الأكاديمية.</p>
              </div>
              <form method="POST" class="flex flex-col gap-3.5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="checkout">
                <input type="text" name="customer_name" required value="<?= e($user['name'] ?? '') ?>" placeholder="الاسم الكامل" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
                <input type="email" name="customer_email" value="<?= e($user['email'] ?? '') ?>" placeholder="البريد الإلكتروني" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
                <input type="tel" name="customer_phone" required value="<?= e($user['phone'] ?? '') ?>" placeholder="رقم الجوال" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
                <select name="shipping_city" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
                  <option value="الرياض">الرياض</option>
                  <option value="جدة">جدة</option>
                  <option value="الدمام">الدمام</option>
                  <option value="الخبر">الخبر</option>
                  <option value="مكة المكرمة">مكة المكرمة</option>
                  <option value="أخرى">مدينة أخرى</option>
                </select>
                <input type="text" name="shipping_address" placeholder="الحي والشارع أو الاستلام من الفرع" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
                <select name="payment_method" class="w-full rounded-full bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
                  <option value="cod">الدفع عند الاستلام / بالفرع</option>
                  <option value="bank_transfer">تحويل بنكي</option>
                  <option value="card">مدى / بطاقة ائتمانية</option>
                </select>
                <textarea name="notes" rows="2" placeholder="ملاحظات إضافية (المقاس، وقت التوصيل...)" class="w-full rounded-lg bg-light-surface border-0 px-5 py-3 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark"></textarea>
                <button type="submit" class="w-full rounded-full bg-stadium-dark text-on-stadium px-6 py-3.5 font-headline text-label-lg hover:bg-stadium-surface transition-colors">
                  تأكيد الطلب — <?= e(format_price($cart['subtotal'])) ?>
                </button>
              </form>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
