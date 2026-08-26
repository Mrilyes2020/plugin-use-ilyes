# دليل نظام التصميم لدلائل وخصائص لوحة التحكم (Use Ilyes Admin UI Design System)

> **مهم لكل مطور أو نموذج ذكاء اصطناعي (AI Assistant / Agent)**:
> يتضمن هذا الملف القواعد الأساسية لنظام التصميم المتبع في لوحة تحكم إضافة **Use Ilyes** (`wp-content/plugins/use-ilyes`). عند إضافة خصائص أو أقسام أو تبويبات جديدة في لوحة التحكم، **يجب التقيّد التام** بالهيكلية والأنماط الموضحة أدناه لضمان الاتساق البصري والبرمجي.

---

## 🎨 1. مبادئ التصميم الأساسية (Apple HIG Principles)

1. **Clarity (الوضوح)**:
   - التسلسل الهرمي البصري: عنوان التبويب → عنوان البطاقة → عنوان الحقل والـ Sublabel → وصف تفصيلي صغير أسفل الحقل.
   - مسافات تنفس بيضاء كافية على شبكة مضاعفات `8px` (`8px / 16px / 24px / 32px`).
2. **Deference (التقشف وعدم التصدّر)**:
   - الواجهة تخدم المحتوى: خلفية عامة محايدة رمادية خفيفة (`#F5F5F7`) بطاقات ناصعة البياض (`#FFFFFF`).
   - استخدام اللون الأزرق (`#0071E3`) للأزرار التفاعلية والتبويب النشط فقط.
   - المفاتيح التفعيلية (`.ui-switch`) تستخدم اللون الأخضر (`#34C759`) عند التفعيل.
3. **Depth (العمق عبر الطبقات والظلال الناعمة)**:
   - حواف دائرية للبطاقات `border-radius: 14px` وللحقول والأزرار `8px`.
   - ظلال متناهية الخفة (`box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04)`).
   - فواصل رفيعة بسيطة (`border: 1px solid #E5E5EA`).
4. **RTL-First & Logical Properties**:
   - لا تستخدم `left` أو `right` الصريحة في CSS. استخدم دائماً الخصائص المنطقية مثل `margin-inline-start`, `padding-inline`, `inset-inline-start` لضمان عمل الواجهة تلقائياً في اللغة العربية واللغات الأخرى.

---

## 🧩 2. كيفية إضافة تبويب إعدادات جديد (Adding a New Settings Tab)

عند رغبتك في إضافة تبويب أو قسم جديد في الإعدادات (مثلاً: `Tutor LMS`, `BuddyBoss`, `Certificates`):

### الخطوة 1: تسجيل التبويب في `Settings.php`
افتح الملف `src/Admin/Settings.php` وأضف القسم الجديد لمصفوفة `get_registered_tabs()`:

```php
'tutor' => [
    'id'          => 'tutor',
    'title'       => __('تكامل Tutor LMS', 'use-ilyes'),
    'icon'        => 'dashicons-welcome-learn-more',
    'description' => __('إعدادات وميزات الربط مع منصة Tutor LMS', 'use-ilyes'),
    'partial'     => 'tab-tutor.php',
],
```

### الخطوة 2: إنشاء قالب التبويب الجزئي (Partial Template)
أنشئ ملفاً جديداً بنفس الاسم المصرح عنه في الجزئية أعلاه داخل المسار:
`src/Admin/views/partials/tab-tutor.php`

استخدم كود البطاقة المعياري (انظر الهيكل المكتوب في القسم 3 أدناه).

### الخطوة 3: تسجيل الإعدادات والحقول عبر WordPress Settings API
في دالة `register_settings()` داخل `src/Admin/Settings.php` قم بتسجيل الحقول والدوال المناسبة بنفس النمط القائم.

---

## 📐 3. النماذج والأكواد المعيارية لجميع المكونات (UI Components Blueprints)

### أ. كود البطاقات المعياري (Standard Card Blueprint)
```php
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge">
				<span class="dashicons dashicons-welcome-learn-more"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('عنوان البطاقة', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('وصف مختصر لغرض هذه البطاقة في سطر واحد.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- صفوف الحقول تتتابع هنا -->
	</div>
</div>
```

### ب. صف حقل الإدخال النصي (Form Row & Input)
```php
<div class="ui-form-row">
	<div class="ui-field-label-group">
		<label for="field_id" class="ui-field-label"><?php esc_html_e('عنوان الحقل', 'use-ilyes'); ?></label>
		<span class="ui-field-sublabel"><?php esc_html_e('توضيح جانبي صغير', 'use-ilyes'); ?></span>
	</div>
	<div class="ui-field-control">
		<input type="text" id="field_id" name="field_name" value="<?php echo esc_attr($value); ?>" />
		<p class="ui-field-desc"><?php esc_html_e('وصف مساعد يظهر أسفل الحقل.', 'use-ilyes'); ?></p>
	</div>
</div>
```

### ج. مفتاح الـ iOS Toggle Switch (تفعيل/تعطيل)
```php
<label class="ui-switch-wrapper">
	<span class="ui-switch">
		<input type="hidden" name="setting_name" value="0" />
		<input type="checkbox" name="setting_name" value="1" <?php checked($is_enabled, true); ?> />
		<span class="ui-switch-slider"></span>
	</span>
	<span class="ui-switch-label"><?php esc_html_e('تفعيل الميزة', 'use-ilyes'); ?></span>
</label>
```

### د. حقل كلمة المرور مع زر الإظهار (Masked Secret Field with Eye 👁)
```php
<div class="ui-masked-input-wrapper">
	<input type="password" id="secret_id" name="secret_name" value="" placeholder="<?php esc_attr_e('اتركه فارغاً للاحتفاظ بالقيمة الحالية', 'use-ilyes'); ?>" autocomplete="off" />
	<button type="button" class="ui-toggle-password-btn" aria-label="<?php esc_attr_e('إظهار كلمة السر', 'use-ilyes'); ?>">
		<span class="dashicons dashicons-visibility"></span>
	</button>
</div>
```

### هـ. صناديق التنبيه والدعم البصري (Notice / Callout Boxes)
```php
<!-- تنبيه معلومات -->
<div class="ui-notice ui-notice-info">
	<span class="dashicons dashicons-info"></span>
	<div><?php esc_html_e('نص التنبيه أو التوجيه المعرفي.', 'use-ilyes'); ?></div>
</div>

<!-- تنبيه تحذير / خطر -->
<div class="ui-notice ui-notice-danger">
	<span class="dashicons dashicons-warning"></span>
	<div><?php esc_html_e('تحذير: هذا الإجراء يؤدي لمسح البيانات بشكل نهائي.', 'use-ilyes'); ?></div>
</div>
```

---

## ⚡ 4. الأزرار وأنماط التفاعل (Button Styles & States)

- **زر رئيسي ممتلئ (Save / Primary Action)**:
  `<button type="submit" class="ui-btn ui-btn-primary"><span class="dashicons dashicons-saved"></span><span class="ui-btn-text">حفظ</span></button>`
- **زر ثانوي مفرغ (Secondary / Cancel / Test)**:
  `<button type="button" class="ui-btn ui-btn-secondary"><span class="ui-btn-text">اختبار</span></button>`
- **زر خطورة / حذف (Danger Action)**:
  `<button type="button" class="ui-btn ui-btn-danger">حذف</button>`

---

## ⚙️ 5. قواعد الأداء والملفات المتضمنة

1. **لا تضف مكتبات خارجية**: ممنوع تضمين Tailwind أو Bootstrap أو أي إطار عمل ثقيل عبر CDN. نظام التصميم يعتمد كلياً على `assets/css/admin-ui.css` و `assets/js/admin-ui.js`.
2. **شعبية وتخصيص CSS**: كافة متغيرات الألوان والتباعدات متوفرة تحت المتغيرات العامة في `:root` داخل `admin-ui.css` (مثل `--ui-accent-blue`, `--ui-radius-card`, `--ui-bg-app`).
3. **أمان البيانات في WordPress**: لا تقم مطلقاً بتغيير آليات `wp_nonce_field` أو `register_setting` أو `sanitize_*`. يتم تغيير المظهر الخارجي المحيط بالحقل فقط.
