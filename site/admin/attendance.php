<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$selectedDate = (string)($_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}
$filter = (string)($_GET['status'] ?? 'all');
$q = trim((string)($_GET['q'] ?? ''));

function att_duration_label(?string $in, ?string $out): string
{
    if (!$in || !$out) {
        return '—';
    }
    $t1 = strtotime('2000-01-01 ' . $in);
    $t2 = strtotime('2000-01-01 ' . $out);
    if ($t1 === false || $t2 === false || $t2 <= $t1) {
        return '—';
    }
    $mins = (int)round(($t2 - $t1) / 60);
    $h = intdiv($mins, 60);
    $m = $mins % 60;
    return $h > 0 ? "{$h} س {$m} د" : "{$m} د";
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    $uid = (int)($_POST['user_id'] ?? 0);
    $nowTime = date('H:i:s');
    $allowedSt = ['present', 'late', 'absent', 'excused'];

    if ($action === 'check_in' && $uid > 0) {
        $prev = db()->prepare('SELECT status FROM member_attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
        $prev->execute([$uid, $selectedDate]);
        $prevRow = $prev->fetch();
        $wasPresent = $prevRow && in_array($prevRow['status'], ['present', 'late'], true);
        db()->prepare(
            'INSERT INTO member_attendance (user_id, attendance_date, check_in_time, status, recorded_by)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE check_in_time = VALUES(check_in_time), status = VALUES(status), recorded_by = VALUES(recorded_by)'
        )->execute([$uid, $selectedDate, $nowTime, 'present', (int)$adminUser['id']]);
        if (!$wasPresent) {
            db()->prepare('UPDATE player_profiles SET attended_sessions = attended_sessions + 1 WHERE user_id = ?')->execute([$uid]);
        }
        set_flash('success', 'تم تسجيل حضور العضو بنجاح.');
    } elseif ($action === 'check_out' && $uid > 0) {
        db()->prepare(
            'INSERT INTO member_attendance (user_id, attendance_date, check_in_time, check_out_time, status, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE check_out_time = VALUES(check_out_time), check_in_time = COALESCE(check_in_time, VALUES(check_in_time)), recorded_by = VALUES(recorded_by)'
        )->execute([$uid, $selectedDate, $nowTime, $nowTime, 'present', (int)$adminUser['id']]);
        set_flash('success', 'تم تسجيل انصراف العضو بنجاح.');
    } elseif ($action === 'save_row' && $uid > 0) {
        $st = (string)($_POST['status'] ?? '');
        if ($st === '' || !in_array($st, $allowedSt, true)) {
            $prev = db()->prepare('SELECT status FROM member_attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
            $prev->execute([$uid, $selectedDate]);
            $prevRow = $prev->fetch();
            if ($prevRow && in_array($prevRow['status'], ['present', 'late'], true)) {
                db()->prepare('UPDATE player_profiles SET attended_sessions = GREATEST(0, attended_sessions - 1) WHERE user_id = ?')->execute([$uid]);
            }
            db()->prepare('DELETE FROM member_attendance WHERE user_id = ? AND attendance_date = ?')->execute([$uid, $selectedDate]);
            set_flash('success', 'تم مسح السجل.');
        } else {
            $inT = trim((string)($_POST['check_in_time'] ?? ''));
            $outT = trim((string)($_POST['check_out_time'] ?? ''));
            $inVal = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $inT) ? $inT : null;
            $outVal = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $outT) ? $outT : null;
            $note = mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 250, 'UTF-8');
            $prev = db()->prepare('SELECT status FROM member_attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
            $prev->execute([$uid, $selectedDate]);
            $prevRow = $prev->fetch();
            $wasPresent = $prevRow && in_array($prevRow['status'], ['present', 'late'], true);
            $nowPresent = in_array($st, ['present', 'late'], true);
            db()->prepare(
                'INSERT INTO member_attendance (user_id, attendance_date, check_in_time, check_out_time, status, notes, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE check_in_time = VALUES(check_in_time), check_out_time = VALUES(check_out_time), status = VALUES(status), notes = VALUES(notes), recorded_by = VALUES(recorded_by)'
            )->execute([$uid, $selectedDate, $inVal, $outVal, $st, $note, (int)$adminUser['id']]);
            if ($wasPresent !== $nowPresent) {
                if ($nowPresent) {
                    db()->prepare('UPDATE player_profiles SET attended_sessions = attended_sessions + 1 WHERE user_id = ?')->execute([$uid]);
                } else {
                    db()->prepare('UPDATE player_profiles SET attended_sessions = GREATEST(0, attended_sessions - 1) WHERE user_id = ?')->execute([$uid]);
                }
            }
            set_flash('success', 'تم حفظ سجل الحضور والانصراف.');
        }
    } elseif ($action === 'bulk_present') {
        $allPlayers = db()->query("SELECT id FROM users WHERE role = 'player' AND is_active = 1")->fetchAll();
        $ins = db()->prepare('INSERT IGNORE INTO member_attendance (user_id, attendance_date, check_in_time, status, recorded_by) VALUES (?, ?, ?, ?, ?)');
        $inc = db()->prepare('UPDATE player_profiles SET attended_sessions = attended_sessions + 1 WHERE user_id = ?');
        foreach ($allPlayers as $pl) {
            $ins->execute([(int)$pl['id'], $selectedDate, $nowTime, 'present', (int)$adminUser['id']]);
            if ($ins->rowCount() > 0) {
                $inc->execute([(int)$pl['id']]);
            }
        }
        set_flash('success', 'تم تحضير جميع الأعضاء غير المسجّلين بنجاح.');
    }
    redirect('admin/attendance.php?date=' . urlencode($selectedDate));
}

$players = db()->query(
    "SELECT u.id, u.name, u.phone, u.avatar_initial, u.avatar_image, p.title AS program_title
     FROM users u
     LEFT JOIN player_profiles pp ON pp.user_id = u.id
     LEFT JOIN programs p ON p.id = pp.program_id
     WHERE u.role = 'player' AND u.is_active = 1
     ORDER BY u.name ASC"
)->fetchAll();

$logsStmt = db()->prepare('SELECT * FROM member_attendance WHERE attendance_date = ?');
$logsStmt->execute([$selectedDate]);
$logsByUser = [];
foreach ($logsStmt->fetchAll() as $l) {
    $logsByUser[(int)$l['user_id']] = $l;
}

$totalMembers = count($players);
$presentCount = 0;
$insideCount = 0;
$absentCount = 0;
foreach ($logsByUser as $l) {
    if (in_array($l['status'], ['present', 'late'], true)) {
        $presentCount++;
        if (!empty($l['check_in_time']) && empty($l['check_out_time'])) {
            $insideCount++;
        }
    } elseif (in_array($l['status'], ['absent', 'excused'], true)) {
        $absentCount++;
    }
}

$visiblePlayers = array_filter($players, static function (array $pl) use ($logsByUser, $filter, $q): bool {
    if ($q !== '' && mb_stripos($pl['name'] . ' ' . $pl['phone'], $q, 0, 'UTF-8') === false) {
        return false;
    }
    $log = $logsByUser[(int)$pl['id']] ?? null;
    if ($filter === 'all') {
        return true;
    }
    if ($filter === 'inside') {
        return $log && in_array($log['status'], ['present', 'late'], true) && !empty($log['check_in_time']) && empty($log['check_out_time']);
    }
    if ($filter === 'unmarked') {
        return !$log;
    }
    return $log && $log['status'] === $filter;
});

render_admin_header('attendance', 'الحضور والانصراف للأعضاء', 'تسجيل وقت الدخول والخروج ومتابعة المتواجدين يومياً');
?>
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
          <div class="rounded-lg bg-light-surface border border-light-outline-variant p-5">
            <div class="font-label text-label-sm text-light-on-surface-variant mb-1">إجمالي الأعضاء</div>
            <div class="font-headline text-headline-lg tabular-nums"><?= $totalMembers ?></div>
          </div>
          <div class="rounded-lg bg-light-surface border border-light-outline-variant p-5">
            <div class="font-label text-label-sm text-light-on-surface-variant mb-1">حضروا بتاريخ <?= e($selectedDate) ?></div>
            <div class="font-headline text-headline-lg text-success tabular-nums"><?= $presentCount ?></div>
          </div>
          <div class="rounded-lg bg-light-surface border border-light-outline-variant p-5">
            <div class="font-label text-label-sm text-light-on-surface-variant mb-1">متواجدون الآن (لم ينصرفوا)</div>
            <div class="font-headline text-headline-lg text-primary tabular-nums"><?= $insideCount ?></div>
          </div>
          <div class="rounded-lg bg-light-surface border border-light-outline-variant p-5">
            <div class="font-label text-label-sm text-light-on-surface-variant mb-1">غياب / بعذر</div>
            <div class="font-headline text-headline-lg text-error tabular-nums"><?= $absentCount ?></div>
          </div>
        </div>

        <div class="rounded-lg bg-light-surface border border-light-outline-variant p-5 flex flex-wrap items-center justify-between gap-3">
          <form method="GET" class="flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 font-headline text-label-sm">
              <span>التاريخ:</span>
              <input type="date" name="date" value="<?= e($selectedDate) ?>" onchange="this.form.submit()" class="rounded-full border-light-outline px-4 py-1.5 text-body-sm">
            </label>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث باسم العضو أو جواله..." class="rounded-full border-light-outline px-4 py-1.5 text-body-sm min-w-[200px]">
            <input type="hidden" name="status" value="<?= e($filter) ?>">
            <button type="submit" class="rounded-full bg-light-surface-container px-4 py-1.5 font-headline text-label-sm">بحث</button>
          </form>
          <div class="flex flex-wrap items-center gap-2">
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="bulk_present">
              <input type="hidden" name="attendance_date" value="<?= e($selectedDate) ?>">
              <button type="submit" class="rounded-full bg-success text-on-success px-4 py-2 font-headline text-label-sm hover:opacity-90">تحضير الكل الآن</button>
            </form>
            <a href="<?= e(url('admin/attendance_print.php?date=' . urlencode($selectedDate))) ?>" target="_blank" rel="noopener" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-sm hover:bg-primary-container">كشف اليوم (طباعة / PDF)</a>
          </div>
        </div>

        <div class="flex flex-wrap gap-2">
          <?php foreach (['all' => 'الكل', 'present' => 'حاضر', 'inside' => 'متواجد الآن', 'late' => 'متأخر', 'absent' => 'غائب', 'excused' => 'بعذر', 'unmarked' => 'لم يُسجّل'] as $k => $lb): ?>
            <a href="<?= e(url('admin/attendance.php?date=' . urlencode($selectedDate) . '&status=' . $k . '&q=' . urlencode($q))) ?>" class="rounded-full px-4 py-1.5 font-headline text-label-sm <?= $filter === $k ? 'bg-primary text-on-primary' : 'bg-light-surface border border-light-outline-variant' ?>"><?= e($lb) ?></a>
          <?php endforeach; ?>
        </div>

        <section class="flex flex-col gap-3">
          <?php if (empty($visiblePlayers)): ?>
            <div class="rounded-lg bg-light-surface border border-light-outline-variant p-10 text-center text-light-on-surface-variant">لا يوجد أعضاء مطابقون.</div>
          <?php endif; ?>
          <?php foreach ($visiblePlayers as $pl):
              $log = $logsByUser[(int)$pl['id']] ?? null;
              $st = (string)($log['status'] ?? '');
              $inVal = $log && !empty($log['check_in_time']) ? substr((string)$log['check_in_time'], 0, 5) : '';
              $outVal = $log && !empty($log['check_out_time']) ? substr((string)$log['check_out_time'], 0, 5) : '';
              $dur = att_duration_label($inVal ?: null, $outVal ?: null);
              $isInside = in_array($st, ['present', 'late'], true) && $inVal !== '' && $outVal === '';
          ?>
            <form method="POST" class="rounded-lg bg-light-surface border <?= $isInside ? 'border-success' : 'border-light-outline-variant' ?> shadow-sm p-4 grid grid-cols-1 xl:grid-cols-12 gap-3 items-center">
              <?= csrf_field() ?>
              <input type="hidden" name="attendance_date" value="<?= e($selectedDate) ?>">
              <input type="hidden" name="user_id" value="<?= (int)$pl['id'] ?>">

              <div class="xl:col-span-3 flex items-center gap-3">
                <?php if (!empty($pl['avatar_image'])): ?>
                  <img src="<?= e(image_url((string)$pl['avatar_image'])) ?>" alt="<?= e($pl['name']) ?>" class="w-12 h-12 rounded-full object-cover border-2 border-primary shrink-0">
                <?php else: ?>
                  <span class="w-12 h-12 rounded-full bg-primary text-on-primary font-headline text-title-md flex items-center justify-center shrink-0"><?= e($pl['avatar_initial']) ?></span>
                <?php endif; ?>
                <div class="min-w-0">
                  <div class="font-headline text-title-sm truncate"><?= e($pl['name']) ?></div>
                  <div class="text-label-sm text-light-on-surface-variant truncate"><?= e((string)($pl['program_title'] ?? 'عضو الأكاديمية')) ?></div>
                  <?php if ($isInside): ?><span class="inline-block mt-0.5 rounded-full bg-success/15 text-success px-2.5 py-0.5 text-[11px] font-headline">● متواجد الآن</span><?php endif; ?>
                </div>
              </div>

              <div class="xl:col-span-2">
                <label class="block text-[11px] text-light-on-surface-variant mb-0.5">الحالة</label>
                <select name="status" class="w-full rounded-full border-light-outline px-3 py-1.5 text-label-sm">
                  <option value="" <?= $st === '' ? 'selected' : '' ?>>— لم يُسجّل —</option>
                  <option value="present" <?= $st === 'present' ? 'selected' : '' ?>>حاضر</option>
                  <option value="late" <?= $st === 'late' ? 'selected' : '' ?>>متأخر</option>
                  <option value="absent" <?= $st === 'absent' ? 'selected' : '' ?>>غائب</option>
                  <option value="excused" <?= $st === 'excused' ? 'selected' : '' ?>>بعذر</option>
                </select>
              </div>

              <div class="xl:col-span-2">
                <label class="block text-[11px] text-light-on-surface-variant mb-0.5">وقت الحضور</label>
                <div class="flex gap-1">
                  <input type="time" name="check_in_time" value="<?= e($inVal) ?>" class="flex-1 min-w-0 rounded-full border-light-outline px-2.5 py-1.5 text-label-sm">
                  <button type="submit" name="action" value="check_in" class="shrink-0 rounded-full bg-success text-on-success px-2.5 py-1 text-[11px] font-headline">الآن</button>
                </div>
              </div>

              <div class="xl:col-span-2">
                <label class="block text-[11px] text-light-on-surface-variant mb-0.5">وقت الانصراف</label>
                <div class="flex gap-1">
                  <input type="time" name="check_out_time" value="<?= e($outVal) ?>" class="flex-1 min-w-0 rounded-full border-light-outline px-2.5 py-1.5 text-label-sm">
                  <button type="submit" name="action" value="check_out" class="shrink-0 rounded-full bg-stadium-dark text-on-stadium px-2.5 py-1 text-[11px] font-headline">انصراف</button>
                </div>
              </div>

              <div class="xl:col-span-1 text-center">
                <div class="text-[11px] text-light-on-surface-variant">المدة</div>
                <div class="font-headline text-label-sm text-primary tabular-nums"><?= e($dur) ?></div>
              </div>

              <div class="xl:col-span-2 flex flex-col gap-1.5">
                <input type="text" name="notes" value="<?= e((string)($log['notes'] ?? '')) ?>" placeholder="ملاحظة..." class="w-full rounded-full border-light-outline px-3 py-1 text-[12px]">
                <div class="flex gap-1.5">
                  <button type="submit" name="action" value="save_row" class="flex-1 rounded-full bg-primary text-on-primary py-1 font-headline text-label-sm hover:bg-primary-container">حفظ</button>
                  <a href="<?= e(url('admin/attendance_print.php?user_id=' . (int)$pl['id'])) ?>" target="_blank" rel="noopener" class="rounded-full bg-light-surface-container hover:bg-stadium-dark hover:text-on-stadium px-3 py-1 font-headline text-label-sm transition-colors">كشف</a>
                </div>
              </div>
            </form>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
