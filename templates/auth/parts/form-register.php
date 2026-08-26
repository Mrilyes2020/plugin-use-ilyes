<?php
/**
 * نموذج إنشاء حساب جديد (Registration Form Part).
 *
 * @package UseIlyes\Templates\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\Auth\LoginConfig;

defined('ABSPATH') || exit;

$can_register = get_option('users_can_register') || LoginConfig::get('enable_registration', false);
?>

<form id="use-ilyes-register-form" class="use-ilyes-auth-form" method="post">
	<input type="hidden" name="action" value="use_ilyes_ajax_register" />
	<input type="hidden" name="security" value="<?php echo esc_attr(wp_create_nonce('use_ilyes_auth_nonce')); ?>" />

	<!-- تنبيهات الأخطاء والنجاح -->
	<div class="use-ilyes-auth-alert" style="display: none;"></div>

	<?php if (!$can_register) : ?>
		<div class="use-ilyes-auth-alert use-ilyes-alert-warning" style="display: block;">
			<p><?php esc_html_e('إنشاء الحسابات الجديدة غير متاح حالياً.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>

		<!-- اسم المستخدم -->
		<div class="use-ilyes-field-group">
			<label for="use_ilyes_reg_user" class="use-ilyes-label"><?php esc_html_e('اسم المستخدم (بالأحرف الإنجليزية)', 'use-ilyes'); ?></label>
			<div class="use-ilyes-input-wrap">
				<span class="dashicons dashicons-id use-ilyes-field-icon"></span>
				<input type="text" id="use_ilyes_reg_user" name="reg_username" class="use-ilyes-input" placeholder="<?php esc_attr_e('اختر اسم مستخدم فريد...', 'use-ilyes'); ?>" required autocomplete="username" />
			</div>
		</div>

		<!-- البريد الإلكتروني -->
		<div class="use-ilyes-field-group">
			<label for="use_ilyes_reg_email" class="use-ilyes-label"><?php esc_html_e('البريد الإلكتروني', 'use-ilyes'); ?></label>
			<div class="use-ilyes-input-wrap">
				<span class="dashicons dashicons-email use-ilyes-field-icon"></span>
				<input type="email" id="use_ilyes_reg_email" name="reg_email" class="use-ilyes-input" placeholder="<?php esc_attr_e('yourname@example.com', 'use-ilyes'); ?>" required autocomplete="email" />
			</div>
		</div>

		<!-- كلمة المرور -->
		<div class="use-ilyes-field-group">
			<label for="use_ilyes_reg_pass" class="use-ilyes-label"><?php esc_html_e('كلمة المرور', 'use-ilyes'); ?></label>
			<div class="use-ilyes-input-wrap">
				<span class="dashicons dashicons-lock use-ilyes-field-icon"></span>
				<input type="password" id="use_ilyes_reg_pass" name="reg_password" class="use-ilyes-input" placeholder="<?php esc_attr_e('6 خانات على الأقل...', 'use-ilyes'); ?>" required autocomplete="new-password" />
				<button type="button" class="use-ilyes-toggle-pass" aria-label="<?php esc_attr_e('إظهار/إخفاء كلمة المرور', 'use-ilyes'); ?>">
					<span class="dashicons dashicons-visibility"></span>
				</button>
			</div>
		</div>

		<!-- زر التسجيل -->
		<button type="submit" class="use-ilyes-auth-submit-btn">
			<span class="use-ilyes-btn-text"><?php esc_html_e('إنشاء حساب جديد', 'use-ilyes'); ?></span>
			<span class="use-ilyes-btn-spinner" style="display: none;"></span>
		</button>

		<div class="use-ilyes-form-footer-note">
			<p>
				<?php esc_html_e('لديك حساب بالفعل؟', 'use-ilyes'); ?>
				<a href="#tab-login" class="use-ilyes-auth-tab-link"><?php esc_html_e('تسجيل الدخول هنا', 'use-ilyes'); ?></a>
			</p>
		</div>

	<?php endif; ?>
</form>
