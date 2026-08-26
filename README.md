# 🚀 Use Ilyes — The Ultimate Open-Source LMS & Social Learning Engine

> **All-in-One Enterprise E-Learning & Community Extension for WordPress.**
> Enhances **Tutor LMS** & **BuddyBoss Platform** with independent community tools, ReadyLaunch Theme Integration, App-Style Navigation, and Custom Split-Screen Auth — completely open-source under **GPL-2.0-or-later**.

---

## 📖 نظرة عامة (Overview)

إضافة **Use Ilyes** هي إضافة ووردبريس معمارية مفتوحة المصدر، صُممت لتوفير تجربة تعليمية ومجتمعية متكاملة ومتقدمة.

تدمج الإضافة بين **Tutor LMS** و **BuddyBoss Platform** مع قوالب **ReadyLaunch** الحديثة، وأشرطة تنقل بنمط تطبيقات الهواتف الذكية، وشاشة مصادقة منقسمة، ونظام حماية ومكافحة قرصنة متطور، وأدوات مجتمعية مستقلة مبنية بالكامل من الصفر.

---

## 🌟 الميزات الشاملة (Key Features)

### 1. 🎨 نظام قوالب ReadyLaunch لـ Tutor LMS
- **أرشيف الدورات التدريبية (`/courses/`)**: شبكة كروت متجاوبة مع `lms.css`، فلاتر بحث وتصنيفات، وتبديل فوري بين العرض الشبكي والقائمة (Grid / List).
- **صفحة الدورة المفردة (`single-course`)**: بانر علوي فخم (Hero Banner)، أكورديون للمنهج والدروس، تفاصيل المدرسين من BuddyPress، وصندوق تسجيل وشراء تفاعلي.
- **لوحة التحكم الموحدة (`dashboard`)**: إدماج لوحة تحكم الطالب والمدرس في واجهة ReadyLaunch المتناسقة.
- **وراثة ألوان الهوية**: تناسق ألوان كامل مع هوية المنصة والوضع الليلي (Dark Mode).

### 2. 📱 أشرطة التنقل المتقدمة (App-Style Navigation)
- **الشريط الجانبي الذكي (Collapsible Side Panel)**:
  - لوحة جانبية قابلة للتوسيع والطي (Mini Icon Bar `68px` vs Expanded `260px`).
  - عدادات وشارات حية للإشعارات والرسائل غير المقروءة من BuddyBoss Platform.
  - حفظ تفضيل المستخدم في `localStorage`.
- **شريط الهاتف السفلي (Mobile Bottom Bar)**:
  - شريط ملاحة سفلي مثبت للهواتف الذكية بتصميم شبيه بالتطبيقات الأصلية (Native App Experience).
  - 5 أزرار رئيسية: النشاط، دوراتي، الرسائل (مع شارة)، التنبيهات (مع شارة)، وزر فتح الدرج الجانبي (Off-Canvas Drawer).
  - إخفاء ذكي عند التمرير لأسفل (Auto-hide on Scroll) ومراعاة مساحة `safe-area-inset-bottom` لأجهزة iPhone.

### 3. 🔐 شاشة تسجيل الدخول والتسجيل المنقسمة (Custom Split-Screen Auth)
- **تصميم منقسم 50/50 (Split-Screen Layout)**: جانب ترويجي مع شعار المنصة وصورة غلاف وتدرج لوني شبه شفاف، وجانب تفاعلي للنماذج.
- **تبديل تفاعلي بدون إعادة تحميل (Tabbed UI)**:
  1. تسجيل الدخول (Login).
  2. إنشاء حساب جديد (Register).
  3. استعادة كلمة المرور (Lost Password).
- **دخول اجتماعي مدمج**: دعم تسجيل الدخول الفوري بـ Google و Facebook عبر OAuth 2.0.
- **تجاوز الطوارئ للمدير (Emergency Bypass)**: رابط آمن `wp-login.php?normal_login=1`.

### 4. 🎓 أدوات التعليم والتقييم المتقدمة (LMS Enhancements)
- **نظام الشهادات والتحقق المعتمد**: توليد تلقائي للشهادات برمز تسلسلي فريد (UUID / Hash)، قالب طباعة وحفظ PDF، ونموذج تحقق عام بالرمز.
- **نظام الواجبات والتصحيح (Assignments Engine)**: تسليم الواجبات مع رفع الملفات، ولوحة خاصة للأستاذ لتصحيح وتصنيف التسليمات ومنح الدرجات والملاحظات.
- **مسار التعلم المجدول (Learning Path & Content Drip)**: اشتراط متطلبات سابقة للدورة (Prerequisites)، وفتح الدروس مجدولاً بالأيام أو التاريخ (Content Drip).
- **المعاينة المجانية ومرفقات الدروس**: فتح دروس مختارة للمعاينة المجانية بدون تسجيل، وإرفاق ملفات قابلة للتحميل للمسجلين فقط.
- **سجل الدرجات الموحد (Gradebook)**: تقارير شاملة لتقدم الطلاب مع إمكانية التصدير كملف CSV يدعم اللغة العربية (UTF-8 BOM).

### 5. 🛡️ الحماية والأمان ومكافحة القرصنة (Security & Anti-Piracy)
- **العلامة المائية الديناميكية المتحركة (Dynamic Anti-Piracy Watermark)**: عرض اسم وبريد ومعرف الطالب كعلامة مائية شفافة متحركة فوق مشغل الفيديو لمنع تسجيل الشاشة وتسريب المحتوى.
- **حظر تعدد الجلسات المتزامنة (Single Session Enforcement)**: منع فتح الحساب الواحد من أكثر من جهاز أو متصفح في نفس الوقت.
- **تشفير الأسرار والبيانات**: تشفير متعدد المحركات (`Sodium` / `OpenSSL AES-256-CBC` / `HMAC-SHA256 CTR`).
- **تتبع وقت المشاهدة (Watch Time Tracker)**: احتساب زمن الحضور الفعلي للدروس المسجلة والمباشرة بدقة.

### 6. 🎥 البث المباشر والأتمتة (Live Meetings & Automations)
- **Zoom & Google Meet**: إدارة الجلسات المباشرة، نافذة انضمام ذكية، وتبويب Zoom داخل مجموعات BuddyBoss.
- **إشعارات وتنبيهات متعددة القنوات**: إشعارات البريد، Webhooks، Telegram، و WhatsApp.

---

## 🏗️ الهيكلية المعمارية (Architecture Overview)

```
use-ilyes/
├── src/
│   ├── Plugin.php                      # المنسق الرئيسي للإضافة (Singleton)
│   ├── Admin/                          # لوحة الإدارة ونظام تصميم Apple HIG
│   │   ├── Settings.php                # مسجل الإعدادات والتبويبات
│   │   └── views/partials/             # قوالب التبويبات الجزئية
│   ├── Auth/                           # نظام المصادقة والشاشة المنقسمة
│   │   ├── LoginConfig.php
│   │   ├── AuthHandler.php             # معالجة AJAX Login/Register
│   │   ├── LoginRouter.php             # اعتراض وتوجيه wp-login.php
│   │   └── CustomLoginService.php
│   ├── Navigation/                     # أشرطة التنقل المتقدمة
│   │   ├── NavigationConfig.php
│   │   ├── NavigationData.php          # استخراج الروابط والشارات الحية
│   │   ├── SidePanelService.php        # الشريط الجانبي الذكي
│   │   ├── MobileBarService.php        # شريط الجوال السفلي
│   │   └── NavigationService.php
│   ├── ReadyLaunch/                    # تكامل قوالب BuddyBoss ReadyLaunch
│   │   ├── Config.php & PageDetector.php
│   │   ├── Data.php                    # تجريد استدعاءات Tutor LMS 4.x
│   │   ├── TemplateRouter.php          # موجه القوالب داخل حلقة ReadyLaunch
│   │   ├── Assets.php                  # إدارة lms.css ومتغيرات الألوان
│   │   ├── Sidebar.php & DashboardBridge.php
│   │   └── ReadyLaunchService.php
│   ├── Repositories/                   # طبقة قواعد البيانات والاستعلامات الآمنة
│   │   ├── ScheduledPostRepository.php # جدول إدارة المنشورات المجدولة المستقل
│   │   ├── ReactionRepository.php      # جدول إدارة التفاعلات المستقل
│   │   └── ...
│   └── Services/                       # الخدمات المستقلة (الجدولة، التفاعلات، الشهادات، الأمان)
│       ├── ScheduledPostsService.php   # خدمة جدولة المنشورات عبر WP-Cron
│       ├── ActivityReactionsService.php # خدمة التفاعلات عبر REST API
│       └── ...
├── templates/                          # قوالب العرض الأمامية القابلة للتجاوز من القالب
│   ├── auth/                           # قوالب الشاشة المنقسمة
│   ├── navigation/                     # قوالب أشرطة التنقل
│   └── readylaunch/tutor/              # قوالب ReadyLaunch للدورات والمنهج
└── assets/                             # ملفات الأنماط والسكربتات الخفيفة
```

---

## ⚙️ متطلبات التشغيل (System Requirements)

- **PHP**: `8.1` أو أحدث.
- **WordPress**: `6.0` أو أحدث.
- **Tutor LMS**: النسخة المجانية (Free 4.0+).
- **BuddyBoss Platform**: (اختياري) النسخة المجانية (Free 3.4+).
- **WooCommerce**: (اختياري) في حال الرغبة ببيع الدورات.

---

## 📦 التثبيت والاستخدام (Installation)

1. قم بتنزيل أو استنساخ المستودع إلى مجلد الإضافات:
   ```bash
   cd wp-content/plugins/
   git clone https://github.com/your-username/use-ilyes.git
   ```
2. قم بتفعيل إضافة **Use Ilyes** من لوحة تحكم ووردبريس ← **الإضافات**.
3. توجه إلى **Use Ilyes** في القائمة الجانبية لتخصيص الإعدادات:
   - **قوالب ReadyLaunch**: لتفعيل مظهر BuddyBoss Launch لدوراتك.
   - **أشرطة التنقل**: لضبط الشريط الجانبي وشريط الجوال السفلي.
   - **شاشة الدخول**: لرفع شعار المنصة وتخصيص شاشة الدخول المنقسمة.
   - **الأمان والحماية**: لتفعيل العلامة المائية ومنع تعدد الجلسات.

---

## 📌 الأكواد القصيرة المتاحة (Shortcodes)

| الكود القصير | الوظيفة |
|---|---|
| `[use_ilyes_login]` | عرض شاشة تسجيل الدخول والتسجيل المنقسمة في أي صفحة |
| `[use_ilyes_verify_certificate]` | نموذج فحص والتحقق من مصداقية الشهادة برقم التحقق |
| `[use_ilyes_my_certificates]` | عرض شبكة شهادات الطالب المسجل مع زر التحميل والطباعة |
| `[use_ilyes_my_assignments]` | عرض جدول تسليمات واجبات الطالب ونتائج التصحيح |
| `[use_ilyes_zoom_meetings]` | عرض بطاقات اجتماعات وجلسات Zoom المجدولة |

---

## 🤝 المساهمة (Contributing)

نرحب بكافة المساهمات والاقتراحات البرمجية!
1. قم بعمل Fork للمشروع.
2. أنشئ فرعاً لميزتك (`git checkout -b feature/amazing-feature`).
3. قم بعمل Commit لتغييراتك (`git commit -m 'Add amazing feature'`).
4. ارفع الفرع (`git push origin feature/amazing-feature`).
5. افتح طلب سحب (Pull Request).

---

## 📜 الترخيص (License)

هذا المشروع مرخص ومتاح مجاناً للجميع تحت رخصة **GNU General Public License v2.0 or later (GPL-2.0-or-later)**.
صُنع وتطوير بكل فخر لدعم مجتمع التعليم والتطوير العربي والعالمي.
