<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if ($id > 0) {
        if ($action === 'status') {
            $status = (string)($_POST['status'] ?? 'confirmed');
            if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
                db()->prepare('UPDATE trial_bookings SET status = ? WHERE id = ?')->execute([$status, $id]);
                set_flash('success', 'تم تحديث حالة الحجز بنجاح.');
            }
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM trial_bookings WHERE id = ?')->execute([$id]);
            set_flash('success', 'تم حذف الطلب.');
        }
    }
    redirect('admin/trials.php');
}

$filterStatus = (string)($_GET['status'] ?? '');
$params = [];
$where = '';
if (in_array($filterStatus, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
    $where = 'WHERE tb.status = ?';
    $params[] = $filterStatus;
}

$stmt = db()->prepare(
    "SELECT tb.*, p.title AS program_title, b.name AS branch_name
     FROM trial_bookings tb
     LEFT JOIN programs p ON p.id = tb.program_id
     LEFT JOIN branches b ON b.id = tb.branch_id
     $where ORDER BY tb.id DESC"
);
$stmt->execute($params);
$trials = $stmt->fetchAll();

render_admin_header('trials', 'إدارة الحصص التجريبية والاستفسارات');
?>
        <div class="flex flex-wrap items-center gap-2">
          <?php
          $filters = ['' => 'الكل', 'pending' => 'قيد المراجعة', 'confirmed' => 'مؤكد', 'completed' => 'مكتمل', 'cancelled' => 'ملغي'];
          foreach ($filters as $val => $lbl):
              $active = ($filterStatus === $val);
          ?>
            <a href="<?= e(url('admin/trials.php' . ($val ? '?status=' . $val : ''))) ?>" class="rounded-full px-5 py-2 font-headline text-label-md <?= $active ? 'bg-primary text-on-primary' : 'bg-light-surface border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container' ?>"><?= e($lbl) ?></a>
          <?php endforeach; ?>
        </div>

        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead class="bg-light-surface-container-low font-headline text-label-md text-light-on-surface-variant">
                <tr>
                  <th class="py-3.5 px-4">الاسم</th>
                  <th class="py-3.5 px-4">التواصل</th>
                  <th class="py-3.5 px-4">البرنامج / الفرع</th>
                  <th class="py-3.5 px-4">الرسالة</th>
                  <th class="py-3.5 px-4">الحالة</th>
                  <th class="py-3.5 px-4">إجراءات</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-light-outline-variant font-body text-body-sm">
                <?php if (empty($trials)): ?>
                  <tr><td colspan="6" class="py-10 text-center text-light-on-surface-variant">لا توجد حجوزات مطابقة.</td></tr>
                <?php endif; ?>
                <?php foreach ($trials as $t): ?>
                  <tr>
                    <td class="py-4 px-4">
                      <div class="font-headline text-label-md text-light-on-surface"><?= e($t['name']) ?></div>
                      <div class="text-label-sm text-light-on-surface-variant tabular-nums"><?= e(format_arabic_date($t['created_at'])) ?></div>
                    </td>
                    <td class="py-4 px-4">
                      <div dir="ltr" class="text-right font-mono text-label-sm tabular-nums"><?= e($t['phone']) ?></div>
                      <div class="text-light-on-surface-variant"><?= e($t['email']) ?></div>
                    </td>
                    <td class="py-4 px-4">
                      <div class="font-headline text-label-sm"><?= e($t['program_title'] ?: $t['subject']) ?></div>
                      <div class="text-light-on-surface-variant"><?= e($t['branch_name'] ?: 'غير محدد') ?></div>
                    </td>
                    <td class="py-4 px-4 max-w-xs text-light-on-surface-variant"><?= e($t['message'] ?: '—') ?></td>
                    <td class="py-4 px-4">
                      <form method="POST" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <select name="status" onchange="this.form.submit()" class="rounded-full border-light-outline text-label-sm py-1 px-3">
                          <option value="pending" <?= $t['status'] === 'pending' ? 'selected' : '' ?>>قيد المراجعة</option>
                          <option value="confirmed" <?= $t['status'] === 'confirmed' ? 'selected' : '' ?>>مؤكد</option>
                          <option value="completed" <?= $t['status'] === 'completed' ? 'selected' : '' ?>>مكتمل</option>
                          <option value="cancelled" <?= $t['status'] === 'cancelled' ? 'selected' : '' ?>>ملغي</option>
                        </select>
                      </form>
                    </td>
                    <td class="py-4 px-4">
                      <form method="POST" onsubmit="return confirm('هل تريد حذف هذا الطلب؟');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="rounded-full bg-light-surface-container hover:bg-error hover:text-on-error px-3 py-1.5 font-label text-label-sm transition-colors">حذف</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
<?php render_admin_footer(); ?>
