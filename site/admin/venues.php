<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save_branch') {
        $name = trim((string)($_POST['name'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $district = trim((string)($_POST['district'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $addr = trim((string)($_POST['address'] ?? ''));
        if ($name !== '') {
            db()->prepare('INSERT INTO branches (name, city, district, description, address) VALUES (?,?,?,?,?)')
                ->execute([$name, $city ?: $name, $district, $desc, $addr]);
            set_flash('success', 'تمت إضافة الفرع الجديد.');
        }
        redirect('admin/venues.php');
    } elseif ($action === 'delete_branch') {
        db()->prepare('DELETE FROM branches WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف الفرع.');
        redirect('admin/venues.php');
    } elseif ($action === 'delete_schedule') {
        db()->prepare('DELETE FROM sessions_schedule WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف الموعد من الجدول.');
        redirect('admin/venues.php#schedule');
    } elseif ($action === 'save_schedule') {
        $id = (int)($_POST['id'] ?? 0);
        $day = trim((string)($_POST['day_of_week'] ?? ''));
        $s1 = trim((string)($_POST['slot_one'] ?? ''));
        $s2 = trim((string)($_POST['slot_two'] ?? ''));
        $venue = trim((string)($_POST['venue_label'] ?? ''));
        if ($day !== '') {
            if ($id > 0) {
                db()->prepare('UPDATE sessions_schedule SET day_of_week=?, slot_one=?, slot_two=?, venue_label=? WHERE id=?')
                    ->execute([$day, $s1, $s2, $venue, $id]);
            } else {
                db()->prepare('INSERT INTO sessions_schedule (day_of_week, slot_one, slot_two, venue_label) VALUES (?,?,?,?)')
                    ->execute([$day, $s1, $s2, $venue]);
            }
            set_flash('success', 'تم حفظ الجدول الأسبوعي.');
        }
        redirect('admin/venues.php#schedule');
    } elseif ($action === 'save_story') {
        $name = trim((string)($_POST['player_name'] ?? ''));
        $age = (int)($_POST['age'] ?? 12);
        $city = trim((string)($_POST['city'] ?? 'الرياض'));
        $ach = trim((string)($_POST['achievement'] ?? ''));
        $quote = trim((string)($_POST['quote'] ?? ''));
        if ($name !== '' && $quote !== '') {
            db()->prepare('INSERT INTO testimonials (player_name, age, city, achievement, quote, avatar_initial) VALUES (?,?,?,?,?,?)')
                ->execute([$name, $age, $city, $ach, $quote, first_initial($name)]);
            set_flash('success', 'تمت إضافة قصة النجاح.');
        }
        redirect('admin/venues.php#stories');
    } elseif ($action === 'delete_story') {
        db()->prepare('DELETE FROM testimonials WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف قصة النجاح.');
        redirect('admin/venues.php#stories');
    }
}

$branches = db()->query('SELECT * FROM branches ORDER BY sort_order ASC, id ASC')->fetchAll();
$schedule = db()->query('SELECT * FROM sessions_schedule ORDER BY sort_order ASC, id ASC')->fetchAll();
$stories = db()->query('SELECT * FROM testimonials ORDER BY sort_order ASC, id DESC')->fetchAll();

render_admin_header('venues', 'إدارة الملاعب والتقويم وقصص النجاح');
?>
        <!-- Branches -->
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <h2 class="font-headline text-title-lg">الفروع والملاعب</h2>
          <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_branch">
            <input type="text" name="name" required placeholder="اسم الفرع" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="city" required placeholder="المدينة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="address" placeholder="العنوان" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="description" placeholder="وصف المرافق" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-md hover:bg-primary-container">إضافة فرع</button>
          </form>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($branches as $b): ?>
              <div class="rounded-lg border border-light-outline-variant p-4 flex flex-col justify-between gap-2">
                <div>
                  <h3 class="font-headline text-title-md text-primary"><?= e($b['name']) ?></h3>
                  <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($b['description']) ?></p>
                </div>
                <form method="POST" onsubmit="return confirm('حذف هذا الفرع؟');" class="text-left">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_branch">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button type="submit" class="text-error font-label text-label-sm hover:underline">حذف</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- Weekly Schedule -->
        <section id="schedule" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <h2 class="font-headline text-title-lg">الجدول الأسبوعي للتدريبات</h2>
          <div class="flex flex-col gap-3">
            <?php foreach ($schedule as $row): ?>
              <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-center p-3 rounded-lg bg-light-surface-container-low">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_schedule">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <input type="text" name="day_of_week" value="<?= e($row['day_of_week']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm font-headline">
                <input type="text" name="slot_one" value="<?= e($row['slot_one']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="slot_two" value="<?= e($row['slot_two']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="text" name="venue_label" value="<?= e($row['venue_label']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <div class="flex items-center gap-2">
                  <button type="submit" class="flex-1 rounded-full bg-primary text-on-primary px-4 py-1.5 font-headline text-label-sm hover:bg-primary-container">تحديث</button>
                  <button type="submit" name="action" value="delete_schedule" onclick="return confirm('حذف هذا الموعد؟');" class="rounded-full bg-light-surface border border-error text-error px-3 py-1.5 font-label text-label-sm hover:bg-error hover:text-on-error">حذف</button>
                </div>
              </form>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- Testimonials -->
        <section id="stories" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6 flex flex-col gap-5">
          <h2 class="font-headline text-title-lg">قصص النجاح والشهادات</h2>
          <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_story">
            <input type="text" name="player_name" required placeholder="اسم اللاعب" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" name="age" value="12" placeholder="العمر" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="city" value="الرياض" placeholder="المدينة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="achievement" required placeholder="الإنجاز" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <textarea name="quote" rows="2" required placeholder="نص قصة النجاح..." class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <button type="submit" class="rounded-full bg-primary text-on-primary px-5 py-2 font-headline text-label-md hover:bg-primary-container self-end">إضافة القصة</button>
          </form>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($stories as $st): ?>
              <div class="rounded-lg border border-light-outline-variant p-4 flex items-start justify-between gap-3">
                <div>
                  <div class="font-headline text-label-md"><?= e($st['player_name']) ?> (<?= (int)$st['age'] ?> سنة • <?= e($st['city']) ?>)</div>
                  <div class="text-label-sm text-primary mb-1"><?= e($st['achievement']) ?></div>
                  <p class="font-body text-body-sm text-light-on-surface-variant">"<?= e($st['quote']) ?>"</p>
                </div>
                <form method="POST" onsubmit="return confirm('حذف هذه القصة؟');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_story">
                  <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                  <button type="submit" class="text-error font-label text-label-sm hover:underline">حذف</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
<?php render_admin_footer(); ?>
