# توثيق الحماية الأمنية - صفحات التسجيل والدخول

## طبقات الحماية المُطبقة

### 1. حماية CSRF (Cross-Site Request Forgery)
- **الآلية**: توليد رمز (Token) فريد لكل جلسة ومطابقته عند كل طلب POST
- **الموقع**: `init.php`, `login.php`, `register.php`
- **الوظيفة**: `get_csrf_token()`, `verify_csrf_token()`

### 2. Rate Limiting (تحديد معدل المحاولات)
- **القيود**:
  - تسجيل الدخول: 5 محاولات كل 15 دقيقة
  - إنشاء حساب: 3 محاولات كل 10 دقائق
- **الحماية ضد**: هجمات Brute Force
- **الجدول**: `login_attempts`

### 3. Session Security (أمان الجلسة)
- **الإعدادات**:
  ```php
  ini_set('session.cookie_httponly', 1);  // منع JavaScript من الوصول
  ini_set('session.use_only_cookies', 1); // منع Session Fixation
  ini_set('session.cookie_secure', 1);    // HTTPS فقط
  ```
- **Session Regeneration**: إعادة توليد Session ID بعد تسجيل الدخول
- **تخزين البيانات الأمنية**: IP, User Agent, Last Activity

### 4. Password Security (أمان كلمات المرور)
- **خوارزمية التشفير**: Argon2ID (أقوى من bcrypt)
- **المعايير**:
  ```php
  memory_cost: 65536
  time_cost: 4
  threads: 2
  ```
- **Re-hashing**: تحديث تلقائي للكلمات القديمة عند تسجيل الدخول

### 5. Input Validation & Sanitization
- **Username**: 
  - نمط: `^[a-zA-Z0-9_-]{3,20}$`
  - فقط أحرف، أرقام، شرطة، وشرطة سفلية
- **Email**: فلترة بواسطة `FILTER_VALIDATE_EMAIL`
- **Password**: 
  - 6 أحرف على الأقل
  - يحتوي على حروف وأرقام
- **XSS Protection**: `htmlspecialchars()` على جميع المدخلات

### 6. SQL Injection Protection
- **الطريقة**: Prepared Statements حصرياً
- **PDO Settings**:
  ```php
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
  PDO::ATTR_EMULATE_PREPARES => false
  ```

### 7. Security Headers
```
X-Frame-Options: SAMEORIGIN          // منع Clickjacking
X-Content-Type-Options: nosniff      // منع MIME Sniffing
X-XSS-Protection: 1; mode=block      // حماية XSS إضافية
Referrer-Policy: strict-origin-when-cross-origin
```

### 8. Attack Pattern Detection
- كشف تلقائي للأنماط المشبوهة في الطلبات:
  - `<script>` tags
  - SQL Injection patterns
  - Code injection attempts
- **الاستجابة**: HTTP 403 Forbidden

### 9. Error Handling
- **Production Mode**: 
  - إخفاء تفاصيل الأخطاء عن المستخدم
  - تسجيل الأخطاء في `error_log()`
- **رسائل عامة** للمستخدمين بدون كشف تفاصيل النظام

### 10. IP Security
- **تتبع IP**: تسجيل IP الحقيقي حتى خلف Proxy
- **Session Binding**: ربط الجلسة بـ IP و User Agent
- **الحماية ضد**: Session Hijacking

### 11. Apache/Server Level Security (.htaccess)
تم إضافة قواعد أمان متقدمة على مستوى الخادم:

**منع سرد الملفات (Directory Listing)**:
```apache
Options -Indexes
```

**حماية الملفات الحساسة**:
```apache
- منع الوصول إلى ملفات .env, .sql, .log
- حماية ملفات Configuration
- إخفاء ملفات النظام المخفية (.)
```

**حماية من SQL Injection في URLs**:
```apache
- كشف أنماط UNION SELECT
- منع Base64 Encode/Decode
- رفض GLOBALS و _REQUEST tampering
- حظر محاولات Directory Traversal
```

**Security Headers على مستوى الخادم**:
```apache
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
```

**تحسينات الأداء**:
```apache
- GZIP Compression
- Browser Caching
- File Upload Size Limits (10MB)
```

## الملفات المُحدثة

### ملفات رئيسية
1. `init.php` - إعدادات Session والأمان العامة
2. `login/security.php` - مكتبة وظائف الأمان
3. `login/login.php` - صفحة تسجيل الدخول المُحصنة
4. `login/register.php` - صفحة إنشاء الحساب المُحصنة
5. `setup_security.php` - سكريبت إنشاء جداول الأمان

### قاعدة البيانات
```sql
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## التشغيل

### خطوات الإعداد
1. تشغيل سكريبت إنشاء الجداول:
   ```
   http://localhost/HayyaWeb/setup_security.php
   ```
2. التحقق من تفعيل HTTPS في الإنتاج
3. تعديل `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` في `db.php`

## أفضل الممارسات المُطبقة

✅ Defense in Depth - طبقات حماية متعددة  
✅ Principle of Least Privilege - صلاحيات محدودة  
✅ Secure by Default - آمن افتراضياً  
✅ Input Validation - فحص جميع المدخلات  
✅ Output Encoding - تشفير جميع المخرجات  
✅ Error Handling - معالجة آمنة للأخطاء  
✅ Logging - تسجيل الأحداث الأمنية  

## ملاحظات مهمة

⚠️ **للإنتاج**:
- تفعيل HTTPS إلزامي
- تغيير بيانات قاعدة البيانات
- إزالة ملفات الفحص والإعداد
- تفعيل `display_errors = Off` في PHP

⚠️ **الصيانة**:
- تنظيف دورى لجدول `login_attempts`
- مراجعة `error_log` بانتظام
- تحديث PHP و PDO للنسخ الأحدث

## حماية Session Hijacking (تطبيق على جميع الصفحات)

### الآلية
يتم فحص كل طلب تلقائياً للكشف عن اختراق الجلسة:

1. **IP Address Validation**: مقارنة IP الحالي مع IP الجلسة الأصلية
2. **User Agent Check**: التحقق من تطابق المتصفح/الجهاز
3. **Session Timeout**: إنهاء الجلسات غير النشطة (30 دقيقة)
4. **Auto-Update**: تحديث وقت النشاط الأخير تلقائياً

### الملفات ذات الصلة
- `session_security.php` - محرك الحماية من الاختراق
- `init.php` - يتم تحميلها تلقائياً في جميع الصفحات
- `index.php` - تعرض رسالة عند انتهاء الجلسة

### السلوك عند اكتشاف تهديد
```php
1. تسجيل الحدث في error_log
2. إلغاء جميع بيانات الجلسة
3. إعادة التوجيه للصفحة الرئيسية مع رسالة تحذير
```

✅ الآن جميع صفحات الموقع محمية من اختراق الجلسات تلقائياً!

## حماية لوحة التحكم (Dashboard Security)

### آلية الحماية الإضافية للإدارة

**dashboard.php** تحتوي على حماية متعددة الطبقات:

#### 1. التحقق من صلاحيات الإدارة
```php
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    error_log("Unauthorized access from: " . $ip);
    header("Location: login/login.php");
    exit;
}
```

#### 2. Session Regeneration عند الدخول
```php
if (!isset($_SESSION['dashboard_init'])) {
    session_regenerate_id(true);
    $_SESSION['dashboard_init'] = true;
}
```

#### 3. CSRF Protection على جميع النماذج
- ✅ Social Media Form (4 حقول)
- ✅ API Settings Form (URL + Key)
- ✅ Ads Settings Form (Placement + Code)
- ✅ Identity Form (Logo + App Name)

#### 4. Input Validation للمعاملات
```php
$status = htmlspecialchars($_GET['status'] ?? '', ENT_QUOTES, 'UTF-8');
$msg = htmlspecialchars($_GET['msg'] ?? '', ENT_QUOTES, 'UTF-8');
```

#### 5. Error Logging المحسّن
```php
error_log("Dashboard database error: " . $e->getMessage());
```

### النماذج المحمية
| النموذج | عدد الحقول | CSRF Token | الوجهة |
|---------|------------|------------|--------|
| Social Links | 4 | ✅ | update_socials.php |
| API Settings | 2 | ✅ | update_api.php |
| Ads Settings | 2 | ✅ | update_ads.php |
| Identity | 2 | ✅ | update_identity.php |

**⚠️ مهم**: يجب أن تحتوي جميع صفحات update_*.php على CSRF validation!

## حماية المعاملات والمدخلات (Parameter Validation)

### الصفحات المحمية

#### 1. `match-details.php` & `match-details.js`
**المعاملات**: `match_id` (من URL)

**PHP-Side Validation**:
```php
- التحقق من أن match_id رقم صحيح
- رفض القيم السالبة أو الصفرية
- إعادة توجيه تلقائي للصفحة الرئيسية عند وجود قيمة غير صالحة
```

**JavaScript-Side Validation**:
```javascript
- استخدام Regex للتحقق من أن ID رقمي فقط
- تحويل إلى Integer قبل الاستخدام
- رسالة خطأ واضحة للمستخدم
```

#### 2. `news.php`
**المعاملات**: `page`, `search` (من URL)

**حماية البحث**:
```php
- Sanitization باستخدام htmlspecialchars
- تحديد طول الاستعلام (max 100 حرف)
- منع حقن SQL و XSS في نتائج البحث
```

**حماية Pagination**:
```php
- FILTER_VALIDATE_INT للتحقق من رقم الصفحة
- رفض الأرقام السالبة
- القيمة الافتراضية = 1 عند وجود خطأ
```

#### 3. `news-details.php`
**المعاملات**: `news_id` (من URL)

**Validation**:
```php
- التحقق من أن news_id رقم صحيح
- رفض القيم السالبة أو الصفرية
- إعادة توجيه لصفحة الأخبار عند فشل التحقق
```

#### 4. `news.js`
**XSS Protection**:
```javascript
// دالة جديدة لحماية النصوص
function escapeHtml(text) {
    // تحويل الأحرف الخطرة إلى HTML entities
    // يمنع تنفيذ كود JavaScript مخفي في البيانات
}

// تحديث stripHtml
- استخدام textContent بدلاً من innerHTML
- منع حقن HTML ضار
```

## جدول الحماية الشامل

| الصفحة | CSRF | Rate Limit | Session Security | Input Validation | XSS Protection |
|--------|------|------------|------------------|------------------|----------------|
| `login.php` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `register.php` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `index.php` | ✅ | - | ✅ | - | ✅ |
| `match-details.php` | ✅ | - | ✅ | ✅ | ✅ |
| `news.php` | ✅ | - | ✅ | ✅ | ✅ |
| `news-details.php` | ✅ | - | ✅ | ✅ | ✅ |
| **جميع الصفحات** | عبر init.php | حسب الحاجة | تلقائي | حسب النوع | تلقائي |

## أنواع الهجمات المحمي منها

✅ **1. SQL Injection** - Prepared Statements  
✅ **2. XSS (Cross-Site Scripting)** - Escaping & Sanitization  
✅ **3. CSRF (Cross-Site Request Forgery)** - Token Validation  
✅ **4. Brute Force** - Rate Limiting  
✅ **5. Session Hijacking** - IP & User Agent Validation  
✅ **6. Session Fixation** - Session Regeneration  
✅ **7. Clickjacking** - X-Frame-Options Header  
✅ **8. MIME Sniffing** - X-Content-Type-Options  
✅ **9. Parameter Tampering** - Input Validation  
✅ **10. Directory Traversal** - Path Validation  

## الاختبار والتحقق

### اختبار الحماية:

1. **CSRF Testing**:
   ```bash
   # حاول إرسال نموذج بدون CSRF token
   # يجب أن تحصل على HTTP 403
   ```

2. **Rate Limiting Testing**:
   ```bash
   # حاول تسجيل الدخول 6 مرات بسرعة
   # المحاولة السادسة يجب أن تُرفض
   ```

3. **XSS Testing**:
   ```bash
   # جرب إدخال: <script>alert('XSS')</script>
   # يجب أن يظهر كنص عادي وليس كود
   ```

4. **Session Hijacking Testing**:
   ```bash
   # انسخ Session ID وغيّر IP
   # يجب أن تنتهي الجلسة تلقائياً
   ```

## ملاحظات الإنتاج

🔒 **قبل نشر الموقع**:
1. تشغيل `setup_security.php` لإنشاء جداول الأمان
2. تفعيل HTTPS (إلزامي)
3. تحديث بيانات قاعدة البيانات
4. حذف ملفات الفحص (`inspect_*.php`, `fix_db.php`)
5. `display_errors = Off` في `php.ini`
6. تفعيل error logging في مجلد آمن
7. مراجعة صلاحيات الملفات (chmod)

🛠️ **الصيانة الدورية**:
- تنظيف جدول `login_attempts` أسبوعياً
- مراجعة `error_log` يومياً
- تحديث PHP و MySQL شهرياً
- اختبار الأمان ربع سنوي

