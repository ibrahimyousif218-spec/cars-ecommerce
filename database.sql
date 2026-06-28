-- ================================================================
-- Cars E-Commerce & Admin Management System
-- Complete Database Schema
-- University: Al-Ribat National University
-- College: Computer Studies
-- Project: Car Management + E-Commerce System
-- ================================================================

CREATE DATABASE IF NOT EXISTS cars_ecommerce
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cars_ecommerce;

-- ================================================================
-- TABLE 1: admins — مديرو لوحة التحكم
-- ================================================================
CREATE TABLE IF NOT EXISTS admins (
    id          INT AUTO_INCREMENT PRIMARY KEY  COMMENT 'معرّف المدير — مفتاح أساسي',
    username    VARCHAR(50)  NOT NULL UNIQUE    COMMENT 'اسم المستخدم — مفتاح فريد',
    email       VARCHAR(100) NOT NULL UNIQUE    COMMENT 'البريد الإلكتروني — مفتاح فريد',
    password    VARCHAR(255) NOT NULL           COMMENT 'كلمة المرور — مشفرة bcrypt',
    full_name   VARCHAR(100) NOT NULL           COMMENT 'الاسم الكامل للمدير',
    avatar      VARCHAR(255) DEFAULT NULL       COMMENT 'مسار صورة المدير — اختياري',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ إنشاء الحساب',
    last_login  TIMESTAMP NULL                 COMMENT 'آخر تسجيل دخول',
    INDEX idx_admins_email (email),
    INDEX idx_admins_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='جدول مديري لوحة التحكم';

-- ================================================================
-- TABLE 2: cars — بيانات السيارات
-- ================================================================
CREATE TABLE IF NOT EXISTS cars (
    id              INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف السيارة — مفتاح أساسي',
    brand           VARCHAR(100) NOT NULL          COMMENT 'ماركة السيارة (تويوتا، BMW...)',
    model           VARCHAR(100) NOT NULL          COMMENT 'موديل السيارة (كامري، X5...)',
    year            INT NOT NULL                   COMMENT 'سنة الصنع (1990-2030)',
    color           VARCHAR(50)  NOT NULL          COMMENT 'لون السيارة',
    price           DECIMAL(12,2) NOT NULL         COMMENT 'سعر البيع بالريال السوداني',
    mileage         INT DEFAULT 0                  COMMENT 'عداد المسافة بالكيلومتر',
    fuel_type       ENUM('بنزين','ديزل','كهربائي','هجين') NOT NULL DEFAULT 'بنزين' COMMENT 'نوع الوقود',
    transmission    ENUM('أوتوماتيك','يدوي') NOT NULL DEFAULT 'أوتوماتيك' COMMENT 'ناقل الحركة',
    status          ENUM('متاح','محجوز','مباع') NOT NULL DEFAULT 'متاح' COMMENT 'حالة السيارة',
    image           VARCHAR(255) DEFAULT NULL      COMMENT 'اسم ملف الصورة الرئيسية',
    description     TEXT DEFAULT NULL             COMMENT 'وصف تفصيلي للسيارة',
    vin             VARCHAR(50)  UNIQUE DEFAULT NULL COMMENT 'رقم هيكل السيارة — فريد عالمياً',
    engine_size     VARCHAR(20)  DEFAULT NULL      COMMENT 'حجم المحرك (2.0L, 3.5L...)',
    doors           TINYINT DEFAULT 4             COMMENT 'عدد الأبواب',
    seats           TINYINT DEFAULT 5             COMMENT 'عدد المقاعد',
    is_featured     TINYINT(1) DEFAULT 0          COMMENT 'سيارة مميزة على الصفحة الرئيسية',
    views_count     INT DEFAULT 0                 COMMENT 'عدد مرات المشاهدة',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP          COMMENT 'تاريخ الإضافة',
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ آخر تعديل',
    INDEX idx_cars_status   (status),
    INDEX idx_cars_brand    (brand),
    INDEX idx_cars_model    (model),
    INDEX idx_cars_price    (price),
    INDEX idx_cars_year     (year),
    INDEX idx_cars_fuel     (fuel_type),
    INDEX idx_cars_featured (is_featured),
    INDEX idx_cars_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='جدول السيارات المعروضة للبيع';

-- ================================================================
-- TABLE 3: car_images — صور السيارات المتعددة
-- ================================================================
CREATE TABLE IF NOT EXISTS car_images (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف الصورة',
    car_id      INT NOT NULL                  COMMENT 'مرجع السيارة — مفتاح أجنبي',
    image_path  VARCHAR(255) NOT NULL         COMMENT 'مسار ملف الصورة',
    is_primary  TINYINT(1) DEFAULT 0          COMMENT 'هل هي الصورة الرئيسية؟',
    sort_order  INT DEFAULT 0                 COMMENT 'ترتيب الصورة في المعرض',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الرفع',
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    INDEX idx_images_car (car_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='صور متعددة لكل سيارة';

-- ================================================================
-- TABLE 4: customers — عملاء الموقع الإلكتروني
-- ================================================================
CREATE TABLE IF NOT EXISTS customers (
    id              INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف العميل — مفتاح أساسي',
    full_name       VARCHAR(100) NOT NULL          COMMENT 'الاسم الكامل للعميل',
    email           VARCHAR(100) NOT NULL UNIQUE   COMMENT 'البريد الإلكتروني — مفتاح فريد للدخول',
    password        VARCHAR(255) NOT NULL          COMMENT 'كلمة المرور المشفرة bcrypt',
    phone           VARCHAR(20)  DEFAULT NULL      COMMENT 'رقم الهاتف',
    address         TEXT DEFAULT NULL              COMMENT 'العنوان التفصيلي',
    city            VARCHAR(100) DEFAULT NULL      COMMENT 'المدينة',
    state           VARCHAR(100) DEFAULT NULL      COMMENT 'الولاية/المحافظة',
    avatar          VARCHAR(255) DEFAULT NULL      COMMENT 'صورة الملف الشخصي',
    is_verified     TINYINT(1) DEFAULT 0           COMMENT 'هل البريد مُفعَّل؟',
    verify_token    VARCHAR(100) DEFAULT NULL      COMMENT 'رمز تفعيل البريد',
    reset_token     VARCHAR(100) DEFAULT NULL      COMMENT 'رمز إعادة تعيين كلمة المرور',
    status          ENUM('نشط','موقوف') DEFAULT 'نشط' COMMENT 'حالة الحساب',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ التسجيل',
    last_login      TIMESTAMP NULL                COMMENT 'آخر تسجيل دخول',
    INDEX idx_customers_email   (email),
    INDEX idx_customers_phone   (phone),
    INDEX idx_customers_status  (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='جدول عملاء الموقع الإلكتروني';

-- ================================================================
-- TABLE 5: orders — طلبات الشراء/الحجز
-- ================================================================
CREATE TABLE IF NOT EXISTS orders (
    id              INT AUTO_INCREMENT PRIMARY KEY  COMMENT 'معرّف الطلب — مفتاح أساسي',
    order_number    VARCHAR(20) NOT NULL UNIQUE     COMMENT 'رقم الطلب الفريد (ORD-YYYYMMDD-XXXX)',
    customer_id     INT NOT NULL                    COMMENT 'معرّف العميل — مفتاح أجنبي',
    car_id          INT NOT NULL                    COMMENT 'معرّف السيارة — مفتاح أجنبي',
    order_type      ENUM('شراء','حجز') NOT NULL DEFAULT 'حجز' COMMENT 'نوع الطلب',
    status          ENUM('انتظار','مؤكد','ملغي','مكتمل') NOT NULL DEFAULT 'انتظار' COMMENT 'حالة الطلب',
    total_price     DECIMAL(12,2) NOT NULL          COMMENT 'السعر الإجمالي للطلب',
    deposit_amount  DECIMAL(12,2) DEFAULT 0.00      COMMENT 'مبلغ العربون (للحجز)',
    notes           TEXT DEFAULT NULL               COMMENT 'ملاحظات العميل',
    customer_name   VARCHAR(100) NOT NULL           COMMENT 'اسم العميل (نسخة محفوظة)',
    customer_phone  VARCHAR(20)  NOT NULL           COMMENT 'هاتف العميل (نسخة محفوظة)',
    customer_email  VARCHAR(100) NOT NULL           COMMENT 'بريد العميل (نسخة محفوظة)',
    admin_notes     TEXT DEFAULT NULL               COMMENT 'ملاحظات المدير',
    confirmed_at    TIMESTAMP NULL                  COMMENT 'تاريخ التأكيد',
    completed_at    TIMESTAMP NULL                  COMMENT 'تاريخ الإتمام',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ تقديم الطلب',
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE RESTRICT,
    INDEX idx_orders_customer (customer_id),
    INDEX idx_orders_car      (car_id),
    INDEX idx_orders_status   (status),
    INDEX idx_orders_number   (order_number),
    INDEX idx_orders_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='جدول طلبات الشراء والحجز';

-- ================================================================
-- TABLE 6: cart — سلة التسوق المؤقتة
-- ================================================================
CREATE TABLE IF NOT EXISTS cart (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف سجل السلة',
    customer_id INT NOT NULL                  COMMENT 'معرّف العميل — مفتاح أجنبي',
    car_id      INT NOT NULL                  COMMENT 'معرّف السيارة — مفتاح أجنبي',
    added_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'وقت الإضافة للسلة',
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (car_id)      REFERENCES cars(id)      ON DELETE CASCADE,
    UNIQUE KEY uq_cart (customer_id, car_id),
    INDEX idx_cart_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='سلة التسوق المؤقتة للعملاء';

-- ================================================================
-- TABLE 7: wishlist — قائمة الرغبات
-- ================================================================
CREATE TABLE IF NOT EXISTS wishlist (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف السجل',
    customer_id INT NOT NULL                  COMMENT 'معرّف العميل — مفتاح أجنبي',
    car_id      INT NOT NULL                  COMMENT 'معرّف السيارة — مفتاح أجنبي',
    added_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإضافة للمفضلة',
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (car_id)      REFERENCES cars(id)      ON DELETE CASCADE,
    UNIQUE KEY uq_wishlist (customer_id, car_id),
    INDEX idx_wishlist_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='قائمة المفضلة للعملاء';

-- ================================================================
-- TABLE 8: reviews — تقييمات العملاء
-- ================================================================
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف التقييم',
    car_id      INT NOT NULL                  COMMENT 'معرّف السيارة — مفتاح أجنبي',
    customer_id INT NOT NULL                  COMMENT 'معرّف العميل — مفتاح أجنبي',
    rating      TINYINT NOT NULL COMMENT 'التقييم (1-5 نجوم)',
    comment     TEXT DEFAULT NULL            COMMENT 'تعليق العميل',
    is_approved TINYINT(1) DEFAULT 0         COMMENT 'هل التقييم موافق عليه؟',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ التقييم',
    FOREIGN KEY (car_id)      REFERENCES cars(id)      ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    UNIQUE KEY uq_review (car_id, customer_id),
    INDEX idx_reviews_car     (car_id),
    INDEX idx_reviews_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='تقييمات العملاء للسيارات';

-- ================================================================
-- TABLE 9: activity_log — سجل نشاط المديرين
-- ================================================================
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف السجل',
    admin_id    INT NOT NULL                  COMMENT 'معرّف المدير — مفتاح أجنبي',
    action      VARCHAR(50) NOT NULL          COMMENT 'نوع الإجراء (login/create/delete...)',
    details     TEXT DEFAULT NULL            COMMENT 'تفاصيل الإجراء',
    ip_address  VARCHAR(45) DEFAULT NULL     COMMENT 'عنوان IP للمدير',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'وقت تنفيذ الإجراء',
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    INDEX idx_log_admin   (admin_id),
    INDEX idx_log_action  (action),
    INDEX idx_log_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='سجل إجراءات مديري النظام';

-- ================================================================
-- TABLE 10: site_settings — إعدادات الموقع
-- ================================================================
CREATE TABLE IF NOT EXISTS site_settings (
    id          INT AUTO_INCREMENT PRIMARY KEY COMMENT 'معرّف الإعداد',
    setting_key VARCHAR(100) NOT NULL UNIQUE  COMMENT 'مفتاح الإعداد',
    setting_val TEXT DEFAULT NULL            COMMENT 'قيمة الإعداد',
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'آخر تحديث'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='إعدادات الموقع العامة';

-- ================================================================
-- DEFAULT DATA
-- ================================================================

-- Default admin (password: Admin@2024)
INSERT INTO admins (username, email, password, full_name) VALUES
('admin', 'admin@carsstore.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'مدير النظام');

-- Site settings
INSERT INTO site_settings (setting_key, setting_val) VALUES
('site_name', 'معرض السيارات الوطني'),
('site_name_en', 'National Cars Showroom'),
('contact_phone', '+249-123-456-789'),
('contact_email', 'info@carsstore.com'),
('address', 'الخرطوم، السودان'),
('currency', 'SDG'),
('currency_symbol', 'ج.س'),
('whatsapp', '+249123456789'),
('about_text', 'معرض السيارات الوطني — وجهتك الأولى لشراء وحجز أفضل السيارات'),
('banner_title', 'اكتشف سيارتك المثالية'),
('banner_subtitle', 'أوسع تشكيلة من السيارات بأفضل الأسعار');

-- Sample cars
INSERT INTO cars (brand, model, year, color, price, mileage, fuel_type, transmission, status, description, is_featured, engine_size, doors, seats) VALUES
('تويوتا', 'كامري', 2023, 'أبيض لؤلؤي', 9500000.00, 15000, 'بنزين', 'أوتوماتيك', 'متاح', 'سيارة فاخرة بحالة ممتازة، مجهزة بأحدث التقنيات ونظام صوتي متطور', 1, '2.5L', 4, 5),
('هوندا', 'أكورد', 2022, 'أسود معدني', 8800000.00, 22000, 'بنزين', 'أوتوماتيك', 'متاح', 'سيارة عائلية مريحة بتصميم أنيق وأداء متميز', 1, '1.5T', 4, 5),
('BMW', 'X5', 2023, 'رمادي غرافيت', 25000000.00, 8000, 'بنزين', 'أوتوماتيك', 'متاح', 'SUV رياضي فاخر بتجهيزات استثنائية وأداء عالٍ', 1, '3.0L', 4, 7),
('مرسيدس', 'C200', 2022, 'أبيض', 22000000.00, 12000, 'بنزين', 'أوتوماتيك', 'محجوز', 'فخامة ألمانية بامتياز — تجهيز AMG كامل', 0, '2.0T', 4, 5),
('كيا', 'سيراتو', 2023, 'أحمر', 6500000.00, 5000, 'بنزين', 'يدوي', 'متاح', 'اقتصادية في الاستهلاك، مثالية للمدينة', 0, '1.6L', 4, 5),
('هيونداي', 'توسان', 2023, 'أزرق', 11000000.00, 18000, 'هجين', 'أوتوماتيك', 'متاح', 'SUV عائلي هجين بكفاءة وقود استثنائية', 1, '1.6T', 4, 5),
('نيسان', 'باترول', 2022, 'أبيض', 30000000.00, 35000, 'بنزين', 'أوتوماتيك', 'متاح', 'ملك الطرق الوعرة — قوة وفخامة لا مثيل لهما', 1, '5.6L', 4, 8),
('لكزس', 'LX600', 2023, 'ذهبي', 45000000.00, 5000, 'بنزين', 'أوتوماتيك', 'متاح', 'قمة الفخامة اليابانية — لمن يستحق الأفضل', 1, '3.5T', 4, 7);