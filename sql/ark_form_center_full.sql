SET NAMES utf8mb4;
CREATE DATABASE ark_form_center
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ark_form_center;


-- USERS / ROLES  (customer, admin, manager, support)
CREATE TABLE users (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150) NOT NULL,
  phone         VARCHAR(30)  NOT NULL,
  email         VARCHAR(190) NOT NULL,
  email_verified_at DATETIME NULL,
  profile_image VARCHAR(255) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','admin','manager','support') NOT NULL DEFAULT 'customer',
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  active_session_hash CHAR(64) NULL,
  active_session_expires_at DATETIME NULL DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE email_login_otps (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  used_at DATETIME NULL,
  KEY idx_email_otp_user_created (user_id, created_at),
  KEY idx_email_otp_expiry (expires_at),
  CONSTRAINT fk_email_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reset_token (token_hash),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_reset_otps (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  used_at DATETIME NULL,
  KEY idx_password_reset_otp_user_created (user_id, created_at),
  KEY idx_password_reset_otp_expiry (expires_at),
  CONSTRAINT fk_password_reset_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45)  NOT NULL,
  success    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempt (identifier, ip_address, created_at)
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        BIGINT UNSIGNED NOT NULL,
  label          VARCHAR(60)  NOT NULL DEFAULT 'Home',
  recipient_name VARCHAR(150) NOT NULL,
  phone          VARCHAR(30)  NOT NULL,
  address_line   VARCHAR(300) NOT NULL,
  city           VARCHAR(100) NOT NULL DEFAULT 'Hyderabad',
  is_default     TINYINT(1) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- CATALOGUE
CREATE TABLE categories (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  slug          VARCHAR(150) NOT NULL,
  description   TEXT NULL,
  image_path    VARCHAR(255) NULL,
  icon          VARCHAR(60) NOT NULL DEFAULT 'bi-grid',
  display_order INT NOT NULL DEFAULT 0,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cat_slug (slug)
) ENGINE=InnoDB;


-- STUDENT EDUCATION LEVELS (reference data used by Students section, products & packages)
CREATE TABLE education_levels (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  slug          VARCHAR(150) NOT NULL,
  age_hint      VARCHAR(80)  NULL,
  description   TEXT NULL,
  icon          VARCHAR(60) NOT NULL DEFAULT 'bi-mortarboard',
  display_order INT NOT NULL DEFAULT 0,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_level_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE products (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id       BIGINT UNSIGNED NULL,
  name              VARCHAR(180) NOT NULL,
  slug              VARCHAR(200) NOT NULL,
  sku               VARCHAR(80) NULL,
  short_description VARCHAR(500) NULL,
  description       TEXT NULL,
  specifications    TEXT NULL,
  price             DECIMAL(12,2) NULL,
  sale_price        DECIMAL(12,2) NULL,
  availability      ENUM('in_stock','out_of_stock','enquire') NOT NULL DEFAULT 'enquire',
  is_featured       TINYINT(1) NOT NULL DEFAULT 0,
  view_count        INT UNSIGNED NOT NULL DEFAULT 0,
  status            ENUM('published','draft','archived') NOT NULL DEFAULT 'draft',
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_prod_slug (slug),
  UNIQUE KEY uq_prod_sku (sku),
  KEY idx_prod_cat (category_id, status),
  KEY idx_prod_feat (is_featured, status),
  FULLTEXT KEY ft_prod (name, short_description),
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id    BIGINT UNSIGNED NOT NULL,
  image_path    VARCHAR(255) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pimg_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_levels (
  product_id BIGINT UNSIGNED NOT NULL,
  level_id   BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, level_id),
  CONSTRAINT fk_pl_prod  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_pl_level FOREIGN KEY (level_id)   REFERENCES education_levels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id   BIGINT UNSIGNED NOT NULL,
  variant_name VARCHAR(120) NOT NULL,
  price        DECIMAL(12,2) NULL COMMENT 'NULL = use product price',
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_var_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- PACKAGES / BUNDLES
CREATE TABLE packages (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(180) NOT NULL,
  slug          VARCHAR(200) NOT NULL,
  description   TEXT NULL,
  conditions_text TEXT NULL,
  image_path    VARCHAR(255) NULL,
  normal_price  DECIMAL(12,2) NULL,
  package_price DECIMAL(12,2) NULL,
  valid_from    DATE NULL,
  valid_until   DATE NULL,
  audience      ENUM('general','student','office') NOT NULL DEFAULT 'general',
  level_id      BIGINT UNSIGNED NULL,
  is_featured   TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('active','inactive','expired') NOT NULL DEFAULT 'inactive',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pkg_slug (slug),
  KEY idx_pkg_audience (audience, status),
  CONSTRAINT fk_pkg_level FOREIGN KEY (level_id) REFERENCES education_levels(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE package_items (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  package_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  item_name  VARCHAR(180) NOT NULL,
  quantity   INT UNSIGNED NOT NULL DEFAULT 1,
  CONSTRAINT fk_pi_pkg  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- OFFERS / DISCOUNTS / COUPONS
CREATE TABLE offers (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title          VARCHAR(180) NOT NULL,
  description    TEXT NULL,
  banner_path    VARCHAR(255) NULL,
  coupon_code    VARCHAR(60) NULL,
  discount_type  ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  minimum_spend  DECIMAL(12,2) NOT NULL DEFAULT 0,
  starts_at      DATETIME NULL,
  expires_at     DATETIME NULL,
  usage_limit    INT UNSIGNED NULL,
  usage_count    INT UNSIGNED NOT NULL DEFAULT 0,
  audience       ENUM('all','student','office') NOT NULL DEFAULT 'all',
  status         ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_offer_code (coupon_code),
  KEY idx_offer_status (status, starts_at, expires_at)
) ENGINE=InnoDB;

CREATE TABLE offer_products (
  offer_id   BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (offer_id, product_id),
  CONSTRAINT fk_op_offer FOREIGN KEY (offer_id)   REFERENCES offers(id)   ON DELETE CASCADE,
  CONSTRAINT fk_op_prod  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE offer_categories (
  offer_id    BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (offer_id, category_id),
  CONSTRAINT fk_oc_offer FOREIGN KEY (offer_id)    REFERENCES offers(id)     ON DELETE CASCADE,
  CONSTRAINT fk_oc_cat   FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- SHOPPING CART (only registered, logged-in customers can have a cart)
CREATE TABLE carts (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NOT NULL,
  coupon_code VARCHAR(60) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_user (user_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id    BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = product has no variant selected',
  quantity   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  added_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_item (cart_id, product_id, variant_id),
  CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id)    REFERENCES carts(id)    ON DELETE CASCADE,
  CONSTRAINT fk_ci_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- ENQUIRIES / QUOTATIONS
CREATE TABLE enquiries (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       BIGINT UNSIGNED NULL,
  product_id    BIGINT UNSIGNED NULL,
  package_id    BIGINT UNSIGNED NULL,
  full_name     VARCHAR(150) NOT NULL,
  phone         VARCHAR(30)  NOT NULL,
  email         VARCHAR(190) NULL,
  enquiry_type  ENUM('product_information','package_bulk_order','pricing','delivery','complaint','other') NOT NULL DEFAULT 'other',
  subject       VARCHAR(200) NULL,
  message       TEXT NOT NULL,
  is_quotation  TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('pending_approval','approved','rejected','new','in_progress','responded','closed') NOT NULL DEFAULT 'pending_approval',
  internal_notes TEXT NULL,
  handled_by    BIGINT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_enq_status (status, created_at),
  CONSTRAINT fk_enq_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL,
  CONSTRAINT fk_enq_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  CONSTRAINT fk_enq_pkg  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE enquiry_replies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enquiry_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  author_type ENUM('staff','customer') NOT NULL DEFAULT 'staff',
  message TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reply_enquiry_created (enquiry_id, created_at),
  CONSTRAINT fk_reply_enquiry FOREIGN KEY (enquiry_id) REFERENCES enquiries(id) ON DELETE CASCADE,
  CONSTRAINT fk_reply_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- ORDERS / PAYMENTS
CREATE TABLE orders (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number     VARCHAR(40) NOT NULL,
  user_id          BIGINT UNSIGNED NOT NULL,
  customer_name    VARCHAR(150) NOT NULL,
  phone            VARCHAR(30)  NOT NULL,
  email            VARCHAR(190) NULL,
  delivery_method  ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery',
  delivery_address TEXT NULL,
  order_notes      TEXT NULL,
  offer_id         BIGINT UNSIGNED NULL,
  coupon_code      VARCHAR(60) NULL,
  subtotal         DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
  delivery_fee     DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_amount       DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_amount     DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method   ENUM('cash_on_delivery','pay_at_shop','safepay') NOT NULL DEFAULT 'pay_at_shop',
  payment_status   ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  status           ENUM('pending','confirmed','processing','ready_dispatched','completed','cancelled') NOT NULL DEFAULT 'pending',
  cancel_reason    VARCHAR(300) NULL,
  admin_notes      TEXT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_number (order_number),
  KEY idx_order_status (status, created_at),
  KEY idx_order_user (user_id, created_at),
  CONSTRAINT fk_order_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE RESTRICT,
  CONSTRAINT fk_order_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     BIGINT UNSIGNED NOT NULL,
  product_id   BIGINT UNSIGNED NULL,
  product_name VARCHAR(180) NOT NULL,
  variant_name VARCHAR(120) NULL,
  unit_price   DECIMAL(12,2) NOT NULL,
  quantity     INT UNSIGNED NOT NULL,
  line_total   DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  CONSTRAINT fk_oi_prod  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   BIGINT UNSIGNED NOT NULL,
  status     VARCHAR(30) NOT NULL,
  note       VARCHAR(300) NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   BIGINT UNSIGNED NOT NULL,
  method     VARCHAR(40) NOT NULL,
  amount     DECIMAL(12,2) NOT NULL,
  status     ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  reference  VARCHAR(120) NULL,
  paid_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- WISHLIST / REVIEWS
CREATE TABLE wishlists (
  user_id    BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_wl_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_wl_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id    BIGINT UNSIGNED NULL,
  user_id       BIGINT UNSIGNED NULL,
  customer_name VARCHAR(150) NOT NULL,
  rating        TINYINT UNSIGNED NOT NULL DEFAULT 5,
  title         VARCHAR(160) NULL,
  comment       TEXT NOT NULL,
  status        ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rev_status (status, created_at),
  CONSTRAINT fk_rev_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;


-- WEBSITE CONTENT
CREATE TABLE faqs (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question      VARCHAR(500) NOT NULL,
  answer        TEXT NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  status        ENUM('published','draft') NOT NULL DEFAULT 'draft',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pages (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(120) NOT NULL,
  title            VARCHAR(200) NOT NULL,
  content          MEDIUMTEXT NULL,
  meta_description VARCHAR(300) NULL,
  status           ENUM('published','draft') NOT NULL DEFAULT 'draft',
  updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_page_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE banners (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200) NOT NULL,
  subtitle      VARCHAR(400) NULL,
  button_text   VARCHAR(60)  NULL,
  button_link   VARCHAR(255) NULL,
  image_path    VARCHAR(255) NULL,
  display_order INT NOT NULL DEFAULT 0,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE settings (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type       VARCHAR(40)  NOT NULL,
  title      VARCHAR(200) NOT NULL,
  message    VARCHAR(500) NULL,
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_read (is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NULL,
  action     VARCHAR(80)  NOT NULL,
  entity     VARCHAR(60)  NULL,
  entity_id  BIGINT UNSIGNED NULL,
  details    VARCHAR(500) NULL,
  ip_address VARCHAR(45)  NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


INSERT INTO settings (setting_key, setting_value) VALUES
('business_name',   'ARK Form Center'),
('tagline',         'Your One-Stop Form & Stationery Solution'),
('business_city',   'Hyderabad, Sindh, Pakistan'),
('business_address',''),
('business_phone',  ''),
('business_whatsapp',''),
('business_email',  ''),
('opening_hours',   'Monday: 10:00 AM - 9:00 PM
Tuesday: 10:00 AM - 9:00 PM
Wednesday: 10:00 AM - 9:00 PM
Thursday: 10:00 AM - 9:00 PM
Friday: 10:00 AM - 12:30 PM and 3:00 PM - 9:00 PM
Saturday: 10:00 AM - 9:00 PM
Sunday: Closed'),
('hours_confirmed', '0'),
('map_embed_url',   'https://www.google.com/maps?q=Hyderabad,+Sindh,+Pakistan&output=embed'),
('map_link',        'https://www.google.com/maps/search/?api=1&query=Hyderabad,+Sindh,+Pakistan'),
('facebook_url',    ''),
('instagram_url',   ''),
('tiktok_url',      ''),
('youtube_url',     ''),
('currency_symbol', 'PKR'),
('tax_percent',     '0'),
('delivery_fee',    '0'),
('free_delivery_above','0'),
('payment_cod',     '1'),
('payment_shop',    '1'),
('notify_email',    ''),
('hero_title',      'Everything You Need for {Work & Study}'),
('hero_subtitle',   'Discover quality stationery and office essentials at ARK Form Center.'),
('about_intro',     'ARK Form Center is a Hyderabad-based form and stationery shop serving students, parents, office staff and business customers. Business background, mission and values will be added here once supplied by the owner.'),
('about_mission',   ''),
('about_values',    ''),
('demo_mode',       '0');

INSERT INTO education_levels (name, slug, age_hint, description, icon, display_order, status) VALUES
('Playgroup & Nursery','preschool','Early years · Playgroup, Nursery, Kindergarten','Colourful, easy-to-hold stationery and activity supplies for early learners.','bi-balloon-heart',1,'active'),
('Primary School (Classes 1-5)','primary-school','Primary · Classes 1 to 5','Exercise books, pencils, colours and everyday school essentials for primary classes.','bi-pencil',2,'active'),
('Middle School (Classes 6-8)','secondary-school','Middle · Classes 6 to 8','Notebooks, geometry sets, pens and study supplies for middle school learners.','bi-book',3,'active'),
('Matric / O-Level (Classes 9-10)','o-level','Secondary · Matric / O-Level','Revision stationery, calculators, files and exam essentials for Matric and O-Level students.','bi-journal-bookmark',4,'active'),
('Intermediate / A-Level (Classes 11-12)','a-level','Higher secondary · FA, FSc, ICS, ICom / A-Level','Lecture notes, practical files, calculators and exam supplies for college-level students.','bi-journal-richtext',5,'active'),
('College & Diploma Students','college','College · Diploma and professional courses','Stationery and organisation essentials for college, diploma and professional studies.','bi-backpack2',6,'active'),
('University Students','university','University · Undergraduate','Notebooks, presentation materials, printing and study essentials for university life.','bi-mortarboard',7,'active'),
('Postgraduate Students','higher-education','Postgraduate · Masters, MPhil, PhD','Research, thesis, presentation and office supplies for postgraduate study.','bi-award',8,'active');

INSERT INTO pages (slug, title, content, meta_description, status) VALUES
('privacy-policy','Privacy Policy','<p class="lead">This page explains what information ARK Form Center collects through this website and how it is used.</p><div class="alert alert-warning"><b>Pending approval:</b> this wording is a working draft prepared from how the website operates. It must be reviewed and approved by ARK Form Center before publication.</div><h2>Information we collect</h2><ul><li><b>Account details:</b> full name, phone number, email address and an encrypted (hashed) password when you register.</li><li><b>Order details:</b> delivery or pickup choice, delivery address, order notes, items ordered and order history.</li><li><b>Enquiries:</b> the name, phone number, email and message you send through our contact and quotation forms.</li><li><b>Technical data:</b> a session cookie that keeps you logged in and remembers your cart.</li></ul><h2>How we use your information</h2><ul><li>To create and manage your account and process your orders.</li><li>To contact you about an order, enquiry or quotation.</li><li>To keep the website secure and prevent misuse.</li></ul><h2>Protecting your information</h2><p>Passwords are stored using standard password hashing and are never visible to staff. Administration areas are protected by separate staff logins and role-based access. You can only see your own account and orders.</p><h2>Your account</h2><p>You can view and update your personal details at any time from <b>My Account</b>. To ask about correcting or removing your information, please contact us using the details on the Contact page.</p><h2>Contact</h2><p>Questions about this policy? Please use the Contact page.</p>','Privacy policy of ARK Form Center','published'),
('terms-and-conditions','Terms &amp; Conditions','<p class="lead">By using this website and placing orders with ARK Form Center you agree to the terms below.</p><div class="alert alert-warning"><b>Pending approval:</b> this wording is a working draft and must be reviewed and approved by ARK Form Center before publication.</div><h2>Accounts</h2><ul><li>You must be logged in to add products to your cart and place an order.</li><li>You are responsible for keeping your password confidential and for the accuracy of the details you provide.</li></ul><h2>Products, prices and availability</h2><ul><li>Product information, prices and availability are shown on the website and may change. Items marked <i>Enquire for price</i> are quoted individually.</li><li>All prices are shown in Pakistani Rupees (PKR).</li></ul><h2>Orders and payment</h2><ul><li>An order is a request that ARK Form Center reviews and confirms. Order status is shown in <b>My Orders</b> (Pending, Confirmed, Processing, Ready / Dispatched, Completed or Cancelled).</li><li>Available payment options are shown at checkout. These may include Cash on Delivery, Pay at Shop and Safepay online checkout when the merchant has activated its payment account.</li></ul><h2>Cancellations</h2><p>An order that is still <b>Pending</b> can be cancelled from your order page. For orders already confirmed, please contact us.</p><h2>Offers and coupons</h2><p>Coupon codes are valid only for the conditions shown with the offer (dates, minimum order, eligible products) and may be withdrawn when they expire.</p><h2>Customer responsibilities</h2><ul><li>Provide correct contact and delivery details.</li><li>Do not misuse the website or attempt to access restricted areas.</li><li>Only submit genuine reviews about products you have purchased.</li></ul>','Terms and conditions of ARK Form Center','published'),
('return-exchange-policy','Return / Exchange Policy','<p class="lead">If something is wrong with your purchase, please let us know as soon as possible.</p><div class="alert alert-warning"><b>Pending approval:</b> return, exchange and refund conditions (time limits, product condition and refund method) have <b>not been supplied yet</b>. They must be confirmed by ARK Form Center before this page is published.</div><h2>How to request a return or exchange</h2><ol><li>Contact us through the Contact page or by phone / WhatsApp and quote your order number.</li><li>Tell us what the problem is.</li><li>Our team will review your request and explain the next steps.</li></ol><h2>Conditions</h2><p>The eligibility period, product condition requirements and refund conditions will be added here once approved by the business.</p><h2>Custom and printed items</h2><p>Custom-made items (for example custom printed forms) may have different conditions. These will be confirmed when we prepare your quotation.</p>','Return and exchange policy of ARK Form Center','published');


UPDATE settings SET setting_value='1' WHERE setting_key='demo_mode';

INSERT INTO categories (id,name,slug,description,image_path,icon,display_order,status) VALUES
(1,'Stationery','stationery','Pens, pencils, highlighters, geometry sets and everyday writing tools.','assets/img/categories/stationery.jpg','bi-pencil',1,'active'),
(2,'Paper Products','paper-products','Copy paper, notebooks, exercise books and card sheets.','assets/img/categories/paper-products.jpg','bi-journal-text',2,'active'),
(3,'Printing Supplies','printing-supplies','Printer ink, toner and custom form printing.','assets/img/categories/printing-supplies.jpg','bi-printer',3,'active'),
(4,'Office Accessories','office-accessories','Staplers, punches, calculators and desk essentials.','assets/img/categories/office-accessories.jpg','bi-paperclip',4,'active'),
(5,'Files & Folders','files-folders','Lever arch files and document files for tidy paperwork.','assets/img/categories/files-folders.jpg','bi-folder2-open',5,'active'),
(6,'Art & Craft','art-craft','Colours, markers and craft supplies for school and hobby.','assets/img/categories/art-craft.jpg','bi-palette',6,'active'),
(7,'School Bags','school-bags','Backpacks and ready-to-go school sets.','assets/img/categories/school-bags.jpg','bi-backpack2',7,'active');

INSERT INTO products (id,category_id,name,slug,sku,short_description,description,specifications,price,sale_price,availability,is_featured,view_count,status) VALUES
(1,1,'Ball Pen Set','ball-pen-set','ARK-001','Smooth-writing ball pens in blue, black and red.','Smooth-writing ball pens in blue, black and red. (Sample description - replace with approved product details.)','Pack: assorted
Tip: 0.7 mm',180,NULL,'in_stock',1,150,'published'),
(2,1,'Gel Pen Set','gel-pen-set','ARK-002','Colourful gel pens for notes, sketching and study.','Colourful gel pens for notes, sketching and study. (Sample description - replace with approved product details.)','Ink: gel
Tip: 0.5 mm',280,240,'in_stock',1,170,'published'),
(3,1,'HB Pencil Set','hb-pencil-set','ARK-003','Dark, smooth HB pencils for school and office.','Dark, smooth HB pencils for school and office. (Sample description - replace with approved product details.)','Grade: HB
Pack: 12',120,NULL,'in_stock',0,90,'published'),
(4,1,'Highlighter Set','highlighter-set','ARK-004','Bright highlighters to mark what matters.','Bright highlighters to mark what matters. (Sample description - replace with approved product details.)','Tip: chisel
Pack: 6',220,NULL,'out_of_stock',0,70,'published'),
(5,2,'A4 Copy Paper (Ream)','a4-copy-paper','ARK-005','Premium A4 copy paper for printers and photocopiers. Ask for current price and bulk rates.','Premium A4 copy paper for printers and photocopiers. Ask for current price and bulk rates. (Sample description - replace with approved product details.)','Size: A4
Sheets: 500',NULL,NULL,'enquire',1,210,'published'),
(6,2,'A3 Copy Paper (Pack)','a3-copy-paper','ARK-006','A3 copy paper for large prints and drawings. Ask for a quote.','A3 copy paper for large prints and drawings. Ask for a quote. (Sample description - replace with approved product details.)','Size: A3',NULL,NULL,'enquire',0,64,'published'),
(7,2,'Exercise Book','exercise-book','ARK-007','School exercise book with sturdy cover.','School exercise book with sturdy cover. (Sample description - replace with approved product details.)','Pages: 120',90,NULL,'in_stock',1,160,'published'),
(8,2,'Hard Cover Notebook','hard-cover-notebook','ARK-008','Hard-cover notebook for notes, journals and meetings.','Hard-cover notebook for notes, journals and meetings. (Sample description - replace with approved product details.)','Size: A5
Binding: stitched',450,420,'in_stock',1,120,'published'),
(9,2,'Spiral Notebook','spiral-notebook','ARK-009','Spiral-bound notebook that opens flat.','Spiral-bound notebook that opens flat. (Sample description - replace with approved product details.)','Size: A4
Pages: 100',280,NULL,'in_stock',0,88,'published'),
(10,3,'Printer Ink Bottles (Set of 4)','printer-ink-bottles','ARK-010','Refill ink set in four colours.','Refill ink set in four colours. (Sample description - replace with approved product details.)','Colours: C / M / Y / K',1800,NULL,'in_stock',0,66,'published'),
(11,3,'Printer Toner Cartridges','printer-toner-cartridges','ARK-011','Toner cartridges for laser printers. Tell us your printer model for a quotation.','Toner cartridges for laser printers. Tell us your printer model for a quotation. (Sample description - replace with approved product details.)','Type: laser',NULL,NULL,'enquire',1,98,'published'),
(12,3,'Custom Business Form Printing','custom-form-printing','ARK-012','Invoice books, receipts and forms printed with your design. We prepare a quotation based on size, copies and quantity.','Invoice books, receipts and forms printed with your design. We prepare a quotation based on size, copies and quantity. (Sample description - replace with approved product details.)','Options: single / duplicate / triplicate
Sizes: A4, A5',NULL,NULL,'enquire',1,205,'published'),
(13,4,'Calculator','calculator','ARK-013','12-digit desktop calculator for office and study.','12-digit desktop calculator for office and study. (Sample description - replace with approved product details.)','Display: 12 digit',950,NULL,'in_stock',1,102,'published'),
(14,1,'Glue Stick','glue-stick','ARK-014','Non-toxic glue stick for paper and craft.','Non-toxic glue stick for paper and craft. (Sample description - replace with approved product details.)','Weight: 21 g',70,NULL,'in_stock',0,55,'published'),
(15,4,'Office Stapler','office-stapler','ARK-015','Reliable heavy-duty office stapler.','Reliable heavy-duty office stapler. (Sample description - replace with approved product details.)','Metal body',420,NULL,'in_stock',0,58,'published'),
(16,4,'Stapler Pins (Box)','stapler-pins','ARK-016','Standard staple pins in a box.','Standard staple pins in a box. (Sample description - replace with approved product details.)','Size: 24/6',60,NULL,'in_stock',0,40,'published'),
(17,4,'Paper Punch','paper-punch','ARK-017','Hand-held single-hole paper punch.','Hand-held single-hole paper punch. (Sample description - replace with approved product details.)','Hole: single',150,NULL,'in_stock',0,36,'published'),
(18,1,'Scissors & Geometry Set','scissors-geometry-set','ARK-018','Scissors with compass, pencil and eraser for study.','Scissors with compass, pencil and eraser for study. (Sample description - replace with approved product details.)','Set: 6 items',390,350,'in_stock',0,61,'published'),
(19,2,'Coloured Card Sheets','coloured-card-sheets','ARK-019','Assorted coloured card sheets for covers and projects. Ask for sizes and rates.','Assorted coloured card sheets for covers and projects. Ask for sizes and rates. (Sample description - replace with approved product details.)','Sizes: A4, A3',NULL,NULL,'enquire',0,45,'published'),
(20,5,'Lever Arch File (Red)','lever-arch-files-red','ARK-020','Strong lever arch file with spine label.','Strong lever arch file with spine label. (Sample description - replace with approved product details.)','Size: foolscap',320,NULL,'in_stock',1,77,'published'),
(21,5,'Lever Arch File (Blue & Orange)','lever-arch-files-blue','ARK-021','Lever arch files in blue and orange.','Lever arch files in blue and orange. (Sample description - replace with approved product details.)','Size: foolscap',320,NULL,'in_stock',1,81,'published'),
(22,5,'Document Files (Assorted)','document-files-assorted','ARK-022','Assorted colour document files for tidy paperwork.','Assorted colour document files for tidy paperwork. (Sample description - replace with approved product details.)','Pack: assorted',180,150,'in_stock',0,64,'published'),
(23,6,'Water Colour Set','water-colour-set','ARK-023','24-pan water colour palette for school and hobby.','24-pan water colour palette for school and hobby. (Sample description - replace with approved product details.)','Pans: 24',650,NULL,'in_stock',1,134,'published'),
(24,6,'Colour Pencil Set','colour-pencil-set','ARK-024','Double-ended colour pencils with sharpener.','Double-ended colour pencils with sharpener. (Sample description - replace with approved product details.)','Pack: 24',480,NULL,'in_stock',1,112,'published'),
(25,6,'Permanent Marker Set','permanent-marker-set','ARK-025','Permanent markers in a roll-up case.','Permanent markers in a roll-up case. (Sample description - replace with approved product details.)','Pack: assorted',690,620,'in_stock',0,73,'published'),
(26,6,'Decorative Tape Set','decorative-tape-set','ARK-026','Pattern tapes for crafts, wrapping and journals.','Pattern tapes for crafts, wrapping and journals. (Sample description - replace with approved product details.)','Pack: 6 rolls',250,NULL,'in_stock',0,52,'published'),
(27,7,'School Backpack (Blue)','school-backpack-blue','ARK-027','Roomy blue school backpack with padded straps.','Roomy blue school backpack with padded straps. (Sample description - replace with approved product details.)','Colour: blue',2200,1950,'in_stock',1,118,'published'),
(28,7,'Junior Backpack Set (Teal)','junior-backpack-set','ARK-028','Teal junior backpack with matching pouch and notebooks.','Teal junior backpack with matching pouch and notebooks. (Sample description - replace with approved product details.)','Set: backpack + pouch + notebooks',3200,NULL,'in_stock',0,66,'published'),
(29,7,'Student Backpack Set (Blue)','student-backpack-set','ARK-029','Blue backpack set with notebooks and stationery for school.','Blue backpack set with notebooks and stationery for school. (Sample description - replace with approved product details.)','Set: backpack + stationery',3600,3300,'in_stock',0,59,'published'),
(30,6,'Art & Craft Starter Kit','art-craft-starter-kit','ARK-030','Paints, colour pencils and markers in one creative kit.','Paints, colour pencils and markers in one creative kit. (Sample description - replace with approved product details.)','Kit: assorted colours',1450,NULL,'in_stock',1,84,'published'),
(31,4,'Executive Desk Stationery Set','desk-stationery-set','ARK-031','Notebook, ruler, scissors and desk essentials for a smart workspace.','Notebook, ruler, scissors and desk essentials for a smart workspace. (Sample description - replace with approved product details.)','Set: assorted desk items',1250,NULL,'in_stock',0,47,'published'),
(32,1,'Sticky Notes & Pens Set','sticky-notes-pens-set','ARK-032','Sticky notes with assorted pens for planning and reminders.','Sticky notes with assorted pens for planning and reminders. (Sample description - replace with approved product details.)','Pack: notes + pens',380,NULL,'in_stock',0,63,'published');

INSERT INTO product_images (product_id,image_path,display_order) VALUES
(1,'assets/img/products/ball-pen-set.jpg',0),
(2,'assets/img/products/gel-pen-set.jpg',0),
(3,'assets/img/products/hb-pencil-set.jpg',0),
(4,'assets/img/products/highlighter-set.jpg',0),
(5,'assets/img/products/a4-copy-paper.jpg',0),
(6,'assets/img/products/a3-copy-paper.jpg',0),
(7,'assets/img/products/exercise-book.jpg',0),
(8,'assets/img/products/hard-cover-notebook.jpg',0),
(9,'assets/img/products/spiral-notebook.jpg',0),
(10,'assets/img/products/printer-ink-bottles.jpg',0),
(11,'assets/img/products/printer-toner-cartridges.jpg',0),
(12,'assets/img/products/custom-form-printing.jpg',0),
(13,'assets/img/products/calculator.jpg',0),
(14,'assets/img/products/glue-stick.jpg',0),
(15,'assets/img/products/office-stapler.jpg',0),
(16,'assets/img/products/stapler-pins.jpg',0),
(17,'assets/img/products/paper-punch.jpg',0),
(18,'assets/img/products/scissors-geometry-set.jpg',0),
(19,'assets/img/products/coloured-card-sheets.jpg',0),
(20,'assets/img/products/lever-arch-files-red.jpg',0),
(21,'assets/img/products/lever-arch-files-blue.jpg',0),
(22,'assets/img/products/document-files-assorted.jpg',0),
(23,'assets/img/products/water-colour-set.jpg',0),
(24,'assets/img/products/colour-pencil-set.jpg',0),
(25,'assets/img/products/permanent-marker-set.jpg',0),
(26,'assets/img/products/decorative-tape-set.jpg',0),
(27,'assets/img/products/school-backpack-blue.jpg',0),
(28,'assets/img/products/junior-backpack-set.jpg',0),
(29,'assets/img/products/student-backpack-set.jpg',0),
(30,'assets/img/products/art-craft-starter-kit.jpg',0),
(31,'assets/img/products/desk-stationery-set.jpg',0),
(32,'assets/img/products/sticky-notes-pens-set.jpg',0);

INSERT INTO product_levels (product_id,level_id) VALUES
(28,1),
(23,1),
(24,1),
(14,1),
(30,1),
(26,1),
(7,1),
(32,1),
(7,2),
(3,2),
(24,2),
(14,2),
(18,2),
(29,2),
(23,2),
(30,2),
(27,2),
(7,3),
(1,3),
(2,3),
(3,3),
(4,3),
(18,3),
(27,3),
(13,3),
(9,3),
(24,3),
(29,3),
(1,4),
(2,4),
(3,4),
(4,4),
(13,4),
(9,4),
(8,4),
(18,4),
(27,4),
(22,4),
(5,4),
(1,5),
(2,5),
(4,5),
(13,5),
(9,5),
(8,5),
(22,5),
(27,5),
(5,5),
(32,5),
(8,6),
(9,6),
(1,6),
(2,6),
(4,6),
(13,6),
(32,6),
(22,6),
(27,6),
(5,6),
(8,7),
(9,7),
(4,7),
(13,7),
(32,7),
(22,7),
(21,7),
(5,7),
(27,7),
(2,7),
(8,8),
(20,8),
(21,8),
(22,8),
(5,8),
(31,8),
(13,8),
(4,8),
(11,8),
(32,8);

INSERT INTO product_variants (product_id,variant_name,price) VALUES
(7,'Single line',NULL),
(7,'Double line',NULL),
(7,'Square',100),
(2,'12 pcs',NULL),
(2,'24 pcs',480),
(20,'Standard',NULL),
(20,'Wide spine',380);

INSERT INTO packages (id,title,slug,description,conditions_text,image_path,normal_price,package_price,valid_from,valid_until,audience,level_id,is_featured,status) VALUES
(1,'Preschool Starter Pack','preschool-starter-pack','Colourful, child-friendly supplies for a happy start at school.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/preschool-starter-pack.jpg',1630,1399,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',1,1,'active'),
(2,'Primary School Pack','primary-school-pack','Core supplies for primary classes: books, pencils, colours and geometry.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/primary-school-pack.jpg',1470,1290,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',2,1,'active'),
(3,'Secondary School Pack','secondary-school-pack','Notebooks, pens, geometry set and a calculator for secondary classes.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/secondary-school-pack.jpg',2600,2290,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',3,1,'active'),
(4,'O/L Student Pack','ol-student-pack','Revision-ready essentials for O Level preparation.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/ol-student-pack.jpg',2580,2250,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',4,0,'active'),
(5,'A/L Student Pack','al-student-pack','Notes, pens, calculator and files for A Level coursework.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/al-student-pack.jpg',2960,2590,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',5,0,'active'),
(6,'College Student Pack','college-student-pack','Lecture notes and assignment essentials for college students.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/college-student-pack.jpg',2280,1990,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',6,0,'active'),
(7,'University Student Pack','university-student-pack','Notebooks, calculator and study tools for university life.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/university-student-pack.jpg',2820,2490,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',7,0,'active'),
(8,'Higher Education Pack','higher-education-pack','Research-friendly files, notebooks and desk supplies.','Valid while stock lasts. Items can be swapped on request. (Sample package)','assets/img/packages/higher-education-pack.jpg',3630,3190,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'student',8,0,'active'),
(9,'Office Essentials Bundle','office-essentials-bundle','Stapler, punch, calculator and desk set to equip a workstation.','Bulk quantities available on request. (Sample package)','assets/img/packages/office-essentials-bundle.jpg',3030,2650,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'office',NULL,1,'active'),
(10,'Filing & Organising Bundle','filing-organising-bundle','Lever arch files and document files to keep records in order.','Bulk quantities available on request. (Sample package)','assets/img/packages/filing-organising-bundle.jpg',1730,1490,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'office',NULL,1,'active'),
(11,'Printing Essentials Bundle','printing-essentials-bundle','Ink, toner and copy paper for busy printers - priced to your printer model and quantity.','Custom quotation based on your printer model and quantity. (Sample package)','assets/img/packages/printing-essentials-bundle.jpg',NULL,NULL,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'office',NULL,0,'active'),
(12,'Bulk Office Pack','bulk-office-pack','Large-quantity stationery, files and paper for offices, schools and institutions.','Bulk pricing is quoted individually after an enquiry. (Sample package)','assets/img/packages/bulk-office-pack.jpg',NULL,NULL,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'office',NULL,0,'active'),
(13,'Stationery Gift Box','stationery-gift-box','A boxed selection of pens, notes and tapes - ideal as a gift.','Customisation and minimum quantity confirmed after enquiry. (Sample package)','assets/img/packages/stationery-gift-box.jpg',NULL,NULL,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 120 DAY),'general',NULL,0,'active');

INSERT INTO package_items (package_id,product_id,item_name,quantity) VALUES
(1,23,'Water Colour Set',1),
(1,24,'Colour Pencil Set',1),
(1,14,'Glue Stick',1),
(1,26,'Decorative Tape Set',1),
(1,7,'Exercise Book',2),
(2,7,'Exercise Book',5),
(2,3,'HB Pencil Set',1),
(2,24,'Colour Pencil Set',1),
(2,14,'Glue Stick',1),
(2,18,'Scissors & Geometry Set',1),
(3,7,'Exercise Book',6),
(3,1,'Ball Pen Set',1),
(3,2,'Gel Pen Set',1),
(3,3,'HB Pencil Set',1),
(3,4,'Highlighter Set',1),
(3,18,'Scissors & Geometry Set',1),
(3,13,'Calculator',1),
(4,9,'Spiral Notebook',3),
(4,2,'Gel Pen Set',1),
(4,4,'Highlighter Set',1),
(4,13,'Calculator',1),
(4,22,'Document Files (Assorted)',1),
(4,1,'Ball Pen Set',1),
(5,8,'Hard Cover Notebook',2),
(5,9,'Spiral Notebook',2),
(5,2,'Gel Pen Set',1),
(5,4,'Highlighter Set',1),
(5,13,'Calculator',1),
(5,22,'Document Files (Assorted)',1),
(6,9,'Spiral Notebook',3),
(6,8,'Hard Cover Notebook',1),
(6,1,'Ball Pen Set',1),
(6,2,'Gel Pen Set',1),
(6,4,'Highlighter Set',1),
(6,32,'Sticky Notes & Pens Set',1),
(7,8,'Hard Cover Notebook',2),
(7,9,'Spiral Notebook',1),
(7,4,'Highlighter Set',1),
(7,13,'Calculator',1),
(7,32,'Sticky Notes & Pens Set',1),
(7,22,'Document Files (Assorted)',1),
(8,8,'Hard Cover Notebook',1),
(8,20,'Lever Arch File (Red)',2),
(8,22,'Document Files (Assorted)',1),
(8,31,'Executive Desk Stationery Set',1),
(8,13,'Calculator',1),
(8,4,'Highlighter Set',1),
(9,15,'Office Stapler',1),
(9,16,'Stapler Pins (Box)',2),
(9,17,'Paper Punch',1),
(9,13,'Calculator',1),
(9,14,'Glue Stick',2),
(9,31,'Executive Desk Stationery Set',1),
(10,20,'Lever Arch File (Red)',2),
(10,21,'Lever Arch File (Blue & Orange)',2),
(10,22,'Document Files (Assorted)',3),
(11,10,'Printer Ink Bottles (Set of 4)',1),
(11,11,'Printer Toner Cartridges',1),
(11,5,'A4 Copy Paper (Ream)',1),
(12,21,'Lever Arch File (Blue & Orange)',1),
(12,22,'Document Files (Assorted)',1),
(12,5,'A4 Copy Paper (Ream)',1),
(12,1,'Ball Pen Set',1),
(13,2,'Gel Pen Set',1),
(13,4,'Highlighter Set',1),
(13,26,'Decorative Tape Set',1),
(13,32,'Sticky Notes & Pens Set',1);

INSERT INTO offers (id,title,description,banner_path,coupon_code,discount_type,discount_value,minimum_spend,starts_at,expires_at,usage_limit,audience,status) VALUES
(1,'Welcome Offer','Take 10% off your first order. Sample promotion for demonstration.','assets/img/banners/offer-welcome.jpg','WELCOME10','percentage',10,1000,DATE_SUB(NOW(), INTERVAL 5 DAY),DATE_ADD(NOW(), INTERVAL 60 DAY),500,'all','active'),
(2,'Student Savings','15% off Stationery and Paper Products for students and parents. Sample promotion.','assets/img/banners/offer-stationery.jpg','STUDENT15','percentage',15,500,DATE_SUB(NOW(), INTERVAL 2 DAY),DATE_ADD(NOW(), INTERVAL 30 DAY),NULL,'student','active'),
(3,'Office Bulk Savings','PKR 500 off when your office order reaches PKR 5,000. Sample promotion.','assets/img/banners/offer-office.jpg','OFFICE500','fixed',500,5000,DATE_SUB(NOW(), INTERVAL 5 DAY),DATE_ADD(NOW(), INTERVAL 60 DAY),NULL,'office','active'),
(4,'Bulk Savings','PKR 200 off orders of PKR 3,000 or more. Sample promotion.','assets/img/banners/offer-bulk.jpg','BULK200','fixed',200,3000,DATE_SUB(NOW(), INTERVAL 5 DAY),DATE_ADD(NOW(), INTERVAL 45 DAY),NULL,'all','active'),
(5,'Gift Box Special (ended)','A past promotion, shown here as an expired example.','assets/img/banners/offer-gift.jpg','GIFT20','percentage',20,800,DATE_SUB(NOW(), INTERVAL 60 DAY),DATE_SUB(NOW(), INTERVAL 10 DAY),NULL,'all','active');
INSERT INTO offer_categories (offer_id,category_id) VALUES (2,1),(2,2),(3,4),(3,5);

INSERT INTO banners (title,subtitle,button_text,button_link,image_path,display_order,status) VALUES
('Everything You Need for {Work & Study}','Discover quality stationery and office essentials at ARK Form Center.','Shop now','products.php','assets/img/banners/hero-1.jpg',1,'active'),
('Smart supplies for your {office}','Files, folders, printing supplies and desk accessories - with bulk offers for businesses.','Office supplies','office.php','assets/img/banners/hero-2.jpg',2,'active'),
('Colour, craft and {creativity}','Water colours, pencils, markers and craft kits for classroom and hobby.','Explore Art & Craft','category.php?slug=art-craft','assets/img/banners/hero-3.jpg',3,'active'),
('Ready-made {packages} that save you money','Student packages for every level and office bundles at special prices.','View packages','packages.php','assets/img/banners/hero-4.jpg',4,'active');

INSERT INTO faqs (question,answer,display_order,status) VALUES
('How do I ask for a price or quotation?','Open any product or package and press “Request a Quote”, or use the Contact page. Our team will reply by phone or email.',1,'published'),
('Do I need an account to order?','Yes. Please create a free account or log in before adding products to your cart. Browsing the website and sending enquiries does not need an account.',2,'published'),
('Which products suit my level of study?','Open the Students section and choose your level - from Preschool to Higher Education. Each level shows suitable products and packages.',3,'published'),
('Do you offer bulk or office orders?','Yes. See the Office Supplies section, or send a Package / Bulk Order enquiry and we will prepare a quotation.',4,'published'),
('How do coupon codes work?','Enter your code in the cart. The discount is calculated automatically if the code is valid and your order meets the conditions shown with the offer.',5,'published'),
('What payment methods are accepted?','Available payment options are shown at checkout. These may include Cash on Delivery, Pay at Shop and Safepay online checkout when the merchant has activated its payment account.',6,'published'),
('What about delivery and returns?','Delivery charges, if any, are shown at checkout. Return and exchange conditions will be published once confirmed by ARK Form Center - please contact us for specific questions.',7,'published');


-- Safepay webhook delivery log (idempotency / audit)
CREATE TABLE safepay_webhook_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_token VARCHAR(120) NOT NULL,
  event_type VARCHAR(80) NOT NULL,
  payload LONGTEXT NOT NULL,
  received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_safepay_event_token (event_token)
) ENGINE=InnoDB;
