# دليل رفع وتشغيل موقع أكاديمية القرينتا الرياضية على استضافة هوستنجر (Hostinger)

هذا المشروع مبني بالكامل بتقنية **PHP 8.0+ (يُوصى بـ 8.1 أو 8.2 أو 8.3) و MySQL/MariaDB** بدون الحاجة لأي أوامر بناء (Zero-Build) أو Node.js أو Composer — جاهز للرفع مباشرة داخل مجلد `public_html` في **Hostinger Shared / Business Hosting**.

> **مهم:** جميع ملفات الموقع داخل ملف `algrenta-hostinger.zip` موضوعة **مباشرة في المستوى الأول** (بدون مجلد `site/` إضافي)، بحيث يكون `index.php` و`.htaccess` في جذر `public_html` مباشرة عند فك الضغط.

---

## الخطوة 1: إنشاء قاعدة بيانات MySQL في هوستنجر
1. ادخل إلى لوحة تحكم **Hostinger hPanel**.
2. اذهب إلى **Websites → Manage → Databases → MySQL Databases**.
3. أنشئ قاعدة بيانات جديدة واحفظ البيانات التالية:
   - **Host:** غالباً `localhost`
   - **Port:** `3306`
   - **Database Name:** مثال `u123456789_algrenta`
   - **Username:** مثال `u123456789_user`
   - **Password:** كلمة المرور التي اخترتها

---

## الخطوة 2: رفع الملفات إلى `public_html`
1. افتح **File Manager** في هوستنجر وادخل إلى المجلد الرئيسي **`public_html`**.
2. احذف ملف `default.php` الافتراضي إن وجد.
3. ارفع ملف **`algrenta-hostinger.zip`** وفك الضغط عنه **مباشرة داخل `public_html`**.
   - تأكد أن `index.php` و`.htaccess` و`admin/` و`portal/` موجودة مباشرة داخل `public_html/` وليس داخل مجلد فرعي.
   - *(ملاحظة: إذا كنت تعمل من مستودع GitHub مباشرة، ارفع **محتويات** المجلد `site/` إلى داخل `public_html/`).*
4. تأكد من أن إصدار PHP في هوستنجر هو **PHP 8.0+** (يُوصى بـ **8.1 أو 8.2 أو 8.3**) من قسم **Advanced → PHP Configuration**.
5. تأكد من تفعيل الإضافات الأساسية: `pdo_mysql`, `mbstring`, `fileinfo` (مفعّلة افتراضياً في Hostinger).
6. تأكد من صلاحيات المجلدات: `755` للمجلدات (`config/`, `uploads/`) و`644` للملفات (`640` لـ `config/config.local.php`).

---

## الخطوة 3: التثبيت التلقائي بضغطة واحدة (`install.php`)
1. افتح المتصفح وتوجه إلى:
   ```
   https://yourdomain.com/install.php
   ```
2. راجع جدول المتطلبات (يجب أن تكون كلها خضراء).
3. أدخل بيانات قاعدة البيانات من الخطوة 1.
4. أدخل بيانات حساب **المدير العام** (الاسم، اسم المستخدم، البريد الإلكتروني، وكلمة مرور قوية من 8 أحرف أو أكثر).
5. **خيار الحساب التجريبي:** غير مفعّل افتراضياً لأمان بيئة الإنتاج. إن فعّلته للاختبار فقط، سيولّد المعالج **كلمة مرور عشوائية قوية تُعرض مرة واحدة فقط** (لا توجد أي كلمة مرور افتراضية ثابتة).
6. اضغط **«تثبيت الموقع الآن وإنشاء الجداول»**.
7. يقوم المعالج تلقائياً بـ:
   - إنشاء جميع جداول قاعدة البيانات (**21 جدولاً**).
   - تعبئة الإعدادات والبرامج والمدربين والمنتجات والمقالات والجدول الأسبوعي لفرع **جدة — حي أبرق الرغامة**.
   - إنشاء حساب المدير العام مشفّراً بـ `password_hash()`.
   - إنشاء ملف `config/config.local.php` وملف القفل `config/install.lock`.

> ⚠️ **خطوة أمان إلزامية:** بعد نجاح التثبيت، يتم قفل `install.php` تلقائياً (`HTTP 403`) عبر `config/install.lock` — ومع ذلك **احذف ملف `install.php` فوراً** من `public_html/`!

---

## البديل اليدوي: استيراد `schema.sql` وإعداد `config/config.local.php`
1. من **Hostinger hPanel → phpMyAdmin** اختر قاعدة البيانات التي أنشأتها.
2. افتح تبويب **Import** واختر الملف `database/schema.sql` ثم اضغط **Go** (سيُنشئ الجداول الـ **21** كاملة).
3. أنشئ الملف `config/config.local.php` بالمحتوى التالي (مع استبدال القيم ببياناتك الفعلية):
   ```php
   <?php
   return [
       'app_name' => 'أكاديمية القرينتا الرياضية',
       'app_env' => 'production',
       'timezone' => 'Asia/Riyadh',
       'db_host' => 'localhost',
       'db_port' => '3306',
       'db_name' => 'u123456789_algrenta',
       'db_user' => 'u123456789_user',
       'db_pass' => 'YOUR_STRONG_DB_PASSWORD',
   ];
   ```
4. أنشئ حساب المدير عبر SQL (بعد توليد hash بـ `password_hash('كلمة_المرور', PASSWORD_DEFAULT)`):
   ```sql
   INSERT INTO users (name, username, email, phone, password_hash, role, avatar_initial, branch_id, is_active)
   VALUES ('المدير العام', 'algrenta_admin', 'admin@algrenta-academy.sa', '+966 50 123 4567', 'PASTE_BCRYPT_HASH_HERE', 'admin', 'م', 1, 1);
   ```
5. أنشئ ملفاً فارغاً باسم `config/install.lock` واحذف `install.php`.

---

## جداول قاعدة البيانات (21 جدولاً)
1. `settings` — إعدادات الموقع وشريط الأخبار والخريطة
2. `branches` — الفروع (فرع جدة — حي أبرق الرغامة)
3. `users` — المستخدمون (المدراء، المدربون، اللاعبون) مع `username` و`avatar_image`
4. `hero_slides` — شرائح الهيرو الرئيسي
5. `programs` — البرامج التدريبية (كرة القدم، البادل، كرة السلة، السباحة)
6. `coaches` — طاقم التدريب
7. `products` — منتجات المتجر
8. `orders` — طلبات المتجر
9. `order_items` — تفاصيل بنود الطلبات
10. `trial_bookings` — حجوزات الحصص التجريبية والاستفسارات
11. `testimonials` — قصص النجاح والشهادات
12. `posts` — المدونة والأخبار
13. `sessions_schedule` — الجدول الأسبوعي للتدريبات
14. `player_profiles` — ملفات اللاعبين والتقييمات الفنية
15. `session_attendance` — حضور الحصص المجدولة للاعبين
16. `invoices` — سجل الفواتير والاشتراكات
17. `member_attendance` — سجل الحضور والانصراف اليومي للأعضاء
18. `services` — خدمات ومرافق الأكاديمية الإضافية
19. `sports` — الرياضات والمرافق التفاعلية (صفحة تفاصيل وتحكم كامل)
20. `facilities` — مرافق الأكاديمية في قسم «جولة في مرافقنا»
21. `facility_images` — معرض الصور المتعددة لكل مرفق (رفع وحذف وتعيين غلاف)

---

## الروابط والصفحات الرئيسية
- `/` — الصفحة الرئيسية (سلايدر + شريط أخبار متحرك + الرياضات الأربع + البرامج + المتجر + الخريطة)
- `/about.php` — من نحن وطاقم التدريب
- `/programs.php` — البرامج التدريبية
- `/stories.php` — قصص النجاح
- `/shop.php` و `/cart.php` — المتجر والسلة وإتمام الطلب
- `/blog.php` و `/post.php` — المدونة والمقالات
- `/calendar.php` — التقويم الأسبوعي والملاعب
- `/contact.php` — التواصل وحجز الحصص التجريبية
- `/login.php` و `/register.php` و `/logout.php` — المصادقة (تسجيل الدخول بالبريد أو اسم المستخدم)
- `/portal/` — **بوابة اللاعب/العميل وولي الأمر** (منفصلة تماماً عن الإدارة والمدربين، وتعرض فقط بيانات وفواتير العميل المسجّل)
  - `/portal/invoice.php` — طباعة فاتورة مستقلة للعميل (مقيّدة بحسابه فقط)
- `/admin/` — **لوحة تحكم الإدارة والعاملين** (مخفية أمنياً وترجع `HTTP 404` لغير المدراء/المدربين)
  - `/admin/trials.php` • `/admin/players.php` • `/admin/attendance.php` • `/admin/attendance_print.php`
  - `/admin/programs.php` • `/admin/orders.php` • `/admin/invoice.php` • `/admin/products.php`
  - `/admin/posts.php` • `/admin/slides.php` • `/admin/media.php` • `/admin/venues.php` • `/admin/settings.php`

---

## تفعيل HTTPS (SSL)
بعد تفعيل شهادة SSL المجانية من Hostinger hPanel، افتح `.htaccess` وأزل علامة `#` من أسطر إعادة التوجيه إلى HTTPS وترويسة HSTS:
```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```
```apache
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
```

---

## هيكل الملفات داخل `public_html/`
- `config/` — ملفات الإعدادات والاتصال (محمية عبر `.htaccess`)
- `database/schema.sql` — مخطط قاعدة البيانات الكامل (17 جدولاً + البيانات الأولية)
- `includes/` — الاتصال بـ PDO، الجلسات، المصادقة، الحماية (`CSRF`/`XSS`/Upload)، الهيدر والفوتر
- `api/` — نقاط نهاية JSON محمية بـ CSRF والتحقق من الصلاحيات وعدد الصفوف المحدّثة
- `admin/` — لوحة تحكم الإدارة والعاملين
- `portal/` — بوابة اللاعب/العميل المستقلة
- `assets/` — الصور وCSS (`motion.css`) وJS (`app.js`)
- `uploads/` — الملفات المرفوعة من الموقع (مع منع تنفيذ PHP عبر `uploads/.htaccess`)
