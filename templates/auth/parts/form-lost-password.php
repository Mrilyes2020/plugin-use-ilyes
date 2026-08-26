<?php
/**
 * نموذج استعادة كلمة المرور (Lost Password Form Part).
 *
 * @package UseIlyes\Templates\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>

<form id="use-ilyes-lost-password-form" class="use-ilyes-auth-form" method="post">
	<input type="hidden" name="action" value="use_ilyes_ajax_lost_password" />
	<input type="hidden" name="security" value="<?php echo esc_attr(wp_create_nonce('use_ilyes_auth_nonce')); ?>" />

	<!-- تنبيهات الأخطاء والنجاح -->
	<div class="use-ilyes-auth-alert" style="display: none;"></div>

	<p class="use-ilyes-form-desc">
		<?php esc_html_e('أدخل اسم المستخدم أو البريد الإلكتروني المسجل، وسنرسل لك رابطاً لإعادة تعيين كلمة المرور.', 'use-ilyes'); ?>
	</p>

	<!-- اسم المستخدم أو البريد -->
	<div class="use-ilyes-field-group">
		<label for="use_ilyes_lost_user" class="use-ilyes-label"><?php esc_html_e('اسم المستخدم أو البريد الإلكتروني', 'use-ilyes'); ?></label>
		<div class="use-ilyes-input-wrap">
			<span class="dashicons dashicons-email use-ilyes-field-icon"></span>
			<input type="text" id="use_ilyes_lost_user" name="user_login" class="use-ilyes-input" placeholder="<?php esc_attr_e('أدخل اسم المستخدم أو بريدك...', 'use-ilyes'); ?>" required autocomplete="username" />
		</div>
	</div>

	<!-- زر الإرسال -->
	<button type="submit" class="use-ilyes-auth-submit-btn">
		<span class="use-ilyes-btn-text"><?php esc_html_e('إرسال رابط الاستعادة', 'use-ilyes'); ?></span>
		<span class="use-ilyes-btn-spinner" style="display: none;"></span>
	</button>

	<div class="use-ilyes-form-footer-note">
		<p>
			<a href="#tab-login" class="use-ilyes-auth-tab-link use-ilyes-back-link">
				<span class="dashicons dashicons-arrow-right-alt"></span>
				<?php esc_html_e('العودة لتسجيل الدخول', 'use-ilyes'); ?>
			</a>
		</p>
	</div>
</form>
