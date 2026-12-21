<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();
$totalPlayers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'player'")->fetchColumn();
$enrolledSum = (int)$pdo->query('SELECT COALESCE(SUM(enrolled_count), 0) FROM programs WHERE is_active = 1')->fetchColumn();
$displayPlayers = max($totalPlayers, $enrolledSum);

$ordersRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$invRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE status = 'paid' AND invoice_type = 'subscription'")->fetchColumn();
$totalRevenue = $ordersRevenue + $invRevenue;

$totalTrials = (int)$pdo->query('SELECT COUNT(*) FROM trial_bookings')->fetchColumn();
$pendingTrials = (int)$pdo->query("SELECT COUNT(*) FROM trial_bookings WHERE status = 'pending'")->fetchColumn();
$newOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','processing')")->fetchColumn();

$recentTrials = $pdo->query(
    'SELECT tb.*, p.title AS program_title, p.age_range, b.name AS branch_name
     FROM trial_bookings tb
     LEFT JOIN programs p ON p.id = tb.program_id
     LEFT JOIN branches b ON b.id = tb.branch_id
     ORDER BY tb.id DESC LIMIT 6'
)->fetchAll();

$programs = $pdo->query('SELECT title, age_range, capacity, enrolled_count FROM programs WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 4')->fetchAll();

$recentOrders = $pdo->query(
    'SELECT o.*, (SELECT GROUP_CONCAT(product_name SEPARATOR " + ") FROM order_items oi WHERE oi.order_id = o.id) AS items_summary
     FROM orders o ORDER BY o.id DESC LIMIT 4'
)->fetchAll();

render_admin_header('overview', 'نظرة عامة على الأكاديمية');
?>
        <!-- KPI Cards Row -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-md text-light-on-surface-variant">اللاعبون النشطون</span>
              <span class="w-10 h-10 rounded-full bg-light-surface-container text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">groups</span>
              </span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= number_format($displayPlayers) ?></span>
              <span class="font-label text-label-sm text-success tabular-nums">جميع البرامج</span>
            </div>
          </article>

          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-md text-light-on-surface-variant">إجمالي الإيرادات</span>
              <span class="w-10 h-10 rounded-full bg-light-surface-container text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">payments</span>
              </span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e(format_price($totalRevenue)) ?></span>
              <span class="font-label text-label-sm text-success tabular-nums">محدث لحظياً</span>
            </div>
          </article>

          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-md text-light-on-surface-variant">حجوزات الحصص التجريبية</span>
              <span class="w-10 h-10 rounded-full bg-light-surface-container text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">event_available</span>
              </span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= $totalTrials ?></span>
              <span class="font-label text-label-sm text-primary tabular-nums"><?= $pendingTrials ?> بانتظار التأكيد</span>
            </div>
          </article>

          <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
              <span class="font-label text-label-md text-light-on-surface-variant">طلبات المتجر الجديدة</span>
              <span class="w-10 h-10 rounded-full bg-light-surface-container text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">local_shipping</span>
              </span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= $newOrdersCount ?></span>
              <span class="font-label text-label-sm text-light-on-surface-variant">جاهزة للتجهيز</span>
            </div>
          </article>
        </section>

        <!-- Main Grid: Trial Bookings Table + Program Occupancy & Orders -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div class="xl:col-span-8 rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
            <div class="p-6 border-b border-light-outline-variant flex items-center justify-between gap-4">
              <div>
                <h2 class="font-headline text-title-lg text-light-on-surface">طلبات الحصص التجريبية الأخيرة</h2>
                <p class="font-body text-body-sm text-light-on-surface-variant">تأكيد ومراجعة طلبات الانضمام الجديدة</p>
              </div>
              <a href="<?= e(url('admin/trials.php')) ?>" class="rounded-full bg-light-surface-container text-light-on-surface px-4 py-2 font-headline text-label-md hover:bg-light-surface-container-high">عرض الكل</a>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-right border-collapse">
                <thead class="bg-light-surface-container-low font-headline text-label-md text-light-on-surface-variant">
                  <tr>
                    <th class="py-3.5 px-5">اللاعب</th>
                    <th class="py-3.5 px-5">البرنامج</th>
                    <th class="py-3.5 px-5">الفرع</th>
                    <th class="py-3.5 px-5">الحالة</th>
                    <th class="py-3.5 px-5">الإجراء</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant font-body text-body-md">
                  <?php if (empty($recentTrials)): ?>
                    <tr><td colspan="5" class="py-8 text-center text-light-on-surface-variant">لا توجد طلبات حتى الآن.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($recentTrials as $tr): ?>
                    <tr>
                      <td class="py-4 px-5 font-headline text-light-on-surface"><?= e($tr['name']) ?></td>
                      <td class="py-4 px-5 text-light-on-surface-variant"><?= e($tr['program_title'] ?: $tr['subject']) ?></td>
                      <td class="py-4 px-5 text-light-on-surface-variant"><?= e($tr['branch_name'] ?: 'غير محدد') ?></td>
                      <td class="py-4 px-5">
                        <?php if ($tr['status'] === 'confirmed' || $tr['status'] === 'completed'): ?>
                          <span class="status-badge inline-flex rounded-full bg-success text-on-success px-3 py-1 font-label text-label-sm">مؤكد</span>
                        <?php elseif ($tr['status'] === 'cancelled'): ?>
                          <span class="status-badge inline-flex rounded-full bg-error text-on-error px-3 py-1 font-label text-label-sm">ملغي</span>
                        <?php else: ?>
                          <span class="status-badge inline-flex rounded-full bg-light-surface-container px-3 py-1 font-label text-label-sm text-primary">قيد المراجعة</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-4 px-5">
                        <?php if ($tr['status'] === 'pending'): ?>
                          <button type="button" data-confirm-row data-id="<?= (int)$tr['id'] ?>" class="rounded-full bg-primary text-on-primary px-4 py-1.5 font-headline text-label-sm hover:bg-primary-container">تأكيد الحجز</button>
                        <?php else: ?>
                          <span class="font-label text-label-sm text-light-on-surface-variant">تمت المعالجة</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="xl:col-span-4 flex flex-col gap-6">
            <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
              <div class="flex items-center justify-between">
                <h2 class="font-headline text-title-lg text-light-on-surface">نسب إشغال البرامج</h2>
                <a href="<?= e(url('admin/programs.php')) ?>" class="font-label text-label-sm text-primary hover:underline">إدارة</a>
              </div>
              <div class="flex flex-col gap-4">
                <?php foreach ($programs as $prog):
                    $cap = max(1, (int)$prog['capacity']);
                    $pct = min(100, (int)round(((int)$prog['enrolled_count'] / $cap) * 100));
                ?>
                  <div class="flex flex-col gap-1.5">
                    <div class="flex justify-between font-label text-label-md">
                      <span><?= e($prog['title']) ?> (<?= e($prog['age_range']) ?>)</span>
                      <span class="tabular-nums text-primary"><?= $pct ?>%</span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-light-surface-container overflow-hidden">
                      <div class="h-full bg-primary-container rounded-full" style="width: <?= $pct ?>%"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </article>

            <article class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-4">
              <div class="flex items-center justify-between">
                <h2 class="font-headline text-title-lg text-light-on-surface">أحدث طلبات المتجر</h2>
                <a href="<?= e(url('admin/orders.php')) ?>" class="font-label text-label-sm text-primary hover:underline">الكل</a>
              </div>
              <div class="flex flex-col divide-y divide-light-outline-variant">
                <?php if (empty($recentOrders)): ?>
                  <p class="py-4 text-center font-body text-body-sm text-light-on-surface-variant">لا توجد طلبات حتى الآن.</p>
                <?php endif; ?>
                <?php foreach ($recentOrders as $ord): ?>
                  <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                      <p class="font-headline text-label-md text-light-on-surface"><?= e($ord['items_summary'] ?: $ord['customer_name']) ?></p>
                      <span class="font-body text-body-sm text-light-on-surface-variant">طلب #<?= e($ord['order_number']) ?> • <?= e($ord['customer_name']) ?></span>
                    </div>
                    <span class="font-headline text-label-md text-primary tabular-nums shrink-0"><?= e(format_price($ord['total_amount'])) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </article>
          </div>
        </section>

        <script>
          (function () {
            document.querySelectorAll('[data-confirm-row]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                var id = parseInt(btn.getAttribute('data-id') || '0', 10);
                btn.disabled = true;
                fetch(<?= json_encode(url('api/admin/trial_status.php')) ?>, {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.APP_CONFIG.csrfToken
                  },
                  body: JSON.stringify({ id: id, status: 'confirmed' })
                })
                  .then(function (r) { return r.json(); })
                  .then(function (data) {
                    if (data.ok) {
                      var row = btn.closest('tr');
                      if (row) {
                        var badge = row.querySelector('.status-badge');
                        if (badge) {
                          badge.textContent = 'مؤكد';
                          badge.className = 'status-badge inline-flex rounded-full bg-success text-on-success px-3 py-1 font-label text-label-sm';
                        }
                      }
                      btn.outerHTML = '<span class="font-label text-label-sm text-light-on-surface-variant">تم التأكيد</span>';
                      if (window.showToast) window.showToast(data.message, 'success');
                    } else {
                      btn.disabled = false;
                      if (window.showToast) window.showToast(data.message || 'خطأ', 'error');
                    }
                  })
                  .catch(function () { btn.disabled = false; });
              });
            });
          })();
        </script>
<?php render_admin_footer(); ?>
