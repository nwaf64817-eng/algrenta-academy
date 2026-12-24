<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? 'status');
    if ($id > 0) {
        if ($action === 'delete') {
            db()->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
            set_flash('success', 'تم حذف الطلب بنجاح.');
        } else {
            $status = (string)($_POST['status'] ?? 'pending');
            $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
            if (in_array($status, $allowed, true)) {
                db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
                set_flash('success', 'تم تحديث حالة الطلب بنجاح.');
            }
        }
    }
    redirect('admin/orders.php');
}

$filterStatus = (string)($_GET['status'] ?? '');
$params = [];
$where = '';
if (in_array($filterStatus, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
    $where = 'WHERE status = ?';
    $params[] = $filterStatus;
}
$stmt = db()->prepare("SELECT * FROM orders $where ORDER BY id DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();
$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');

$statusLabels = [
    'pending' => 'جديد',
    'processing' => 'قيد التجهيز',
    'shipped' => 'تم الشحن',
    'delivered' => 'تم التوصيل',
    'cancelled' => 'ملغي',
];
$payLabels = [
    'cod' => 'عند الاستلام',
    'bank_transfer' => 'تحويل بنكي',
    'card' => 'بطاقة / مدى',
];

render_admin_header('orders', 'طلبات متجر الأكاديمية');
?>
        <div class="flex flex-wrap items-center gap-2">
          <a href="<?= e(url('admin/orders.php')) ?>" class="rounded-full px-5 py-2 font-headline text-label-md <?= $filterStatus === '' ? 'bg-primary text-on-primary' : 'bg-light-surface border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container' ?>">الكل</a>
          <?php foreach ($statusLabels as $k => $v): ?>
            <a href="<?= e(url('admin/orders.php?status=' . $k)) ?>" class="rounded-full px-5 py-2 font-headline text-label-md <?= $filterStatus === $k ? 'bg-primary text-on-primary' : 'bg-light-surface border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container' ?>"><?= e($v) ?></a>
          <?php endforeach; ?>
        </div>

        <section class="flex flex-col gap-4">
          <?php if (empty($orders)): ?>
            <div class="rounded-lg bg-light-surface border border-light-outline-variant p-12 text-center text-light-on-surface-variant">لا توجد طلبات مسجلة حتى الآن.</div>
          <?php endif; ?>
          <?php foreach ($orders as $ord):
              $itemsStmt->execute([(int)$ord['id']]);
              $ordItems = $itemsStmt->fetchAll();
          ?>
            <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4">
              <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-light-outline-variant">
                <div>
                  <h2 class="font-headline text-title-md text-light-on-surface">
                    طلب <span class="font-mono text-primary tabular-nums">#<?= e($ord['order_number']) ?></span> — <?= e($ord['customer_name']) ?>
                  </h2>
                  <p class="font-body text-body-sm text-light-on-surface-variant">
                    <span dir="ltr" class="tabular-nums"><?= e($ord['customer_phone']) ?></span> • <?= e($ord['shipping_city']) ?><?= $ord['shipping_address'] ? ' — ' . e($ord['shipping_address']) : '' ?> • <?= e($payLabels[$ord['payment_method']] ?? $ord['payment_method']) ?>
                  </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                  <span class="font-headline text-title-md text-primary tabular-nums"><?= e(format_price($ord['total_amount'])) ?></span>
                  <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="id" value="<?= (int)$ord['id'] ?>">
                    <select name="status" onchange="this.form.submit()" class="rounded-full border-light-outline px-4 py-1.5 font-label text-label-sm">
                      <?php foreach ($statusLabels as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= $ord['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                  <a href="<?= e(url('admin/invoice.php?order=' . urlencode((string)$ord['order_number']))) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-primary text-on-primary hover:bg-primary-container px-4 py-1.5 font-headline text-label-sm">فاتورة الزبون</a>
                  <form method="POST" onsubmit="return confirm('هل تريد حذف هذا الطلب؟');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$ord['id'] ?>">
                    <button type="submit" class="rounded-full bg-light-surface-container hover:bg-error hover:text-on-error px-3 py-1.5 font-label text-label-sm transition-colors">حذف</button>
                  </form>
                </div>
              </div>
              <div class="flex flex-col gap-2">
                <?php foreach ($ordItems as $oi): ?>
                  <div class="flex items-center justify-between font-body text-body-sm">
                    <span><?= e($oi['product_name']) ?> × <strong class="tabular-nums"><?= (int)$oi['quantity'] ?></strong></span>
                    <span class="tabular-nums text-light-on-surface-variant"><?= e(format_price($oi['line_total'])) ?></span>
                  </div>
                <?php endforeach; ?>
                <?php if ($ord['notes']): ?>
                  <p class="text-label-sm text-light-on-surface-variant pt-2 border-t border-light-outline-variant">ملاحظات العميل: <?= e($ord['notes']) ?></p>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
