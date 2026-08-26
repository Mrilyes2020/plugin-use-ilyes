<?php
/**
 * موجه ومحول طلبات تسجيل الدخول لشاشة Split-Screen.
 *
 * @package UseIlyes\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Auth;

defined('ABSPATH') || exit;

final class LoginRouter {

	/**
	 * تسجيل الهوكات والتوجيه.
	 */
	public function register(): void {
		if (!LoginConfig::is_enabled()) {
			return;
		}

		add_action('login_init', [$this, 'intercept_wp_login'], 1);
		add_shortcode('use_ilyes_login', [$this, 'render_login_shortcode']);
	}

	/**
	 * اعتراض صفحة wp-login.php الافتراضية وعرض الشاشة المخصصة.
	 */
	public function intercept_wp_login(): void {
		// 1. فحص تجاوز الطوارئ (Emergency Bypass)
		$allow_bypass = (bool) LoginConfig::get('allow_emergency_bypass', true);
		if ($allow_bypass && (isset($_GET['normal_login']) || isset($_GET['admin_access']))) {
			return;
		}

		// 2. السماح لعمليات تسجيل الخروج أو استعادة كلمة المرور المباشرة بالمرور
		$action = sanitize_key($_REQUEST['action'] ?? 'login');
		$allowed_actions = ['logout', 'postpass', 'rp', 'resetpass', 'confirm_admin_email'];

		if (in_array($action, $allowed_actions, true)) {
			return;
		}

		// 3. إذا كان المستخدم مسجلاً دخوله بالفعل، نقوم بتحويله
		if (is_user_logged_in()) {
			$redirect_to = sanitize_url(wp_unslash($_REQUEST['redirect_to'] ?? ''));
			if (empty($redirect_to)) {
				if (function_exists('tutor_utils') && method_exists(tutor_utils(), 'tutor_dashboard_url')) {
					$redirect_to = tutor_utils()->tutor_dashboard_url();
				} else {
					$redirect_to = home_url();
				}
			}
			wp_safe_redirect($redirect_to);
			exit;
		}

		// 4. عرض قالب تسجيل الدخول المنقسم الخاص بنا
		$this->render_split_login_page();
		exit;
	}

	/**
	 * رسم القالب المنقسم الكامل.
	 */
	public function render_split_login_page(): void {
		// منع كاش المتصفح لصفحة المصادقة
		nocache_headers();

		$template = USE_ILYES_PATH . 'templates/auth/split-login.php';
		if (file_exists($template)) {
			include $template;
		}
	}

	/**
	 * كود قصير [use_ilyes_login] لعرض نموذج الدخول المنقسم في أي صفحة.
	 *
	 * @return string
	 */
	public function render_login_shortcode(): string {
		if (is_user_logged_in()) {
			return '<div class="use-ilyes-notice info"><p>' . esc_html__('أنت مسجل الدخول بالفعل.', 'use-ilyes') . '</p></div>';
		}

		ob_start();
		$this->render_split_login_page();
		return ob_get_clean() ?: '';
	}
}
