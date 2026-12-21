<?php
declare(strict_types=1);
/**
 * Shared Pro Client Registration / Trial Booking Form
 * Expects: $formPrograms (array), $formBranches (array), optional $selectedProgram (int), $selectedBranch (int)
 */
$selectedProgram = (int)($selectedProgram ?? 0);
$selectedBranch = (int)($selectedBranch ?? 0);
?>
<div class="rounded-2xl bg-primary-container text-on-primary-container p-7 md:p-8 flex flex-col justify-between gap-5 shadow-xl border border-on-primary/15">
  <div class="flex flex-col gap-1.5">
    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-stadium-dark/40 px-3 py-1 font-headline text-label-sm">
      <span class="material-symbols-outlined text-body-md" aria-hidden="true">bolt</span>
      <span>استجابة سريعة خلال 24 ساعة</span>
    </span>
    <h2 class="font-headline text-headline-md md:text-headline-lg text-on-primary-container">نموذج تسجيل وحجز حصة للعميل</h2>
    <p class="font-body text-body-sm text-on-primary-container/90">اختر نوع الطلب وأكمل بيانات اللاعب لنتواصل معك فوراً بالموعد المناسب.</p>
  </div>

  <form id="contact-form" data-ajax="true" action="<?= e(url('api/contact.php')) ?>" method="POST" class="flex flex-col gap-4">
    <?= csrf_field() ?>
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

    <!-- Interactive Sport Selector -->
    <div class="flex flex-col gap-2">
      <span class="font-headline text-label-sm text-on-primary-container/95">اختر الرياضة أو المرفق</span>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <?php
        $sportsList = ['كرة القدم', 'البادل', 'كرة السلة', 'المسابح والسباحة'];
        foreach ($sportsList as $i => $sp): ?>
          <label class="type-chip cursor-pointer">
            <input type="radio" name="sport_name" value="<?= e($sp) ?>" <?= $i === 0 ? 'checked' : '' ?> class="sr-only">
            <span class="block text-center rounded-full border border-on-primary/35 bg-on-primary/10 px-2.5 py-2 font-headline text-label-sm transition-all hover:bg-on-primary/20"><?= e($sp) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Interactive Request Type Chips -->
    <div class="flex flex-col gap-2">
      <span class="font-headline text-label-sm text-on-primary-container/95">نوع الطلب</span>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <?php
        $reqTypes = ['حصة تجريبية مجانية', 'تسجيل رسمي', 'تدريب فردي 1:1', 'استفسار عام'];
        foreach ($reqTypes as $i => $rt): ?>
          <label class="type-chip cursor-pointer">
            <input type="radio" name="subject" value="<?= e($rt) ?>" <?= $i === 0 ? 'checked' : '' ?> class="sr-only">
            <span class="block text-center rounded-full border border-on-primary/35 bg-on-primary/10 px-2.5 py-2 font-headline text-label-sm transition-all hover:bg-on-primary/20"><?= e($rt) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Player & Guardian Details -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <div class="sm:col-span-2">
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">اسم اللاعب الكامل *</label>
        <input type="text" name="name" required maxlength="140" placeholder="مثال: عبد الله محمد الحربي" class="w-full rounded-full bg-light-surface border-0 px-5 py-2.5 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
      </div>
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">عمر اللاعب *</label>
        <input type="number" name="player_age" required min="3" max="23" placeholder="12" class="w-full rounded-full bg-light-surface border-0 px-4 py-2.5 font-mono text-body-md text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">رقم جوال ولي الأمر / اللاعب *</label>
        <input type="tel" name="phone" required maxlength="35" dir="ltr" placeholder="05X XXX XXXX" class="w-full rounded-full bg-light-surface border-0 px-5 py-2.5 text-right font-mono text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
      </div>
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">البريد الإلكتروني</label>
        <input type="email" name="email" maxlength="180" placeholder="name@example.com" class="w-full rounded-full bg-light-surface border-0 px-5 py-2.5 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">البرنامج التدريبي</label>
        <select name="program_id" class="w-full rounded-full bg-light-surface border-0 px-4 py-2.5 font-body text-body-sm text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
          <option value="">اختر تلقائياً حسب العمر</option>
          <?php foreach ($formPrograms as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $selectedProgram === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?> (<?= e($p['age_range']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">الفرع المفضل</label>
        <select name="branch_id" class="w-full rounded-full bg-light-surface border-0 px-4 py-2.5 font-body text-body-sm text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
          <option value="">اختر الفرع</option>
          <?php foreach ($formBranches as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $selectedBranch === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">الوقت المفضل</label>
        <select name="preferred_slot" class="w-full rounded-full bg-light-surface border-0 px-4 py-2.5 font-body text-body-sm text-light-on-surface focus:ring-2 focus:ring-stadium-dark">
          <option value="أي وقت متاح">أي وقت متاح</option>
          <option value="الفترة المسائية الأولى (4:30 – 6:00 م)">مساءً (4:30 – 6:00 م)</option>
          <option value="الفترة المسائية الثانية (6:00 – 8:00 م)">مساءً (6:00 – 8:00 م)</option>
          <option value="نهاية الأسبوع (السبت)">نهاية الأسبوع (السبت)</option>
        </select>
      </div>
    </div>

    <div>
      <label class="block font-headline text-label-sm mb-1 text-on-primary-container/95">ملاحظات إضافية (مركز اللعب، خبرة سابقة...)</label>
      <textarea name="message" rows="2" maxlength="1500" placeholder="مثال: يلعب وسط هجومي، يرغب في تطوير اللمسة الأولى..." class="w-full rounded-xl bg-light-surface border-0 px-5 py-2.5 font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-2 focus:ring-stadium-dark"></textarea>
    </div>

    <label class="flex items-center gap-2 font-body text-label-sm text-on-primary-container/95 cursor-pointer">
      <input type="checkbox" required checked class="rounded text-stadium-dark focus:ring-stadium-dark">
      <span>أوافق على تواصل فريق أكاديمية القرينتا معي لتنسيق موعد الحصة.</span>
    </label>

    <button type="submit" class="btn-sheen w-full inline-flex items-center justify-center gap-2 rounded-full bg-stadium-dark text-on-stadium px-8 py-3.5 font-headline text-label-lg hover:bg-stadium-surface transition-colors">
      <span class="material-symbols-outlined text-title-md" aria-hidden="true">send</span>
      <span>إرسال الطلب وتأكيد الحجز</span>
    </button>

    <div id="form-feedback" hidden class="rounded-xl bg-stadium-dark/90 border border-on-primary/20 p-4 text-center font-body text-body-sm text-on-stadium"></div>
  </form>
</div>
