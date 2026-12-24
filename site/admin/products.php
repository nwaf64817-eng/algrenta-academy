<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $cat = in_array($_POST['category'] ?? 'gear', ['apparel', 'gear'], true) ? $_POST['category'] : 'gear';
        $price = (float)($_POST['price'] ?? 0);
        $discount = max(0, min(90, (int)($_POST['discount_percent'] ?? 0)));
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $desc = trim((string)($_POST['description'] ?? ''));
        $featured = isset($_POST['is_featured']) ? 1 : 0;

        $uploaded = null;
        try {
            if (!empty($_FILES['image_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['image_file'], 'product');
            }
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('admin/products.php');
        }

        if ($name !== '') {
            if ($id > 0) {
                if ($uploaded) {
                    db()->prepare('UPDATE products SET name=?, category=?, price=?, discount_percent=?, stock=?, description=?, is_featured=?, image=? WHERE id=?')
                        ->execute([$name, $cat, $price, $discount, $stock, $desc, $featured, $uploaded, $id]);
                } else {
                    db()->prepare('UPDATE products SET name=?, category=?, price=?, discount_percent=?, stock=?, description=?, is_featured=? WHERE id=?')
                        ->execute([$name, $cat, $price, $discount, $stock, $desc, $featured, $id]);
                }
                set_flash('success', 'تم تحديث المنتج بنجاح.');
            } else {
                $slug = make_slug($name) . '-' . random_int(100, 999);
                $img = $uploaded ?: 'assets/images/product-ball.png';
                db()->prepare('INSERT INTO products (name, slug, category, price, discount_percent, stock, image, description, is_featured) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$name, $slug, $cat, $price, $discount, $stock, $img, $desc, $featured]);
                set_flash('success', 'تمت إضافة المنتج الجديد.');
            }
        }
        redirect('admin/products.php');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'تم حذف المنتج.');
        redirect('admin/products.php');
    }
}

$products = db()->query('SELECT * FROM products ORDER BY sort_order ASC, id DESC')->fetchAll();
render_admin_header('products', 'إدارة منتجات المتجر');
?>
        <section class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-6">
          <h2 class="font-headline text-title-lg text-light-on-surface mb-4">إضافة منتج جديد</h2>
          <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="text" name="name" required placeholder="اسم المنتج" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <select name="category" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
              <option value="apparel">الملابس والأطقم</option>
              <option value="gear">معدات التدريب</option>
            </select>
            <input type="number" step="0.01" name="price" required placeholder="السعر" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" min="0" max="90" name="discount_percent" value="0" placeholder="نسبة الخصم %" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <input type="number" min="0" name="stock" value="20" placeholder="الكمية المتوفرة" class="rounded-full border-light-outline px-4 py-2 text-body-sm">
            <label class="md:col-span-2 flex items-center gap-3 rounded-xl border-2 border-dashed border-primary/40 bg-light-surface-container-low hover:border-primary px-4 py-2.5 cursor-pointer transition-colors">
              <img id="php-new-prod-preview" src="<?= e(asset('images/product-ball.png')) ?>" alt="" class="w-12 h-12 rounded-lg object-contain bg-white border border-light-outline-variant p-1 shrink-0">
              <div class="flex-1 min-w-0">
                <div class="font-headline text-label-sm text-primary">اضغط لإضافة صورة المنتج من جهازك</div>
                <div id="php-new-prod-name" class="text-label-sm text-light-on-surface-variant truncate">JPG / PNG / WEBP</div>
              </div>
              <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="if(this.files&&this.files[0]){document.getElementById('php-new-prod-name').textContent=this.files[0].name;var r=new FileReader();r.onload=function(){document.getElementById('php-new-prod-preview').src=r.result;};r.readAsDataURL(this.files[0]);}">
            </label>
            <input type="text" name="description" placeholder="وصف مختصر للمنتج" class="md:col-span-2 rounded-full border-light-outline px-4 py-2 text-body-sm">
            <label class="flex items-center gap-2 font-label text-label-md">
              <input type="checkbox" name="is_featured" checked class="rounded text-primary">
              <span>إظهار في الرئيسية</span>
            </label>
            <div class="md:col-span-3 flex justify-end">
              <button type="submit" class="rounded-full bg-primary text-on-primary px-6 py-2 font-headline text-label-md hover:bg-primary-container">إضافة المنتج</button>
            </div>
          </form>
        </section>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php foreach ($products as $prod): ?>
            <form method="POST" enctype="multipart/form-data" class="rounded-lg bg-light-surface border border-light-outline-variant shadow-sm p-5 flex flex-col gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
              <div class="w-full h-40 rounded-md bg-light-surface-container-low p-3 flex items-center justify-center">
                <img src="<?= e(image_url($prod['image'])) ?>" alt="<?= e($prod['name']) ?>" class="max-h-full object-contain">
              </div>
              <input type="text" name="name" value="<?= e($prod['name']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm font-headline">
              <div class="grid grid-cols-2 gap-2">
                <select name="category" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                  <option value="apparel" <?= $prod['category'] === 'apparel' ? 'selected' : '' ?>>ملابس وأطقم</option>
                  <option value="gear" <?= $prod['category'] === 'gear' ? 'selected' : '' ?>>معدات تدريب</option>
                </select>
                <input type="number" step="0.01" name="price" value="<?= e($prod['price']) ?>" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="number" name="discount_percent" value="<?= (int)$prod['discount_percent'] ?>" placeholder="خصم %" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
                <input type="number" name="stock" value="<?= (int)$prod['stock'] ?>" placeholder="المخزون" class="rounded-full border-light-outline px-3 py-1.5 text-body-sm">
              </div>
              <textarea name="description" rows="2" class="rounded-lg border-light-outline px-3 py-1.5 text-body-sm"><?= e($prod['description']) ?></textarea>
              <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="text-label-sm">
              <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-1.5 font-label text-label-sm">
                  <input type="checkbox" name="is_featured" <?= $prod['is_featured'] ? 'checked' : '' ?> class="rounded text-primary">
                  <span>مميز</span>
                </label>
                <div class="flex items-center gap-2">
                  <button type="submit" class="rounded-full bg-primary text-on-primary px-4 py-1.5 font-headline text-label-sm hover:bg-primary-container">حفظ</button>
                  <button type="submit" name="action" value="delete" onclick="return confirm('حذف هذا المنتج؟');" class="rounded-full bg-light-surface-container hover:bg-error hover:text-on-error px-3 py-1.5 font-label text-label-sm transition-colors">حذف</button>
                </div>
              </div>
            </form>
          <?php endforeach; ?>
        </section>
<?php render_admin_footer(); ?>
