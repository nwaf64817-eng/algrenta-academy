<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $cat = trim((string)($_POST['category'] ?? 'التدريب'));
        $author = trim((string)($_POST['author_name'] ?? 'إدارة الأكاديمية'));
        $pubDate = trim((string)($_POST['published_at'] ?? date('Y-m-d')));
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $content = sanitize_rich_html(trim((string)($_POST['content'] ?? '')));
        $featured = isset($_POST['is_featured']) ? 1 : 0;

        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'post');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/posts.php');
        }

        if ($title !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE posts SET title=?, category=?, author_name=?, published_at=?, excerpt=?, content=?, is_featured=?, image=? WHERE id=?')
                        ->execute([$title, $cat, $author, $pubDate, $excerpt, $content, $featured, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE posts SET title=?, category=?, author_name=?, published_at=?, excerpt=?, content=?, is_featured=? WHERE id=?')
                        ->execute([$title, $cat, $author, $pubDate, $excerpt, $content, $featured, $id]);
                }
                set_flash('success', 'تم تحديث المقال بنجاح.');
            } else {
                $slug = make_slug($title) . '-' . random_int(100, 999);
                $img = $uploaded ?: 'assets/images/news-1.png';
                db()->prepare('INSERT INTO posts (title, slug, category, author_name, published_at, excerpt, content, image, is_featured, is_published) VALUES (?,?,?,?,?,?,?,?,?,1)')
                    ->execute([$title, $slug, $cat, $author, $pubDate, $excerpt, $content ?: '<p>' . e($excerpt) . '</p>', $img, $featured]);
                set_flash('success', 'تم نشر المقال الجديد.');
            }
        }
        redirect('admin/posts.php');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف المقال.');
        redirect('admin/posts.php');
    }
}

$posts = db()->query('SELECT * FROM posts ORDER BY published_at DESC, id DESC')->fetchAll();
render_admin_header('posts', 'إدارة المدونة والأخبار');
?>
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">نشر مقال جديد</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="text" name="title" required placeholder="عنوان المقال" class="md:col-span-2 rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="category" value="التدريب" placeholder="التصنيف" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="text" name="author_name" value="كابتن خالد السبيعي" placeholder="الكاتب" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="date" name="published_at" value="<?= e(date('Y-m-d')) ?>" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="rounded-full border border-light-outline px-3 py-1.5 text-body-sm bg-light-surface-container-low">
            <textarea name="excerpt" rows="2" required placeholder="ملخص مختصر يظهر في البطاقة..." class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <textarea name="content" rows="4" placeholder="محتوى المقال الكامل (يدعم وسوم HTML البسيطة مثل <p> و <h3>)..." class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"></textarea>
            <label class="flex items-center gap-2 font-label text-label-md">
              <input type="checkbox" name="is_featured" class="rounded text-primary">
              <span>مقال مميز بالرئيسية</span>
            </label>
            <div class="md:col-span-2 flex justify-end">
              <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">نشر المقال</button>
            </div>
          </form>
        </section>

        <section class="flex flex-col gap-4">
          <?php foreach ($posts as $po): ?>
            <details class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm overflow-hidden">
              <summary class="cursor-pointer p-4 flex flex-wrap items-center justify-between gap-4 hover:bg-light-surface-container-low">
                <div class="flex items-center gap-3">
                  <img src="<?= e(image_url($po['image'])) ?>" alt="" class="w-16 h-12 rounded-sm object-cover shrink-0">
                  <div>
                    <div class="font-headline text-label-md text-light-on-surface"><?= e($po['title']) ?></div>
                    <div class="font-body text-label-sm text-light-on-surface-variant tabular-nums"><?= e($po['category']) ?> • <?= e(format_arabic_date($po['published_at'])) ?> • <?= (int)$po['views_count'] ?> مشاهدة</div>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <a href="<?= e(url('post.php?slug=' . urlencode($po['slug']))) ?>" target="_blank" rel="noopener noreferrer" class="font-label text-label-sm text-primary hover:underline">معاينة</a>
                  <span class="font-label text-label-sm text-light-on-surface-variant">تعديل ▼</span>
                </div>
              </summary>
              <form method="POST" enctype="multipart/form-data" class="p-5 border-t border-light-outline-variant bg-light-surface-container-low grid grid-cols-1 md:grid-cols-3 gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)$po['id'] ?>">
                <input type="text" name="title" required value="<?= e($po['title']) ?>" class="md:col-span-2 rounded-full border-light-outline px-4 py-2 text-body-sm">
                <input type="text" name="category" value="<?= e($po['category']) ?>" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
                <input type="text" name="author_name" value="<?= e($po['author_name']) ?>" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
                <input type="date" name="published_at" value="<?= e($po['published_at']) ?>" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
                <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="text-label-sm self-center">
                <textarea name="excerpt" rows="2" class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"><?= e($po['excerpt']) ?></textarea>
                <textarea name="content" rows="4" class="md:col-span-3 rounded-lg border-light-outline px-4 py-2 text-body-sm"><?= e($po['content']) ?></textarea>
                <label class="flex items-center gap-2 font-label text-label-md">
                  <input type="checkbox" name="is_featured" <?= $po['is_featured'] ? 'checked' : '' ?> class="rounded text-primary">
                  <span>مميز بالرئيسية</span>
                </label>
                <div class="md:col-span-2 flex justify-end gap-2">
                  <button type="submit" name="action" value="delete" onclick="return confirm('حذف هذا المقال؟');" class="rounded-full bg-light-surface border border-error text-error px-4 py-2 font-label text-label-sm hover:bg-error hover:text-on-error">حذف</button>
                  <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-sm hover:bg-primary-container">حفظ التعديلات</button>
                </div>
              </form>
            </details>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
