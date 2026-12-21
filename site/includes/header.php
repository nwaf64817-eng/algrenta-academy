<?php
declare(strict_types=1);
/**
 * Shared public navigation header with announcement bar and centered ALGRENTA shield logo.
 * Expects: $activeNav (string: 'home'|'about'|'programs'|'stories'|'shop'|'blog'|'calendar'|'contact')
 */
$activeNav = $activeNav ?? '';
$cartBadgeCount = cart_count();
$loggedUser = current_user();
$accountHref = $loggedUser ? url('portal/') : url('login.php');
$accountLabel = $loggedUser ? 'حساب اللاعب' : 'تسجيل الدخول';

$navLinkClass = static function (string $key) use ($activeNav): string {
    $base = 'font-label text-label-lg text-on-stadium transition-colors duration-state-change ';
    return $activeNav === $key
        ? $base . 'border-b-2 border-primary-container pb-1'
        : $base . 'hover:text-primary-container';
};
?>
    <!-- Top Customizable Scrolling News Ticker -->
    <?= render_news_ticker() ?>
<?php
// Helper to render the <header> inside the Hero/Subpage dark wrapper
function render_site_header(string $activeNav = '', bool $isHome = false): void
{
    $cartBadgeCount = cart_count();
    $loggedUser = current_user();
    $accountHref = $loggedUser ? url('portal/') : url('login.php');
    $accountLabel = $loggedUser ? 'حساب اللاعب' : 'تسجيل الدخول';
    $navClass = static function (string $key) use ($activeNav): string {
        $base = 'font-label text-label-lg text-on-stadium transition-colors duration-state-change ';
        return $activeNav === $key
            ? $base . 'border-b-2 border-primary-container pb-1'
            : $base . 'hover:text-primary-container';
    };
    ?>
      <header class="site-header-sticky sticky top-0 z-40 w-full bg-stadium-dark/85 border-b border-on-stadium/15">
        <div class="max-w-[1200px] mx-auto px-6 py-3.5 flex items-center justify-between gap-4">
          <!-- Right Nav Group -->
          <nav aria-label="التنقل الرئيسي" class="hidden lg:flex items-center gap-6">
            <a href="<?= e(url('')) ?>" class="<?= e($navClass('home')) ?>">الرئيسية</a>
            <a href="<?= e(url('about.php')) ?>" class="<?= e($navClass('about')) ?>">من نحن</a>
            <a href="<?= e(url('programs.php')) ?>" class="<?= e($navClass('programs')) ?>">البرامج</a>
            <a href="<?= e(url('stories.php')) ?>" class="<?= e($navClass('stories')) ?>">قصص النجاح</a>
            <a href="<?= e(url('shop.php')) ?>" class="<?= e($navClass('shop')) ?>">المتجر</a>
            <a href="<?= e(url('blog.php')) ?>" class="<?= e($navClass('blog')) ?>">المدونة</a>
          </nav>

          <!-- Mobile menu button -->
          <button type="button" id="mobile-menu-btn" aria-label="فتح القائمة" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-stadium-surface text-on-stadium hover:bg-primary transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">menu</span>
          </button>

          <!-- Center Crest Logo -->
          <a href="<?= e(url('')) ?>" class="flex items-center justify-center shrink-0" aria-label="<?= e(setting('site_short_name', 'أكاديمية القرينتا')) ?>">
            <?= render_algrenta_logo('w-16 h-16 md:w-20 md:h-20') ?>
          </a>

          <!-- Left Nav & Utility Icons -->
          <div class="flex items-center gap-5">
            <nav aria-label="روابط إضافية" class="hidden lg:flex items-center gap-6">
              <a href="<?= e(url('calendar.php')) ?>" class="<?= e($navClass('calendar')) ?>">التقويم</a>
              <a href="<?= e(url('calendar.php#venues')) ?>" class="font-label text-label-lg text-on-stadium hover:text-primary-container transition-colors duration-state-change">الملاعب</a>
              <a href="<?= e(url('about.php#methodology')) ?>" class="font-label text-label-lg text-on-stadium hover:text-primary-container transition-colors duration-state-change">المنهج</a>
              <a href="<?= e(url('contact.php')) ?>" class="<?= e($navClass('contact')) ?>">تواصل معنا</a>
            </nav>

            <div class="flex items-center gap-2.5">
              <a href="<?= e(url('cart.php')) ?>" class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-stadium-surface text-on-stadium hover:bg-primary transition-colors duration-state-change" aria-label="سلة التسوق">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_cart</span>
                <span id="cart-badge" class="absolute -top-1 -left-1 min-w-4 h-4 px-1 rounded-full bg-primary text-on-primary font-mono text-label-sm flex items-center justify-center tabular-nums"><?= (int)$cartBadgeCount ?></span>
              </a>
              <a href="<?= e($accountHref) ?>" title="<?= e($accountLabel) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-stadium-surface text-on-stadium hover:bg-primary transition-colors duration-state-change" aria-label="<?= e($accountLabel) ?>">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true"><?= $loggedUser ? 'verified_user' : 'person' ?></span>
              </a>
            </div>
          </div>
        </div>

        <!-- Mobile Drawer Menu -->
        <div id="mobile-menu" hidden class="lg:hidden bg-stadium-dark border-t border-on-stadium/15 px-6 py-4">
          <nav class="flex flex-col gap-3 font-headline text-label-lg text-on-stadium">
            <a href="<?= e(url('')) ?>" class="py-1.5 hover:text-primary-container">الرئيسية</a>
            <a href="<?= e(url('about.php')) ?>" class="py-1.5 hover:text-primary-container">من نحن</a>
            <a href="<?= e(url('programs.php')) ?>" class="py-1.5 hover:text-primary-container">البرامج التدريبية</a>
            <a href="<?= e(url('stories.php')) ?>" class="py-1.5 hover:text-primary-container">قصص النجاح</a>
            <a href="<?= e(url('shop.php')) ?>" class="py-1.5 hover:text-primary-container">المتجر</a>
            <a href="<?= e(url('blog.php')) ?>" class="py-1.5 hover:text-primary-container">المدونة والنصائح</a>
            <a href="<?= e(url('calendar.php')) ?>" class="py-1.5 hover:text-primary-container">التقويم والملاعب</a>
            <a href="<?= e(url('contact.php')) ?>" class="py-1.5 hover:text-primary-container">تواصل معنا</a>
            <div class="pt-3 border-t border-on-stadium/15 flex items-center gap-3">
              <a href="<?= e($accountHref) ?>" class="flex-1 text-center rounded-full bg-primary text-on-primary px-4 py-2.5 text-label-md"><?= e($accountLabel) ?></a>
              <a href="<?= e(url('cart.php')) ?>" class="flex-1 text-center rounded-full border border-on-stadium/30 text-on-stadium px-4 py-2.5 text-label-md">السلة (<?= (int)$cartBadgeCount ?>)</a>
            </div>
          </nav>
        </div>
      </header>
    <?php
}
?>
