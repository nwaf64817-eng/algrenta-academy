<?php
declare(strict_types=1);
/**
 * Invoice-Style Printable Attendance Sheet (Admin)
 * Usage:
 *   admin/attendance_print.php?date=2026-12-22          (Daily sheet for all members)
 *   admin/attendance_print.php?user_id=5                (Individual member history)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/logo.php';

require_admin();

$selectedDate = (string)($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}
$singleUserId = (int)($_GET['user_id'] ?? 0);

$stMeta = [
    'present' => ['حاضر', '#15803D'],
    'late' => ['متأخر', '#7D293C'],
    'absent' => ['غائب', '#BA1A1A'],
    'excused' => ['بعذر', '#5B0E24'],
    '' => ['لم يُسجّل', '#5A5558'],
];

function att_p_dur(?string $in, ?string $out): string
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

$isMemberMode = $singleUserId > 0;
$memberInfo = null;
$memberLogs = [];
$players = [];
$logsByUser = [];
$presentCount = 0;
$insideCount = 0;
$absentCount = 0;

if ($isMemberMode) {
    $uStmt = db()->prepare(
        "SELECT u.id, u.name, u.phone, p.title AS program_title, pp.attended_sessions, pp.total_sessions, b.name AS branch_name
         FROM users u
         LEFT JOIN player_profiles pp ON pp.user_id = u.id
         LEFT JOIN programs p ON p.id = pp.program_id
         LEFT JOIN branches b ON b.id = pp.branch_id
         WHERE u.id = ? LIMIT 1"
    );
    $uStmt->execute([$singleUserId]);
    $memberInfo = $uStmt->fetch();
    if (!$memberInfo) {
        http_response_code(404);
        exit('العضو غير موجود.');
    }
    $lStmt = db()->prepare('SELECT * FROM member_attendance WHERE user_id = ? ORDER BY attendance_date DESC');
    $lStmt->execute([$singleUserId]);
    $memberLogs = $lStmt->fetchAll();
    foreach ($memberLogs as $ml) {
        if (in_array($ml['status'], ['present', 'late'], true)) {
            $presentCount++;
        } elseif (in_array($ml['status'], ['absent', 'excused'], true)) {
            $absentCount++;
        }
    }
    $sheetTitle = 'كشف حضور وانصراف عضو';
    $sheetNo = 'MEM-' . $singleUserId;
} else {
    $players = db()->query(
        "SELECT u.id, u.name, u.phone, p.title AS program_title
         FROM users u
         LEFT JOIN player_profiles pp ON pp.user_id = u.id
         LEFT JOIN programs p ON p.id = pp.program_id
         WHERE u.role = 'player' AND u.is_active = 1
         ORDER BY u.name ASC"
    )->fetchAll();
    $lStmt = db()->prepare('SELECT * FROM member_attendance WHERE attendance_date = ?');
    $lStmt->execute([$selectedDate]);
    foreach ($lStmt->fetchAll() as $l) {
        $logsByUser[(int)$l['user_id']] = $l;
        if (in_array($l['status'], ['present', 'late'], true)) {
            $presentCount++;
            if (!empty($l['check_in_time']) && empty($l['check_out_time'])) {
                $insideCount++;
            }
        } elseif (in_array($l['status'], ['absent', 'excused'], true)) {
            $absentCount++;
        }
    }
    $sheetTitle = 'كشف الحضور والانصراف اليومي';
    $sheetNo = 'ATT-' . str_replace('-', '', $selectedDate);
}
$totalMembers = count($players);
$pct = $totalMembers > 0 ? (int)round(($presentCount / $totalMembers) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($sheetTitle) ?> #<?= e($sheetNo) ?> — <?= e(setting('site_name', 'أكاديمية القرينتا الرياضية')) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=Tajawal:wght@400;500;700&family=IBM+Plex+Mono:wght@600&display=swap" rel="stylesheet">
  <style>
    @page { size: A4; margin: 12mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #F5F5F7; color: #111113; font-family: 'Tajawal', sans-serif; padding: 24px; }
    .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .btn { border: 0; cursor: pointer; border-radius: 999px; padding: 10px 22px; font-family: 'Cairo', sans-serif; font-weight: 700; font-size: 14px; text-decoration: none; }
    .btn-primary { background: #5B0E24; color: #fff; }
    .btn-back { background: #0E0E10; color: #fff; }
    .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #E5E5E7; border-radius: 16px; padding: 34px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    .head { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding-bottom: 20px; border-bottom: 3px solid #5B0E24; flex-wrap: wrap; }
    .brand { display: flex; align-items: center; gap: 14px; }
    .brand-logo { width: 64px; height: 70px; flex-shrink: 0; }
    .brand-title { font-family: 'Cairo', sans-serif; font-size: 22px; font-weight: 800; color: #5B0E24; }
    .muted { color: #5A5558; font-size: 13px; }
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 20px 0; }
    .kpi { background: #F5F5F7; border: 1px solid #E5E5E7; border-radius: 10px; padding: 12px; text-align: center; }
    .kpi-lb { font-size: 11px; color: #5A5558; font-weight: 700; }
    .kpi-val { font-family: 'Cairo', sans-serif; font-size: 22px; font-weight: 800; }
    .grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin: 20px 0; }
    .box { background: #F5F5F7; border: 1px solid #E5E5E7; border-radius: 12px; padding: 14px 16px; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; }
    th { background: #0E0E10; color: #fff; font-family: 'Cairo', sans-serif; padding: 11px 8px; }
    td { padding: 11px 8px; border-bottom: 1px solid #E5E5E7; }
    .badge { display: inline-block; padding: 3px 11px; border-radius: 999px; font-size: 11px; font-weight: 700; color: #fff; }
    .summary-row { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-top: 20px; flex-wrap: wrap; }
    .sig-line { display: inline-block; width: 180px; border-bottom: 1.5px solid #111113; margin-right: 8px; }
    .total-box { min-width: 240px; background: #5B0E24; color: #fff; border-radius: 12px; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px; font-family: 'Cairo', sans-serif; }
    .foot { margin-top: 26px; padding-top: 12px; border-top: 1px dashed #D4D4D8; text-align: center; font-size: 12px; color: #5A5558; }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .sheet { border: 0; border-radius: 0; box-shadow: none; padding: 0; max-width: 100%; }
    }
  </style>
</head>
<body>
  <div class="toolbar no-print">
    <a href="<?= e(url('admin/attendance.php?date=' . urlencode($selectedDate))) ?>" class="btn btn-back">← العودة للحضور والانصراف</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">طباعة الكشف / حفظ PDF</button>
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
      <div style="text-align:left;">
        <div style="font-family:'Cairo',sans-serif;font-size:19px;font-weight:800;"><?= e($sheetTitle) ?></div>
        <div style="font-family:'IBM Plex Mono',monospace;color:#5B0E24;font-weight:700;font-size:14px;">#<?= e($sheetNo) ?></div>
        <div class="muted">التاريخ: <?= e($isMemberMode ? date('Y-m-d') : $selectedDate) ?></div>
      </div>
    </div>

    <?php if ($isMemberMode): ?>
      <div class="grid2">
        <div class="box">
          <div class="kpi-lb" style="margin-bottom:6px;">بيانات العضو</div>
          <div style="font-family:'Cairo',sans-serif;font-size:16px;font-weight:800;"><?= e((string)$memberInfo['name']) ?></div>
          <div class="muted"><?= e((string)($memberInfo['program_title'] ?? 'عضو الأكاديمية')) ?><?= !empty($memberInfo['branch_name']) ? ' • ' . e((string)$memberInfo['branch_name']) : '' ?></div>
          <?php if (!empty($memberInfo['phone'])): ?><div class="muted" dir="ltr"><?= e((string)$memberInfo['phone']) ?></div><?php endif; ?>
        </div>
        <div class="box" style="display:flex;justify-content:space-around;align-items:center;text-align:center;">
          <div><div class="kpi-lb">أيام الحضور</div><div class="kpi-val" style="color:#15803D;"><?= $presentCount ?></div></div>
          <div><div class="kpi-lb">غياب / بعذر</div><div class="kpi-val" style="color:#BA1A1A;"><?= $absentCount ?></div></div>
        </div>
      </div>
      <table>
        <thead>
          <tr><th style="width:36px;">#</th><th style="text-align:right;">التاريخ</th><th style="width:82px;">الحالة</th><th style="width:74px;">الحضور</th><th style="width:88px;">الانصراف</th><th style="width:74px;">المدة</th><th style="text-align:right;">ملاحظة</th></tr>
        </thead>
        <tbody>
          <?php if (empty($memberLogs)): ?>
            <tr><td colspan="7" style="text-align:center;padding:22px;color:#5A5558;">لا توجد سجلات حضور مسجلة لهذا العضو بعد.</td></tr>
          <?php endif; ?>
          <?php foreach ($memberLogs as $idx => $l):
              [$lb, $bg] = $stMeta[$l['status']] ?? $stMeta[''];
              $inT = !empty($l['check_in_time']) ? substr((string)$l['check_in_time'], 0, 5) : '';
              $outT = !empty($l['check_out_time']) ? substr((string)$l['check_out_time'], 0, 5) : '';
              $outLabel = $outT ?: ($inT && in_array($l['status'], ['present', 'late'], true) ? 'متواجد الآن' : '—');
          ?>
            <tr>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;color:#5A5558;"><?= $idx + 1 ?></td>
              <td style="font-family:'IBM Plex Mono',monospace;"><?= e((string)$l['attendance_date']) ?></td>
              <td style="text-align:center;"><span class="badge" style="background:<?= e($bg) ?>;"><?= e($lb) ?></span></td>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;" dir="ltr"><?= e($inT ?: '—') ?></td>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;" dir="ltr"><?= e($outLabel) ?></td>
              <td style="text-align:center;font-weight:700;color:#5B0E24;"><?= e(att_p_dur($inT ?: null, $outT ?: null)) ?></td>
              <td class="muted"><?= e((string)($l['notes'] ?: '—')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="summary-row" style="justify-content:flex-end;">
        <div class="total-box"><span>إجمالي الحضور التراكمي</span><strong style="font-size:20px;"><?= (int)($memberInfo['attended_sessions'] ?? 0) ?> / <?= (int)($memberInfo['total_sessions'] ?? 24) ?></strong></div>
      </div>
    <?php else: ?>
      <div class="kpis">
        <div class="kpi"><div class="kpi-lb">إجمالي الأعضاء</div><div class="kpi-val"><?= $totalMembers ?></div></div>
        <div class="kpi"><div class="kpi-lb">الحاضرون</div><div class="kpi-val" style="color:#15803D;"><?= $presentCount ?></div></div>
        <div class="kpi"><div class="kpi-lb">متواجدون الآن</div><div class="kpi-val" style="color:#5B0E24;"><?= $insideCount ?></div></div>
        <div class="kpi"><div class="kpi-lb">غياب / بعذر</div><div class="kpi-val" style="color:#BA1A1A;"><?= $absentCount ?></div></div>
      </div>
      <table>
        <thead>
          <tr><th style="width:36px;">#</th><th style="text-align:right;">اسم العضو</th><th style="text-align:right;">البرنامج</th><th style="width:82px;">الحالة</th><th style="width:72px;">الحضور</th><th style="width:86px;">الانصراف</th><th style="width:72px;">المدة</th><th style="text-align:right;">ملاحظة</th></tr>
        </thead>
        <tbody>
          <?php foreach ($players as $idx => $pl):
              $l = $logsByUser[(int)$pl['id']] ?? null;
              $st = (string)($l['status'] ?? '');
              [$lb, $bg] = $stMeta[$st] ?? $stMeta[''];
              $inT = $l && !empty($l['check_in_time']) ? substr((string)$l['check_in_time'], 0, 5) : '';
              $outT = $l && !empty($l['check_out_time']) ? substr((string)$l['check_out_time'], 0, 5) : '';
              $outLabel = $outT ?: ($inT && in_array($st, ['present', 'late'], true) ? 'متواجد الآن' : '—');
          ?>
            <tr>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;color:#5A5558;"><?= $idx + 1 ?></td>
              <td style="font-weight:700;"><?= e((string)$pl['name']) ?></td>
              <td class="muted"><?= e((string)($pl['program_title'] ?? 'عضو')) ?></td>
              <td style="text-align:center;"><span class="badge" style="background:<?= e($bg) ?>;"><?= e($lb) ?></span></td>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;" dir="ltr"><?= e($inT ?: '—') ?></td>
              <td style="text-align:center;font-family:'IBM Plex Mono',monospace;" dir="ltr"><?= e($outLabel) ?></td>
              <td style="text-align:center;font-weight:700;color:#5B0E24;"><?= e(att_p_dur($inT ?: null, $outT ?: null)) ?></td>
              <td class="muted"><?= e((string)($l['notes'] ?? '—')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="summary-row">
        <div class="muted">توقيع المشرف المسؤول:<span class="sig-line"></span></div>
        <div class="total-box"><span>نسبة الحضور اليوم</span><strong style="font-size:22px;"><?= $pct ?>%</strong></div>
      </div>
    <?php endif; ?>

    <div class="foot">كشف رسمي صادر من <strong><?= e(setting('site_name', 'أكاديمية القرينتا الرياضية')) ?></strong> — جميع الحقوق محفوظة.</div>
  </main>
</body>
</html>
