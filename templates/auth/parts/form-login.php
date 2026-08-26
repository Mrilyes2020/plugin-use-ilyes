<?php
/**
 * نموذج تسجيل الدخول (Login Form Part).
 *
 * @package UseIlyes\Templates\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$redirect_to = sanitize_url(wp_unslash($_REQUEST['redirect_to'] ?? ''));
?>

<form id="use-ilyes-login-form" class="use-ilyes-auth-form is-active" method="post">
	<input type="hidden" name="action" value="use_ilyes_ajax_login" />
	<input type="hidden" name="security" value="<?php echo esc_attr(wp_create_nonce('use_ilyes_auth_nonce')); ?>" />
	<input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect_to); ?>" />

	<!-- تنبيهات الأخطاء والنجاح -->
	<div class="use-ilyes-auth-alert" style="display: none;"></div>

	<!-- اسم المستخدم أو البريد -->
	<div class="use-ilyes-field-group">
		<label for="use_ilyes_login_user" class="use-ilyes-label"><?php esc_html_e('اسم المستخدم أو البريد الإلكتروني', 'use-ilyes'); ?></label>
		<div class="use-ilyes-input-wrap">
			<span class="dashicons dashicons-admin-users use-ilyes-field-icon"></span>
			<input type="text" id="use_ilyes_login_user" name="username" class="use-ilyes-input" placeholder="<?php esc_attr_e('أدخل اسم المستخدم أو البريد...', 'use-ilyes'); ?>" required autocomplete="username" />
		</div>
	</div>

	<!-- كلمة المرور -->
	<div class="use-ilyes-field-group">
		<div class="use-ilyes-field-header flex">
			<label for="use_ilyes_login_pass" class="use-ilyes-label"><?php esc_html_e('كلمة المرور', 'use-ilyes'); ?></label>
			<a href="#tab-lost-password" class="use-ilyes-auth-tab-link use-ilyes-forgot-link"><?php esc_html_e('نسيت كلمة المرور؟', 'use-ilyes'); ?></a>
		</div>
		<div class="use-ilyes-input-wrap">
			<span class="dashicons dashicons-lock use-ilyes-field-icon"></span>
			<input type="password" id="use_ilyes_login_pass" name="password" class="use-ilyes-input" placeholder="<?php esc_attr_e('أدخل كلمة المرور...', 'use-ilyes'); ?>" required autocomplete="current-password" />
			<button type="button" class="use-ilyes-toggle-pass" aria-label="<?php esc_attr_e('إظهار/إخفاء كلمة المرور', 'use-ilyes'); ?>">
				<span class="dashicons dashicons-visibility"></span>
			</button>
		</div>
	</div>

	<!-- تذكرني -->
	<div class="use-ilyes-auth-options flex">
		<label class="use-ilyes-checkbox-label flex">
			<input type="checkbox" name="remember" value="1" />
			<span><?php esc_html_e('تذكرني على هذا الجهاز', 'use-ilyes'); ?></span>
		</label>
	</div>

	<!-- زر الإرسال -->
	<button type="submit" class="use-ilyes-auth-submit-btn">
		<span class="use-ilyes-btn-text"><?php esc_html_e('تسجيل الدخول', 'use-ilyes'); ?></span>
		<span class="use-ilyes-btn-spinner" style="display: none;"></span>
	</button>

	<!-- أزرار الدخول الاجتماعي عبر SocialLogin -->
	<div class="use-ilyes-social-login-container">
		<?php do_action('login_form'); ?>
	</div>
</form>
