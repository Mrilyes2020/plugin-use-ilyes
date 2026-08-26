<?php
/**
 * تبويب إعدادات شاشة تسجيل الدخول والتسجيل المنقسمة (Custom Split-Screen Login).
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

use UseIlyes\Auth\LoginConfig;

defined('ABSPATH') || exit;

$settings = LoginConfig::get_all();
?>

<!-- البطاقة الأولى: تفعيل وتخصيص شاشة تسجيل الدخول -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fae8ff; color:#a855f7;">
				<span class="dashicons dashicons-admin-users"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('شاشة تسجيل الدخول المنقسمة (Split-Screen Login)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('استبدال واجهة wp-login.php الافتراضية بصفحة دخول وتسجيل عصرية بنمط BuddyBoss Theme.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:<?php echo !empty($settings['enabled']) ? '#dcfce7; color:#16a34a;' : '#fee2e2; color:#dc2626;'; ?>">
				<?php echo !empty($settings['enabled']) ? esc_html__('الشاشة المخصصة مفعلة', 'use-ilyes') : esc_html__('معطّلة', 'use-ilyes'); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- تنبيه الطوارئ -->
		<div class="ui-notice ui-notice-info" style="margin-bottom: 20px;">
			<span class="dashicons dashicons-shield"></span>
			<div>
				<strong><?php esc_html_e('رابط تجاوز الطوارئ للمدير (Emergency Bypass):', 'use-ilyes'); ?></strong>
				<br />
				<code><?php echo esc_url(wp_login_url() . '?normal_login=1'); ?></code>
				<p style="margin: 4px 0 0; font-size: 12px; color: #6e6e73;">
					<?php esc_html_e('يمكن للمدير دائماً استخدام هذا الرابط للوصول إلى شاشة ووردبريس الافتراضية في حال الطوارئ.', 'use-ilyes'); ?>
				</p>
			</div>
		</div>

		<!-- المفتاح الرئيسي -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تفعيل شاشة الدخول والتسجيل المخصصة', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('استبدال wp-login.php تلقائياً', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label class="ui-switch-wrapper">
					<span class="ui-switch">
						<input type="hidden" name="use_ilyes_login_settings[enabled]" value="0" />
						<input type="checkbox" name="use_ilyes_login_settings[enabled]" value="1" <?php checked(!empty($settings['enabled']), true); ?> />
						<span class="ui-switch-slider"></span>
					</span>
					<span class="ui-switch-label"><?php esc_html_e('تفعيل التصميم المنقسم لصفحات الدخول والتسجيل واستعادة المرور', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- العنوان الترحيبي -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="login_headline" class="ui-field-label"><?php esc_html_e('العنوان الترحيبي الرئيسي', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('يظهر بالخط العريض في الجانب الترويجي', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="text" id="login_headline" name="use_ilyes_login_settings[headline]" value="<?php echo esc_attr($settings['headline'] ?? ''); ?>" class="ui-input" style="width: 100%; max-width: 480px;" />
			</div>
		</div>

		<!-- الوصف الترويجي -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="login_subheadline" class="ui-field-label"><?php esc_html_e('الوصف والرسالة الترويجية', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('نص توضيحي أسفل العنوان', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<textarea id="login_subheadline" name="use_ilyes_login_settings[subheadline]" rows="3" class="ui-textarea" style="width: 100%; max-width: 480px;"><?php echo esc_textarea($settings['subheadline'] ?? ''); ?></textarea>
			</div>
		</div>

		<!-- رابط الشعار -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="login_logo_url" class="ui-field-label"><?php esc_html_e('رابط صورة الشعار (Logo URL)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('اتركه فارغاً لاستخدام اسم الموقع النصي', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="url" id="login_logo_url" name="use_ilyes_login_settings[logo_url]" value="<?php echo esc_attr($settings['logo_url'] ?? ''); ?>" placeholder="https://example.com/logo.png" class="ui-input" style="width: 100%; max-width: 480px;" />
			</div>
		</div>

		<!-- رابط صورة الخلفية -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="login_banner_url" class="ui-field-label"><?php esc_html_e('رابط صورة الخلفية (Banner Image URL)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('صورة الجانب الترويجي بدقة عالية', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="url" id="login_banner_url" name="use_ilyes_login_settings[banner_image_url]" value="<?php echo esc_attr($settings['banner_image_url'] ?? ''); ?>" placeholder="https://example.com/cover.jpg" class="ui-input" style="width: 100%; max-width: 480px;" />
			</div>
		</div>

		<!-- لون الهوية الأساسي -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="login_brand_color" class="ui-field-label"><?php esc_html_e('لون الأزرار والهوية (Brand Color)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('لون أزرار تسجيل الدخول وحواف الحقول النشطة', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<div style="display: flex; align-items: center; gap: 12px;">
					<input type="color" id="login_brand_color_picker" value="<?php echo esc_attr($settings['brand_color'] ?? '#0071e3'); ?>" onchange="document.getElementById('login_brand_color').value = this.value;" style="width: 40px; height: 38px; border: none; border-radius: 6px; cursor: pointer;" />
					<input type="text" id="login_brand_color" name="use_ilyes_login_settings[brand_color]" value="<?php echo esc_attr($settings['brand_color'] ?? '#0071e3'); ?>" style="width: 120px;" />
				</div>
			</div>
		</div>

		<!-- تفعيل إنشاء الحسابات -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('إتاحة إنشاء حساب جديد (Registration)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إظهار تبويب التسجيل في شاشة الدخول', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_login_settings[enable_registration]" value="0" />
					<input type="checkbox" name="use_ilyes_login_settings[enable_registration]" value="1" <?php checked(!empty($settings['enable_registration']), true); ?> />
					<span><?php esc_html_e('السماح للزوار الجدد بإنشاء حسابات في المنصة مباشرة من شاشة الدخول', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

	</div>
</div>
