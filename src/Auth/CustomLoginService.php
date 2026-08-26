<?php
/**
 * المنسق العام لخدمة شاشة تسجيل الدخول المخصصة (Custom Login Service).
 *
 * @package UseIlyes\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Auth;

defined('ABSPATH') || exit;

final class CustomLoginService {

	/**
	 * تسجيل وتهيئة الخدمة ومكوناتها.
	 */
	public function register(): void {
		if (!LoginConfig::is_enabled()) {
			return;
		}

		(new LoginRouter())->register();
		(new AuthHandler())->register();

		add_action('login_enqueue_scripts', [$this, 'enqueue_assets'], 20);
		add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_frontend_assets'], 20);
	}

	/**
	 * تحميل ملفات الأصول في صفحة wp-login.php.
	 */
	public function enqueue_assets(): void {
		// CSS
		wp_enqueue_style('dashicons');
		wp_enqueue_style(
			'use-ilyes-split-login',
			USE_ILYES_URL . 'assets/css/split-login.css',
			['dashicons'],
			USE_ILYES_VERSION
		);

		if (is_rtl()) {
			wp_style_add_data('use-ilyes-split-login', 'rtl', 'replace');
		}

		// JS
		wp_enqueue_script(
			'use-ilyes-split-login',
			USE_ILYES_URL . 'assets/js/split-login.js',
			[],
			USE_ILYES_VERSION,
			true
		);

		$redirect_to = sanitize_url(wp_unslash($_REQUEST['redirect_to'] ?? ''));
		if (empty($redirect_to)) {
			$redirect_to = function_exists('tutor_utils') ? tutor_utils()->tutor_dashboard_url() : home_url();
		}

		wp_localize_script('use-ilyes-split-login', 'useIlyesAuth', [
			'ajaxUrl'    => admin_url('admin-ajax.php'),
			'nonce'      => wp_create_nonce('use_ilyes_auth_nonce'),
			'redirectTo' => $redirect_to,
			'i18n'       => [
				'loading'   => __('جاري المعالجة...', 'use-ilyes'),
				'error'     => __('حدث خطأ، يرجى المحاولة مرة أخرى.', 'use-ilyes'),
			],
		]);
	}

	/**
	 * تحميل الأصول في الواجهة الأمامية إذا تم استخدام الشورت كود.
	 */
	public function maybe_enqueue_frontend_assets(): void {
		global $post;
		if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'use_ilyes_login')) {
			$this->enqueue_assets();
		}
	}
}
