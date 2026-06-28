================================================================
  Cars E-Commerce + Admin Management System
  دليل تشغيل المشروع وروابط الـ Backend
  جامعة الرباط الوطني — كلية دراسات الحاسوب
================================================================

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ① متطلبات التشغيل (System Requirements)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  • PHP       7.4 أو أحدث
  • MySQL     5.7 أو MariaDB 10.3+
  • Apache    أو Nginx
  • XAMPP 8.0+ (موصى به للتطوير المحلي)
  • متصفح    Chrome / Firefox / Edge (آخر إصدار)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ② خطوات التثبيت (Installation Steps)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  الخطوة 1: نسخ الملفات
  ─────────────────────
  انسخ مجلد "cars-ecommerce" بالكامل إلى:
    XAMPP : C:\xampp\htdocs\cars-ecommerce\
    WAMP  : C:\wamp64\www\cars-ecommerce\
    Linux : /var/www/html/cars-ecommerce/

  الخطوة 2: إنشاء قاعدة البيانات
  ─────────────────────────────────
  افتح phpMyAdmin → اضغط "جديد" → اكتب اسم: cars_ecommerce
  ثم اختر الملف database.sql واضغط "استيراد"
  
  أو عبر سطر الأوامر:
    mysql -u root -p < database.sql

  الخطوة 3: ضبط إعدادات قاعدة البيانات
  ────────────────────────────────────────
  افتح الملف: config/db.php
  وعدّل القيم التالية:
  
    define('DB_HOST', 'localhost');   // عنوان الخادم
    define('DB_USER', 'root');        // اسم مستخدم MySQL
    define('DB_PASS', '');            // كلمة مرور MySQL
    define('DB_NAME', 'cars_ecommerce'); // اسم قاعدة البيانات
    define('BASE_URL', 'http://localhost/cars-ecommerce'); // رابط الموقع

  الخطوة 4: إنشاء مجلدات الرفع
  ──────────────────────────────
  تأكد من وجود المجلدات التالية وأنها قابلة للكتابة:
    uploads/cars/
    uploads/avatars/
  
  على Linux:
    chmod 755 uploads/cars/ uploads/avatars/

  الخطوة 5: تشغيل الموقع
  ─────────────────────────
  افتح المتصفح واذهب إلى:
    http://localhost/cars-ecommerce/

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ③ بيانات الدخول الافتراضية (Default Credentials)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  ▶ لوحة الإدارة (Admin Panel):
    المستخدم : admin
    كلمة المرور: password

  ▶ الموقع الإلكتروني (E-Commerce):
    يمكن إنشاء حساب جديد من صفحة التسجيل

  ⚠️  تنبيه أمني: غيّر كلمة المرور فور النشر على الإنترنت!

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ④ روابط صفحات الموقع (Frontend URLs)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  [موقع العملاء]
  ─────────────────────────────────────────────────────────────
  الصفحة الرئيسية     : http://localhost/cars-ecommerce/index.html
  قائمة السيارات       : http://localhost/cars-ecommerce/cars.html
  تفاصيل سيارة        : http://localhost/cars-ecommerce/car-detail.html?id=1
  سلة التسوق           : http://localhost/cars-ecommerce/cart.html
  قائمة المفضلة        : http://localhost/cars-ecommerce/wishlist.html
  الملف الشخصي        : http://localhost/cars-ecommerce/profile.html
  طلباتي               : http://localhost/cars-ecommerce/my-orders.html
  تسجيل الدخول        : (Modal في جميع الصفحات)

  [لوحة الإدارة]
  ─────────────────────────────────────────────────────────────
  دخول المدير          : http://localhost/cars-ecommerce/admin/login.html
  لوحة التحكم         : http://localhost/cars-ecommerce/admin/dashboard.html
  إدارة السيارات       : http://localhost/cars-ecommerce/admin/cars-manage.html
  الطلبات              : http://localhost/cars-ecommerce/admin/orders-manage.html
  العملاء              : http://localhost/cars-ecommerce/admin/customers-manage.html
  التقييمات            : http://localhost/cars-ecommerce/admin/reviews-manage.html

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ⑤ روابط الـ Backend API (API Endpoints)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  ══════════════════════════════════════════════════
  [PUBLIC CARS API]  api/cars.php
  ══════════════════════════════════════════════════

  GET  api/cars.php?action=list
       ├─ &page=1              الصفحة الحالية
       ├─ &limit=9             عدد العناصر في الصفحة
       ├─ &search=تويوتا        بحث بالنص
       ├─ &brand=BMW           تصفية بالماركة
       ├─ &fuel=بنزين          تصفية بنوع الوقود
       ├─ &trans=أوتوماتيك     تصفية بناقل الحركة
       ├─ &min_price=0         أدنى سعر
       ├─ &max_price=99999999  أعلى سعر
       ├─ &sort=price          ترتيب (created_at|price|year|mileage)
       └─ &order=ASC           اتجاه الترتيب (ASC|DESC)

  GET  api/cars.php?action=get&id=1
       └─ بيانات سيارة واحدة مع التقييمات

  GET  api/cars.php?action=featured
       └─ السيارات المميزة (is_featured=1)

  GET  api/cars.php?action=search&q=تويوتا
       └─ اقتراحات البحث الفوري (أول 6 نتائج)

  GET  api/cars.php?action=stats
       └─ إحصائيات الصفحة الرئيسية

  GET  api/cars.php?action=brands
       └─ قائمة الماركات مع العدد

  GET  api/cars.php?action=settings
       └─ إعدادات الموقع

  POST api/cars.php?action=increment_view
       └─ Body: {id: 1}  — زيادة عداد المشاهدات

  ══════════════════════════════════════════════════
  [CUSTOMER AUTH API]  api/auth.php
  ══════════════════════════════════════════════════

  POST api/auth.php?action=register
       └─ Body: {full_name, email, password, phone}

  POST api/auth.php?action=login
       └─ Body: {email, password}

  GET  api/auth.php?action=logout

  GET  api/auth.php?action=check
       └─ التحقق من حالة الجلسة

  GET  api/auth.php?action=profile
       └─ بيانات العميل + طلباته (يتطلب تسجيل الدخول)

  POST api/auth.php?action=update
       └─ Body: {full_name, phone, address, city, state}

  ══════════════════════════════════════════════════
  [ORDERS / CART / WISHLIST API]  api/orders.php
  ══════════════════════════════════════════════════

  POST api/orders.php?action=place
       └─ Body: {car_id, order_type, phone, notes}
          order_type: "حجز" | "شراء"

  GET  api/orders.php?action=my_orders

  POST api/orders.php?action=cart_add
       └─ Body: {car_id}

  POST api/orders.php?action=cart_remove
       └─ Body: {car_id}

  GET  api/orders.php?action=cart_list

  POST api/orders.php?action=wish_add
       └─ Body: {car_id}

  POST api/orders.php?action=wish_remove
       └─ Body: {car_id}

  GET  api/orders.php?action=wish_list

  POST api/orders.php?action=add_review
       └─ Body: {car_id, rating, comment}
          rating: 1-5

  ══════════════════════════════════════════════════
  [ADMIN CARS API]  admin/api/cars.php
  ══════════════════════════════════════════════════
  (جميع هذه النقاط تتطلب تسجيل دخول المدير)

  GET  admin/api/cars.php?action=list
       ├─ &page=1  &search=  &status=  &sort=  &order=

  GET  admin/api/cars.php?action=get&id=1

  POST admin/api/cars.php?action=create
       └─ Body: {brand, model, year, color, price, mileage,
                 fuel_type, transmission, status, description,
                 vin, image, engine_size, doors, seats, is_featured}

  POST admin/api/cars.php?action=update
       └─ Body: {id, ...نفس حقول create}

  POST admin/api/cars.php?action=delete
       └─ Body: {id}

  POST admin/api/cars.php?action=upload_image
       └─ multipart/form-data: image (JPEG|PNG|WebP, max 5MB)

  GET  admin/api/cars.php?action=stats
       └─ إحصائيات شاملة للوحة التحكم

  GET  admin/api/cars.php?action=orders_list
       ├─ &status=انتظار|مؤكد|ملغي|مكتمل

  POST admin/api/cars.php?action=update_order
       └─ Body: {id, status, admin_notes}

  GET  admin/api/cars.php?action=reviews_list

  POST admin/api/cars.php?action=approve_review
       └─ Body: {id, approved: 0|1}

  GET  admin/api/cars.php?action=customers
       └─ &page=1

  GET  admin/api/cars.php?action=export_csv
       └─ تحميل CSV لجميع السيارات

  ══════════════════════════════════════════════════
  [ADMIN LOGIN API]  admin/api/login.php
  ══════════════════════════════════════════════════

  POST admin/api/login.php?action=login
       └─ Body: {username, password}

  GET  admin/api/login.php?action=logout

  GET  admin/api/login.php?action=check

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ⑥ هيكل الملفات (File Structure)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  cars-ecommerce/
  ├── index.html              ← الصفحة الرئيسية
  ├── cars.html               ← قائمة السيارات
  ├── car-detail.html         ← تفاصيل سيارة
  ├── cart.html               ← سلة التسوق
  ├── wishlist.html           ← المفضلة
  ├── profile.html            ← الملف الشخصي
  ├── my-orders.html          ← طلباتي
  ├── database.sql            ← قاعدة البيانات الكاملة
  │
  ├── config/
  │   ├── db.php              ← إعدادات قاعدة البيانات
  │   └── auth.php            ← المصادقة والجلسات
  │
  ├── api/
  │   ├── cars.php            ← API السيارات العامة
  │   ├── auth.php            ← API تسجيل العملاء
  │   └── orders.php          ← API الطلبات والسلة
  │
  ├── css/
  │   └── style.css           ← تصميم الموقع الإلكتروني
  │
  ├── js/
  │   └── app.js              ← JavaScript + Axios
  │
  ├── uploads/
  │   ├── cars/               ← صور السيارات المرفوعة
  │   └── avatars/            ← صور المستخدمين
  │
  └── admin/
      ├── login.html          ← دخول المدير
      ├── dashboard.html      ← لوحة التحكم
      ├── cars-manage.html    ← إدارة السيارات
      ├── orders-manage.html  ← إدارة الطلبات
      ├── customers-manage.html ← إدارة العملاء
      ├── reviews-manage.html ← إدارة التقييمات
      │
      ├── api/
      │   ├── login.php       ← API دخول المدير
      │   └── cars.php        ← API CRUD المدير
      │
      └── css/ js/            ← ملفات الإدارة

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ⑦ مثال على استخدام Axios
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  // جلب قائمة السيارات مع تصفية
  const response = await axios.get('api/cars.php', {
    params: {
      action: 'list',
      page: 1,
      limit: 9,
      brand: 'تويوتا',
      sort: 'price',
      order: 'ASC'
    },
    withCredentials: true
  });

  // إضافة سيارة (من لوحة الإدارة)
  const response = await axios.post('admin/api/cars.php?action=create', {
    brand: 'تويوتا',
    model: 'كامري',
    year: 2024,
    color: 'أبيض',
    price: 9500000,
    fuel_type: 'بنزين',
    transmission: 'أوتوماتيك'
  }, { withCredentials: true });

  // رفع صورة
  const formData = new FormData();
  formData.append('image', fileInput.files[0]);
  const response = await axios.post(
    'admin/api/cars.php?action=upload_image',
    formData,
    { headers: { 'Content-Type': 'multipart/form-data' }, withCredentials: true }
  );

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ⑧ صيغة الاستجابة (Response Format)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  نجاح:
  {
    "success": true,
    "message": "تم بنجاح",
    "data": { ... }   // أو "data": [ ... ]
    "total": 50,      // للقوائم
    "pages": 6,
    "page": 1
  }

  خطأ:
  {
    "success": false,
    "message": "رسالة الخطأ باللغة العربية"
  }

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ⑨ ملاحظات أمنية مهمة
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

  ✅ تشفير كلمات المرور: bcrypt عبر password_hash/password_verify
  ✅ الحماية من SQL Injection: real_escape_string + Prepared Statements
  ✅ التحقق من ملفات الصور: finfo_open() للتحقق الفعلي من النوع
  ✅ إدارة الجلسات: PHP Sessions مشفرة
  ✅ CORS Headers: مضبوطة للأمان
  ✅ requireAuth/requireAdmin: على جميع نقاط API المحمية

  ⚠️  قبل النشر على الإنترنت:
     - غيّر كلمة مرور المدير من phpMyAdmin
     - أضف HTTPS (SSL Certificate)
     - قيّد CORS للنطاق الخاص بك فقط
     - فعّل rate limiting على نقاط تسجيل الدخول

================================================================
  End of Setup Guide | نهاية دليل التشغيل
================================================================
