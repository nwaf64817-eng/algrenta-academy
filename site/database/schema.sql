-- =====================================================================
-- أكاديمية القرينتا لكرة القدم (ALGRENTA ACADEMY)
-- Complete MySQL / MariaDB Schema & Seed Data for Hostinger
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Site Settings
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Branches / Venues
CREATE TABLE IF NOT EXISTS `branches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `district` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `map_url` VARCHAR(500) NOT NULL DEFAULT '',
  `facilities` VARCHAR(255) NOT NULL DEFAULT 'ملاعب عشب صناعي معتمد • صالة داخلية • مواقف مجانية',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Users (Admins, Coaches, Players/Parents)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `username` VARCHAR(80) NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','coach','player') NOT NULL DEFAULT 'player',
  `avatar_initial` VARCHAR(8) NOT NULL DEFAULT 'أ',
  `avatar_image` VARCHAR(255) NULL,
  `branch_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  UNIQUE KEY `uniq_users_username` (`username`),
  KEY `idx_users_branch` (`branch_id`),
  CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Hero Slides
CREATE TABLE IF NOT EXISTS `hero_slides` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `badge_text` VARCHAR(150) NOT NULL,
  `title` VARCHAR(220) NOT NULL,
  `subtitle` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `cta_primary_text` VARCHAR(100) NOT NULL DEFAULT 'احجز حصة مجانية',
  `cta_primary_url` VARCHAR(255) NOT NULL DEFAULT 'contact.php',
  `cta_secondary_text` VARCHAR(100) NOT NULL DEFAULT 'تصفح جميع البرامج',
  `cta_secondary_url` VARCHAR(255) NOT NULL DEFAULT 'programs.php',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Training Programs
CREATE TABLE IF NOT EXISTS `programs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `age_range` VARCHAR(80) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `billing_period` VARCHAR(40) NOT NULL DEFAULT 'شهرياً',
  `sessions_per_week` INT NOT NULL DEFAULT 2,
  `duration_minutes` INT NOT NULL DEFAULT 60,
  `summary` VARCHAR(255) NOT NULL DEFAULT '',
  `image` VARCHAR(255) NULL,
  `features_json` TEXT NOT NULL,
  `capacity` INT NOT NULL DEFAULT 50,
  `enrolled_count` INT NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_programs_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Coaches
CREATE TABLE IF NOT EXISTS `coaches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `license` VARCHAR(100) NOT NULL DEFAULT '',
  `bio` TEXT NOT NULL,
  `avatar_initial` VARCHAR(8) NOT NULL DEFAULT 'ك',
  `color_class` VARCHAR(80) NOT NULL DEFAULT 'bg-primary text-on-primary',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Shop Products
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(190) NOT NULL,
  `category` ENUM('apparel','gear') NOT NULL DEFAULT 'gear',
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `original_price` DECIMAL(10,2) NULL,
  `discount_percent` INT NOT NULL DEFAULT 0,
  `stock` INT NOT NULL DEFAULT 25,
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/product-ball.png',
  `description` TEXT NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_products_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Store Orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(190) NOT NULL,
  `customer_phone` VARCHAR(40) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL DEFAULT 'الرياض',
  `shipping_address` VARCHAR(255) NOT NULL DEFAULT '',
  `payment_method` ENUM('cod','bank_transfer','card') NOT NULL DEFAULT 'cod',
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Store Order Items
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL,
  `product_name` VARCHAR(180) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Trial Bookings & Contact Inquiries
CREATE TABLE IF NOT EXISTS `trial_bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `program_id` INT UNSIGNED NULL,
  `branch_id` INT UNSIGNED NULL,
  `subject` VARCHAR(180) NOT NULL DEFAULT 'حجز حصة تجريبية مجانية',
  `message` TEXT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trials_program` (`program_id`),
  KEY `idx_trials_branch` (`branch_id`),
  KEY `idx_trials_user` (`user_id`),
  CONSTRAINT `fk_trials_program` FOREIGN KEY (`program_id`) REFERENCES `programs`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_trials_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_trials_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Testimonials / Success Stories
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `player_name` VARCHAR(150) NOT NULL,
  `age` INT NOT NULL DEFAULT 12,
  `city` VARCHAR(80) NOT NULL DEFAULT 'الرياض',
  `achievement` VARCHAR(180) NOT NULL,
  `quote` TEXT NOT NULL,
  `avatar_initial` VARCHAR(8) NOT NULL DEFAULT 'ط',
  `color_class` VARCHAR(80) NOT NULL DEFAULT 'bg-primary text-on-primary',
  `is_spotlight` TINYINT(1) NOT NULL DEFAULT 0,
  `spotlight_title` VARCHAR(220) NOT NULL DEFAULT '',
  `image` VARCHAR(255) NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Blog Posts / News & Tips
CREATE TABLE IF NOT EXISTS `posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(220) NOT NULL,
  `slug` VARCHAR(230) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'التدريب',
  `excerpt` TEXT NOT NULL,
  `content` LONGTEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/news-1.png',
  `author_name` VARCHAR(120) NOT NULL DEFAULT 'كابتن خالد السبيعي',
  `published_at` DATE NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_posts_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Weekly Training Schedule
CREATE TABLE IF NOT EXISTS `sessions_schedule` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_of_week` VARCHAR(40) NOT NULL,
  `slot_one` VARCHAR(150) NOT NULL,
  `slot_two` VARCHAR(150) NOT NULL,
  `branch_id` INT UNSIGNED NULL,
  `venue_label` VARCHAR(150) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_schedule_branch` (`branch_id`),
  CONSTRAINT `fk_schedule_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Player Profiles (Portal metrics & Coach evaluations)
CREATE TABLE IF NOT EXISTS `player_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `program_id` INT UNSIGNED NULL,
  `branch_id` INT UNSIGNED NULL,
  `subscription_status` ENUM('active','expiring','paused','expired') NOT NULL DEFAULT 'active',
  `renewal_date` DATE NULL,
  `attended_sessions` INT NOT NULL DEFAULT 0,
  `total_sessions` INT NOT NULL DEFAULT 24,
  `rating` DECIMAL(3,1) NOT NULL DEFAULT 8.0,
  `rating_delta` VARCHAR(40) NOT NULL DEFAULT '+0.5 تحسن',
  `next_session_time` VARCHAR(100) NOT NULL DEFAULT 'الثلاثاء 6:30 م',
  `next_session_venue` VARCHAR(120) NOT NULL DEFAULT 'مجمع القرينتا — جدة',
  `skill_control` INT NOT NULL DEFAULT 80,
  `skill_passing` INT NOT NULL DEFAULT 78,
  `skill_speed` INT NOT NULL DEFAULT 82,
  `skill_tactics` INT NOT NULL DEFAULT 75,
  `evaluation_month` VARCHAR(60) NOT NULL DEFAULT 'ديسمبر 2026',
  `coach_note` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_player_profile_user` (`user_id`),
  CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_profile_program` FOREIGN KEY (`program_id`) REFERENCES `programs`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_profile_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Player Session Attendance
CREATE TABLE IF NOT EXISTS `session_attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `session_title` VARCHAR(180) NOT NULL,
  `session_meta` VARCHAR(220) NOT NULL,
  `session_date` DATE NULL,
  `status` ENUM('pending','confirmed','attended','missed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attendance_user` (`user_id`),
  CONSTRAINT `fk_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Invoices & Billing History
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `title` VARCHAR(200) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `issued_at` DATE NOT NULL,
  `status` ENUM('paid','pending','delivered','cancelled') NOT NULL DEFAULT 'paid',
  `invoice_type` ENUM('subscription','order') NOT NULL DEFAULT 'subscription',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_invoice_number` (`invoice_number`),
  KEY `idx_invoices_user` (`user_id`),
  CONSTRAINT `fk_invoices_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Member Daily Check-In / Check-Out Attendance Log
CREATE TABLE IF NOT EXISTS `member_attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `check_in_time` TIME NULL,
  `check_out_time` TIME NULL,
  `status` ENUM('present','late','absent','excused') NOT NULL DEFAULT 'present',
  `notes` VARCHAR(255) NOT NULL DEFAULT '',
  `recorded_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_member_day` (`user_id`, `attendance_date`),
  KEY `idx_member_att_date` (`attendance_date`),
  CONSTRAINT `fk_member_att_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_att_admin` FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Additional Academy Services
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `price_label` VARCHAR(80) NOT NULL DEFAULT '',
  `icon` VARCHAR(60) NOT NULL DEFAULT 'sparkles',
  `image` VARCHAR(255) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Sports & Facilities Showcase (Clickable cards with full details)
CREATE TABLE IF NOT EXISTS `sports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `badge` VARCHAR(80) NOT NULL DEFAULT '',
  `icon` VARCHAR(60) NOT NULL DEFAULT 'sports_soccer',
  `short_desc` VARCHAR(255) NOT NULL DEFAULT '',
  `full_desc` TEXT NOT NULL,
  `features_json` TEXT NOT NULL,
  `age_range` VARCHAR(80) NOT NULL DEFAULT 'جميع الأعمار',
  `schedule_text` VARCHAR(180) NOT NULL DEFAULT '',
  `price_label` VARCHAR(100) NOT NULL DEFAULT '',
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/algrenta-hero-1.jpg',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Facilities Tour (Each facility supports multiple gallery photos)
CREATE TABLE IF NOT EXISTS `facilities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `cover_image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/algrenta-facility.jpg',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Facility Gallery Images (Multiple photos per facility)
CREATE TABLE IF NOT EXISTS `facility_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `facility_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(180) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fac_img_facility` (`facility_id`),
  CONSTRAINT `fk_fac_img_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SEED DATA (Safe to re-run using INSERT IGNORE)
-- =====================================================================

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'أكاديمية القرينتا الرياضية'),
('site_short_name', 'أكاديمية القرينتا'),
('logo_image', ''),
('logo_size', '72'),
('announcement_text', 'كرة القدم • البادل • كرة السلة • المسابح — احجز حصتك أو ملعبك الآن!'),
('announcement_cta', 'احجز الآن'),
('phone', '+966 50 123 4567'),
('email', 'coach@algrenta-academy.sa'),
('address', 'جدة — حي أبرق الرغامة، المملكة العربية السعودية'),
('branches_summary', 'فرع جدة — حي أبرق الرغامة'),
('currency', 'ر.س'),
('footer_bio', 'وجهة رياضية متكاملة تجمع بين أكاديميات كرة القدم، ملاعب البادل، صالات كرة السلة، والمسابح الأولمبية منذ 2014.'),
('copyright_text', '© 2026 أكاديمية القرينتا الرياضية. جميع الحقوق محفوظة.'),
('map_title', 'ملعب أكاديمية القرينتا التعليمي'),
('map_embed_url', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3712.2330144000066!2d39.3002864!3d21.4985911!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x15c3cd821d5d5b47%3A0x98a3c28e079b0ada!2z2YXYs9io2K0g2KfZhNmC2LHZitmG2KrYpyDYp9mE2KrYudmE2YrZhdmK!5e0!3m2!1sar!2ssa!4v1797879795952!5m2!1sar!2ssa'),
('map_share_url', 'https://share.google/7cgsrtng9QThzbzFa'),
('whatsapp', '+966501234567'),
('instagram', 'https://instagram.com'),
('twitter', 'https://x.com'),
('youtube', 'https://youtube.com'),
('stat_players', '+650'),
('stat_coaches', '18'),
('stat_venues', '6'),
('img_about_hero', 'assets/images/algrenta-hero-1.jpg'),
('img_services_bg', 'assets/images/algrenta-facility.jpg'),
('img_about_main', 'assets/images/algrenta-about-pitch.jpg'),
('img_about_facility', 'assets/images/algrenta-facility.jpg'),
('img_about_brand', 'assets/images/brand-board.jpg'),
('img_contact_player', 'assets/images/algrenta-about-pitch.jpg'),
('img_sport_football', 'assets/images/algrenta-hero-1.jpg'),
('img_sport_padel', 'assets/images/algrenta-padel.jpg'),
('img_sport_basketball', 'assets/images/algrenta-basketball.jpg'),
('img_sport_pool', 'assets/images/algrenta-pool.jpg'),
('whatsapp', '+966501234567'),
('instagram', ''),
('twitter', ''),
('tiktok', ''),
('snapchat', ''),
('youtube', ''),
('ticker_enabled', '1'),
('ticker_text', 'التسجيل مفتوح لموسم 2026 في كرة القدم والبادل وكرة السلة والسباحة | احجز ملعب بادل بانورامي أو صالة سلة أو حصة سباحة الآن | خصم 15% على باقات الاشتراك الشامل للأعضاء | مسابح داخلية مكيفة ومدربون معتمدون'),
('ticker_bg', '#5B0E24'),
('ticker_color', '#FFFFFF'),
('ticker_speed', '28'),
('ticker_link', 'contact.php?subject=trial');

INSERT IGNORE INTO `branches` (`id`, `name`, `city`, `district`, `description`, `address`, `facilities`, `sort_order`) VALUES
(1, 'جدة — حي أبرق الرغامة', 'جدة', 'أبرق الرغامة', 'مجمع أكاديمية القرينتا الرياضي المتكامل في جدة: ملاعب كرة قدم عشب صناعي معتمد، ملاعب بادل بانورامية، صالة كرة سلة، ومسابح تعليمية داخلية بإشراف مدربين معتمدين.', 'طريق الملك عبدالله الفرعي، حي أبرق الرغامة، خلف قاعة درة الأفراح، جدة 21458', 'كرة قدم • ملاعب بادل • كرة سلة • مسابح داخلية • مواقف مجانية', 1);

INSERT IGNORE INTO `hero_slides` (`id`, `badge_text`, `title`, `subtitle`, `image`, `cta_primary_text`, `cta_primary_url`, `cta_secondary_text`, `cta_secondary_url`, `sort_order`) VALUES
(1, 'أكاديمية القرينتا الرياضية • كرة قدم • بادل • سلة • مسابح', 'مجمعك الرياضي المتكامل!', 'كرة القدم، ملاعب البادل البانورامية، صالات كرة السلة المكيفة، والمسابح الأولمبية الدافئة — تجربة تدريبية وترفيهية عالمية المستوى.', 'assets/images/algrenta-hero-1.jpg', 'احجز حصتك أو ملعبك', 'contact.php?subject=trial', 'تصفح جميع الرياضات', 'programs.php', 1),
(2, 'ملاعب بادل زجاجية بانورامية', 'احجز ملعب البادل الآن!', 'ملاعب بادل بإضاءة ليلية احترافية، حصص تدريب فردية وجماعية، وتجهيزات متكاملة لكل المستويات.', 'assets/images/algrenta-padel.jpg', 'احجز ملعب بادل', 'contact.php?subject=trial', 'البرامج والأسعار', 'programs.php', 2),
(3, 'صالات كرة سلة داخلية مكيفة', 'أكاديمية كرة السلة', 'أرضية خشبية معتمدة وتدريبات متقدمة في المراوغة والتسديد وبطولات شهرية للشباب والناشئين.', 'assets/images/algrenta-basketball.jpg', 'انضم لكرة السلة', 'contact.php?subject=trial', 'الجدول والملاعب', 'calendar.php', 3),
(4, 'مسابح داخلية دافئة ومنظمة', 'مدرسة السباحة والمسابح', 'مسابح مجهزة بنظام تنقية حديث وإشراف مدربين ومنقذين معتمدين لتعليم السباحة وتطوير اللياقة.', 'assets/images/algrenta-pool.jpg', 'احجز حصة سباحة', 'contact.php?subject=trial', 'تعرف علينا', 'about.php', 4);

INSERT IGNORE INTO `programs` (`id`, `title`, `slug`, `age_range`, `price`, `billing_period`, `sessions_per_week`, `duration_minutes`, `summary`, `image`, `features_json`, `capacity`, `enrolled_count`, `is_featured`, `sort_order`) VALUES
(1, 'براعم القرينتا', 'little-kicks', '3–5 سنوات', 180.00, 'شهرياً', 1, 45, 'تأسيس حركي ممتع وآمن للأطفال الصغار.', 'assets/images/algrenta-prog-cubs.jpg', '["حصة واحدة أسبوعياً (45 دقيقة)","تعلّم ممتع قائم على اللعب","أساسيات التوازن والتنسيق الحركي","تنمية المهارات الاجتماعية","متابعة تفاعلية مع أولياء الأمور"]', 120, 98, 1, 1),
(2, 'ناشئو القرينتا', 'youth-academy', '6–12 سنة', 220.00, 'شهرياً', 2, 60, 'البرنامج الأكثر طلباً لتطوير المهارات الأساسية والفنية.', 'assets/images/algrenta-prog-youth.jpg', '["حصتان أسبوعياً (60 دقيقة)","تركيز مكثف على المهارات الفنية","التمرير، المراوغة، والتسديد المتقن","مباريات مصغرة لتطوير الرؤية","تحديات مهارية أسبوعية وتقارير دورية"]', 280, 263, 1, 2),
(3, 'نخبة القرينتا', 'elite-squad', '13–17 سنة', 250.00, 'شهرياً', 3, 75, 'تأهيل تكتيكي وبدني متقدم للاعبي النخبة.', 'assets/images/algrenta-prog-elite.jpg', '["3 حصص أسبوعياً (75 دقيقة)","تقنيات متقدمة وسرعة الأداء","الوعي التكتيكي والتحرك بدون كرة","الإعداد البدني واللياقة التنافسية","تأهيل لاختبارات الأندية الرسمية"]', 220, 167, 1, 3),
(4, 'محترفو القرينتا', 'pro-pathway', '18–23 سنة', 300.00, 'شهرياً', 4, 90, 'مسار احترافي عالي الشدة مع تحليل أداء بالفيديو.', 'assets/images/algrenta-prog-pro.jpg', '["تدريب بدني وفني عالي الشدة","تحليل أداء بالفيديو","مباريات ودية مع فرق أندية","خطة تغذية ولياقة مخصصة"]', 160, 130, 0, 4),
(5, 'أكاديمية وحجز ملاعب البادل', 'padel-academy', 'جميع الأعمار', 240.00, 'شهرياً', 2, 60, 'ملاعب بادل زجاجية بانورامية بإضاءة ليلية وتدريب احترافي.', 'assets/images/algrenta-padel.jpg', '["ملاعب بانورامية معتمدة","حصص تدريب فردية وجماعية","توفير مضارب وكرات بادل","إمكانية الحجز بالساعة أو شهرياً"]', 100, 78, 1, 5),
(6, 'أكاديمية كرة السلة', 'basketball-academy', '6–23 سنة', 220.00, 'شهرياً', 2, 60, 'صالة كرة سلة داخلية مكيفة بأرضية خشبية معتمدة.', 'assets/images/algrenta-basketball.jpg', '["أرضية خشبية معتمدة ومكيفة","مهارات المراوغة والتسديد والتمرير","بطولات داخلية ودوريات شهرية","تدريب لياقة ورشاقة متقدم"]', 120, 94, 1, 6),
(7, 'مدرسة السباحة والمسابح', 'swimming-academy', '4–23 سنة', 260.00, 'شهرياً', 2, 60, 'مسابح داخلية مكيفة بنظام تنقية متطور وتعليم جميع المهارات.', 'assets/images/algrenta-pool.jpg', '["مسابح داخلية دافئة ومكيفة","تعليم السباحة من الصفر حتى الاحتراف","إشراف منقذين ومدربين معتمدين","مسارات خاصة للأطفال والشباب"]', 110, 88, 1, 7);

INSERT IGNORE INTO `services` (`id`, `title`, `description`, `price_label`, `icon`, `image`, `sort_order`) VALUES
(1, 'التدريب الفردي المكثف (1 على 1)', 'جلسات تدريبية خاصة مصممة لتطوير مهارات اللاعب الفردية وسرعته ودقة التسديد مع مدرب معتمد.', 'ابتداءً من 150 ر.س / حصة', 'target', 'assets/images/algrenta-about-pitch.jpg', 1),
(2, 'صالة اللياقة والاستشفاء الرياضي', 'صالة حديثة لتقوية العضلات وبرامج التأهيل والاستشفاء الرياضي للاعبين والأعضاء.', 'متاح ضمن باقات النخبة', 'dumbbell', 'assets/images/algrenta-gym-service.jpg', 2),
(3, 'حجز الملاعب بالساعة والبطولات', 'احجز ملاعب كرة القدم أو البادل البانورامية أو صالة السلة لمباريات الفرق والبطولات الخاصة.', 'حجز مرن بالساعة', 'calendar-check', 'assets/images/algrenta-facility.jpg', 3),
(4, 'تحليل الأداء وتقارير التطور', 'تصوير وتحليل فني للمباريات مع تقارير شهرية مفصلة تُعرض مباشرة في بوابة اللاعب.', 'مجاني للأعضاء', 'activity', 'assets/images/algrenta-champions.jpg', 4);

INSERT IGNORE INTO `sports` (`id`, `title`, `badge`, `icon`, `short_desc`, `full_desc`, `features_json`, `age_range`, `schedule_text`, `price_label`, `image`, `sort_order`) VALUES
(1, 'كرة القدم', 'ملاعب FIFA', 'sports_soccer', 'ملاعب عشب صناعي معتمد وبرامج من البراعم حتى المحترفين.', 'تقدم أكاديمية القرينتا بيئة تدريبية متكاملة لكرة القدم وكرة الصالات في جدة — حي أبرق الرغامة، على ملاعب عشب صناعي معتمد بإضاءة ليلية احترافية ومناهج حديثة بإشراف مدربين مرخصين (UEFA / AFC).', '["ملاعب عشب صناعي معتمد FIFA","مجموعات صغيرة (بحد أقصى 8 لاعبين لكل مدرب)","تدريبات فنية وتكتيكية وتحليل أداء","مباريات ودية وتقييمات شهرية ببوابة اللاعب"]', '3–23 سنة', 'الأحد إلى السبت • 4:00 م – 9:00 م', 'ابتداءً من 180 ر.س / شهرياً', 'assets/images/algrenta-hero-1.jpg', 1),
(2, 'ملاعب البادل', 'بانورامية', 'sports_tennis', 'ملاعب زجاجية بانورامية بإضاءة ليلية وتدريب وحجز مباشر.', 'ملاعب بادل زجاجية بانورامية حديثة مصممة وفق أعلى المعايير العالمية مع إضاءة LED ليلية مريحة، وحصص تدريب فردية وجماعية لجميع المستويات، مع إمكانية الحجز بالساعة أو بالاشتراك الشهري.', '["ملاعب زجاجية بانورامية معتمدة","إضاءة ليلية احترافية بدون وهج","توفير مضارب وكرات بادل احترافية","حصص تدريب للمبتدئين والمتقدمين وبطولات شهرية"]', 'جميع الأعمار', 'يومياً • 4:00 م – 12:00 ص', 'ابتداءً من 240 ر.س / شهرياً أو بالساعة', 'assets/images/algrenta-padel.jpg', 2),
(3, 'كرة السلة', 'صالة مكيفة', 'sports_basketball', 'صالة داخلية مكيفة بأرضية خشبية معتمدة ومدربين متخصصين.', 'صالة كرة سلة داخلية مكيفة بالكامل بأرضية خشبية احترافية، تركز على مهارات المراوغة والتمرير والتسديد والتمركز الدفاعي والهجومي وتنظيم دوريات تنافسية للشباب والناشئين.', '["صالة مغلقة مكيفة طوال العام","أرضية خشبية عالية الجودة ومانعة للانزلاق","تطوير مهارات المراوغة والتسديد الثلاثي","بطولات ودوريات داخلية شهرية"]', '6–23 سنة', 'الأحد، الثلاثاء، الخميس • 4:30 م – 8:30 م', '220 ر.س / شهرياً', 'assets/images/algrenta-basketball.jpg', 3),
(4, 'المسابح والسباحة', 'أولمبية دافئة', 'pool', 'مسابح داخلية دافئة ومنظمة لتعليم السباحة وتطوير اللياقة.', 'مسابح داخلية حديثة ومكيفة بنظام تنقية متطور وإشراف مستمر من منقذين ومدربين معتمدين، لتعليم السباحة من الصفر حتى الاحتراف وبناء اللياقة البدنية في بيئة آمنة وراقية.', '["مسابح داخلية دافئة ومكيفة","نظام تنقية وتعقيم حديث للمياه","إشراف منقذين ومدربين معتمدين","مسارات منفصلة للأطفال والناشئين والشباب"]', '4–23 سنة', 'يومياً • 4:00 م – 9:30 م', '260 ر.س / شهرياً', 'assets/images/algrenta-pool.jpg', 4);

INSERT IGNORE INTO `coaches` (`id`, `name`, `title`, `license`, `bio`, `avatar_initial`, `color_class`, `sort_order`) VALUES
(1, 'كابتن خالد السبيعي', 'المدير الفني', 'رخصة UEFA A', 'خبرة 12 عاماً في تدريب قطاعات الناشئين والشباب وتطوير المهارات الفردية للاعبي الوسط والهجوم.', 'خ', 'bg-primary text-on-primary', 1),
(2, 'كابتن مازن الشهري', 'مدرب كرة الصالات', 'رخصة AFC B', 'متخصص في مهارات المراوغة والتحكم السريع بالكرة وتطوير ردود الفعل الذهنية تحت الضغط.', 'م', 'bg-stadium-dark text-on-stadium', 2),
(3, 'كابتن سعد الحربي', 'مدرب البراعم والتأهيل الحركي', 'رخصة AFC C', 'يركز على التأسيس الحركي السليم وبناء الثقة لدى الأطفال من عمر 3 إلى 8 سنوات بأسلوب محبب.', 'س', 'bg-primary-container text-on-primary-container', 3);

INSERT IGNORE INTO `products` (`id`, `name`, `slug`, `category`, `price`, `original_price`, `discount_percent`, `stock`, `image`, `description`, `is_featured`, `sort_order`) VALUES
(1, 'قميص تدريب القرينتا الرسمي', 'algrenta-training-jersey', 'apparel', 95.00, 112.00, 15, 45, 'assets/images/algrenta-jersey-pro.jpg', 'قميص التدريب الرسمي لأكاديمية القرينتا بخامة رياضية عالية التهوية تمتص العرق، مناسب للتدريبات والمباريات.', 1, 1),
(2, 'كرة قدم صالات احترافية', 'pro-futsal-ball', 'gear', 135.00, 150.00, 10, 30, 'assets/images/algrenta-ball-pro.jpg', 'كرة صالات معتمدة مقاس 4 منخفضة الارتداد لتحكم مثالي في المساحات الضيقة.', 1, 2),
(3, 'حذاء كرة قدم رياضي', 'pro-football-boots', 'apparel', 175.00, 199.00, 12, 22, 'assets/images/product-boots.png', 'حذاء خفيف الوزن يوفر ثباتاً ممتازاً على العشب الصناعي ودقة عالية في التسديد والتمرير.', 1, 3),
(4, 'طقم أقماع تدريب (20 قطعة)', 'training-cones-set', 'gear', 60.00, 70.00, 15, 60, 'assets/images/product-cones.png', 'مجموعة أقماع مرنة ومتينة متعددة الألوان لتمارين الرشاقة، السرعة، والتحكم بالكرة.', 1, 4),
(5, 'باقة تجهيزات القرينتا المتكاملة', 'algrenta-full-kit', 'apparel', 240.00, 290.00, 17, 18, 'assets/images/brand-board.jpg', 'باقة أكاديمية القرينتا الكاملة تشمل القميص الرسمي، الكاب، الوشاح، وزجاجة المياه الرياضية.', 0, 5),
(6, 'مضرب بادل كربون احترافي', 'algrenta-padel-racket', 'gear', 320.00, 380.00, 16, 20, 'assets/images/algrenta-padel-racket.jpg', 'مضرب بادل احترافي من ألياف الكربون بتوازن مثالي وإطار عنابي فاخر مع مقبض مريح مضاد للانزلاق.', 1, 6);

INSERT IGNORE INTO `testimonials` (`id`, `player_name`, `age`, `city`, `achievement`, `quote`, `avatar_initial`, `color_class`, `is_spotlight`, `spotlight_title`, `image`, `is_featured`, `sort_order`) VALUES
(1, 'طارق الدوسري', 14, 'الرياض', 'اختيار لمنتخب المنطقة', 'أكاديمية القرينتا غيّرت مستواي بالكامل! تدريبات الصالات طورت لمستي الأولى والتحكم بالكرة في المساحات الضيقة.', 'ط', 'bg-primary text-on-primary', 0, '', NULL, 1, 1),
(2, 'يوسف القحطاني', 16, 'جدة', 'الانضمام لأكاديمية نادٍ محترف', 'المدربون آمنوا بموهبتي منذ اليوم الأول. أساليبهم التدريبية مذهلة وقد تحسن أدائي بشكل واضح خلال 6 أشهر فقط.', 'ي', 'bg-stadium-dark text-on-stadium', 1, 'من الحصة التجريبية إلى التوقيع مع فريق الناشئين', 'assets/images/contact-player.png', 1, 2),
(3, 'فيصل العتيبي', 9, 'الدمام', 'قائد الفريق وهداف الموسم', 'كان ابني خجولاً ويفتقد للثقة داخل الملعب، واليوم أصبح قائد فريقه وهداف البطولة بفضل دعم المدربين.', 'ف', 'bg-success text-on-success', 0, '', NULL, 1, 3),
(4, 'عمر الغامدي', 11, 'الخبر', 'جائزة أفضل لاعب صاعد', 'التنظيم والانضباط في الحصص والتقارير الشهرية جعلتنا نتابع تطور عمر خطوة بخطوة. تجربة رائعة للأسرة.', 'ع', 'bg-primary-container text-on-primary-container', 0, '', NULL, 1, 4),
(5, 'سعود المالكي', 22, 'جدة', 'بطل بطولة البادل المفتوحة', 'ملاعب البادل البانورامية والإضاءة الليلية خيالية! خلال 3 أشهر مع المدرب طورت الإرسال والتحكم بالشباك وفزت بأول بطولة لي.', 'س', 'bg-primary text-on-primary', 0, '', NULL, 1, 5),
(6, 'زياد الشهري', 15, 'الرياض', 'هداف دوري السلة للشباب', 'أرضية صالة كرة السلة والتكييف ممتازين، وتدريبات التسديد والتكتيك رفعت مستواي بشكل واضح حتى أصبحت هداف الدوري المدرسي.', 'ز', 'bg-stadium-dark text-on-stadium', 0, '', NULL, 1, 6),
(7, 'ريان الحربي', 10, 'الدمام', 'ميدالية ذهبية في السباحة الحرة', 'دخل ابني مدرسة السباحة وهو لا يجيد العوم، واليوم يسبح بثقة كاملة وفاز بالميدالية الذهبية في سباق 50م حرة.', 'ر', 'bg-success text-on-success', 0, '', NULL, 1, 7),
(8, 'لينا القحطاني', 19, 'جدة', 'المركز الأول — بادل سيدات', 'بيئة راقية وآمنة ومجهزة بالكامل. التدريب الاحترافي والتقارير الأسبوعية ساعدتني في بناء لياقة ممتازة والمنافسة بثقة.', 'ل', 'bg-primary-container text-on-primary-container', 0, '', NULL, 1, 8);

INSERT IGNORE INTO `posts` (`id`, `title`, `slug`, `category`, `excerpt`, `content`, `image`, `author_name`, `published_at`, `is_featured`, `is_published`) VALUES
(1, 'تحديد الأهداف للرياضيين الشباب', 'goal-setting-young-athletes', 'التدريب', 'كيف تضع أهدافاً واقعية ومحفزة تساعد اللاعبين الصغار على الاستمرار في التطور والاستمتاع باللعبة.', '<p>يُعد تحديد الأهداف خطوة جوهرية في رحلة كل لاعب كرة قدم ناشئ. عندما يعرف اللاعب ما يسعى لتحقيقه خلال الأسابيع والأشهر القادمة، يصبح حضوره للتدريب أكثر تركيزاً وحماساً.</p><h3>ابدأ بأهداف صغيرة قابلة للقياس</h3><p>بدلاً من قول أريد أن أصبح أفضل لاعب، يمكن تحديد هدف واضح مثل تحسين دقة التمرير بالقدم اليسرى خلال 4 أسابيع أو زيادة عدد لمسات الكرة الصحيحة تحت الضغط.</p><h3>المتابعة مع المدرب وولي الأمر</h3><p>في أكاديمية القرينتا، نُصدر تقارير تقييم دورية تتيح للاعب وأسرته رؤية التقدم بالأرقام والنسب الواضحة مما يعزز الثقة بالنفس ويحافظ على الشغف باللعبة.</p>', 'assets/images/news-1.png', 'كابتن خالد السبيعي', '2026-12-10', 1, 1),
(2, 'اتخاذ القرار تحت الضغط', 'decision-making-under-pressure', 'التكتيك', 'أساليب عملية لتسريع التفكير الذهني واتخاذ القرار الصحيح في المواقف الحاسمة أثناء المباريات.', '<p>اللاعب المميز ليس فقط من يمتلك مهارة فردية عالية، بل من يقرأ الملعب قبل استلام الكرة ويتخذ القرار الأسرع والأدق في جزء من الثانية.</p><h3>المسح البصري المستمر</h3><p>ندرب لاعبينا في حصص كرة الصالات على رفع الرأس واستكشاف المساحات المحيطة قبل وصول الكرة، لتقليص زمن التفكير عند مواجهة الخصم.</p><h3>المباريات المصغرة عالية الإيقاع</h3><p>اللعب في مساحات ضيقة مثل 4 ضد 4 يضاعف عدد المواقف التي تتطلب قراراً فورياً مما يبني ذكاءً ميدانياً استثنائياً.</p>', 'assets/images/news-2.png', 'كابتن مازن الشهري', '2026-12-06', 1, 1),
(3, 'الاستعداد لاختبارات الأداء الكروية', 'preparing-football-trials', 'الإعداد', 'خطوات عملية للتجهيز البدني والذهني قبل يوم التجربة مع كشافي الأندية الرسمية.', '<p>يمثل يوم التجربة مع الأندية محطة مهمة في مسيرة كل لاعب طموح. الإعداد الصحيح قبل هذا اليوم يصنع فارقاً كبيراً في الأداء داخل الملعب.</p><p>احرص على النوم الكافي، التغذية المتوازنة، الوصول المبكر للإحماء، والتركيز على إبراز نقاط قوتك الطبيعية مع اللعب الجماعي الهادئ.</p>', 'assets/images/news-1.png', 'كابتن خالد السبيعي', '2026-12-01', 0, 1),
(4, 'عقلية كرة القدم: صناعة الأبطال', 'football-mindset-champions', 'علم النفس الرياضي', 'كيف يبني المدربون ثقة اللاعب بنفسه ومرونته الذهنية لتجاوز الخسارة والتطور المستمر.', '<p>الثبات الذهني هو ما يفرق بين الموهبة العابرة واللاعب المحترف المستمر. نتعلم من كل مباراة ونحول الأخطاء إلى دروس تدريبية عملية.</p>', 'assets/images/hero-match.png', 'كابتن سعد الحربي', '2026-11-26', 0, 1),
(5, 'مواهب محلية بمعايير تدريب عالمية', 'local-talent-global-standards', 'أخبار الأكاديمية', 'كيف نقلت أكاديمية القرينتا منهجيات التدريب العالمية إلى مجمعنا الرياضي في جدة.', '<p>منذ تأسيس أكاديمية القرينتا عام 2014، ركزنا على تقديم أعلى جودة تدريبية ببيئة رياضية عربية محترفة تجمع بين الانضباط والمتعة في جدة.</p>', 'assets/images/news-2.png', 'إدارة الأكاديمية', '2026-11-20', 0, 1),
(6, 'حياة الأكاديمية: كواليس التدريبات', 'academy-life-behind-scenes', 'أخبار الأكاديمية', 'جولة داخل الحصص المسائية وتدريبات النخبة في مجمع القرينتا الرياضي بجدة.', '<p>نشارككم لمحات من أجواء الحماس والعمل الجماعي داخل ملاعب أكاديمية القرينتا في حي أبرق الرغامة بجدة.</p>', 'assets/images/stadium-night.png', 'إدارة الأكاديمية', '2026-11-15', 0, 1);

INSERT IGNORE INTO `sessions_schedule` (`id`, `day_of_week`, `slot_one`, `slot_two`, `branch_id`, `venue_label`, `sort_order`) VALUES
(1, 'الأحد', '4:30 – 5:30 م (براعم 3–5)', '6:00 – 7:15 م (ناشئين 6–12)', 1, 'مجمع القرينتا — جدة (حي أبرق الرغامة)', 1),
(2, 'الثلاثاء', '5:00 – 6:15 م (ناشئين 6–12)', '6:30 – 7:45 م (نخبة 13–17)', 1, 'مجمع القرينتا — جدة (حي أبرق الرغامة)', 2),
(3, 'الخميس', '4:30 – 5:45 م (نخبة 13–17)', '6:00 – 7:30 م (محترفون 18–23)', 1, 'مجمع القرينتا — جدة (حي أبرق الرغامة)', 3),
(4, 'السبت', '4:00 – 5:00 م (حصص تجريبية)', '5:30 – 7:00 م (مباريات ودية وبادل وسباحة)', 1, 'مجمع القرينتا — جدة (حي أبرق الرغامة)', 4);

INSERT IGNORE INTO `trial_bookings` (`id`, `name`, `email`, `phone`, `program_id`, `branch_id`, `subject`, `message`, `status`) VALUES
(1, 'راشد المالكي', 'rashed@example.com', '0551234501', 2, 1, 'حجز حصة تجريبية مجانية', 'أرغب في تسجيل ابني البالغ من العمر 10 سنوات.', 'pending'),
(2, 'سلمان الحربي', 'salman@example.com', '0551234502', 3, 1, 'حجز حصة تجريبية مجانية', 'لاعب وسط ويبحث عن برنامج نخبة.', 'pending'),
(3, 'بدر العنزي', 'bader@example.com', '0551234503', 1, 1, 'حجز حصة تجريبية مجانية', 'حصة تجريبية للبراعم يوم السبت.', 'confirmed'),
(4, 'نواف الزهراني', 'nawaf@example.com', '0551234504', 4, 1, 'الاستفسار عن برنامج المحترفين', 'أرغب في الانضمام للتدريبات المسائية.', 'confirmed');

INSERT IGNORE INTO `orders` (`id`, `order_number`, `customer_name`, `customer_email`, `customer_phone`, `shipping_city`, `shipping_address`, `payment_method`, `total_amount`, `status`, `notes`) VALUES
(1, 'ORD-4092', 'فيصل الشمري', 'faisal@example.com', '0509876541', 'الرياض', 'حي الياسمين', 'cod', 230.00, 'pending', 'التوصيل بعد الساعة 5 مساءً'),
(2, 'ORD-4091', 'ماجد القحطاني', 'majed@example.com', '0509876542', 'جدة', 'حي أبحر الشمالية', 'bank_transfer', 175.00, 'processing', 'مقاس الحذاء 41');

INSERT IGNORE INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 1, 'قميص تدريب القرينتا الرسمي', 95.00, 1, 95.00),
(2, 1, 2, 'كرة قدم صالات احترافية', 135.00, 1, 135.00),
(3, 2, 3, 'حذاء كرة قدم رياضي', 175.00, 1, 175.00);

INSERT IGNORE INTO `facilities` (`id`, `title`, `description`, `cover_image`, `sort_order`) VALUES
(1, 'ملاعب كرة القدم الخارجية', 'ملاعب عشب صناعي معتمد FIFA بإضاءة ليلية احترافية ومناطق تدريب وتجهيز متكاملة لجميع الفئات العمرية.', 'assets/images/algrenta-hero-1.jpg', 1),
(2, 'ملاعب البادل البانورامية', 'ملاعب بادل زجاجية بانورامية حديثة بإضاءة ليلية مريحة وحجز مرن بالساعة أو ضمن الباقات الشهرية.', 'assets/images/algrenta-padel.jpg', 2),
(3, 'صالة كرة السلة المكيفة', 'صالة داخلية مكيفة بالكامل بأرضية خشبية معتمدة ومدرجات مريحة للتدريبات والبطولات الشهرية.', 'assets/images/algrenta-basketball.jpg', 3),
(4, 'المسبح الداخلي الدافئ', 'مسابح داخلية دافئة بنظام تنقية حديث وإشراف مدربين ومنقذين معتمدين لتعليم السباحة وتطوير اللياقة.', 'assets/images/algrenta-pool.jpg', 4),
(5, 'تتويج أبطال القرينتا', 'لقطات من بطولاتنا الداخلية ومنصات التتويج والاحتفال بإنجازات لاعبينا في جميع الرياضات.', 'assets/images/algrenta-champions.jpg', 5),
(6, 'المجمع الرياضي المتكامل', 'نظرة شاملة على مجمع أكاديمية القرينتا في جدة — حي أبرق الرغامة، ومرافقه الرياضية والخدمية الحديثة.', 'assets/images/algrenta-facility.jpg', 6);

INSERT IGNORE INTO `facility_images` (`id`, `facility_id`, `image_path`, `caption`, `sort_order`) VALUES
(1, 1, 'assets/images/algrenta-hero-1.jpg', 'الملعب الرئيسي أثناء التدريب المسائي', 1),
(2, 1, 'assets/images/algrenta-about-pitch.jpg', 'حصص التأسيس والمهارات الفنية', 2),
(3, 1, 'assets/images/algrenta-prog-elite.jpg', 'تدريبات النخبة تحت الإضاءة الليلية', 3),
(4, 2, 'assets/images/algrenta-padel.jpg', 'ملاعب البادل الزجاجية البانورامية', 1),
(5, 2, 'assets/images/algrenta-padel-racket.jpg', 'معدات ومضارب البادل الاحترافية', 2),
(6, 3, 'assets/images/algrenta-basketball.jpg', 'صالة كرة السلة الداخلية المكيفة', 1),
(7, 4, 'assets/images/algrenta-pool.jpg', 'المسبح الأولمبي الداخلي الدافئ', 1),
(11, 4, 'assets/images/algrenta-real-pool-1.jpg', 'مسبح القرينتا التعليمي — لقطة حقيقية من التدريب', 2),
(8, 5, 'assets/images/algrenta-champions.jpg', 'احتفال تتويج أبطال الأكاديمية', 1),
(9, 6, 'assets/images/algrenta-facility.jpg', 'المجمع الرياضي المتكامل — جدة', 1),
(10, 6, 'assets/images/algrenta-gym-service.jpg', 'صالة اللياقة والاستشفاء الرياضي', 2);
