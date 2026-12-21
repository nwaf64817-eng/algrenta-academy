<?php
declare(strict_types=1);
/**
 * Shared Admin Dashboard Layout (exact match to _9 design)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/logo.php';

$adminUser = require_admin();

function render_admin_header(string $activeKey, string $pageTitle, string $subtitle = ''): void
{
    global $adminUser;
    $flashes = get_flashes();
    $navItems = [
        ['key' => 'overview', 'label' => 'نظرة عامة', 'icon' => 'dashboard', 'href' => url('admin/')],
        ['key' => 'trials', 'label' => 'الحصص التجريبية', 'icon' => 'event_available', 'href' => url('admin/trials.php')],
        ['key' => 'players', 'label' => 'اللاعبون والأعضاء', 'icon' => 'groups', 'href' => url('admin/players.php')],
        ['key' => 'programs', 'label' => 'البرامج والمدربون', 'icon' => 'sports_soccer', 'href' => url('admin/programs.php')],
        ['key' => 'orders', 'label' => 'طلبات المتجر', 'icon' => 'shopping_bag', 'href' => url('admin/orders.php')],
        ['key' => 'products', 'label' => 'منتجات المتجر', 'icon' => 'inventory_2', 'href' => url('admin/products.php')],
        ['key' => 'posts', 'label' => 'المدونة والأخبار', 'icon' => 'article', 'href' => url('admin/posts.php')],
        ['key' => 'slides', 'label' => 'سلايدر الرئيسية', 'icon' => 'view_carousel', 'href' => url('admin/slides.php')],
        ['key' => 'media', 'label' => 'مكتبة صور الموقع', 'icon' => 'photo_library', 'href' => url('admin/media.php')],
        ['key' => 'venues', 'label' => 'الملاعب والتقويم', 'icon' => 'stadium', 'href' => url('admin/venues.php')],
        ['key' => 'settings', 'label' => 'إعدادات الموقع', 'icon' => 'settings', 'href' => url('admin/settings.php')],
    ];

    $pendingTrialsCount = 0;
    try {
        $pendingTrialsCount = (int)db()->query("SELECT COUNT(*) FROM trial_bookings WHERE status = 'pending'")->fetchColumn();
    } catch (Throwable $e) {
    }

    $pageTitleFull = $pageTitle . ' — لوحة الإدارة';
    $GLOBALS['pageTitle'] = $pageTitleFull;
    require __DIR__ . '/../includes/head.php';
    ?>
<body class="min-h-screen bg-light-surface-container-low text-light-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
  <div class="min-h-screen flex flex-col lg:flex-row">

    <!-- Persistent Admin Sidebar -->
    <aside class="w-full lg:w-72 shrink-0 bg-stadium-dark text-on-stadium flex flex-col justify-between border-l border-dark-outline-variant">
      <div class="p-6 flex flex-col gap-6">
        <div class="flex items-center gap-3 pb-4 border-b border-dark-outline-variant">
          <?= render_algrenta_logo('w-14 h-14') ?>
          <div class="flex flex-col">
            <span class="font-headline text-title-md text-on-stadium"><?= e(setting('site_short_name', 'أكاديمية القرينتا')) ?></span>
            <span class="font-label text-label-sm text-on-stadium-muted">لوحة تحكم الإدارة</span>
          </div>
        </div>

        <nav aria-label="قائمة الإدارة" class="flex flex-col gap-1">
          <?php foreach ($navItems as $item):
              $isActive = ($activeKey === $item['key']);
              $cls = $isActive
                  ? 'flex items-center justify-between gap-3 rounded-lg bg-primary text-on-primary px-4 py-2.5 font-headline text-label-lg'
                  : 'flex items-center justify-between gap-3 rounded-lg text-on-stadium-muted hover:bg-stadium-surface hover:text-on-stadium px-4 py-2.5 font-label text-label-lg transition-colors duration-state-change';
          ?>
            <a href="<?= e($item['href']) ?>" class="<?= e($cls) ?>">
              <span class="flex items-center gap-3">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true"><?= e($item['icon']) ?></span>
                <span><?= e($item['label']) ?></span>
              </span>
              <?php if ($item['key'] === 'trials' && $pendingTrialsCount > 0): ?>
                <span class="min-w-5 h-5 px-1.5 rounded-full <?= $isActive ? 'bg-on-primary text-primary' : 'bg-primary text-on-primary' ?> font-mono text-label-sm flex items-center justify-center tabular-nums"><?= $pendingTrialsCount ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="p-6 border-t border-dark-outline-variant flex flex-col gap-2.5">
        <a href="<?= e(url('')) ?>" class="flex items-center justify-center gap-2 rounded-full border border-on-stadium/30 text-on-stadium px-4 py-2.5 font-headline text-label-md hover:bg-stadium-surface transition-colors">
          <span class="material-symbols-outlined text-title-md" aria-hidden="true">open_in_new</span>
          <span>زيارة الموقع الرئيسي</span>
        </a>
        <a href="<?= e(url('logout.php')) ?>" class="flex items-center justify-center gap-2 rounded-full bg-stadium-surface text-on-stadium-muted px-4 py-2 font-headline text-label-sm hover:text-on-stadium transition-colors">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">logout</span>
          <span>تسجيل الخروج</span>
        </a>
      </div>
    </aside>

    <!-- Main Dashboard Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
      <header class="bg-light-surface border-b border-light-outline-variant px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
          <h1 class="font-headline text-headline-md text-light-on-surface"><?= e($pageTitle) ?></h1>
          <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($subtitle ?: (arabic_today() . ' • جميع الفروع')) ?></span>
        </div>

        <div class="flex items-center gap-4">
          <a href="<?= e(url('admin/trials.php?status=pending')) ?>" aria-label="الحجوزات المعلقة" class="relative w-10 h-10 rounded-full bg-light-surface-container text-light-on-surface flex items-center justify-center hover:bg-light-surface-container-high transition-colors">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">notifications</span>
            <?php if ($pendingTrialsCount > 0): ?>
              <span class="absolute top-1.5 left-1.5 w-2.5 h-2.5 rounded-full bg-primary"></span>
            <?php endif; ?>
          </a>
          <div class="flex items-center gap-3 pr-3 border-r border-light-outline-variant">
            <span class="w-10 h-10 rounded-full bg-primary text-on-primary font-headline text-label-lg flex items-center justify-center"><?= e($adminUser['avatar_initial']) ?></span>
            <div class="hidden sm:flex flex-col">
              <span class="font-headline text-label-md text-light-on-surface"><?= e($adminUser['name']) ?></span>
              <span class="font-body text-label-sm text-light-on-surface-variant"><?= $adminUser['role'] === 'admin' ? 'المدير العام' : 'مدرب معتمد' ?></span>
            </div>
          </div>
        </div>
      </header>

      <main class="p-6 lg:p-8 flex flex-col gap-8">
        <?php foreach ($flashes as $fl): ?>
          <div class="rounded-lg px-5 py-3 font-headline text-label-md <?= $fl['type'] === 'error' ? 'bg-error text-on-error' : 'bg-success text-on-success' ?>">
            <?= e($fl['message']) ?>
          </div>
        <?php endforeach; ?>
    <?php
}

function render_admin_footer(): void
{
    ?>
      </main>
    </div>
  </div>
  <div id="toast-container" class="fixed bottom-5 left-5 z-50 flex flex-col gap-2 max-w-xs w-full pointer-events-none"></div>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
    <?php
}
