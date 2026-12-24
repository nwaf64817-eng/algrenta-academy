<?php
declare(strict_types=1);
/**
 * Dedicated Single-Customer Invoice Print View (Admin)
 * Usage:
 *   admin/invoice.php?order=ORD-4092
 *   admin/invoice.php?inv=1
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/logo.php';

require_admin();

$orderNum = trim((string)($_GET['order'] ?? ''));
$invId = (int)($_GET['inv'] ?? 0);

$typeLabel = 'فاتورة';
$invNo = '';
$dateLabel = '';
$statusLabel = '';
$statusColor = '#5B0E24';
$customerName = '';
$customerPhone = '';
$customerEmail = '';
$customerLocation = '';
$paymentLabel = '';
$items = [];
$totalAmount = 0.0;
$notes = '';

$statusMap = [
    'pending' => ['جديد / قيد المراجعة', '#7D293C'],
    'processing' => ['قيد التجهيز', '#7D293C'],
    'shipped' => ['تم الشحن', '#0E0E10'],
    'delivered' => ['تم التوصيل', '#15803D'],
    'paid' => ['مدفوع', '#15803D'],
    'cancelled' => ['ملغي', '#BA1A1A'],
];
$payLabels = [
    'cod' => 'الدفع عند الاستلام',
    'bank_transfer' => 'تحويل بنكي',
    'card' => 'بطاقة / مدى',
];

if ($orderNum !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
    $stmt->execute([$orderNum]);
    $ord = $stmt->fetch();
    if (!$ord) {
        http_response_code(404);
        exit('الفاتورة غير موجودة.');
    }
    $iStmt = db()->prepare('SELECT product_name, quantity, unit_price, line_total FROM order_items WHERE order_id = ?');
    $iStmt->execute([(int)$ord['id']]);
    foreach ($iStmt->fetchAll() as $oi) {
        $items[] = [
            'name' => (string)$oi['product_name'],
            'qty' => (int)$oi['quantity'],
            'price' => (float)$oi['unit_price'],
            'total' => (float)$oi['line_total'],
        ];
    }
    $typeLabel = 'فاتورة طلب متجر';
    $invNo = (string)$ord['order_number'];
    $dateLabel = format_arabic_date((string)$ord['created_at']);
    [$statusLabel, $statusColor] = $statusMap[$ord['status']] ?? $statusMap['pending'];
    $customerName = (string)$ord['customer_name'];
    $customerPhone = (string)$ord['customer_phone'];
    $customerEmail = (string)($ord['customer_email'] ?? '');
    $customerLocation = trim((string)$ord['shipping_city'] . ($ord['shipping_address'] ? ' — ' . (string)$ord['shipping_address'] : ''));
    $paymentLabel = $payLabels[$ord['payment_method']] ?? (string)$ord['payment_method'];
    $totalAmount = (float)$ord['total_amount'];
    $notes = (string)($ord['notes'] ?? '');
} elseif ($invId > 0) {
    $stmt = db()->prepare('SELECT i.*, u.name AS user_name, u.phone AS user_phone, u.email AS user_email FROM invoices i LEFT JOIN users u ON u.id = i.user_id WHERE i.id = ? LIMIT 1');
    $stmt->execute([$invId]);
    $inv = $stmt->fetch();
    if (!$inv) {
        http_response_code(404);
        exit('الفاتورة غير موجودة.');
    }
    $typeLabel = $inv['invoice_type'] === 'order' ? 'فاتورة طلب متجر' : 'فاتورة اشتراك';
    $invNo = ltrim((string)$inv['invoice_number'], '#');
    $dateLabel = format_arabic_date((string)$inv['issued_at']);
    [$statusLabel, $statusColor] = $statusMap[$inv['status']] ?? $statusMap['pending'];
    $customerName = (string)($inv['user_name'] ?? 'عميل الأكاديمية');
    $customerPhone = (string)($inv['user_phone'] ?? '');
    $customerEmail = (string)($inv['user_email'] ?? '');
    $paymentLabel = 'دفع إلكتروني / تحويل';
    $items[] = [
        'name' => (string)$inv['title'],
        'qty' => 1,
        'price' => (float)$inv['amount'],
        'total' => (float)$inv['amount'],
    ];
    $totalAmount = (float)$inv['amount'];
} else {
    http_response_code(400);
    exit('يرجى تحديد رقم الفاتورة.');
}

$pageTitle = 'فاتورة #' . $invNo;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($pageTitle) ?> — <?= e(setting('site_name', 'أكاديمية القرينتا الرياضية')) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=Tajawal:wght@400;500;700&family=IBM+Plex+Mono:wght@600&display=swap" rel="stylesheet">
  <style>
    @page { size: A4; margin: 12mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #F5F5F7; color: #111113; font-family: 'Tajawal', sans-serif; padding: 24px; }
    .toolbar { max-width: 780px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .btn { border: 0; cursor: pointer; border-radius: 999px; padding: 10px 22px; font-family: 'Cairo', sans-serif; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-primary { background: #5B0E24; color: #fff; }
    .btn-back { background: #0E0E10; color: #fff; }
    .sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #E5E5E7; border-radius: 16px; padding: 36px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    .head { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding-bottom: 20px; border-bottom: 3px solid #5B0E24; flex-wrap: wrap; }
    .brand { display: flex; align-items: center; gap: 14px; }
    .brand-logo { width: 64px; height: 70px; flex-shrink: 0; }
    .brand-title { font-family: 'Cairo', sans-serif; font-size: 22px; font-weight: 800; color: #5B0E24; }
    .muted { color: #5A5558; font-size: 13px; }
    .inv-meta { text-align: left; }
    .inv-type { font-family: 'Cairo', sans-serif; font-size: 20px; font-weight: 800; }
    .inv-no { font-family: 'IBM Plex Mono', monospace; color: #5B0E24; font-weight: 700; font-size: 15px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin: 22px 0; }
    .box { background: #F5F5F7; border: 1px solid #E5E5E7; border-radius: 12px; padding: 14px 16px; }
    .box-label { font-size: 11px; font-weight: 700; color: #5A5558; margin-bottom: 6px; }
    .box-name { font-family: 'Cairo', sans-serif; font-size: 16px; font-weight: 800; }
    .badge { display: inline-block; padding: 4px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #fff; background: <?= e($statusColor) ?>; margin-top: 8px; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
    th { background: #0E0E10; color: #fff; font-family: 'Cairo', sans-serif; padding: 12px 10px; }
    td { padding: 12px 10px; border-bottom: 1px solid #E5E5E7; }
    .total-wrap { display: flex; justify-content: flex-end; margin-top: 18px; }
    .total-box { min-width: 260px; background: #5B0E24; color: #fff; border-radius: 12px; padding: 16px 22px; display: flex; justify-content: space-between; align-items: center; gap: 18px; font-family: 'Cairo', sans-serif; }
    .total-val { font-size: 22px; font-weight: 800; }
    .notes { margin-top: 16px; padding: 12px 14px; border-radius: 10px; background: #F5F5F7; font-size: 13px; }
    .foot { margin-top: 28px; padding-top: 14px; border-top: 1px dashed #D4D4D8; text-align: center; font-size: 12px; color: #5A5558; }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .sheet { border: 0; border-radius: 0; box-shadow: none; padding: 0; max-width: 100%; }
    }
  </style>
</head>
<body>
  <div class="toolbar no-print">
    <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-back">← العودة للطلبات</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">طباعة الفاتورة / حفظ PDF</button>
  </div>

  <main class="sheet">
    <div class="head">
      <div class="brand">
        <div class="brand-logo"><?= render_algrenta_logo('w-full h-full', false) ?></div>
        <div>
          <div class="brand-title"><?= e(setting('site_name', 'أكاديمية القرينتا الرياضية')) ?></div>
          <div class="muted"><?= e(setting('phone', '')) ?> • <?= e(setting('email', '')) ?></div>
        </div>
      </div>
      <div class="inv-meta">
        <div class="inv-type"><?= e($typeLabel) ?></div>
        <div class="inv-no">#<?= e($invNo) ?></div>
        <div class="muted">التاريخ: <?= e($dateLabel) ?></div>
      </div>
    </div>

    <div class="grid">
      <div class="box">
        <div class="box-label">بيانات العميل</div>
        <div class="box-name"><?= e($customerName) ?></div>
        <?php if ($customerPhone !== ''): ?><div class="muted" dir="ltr" style="margin-top:4px;"><?= e($customerPhone) ?></div><?php endif; ?>
        <?php if ($customerEmail !== ''): ?><div class="muted" dir="ltr"><?= e($customerEmail) ?></div><?php endif; ?>
        <?php if ($customerLocation !== ''): ?><div class="muted" style="margin-top:3px;"><?= e($customerLocation) ?></div><?php endif; ?>
      </div>
      <div class="box">
        <div class="box-label">الدفع والحالة</div>
        <div style="font-size:13px;">طريقة الدفع: <strong><?= e($paymentLabel) ?></strong></div>
        <span class="badge"><?= e($statusLabel) ?></span>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width:44px;text-align:center;">#</th>
          <th style="text-align:right;">البيان / المنتج</th>
          <th style="width:72px;text-align:center;">الكمية</th>
          <th style="width:115px;text-align:left;">سعر الوحدة</th>
          <th style="width:115px;text-align:left;">الإجمالي</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $idx => $it): ?>
          <tr>
            <td style="text-align:center;font-family:'IBM Plex Mono',monospace;color:#5A5558;"><?= $idx + 1 ?></td>
            <td style="font-weight:700;"><?= e($it['name']) ?></td>
            <td style="text-align:center;"><?= (int)$it['qty'] ?></td>
            <td style="text-align:left;color:#5A5558;"><?= e(format_price($it['price'])) ?></td>
            <td style="text-align:left;font-weight:700;color:#5B0E24;"><?= e(format_price($it['total'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="total-wrap">
      <div class="total-box">
        <span>الإجمالي النهائي</span>
        <span class="total-val"><?= e(format_price($totalAmount)) ?></span>
      </div>
    </div>

    <?php if ($notes !== ''): ?>
      <div class="notes"><strong>ملاحظات العميل:</strong> <?= e($notes) ?></div>
    <?php endif; ?>

    <div class="foot">
      شكراً لاختياركم <strong><?= e(setting('site_name', 'أكاديمية القرينتا الرياضية')) ?></strong> — هذه الفاتورة خاصة بالعميل الموضح أعلاه فقط.
    </div>
  </main>
</body>
</html>
