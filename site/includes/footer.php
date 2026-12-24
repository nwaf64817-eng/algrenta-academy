<?php
declare(strict_types=1);
/**
 * Shared dark stadium footer + burgundy copyright bar.
 */
?>
    <footer class="bg-stadium-dark text-on-stadium pt-14 border-t border-on-stadium/10">
      <div class="max-w-[1200px] mx-auto px-6 pb-12 grid grid-cols-1 md:grid-cols-4 gap-10">
        <!-- Brand Column -->
        <div class="flex flex-col gap-4">
          <a href="<?= e(url('')) ?>" class="w-fit flex items-center gap-3">
            <?= render_algrenta_logo('w-16 h-16') ?>
          </a>
          <p class="font-body text-body-sm text-on-stadium-muted text-pretty">
            <?= e(setting('footer_bio', 'تدريب احترافي لكرة القدم بأحدث أساليب الصالات وكرة الشوارع للأعمار من 3 إلى 23 سنة منذ 2014.')) ?>
          </p>
          <?= render_social_links() ?>
          <button type="button" onclick="window.openAlgrentaInstallPrompt && window.openAlgrentaInstallPrompt()" class="mt-1 inline-flex w-fit items-center gap-2 rounded-full bg-stadium-surface border border-white/20 hover:border-primary-container hover:bg-primary text-white px-4 py-2 font-headline text-label-sm transition-colors">
            <span class="material-symbols-outlined text-title-sm" aria-hidden="true">install_mobile</span>
            <span>تثبيت التطبيق على الجوال</span>
          </button>
        </div>

        <!-- Quick Links -->
        <div class="flex flex-col gap-3">
          <h3 class="font-headline text-title-md text-on-stadium">روابط سريعة</h3>
          <ul class="flex flex-col gap-2 font-body text-body-sm text-on-stadium-muted">
            <li><a href="<?= e(url('')) ?>" class="hover:text-on-stadium transition-colors">الرئيسية</a></li>
            <li><a href="<?= e(url('about.php')) ?>" class="hover:text-on-stadium transition-colors">من نحن</a></li>
            <li><a href="<?= e(url('programs.php')) ?>" class="hover:text-on-stadium transition-colors">البرامج التدريبية</a></li>
            <li><a href="<?= e(url('stories.php')) ?>" class="hover:text-on-stadium transition-colors">قصص النجاح</a></li>
            <li><a href="<?= e(url('blog.php')) ?>" class="hover:text-on-stadium transition-colors">المدونة والنصائح</a></li>
            <li><a href="<?= e(url('contact.php')) ?>" class="hover:text-on-stadium transition-colors">تواصل معنا</a></li>
          </ul>
        </div>

        <!-- Services -->
        <div class="flex flex-col gap-3">
          <h3 class="font-headline text-title-md text-on-stadium">البرامج والخدمات</h3>
          <ul class="flex flex-col gap-2 font-body text-body-sm text-on-stadium-muted">
            <li><a href="<?= e(url('programs.php')) ?>" class="hover:text-on-stadium transition-colors">براعم القرينتا (3–5)</a></li>
            <li><a href="<?= e(url('programs.php')) ?>" class="hover:text-on-stadium transition-colors">ناشئو القرينتا (6–12)</a></li>
            <li><a href="<?= e(url('programs.php')) ?>" class="hover:text-on-stadium transition-colors">نخبة القرينتا (13–17)</a></li>
            <li><a href="<?= e(url('shop.php')) ?>" class="hover:text-on-stadium transition-colors">متجر الأكاديمية</a></li>
            <li><a href="<?= e(url('calendar.php')) ?>" class="hover:text-on-stadium transition-colors">التقويم والملاعب</a></li>
            <li><a href="<?= e(url('login.php')) ?>" class="hover:text-on-stadium transition-colors">بوابة اللاعبين</a></li>
          </ul>
        </div>

        <!-- Contact Info -->
        <div class="flex flex-col gap-3">
          <h3 class="font-headline text-title-md text-on-stadium">معلومات التواصل</h3>
          <ul class="flex flex-col gap-2.5 font-body text-body-sm text-on-stadium-muted">
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-body-md text-primary-container" aria-hidden="true">call</span>
              <span dir="ltr" class="tabular-nums"><?= e(setting('phone', '+966 50 123 4567')) ?></span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-body-md text-primary-container" aria-hidden="true">mail</span>
              <span><?= e(setting('email', 'coach@algrenta-academy.sa')) ?></span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-body-md text-primary-container" aria-hidden="true">location_on</span>
              <span><?= e(setting('address', 'جدة — حي أبرق الرغامة، المملكة العربية السعودية')) ?></span>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom Copyright Bar -->
      <div class="w-full bg-primary text-on-primary py-3 px-6 text-center">
        <p class="font-body text-label-sm">
          <?= e(setting('copyright_text', '© 2026 أكاديمية القرينتا لكرة القدم. جميع الحقوق محفوظة.')) ?>
        </p>
      </div>
    </footer>
  </div>

  <!-- Back to top -->
  <button type="button" id="back-to-top" aria-label="العودة للأعلى">
    <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_upward</span>
  </button>

  <!-- Toast container -->
  <div id="toast-container" class="fixed bottom-5 left-5 z-50 flex flex-col gap-2 max-w-xs w-full pointer-events-none"></div>

  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
  <script src="<?= e(asset('js/pwa.js')) ?>" defer></script>
</body>
</html>
