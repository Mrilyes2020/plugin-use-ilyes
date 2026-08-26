<?php
/**
 * خدمة شريط التنقل السفلي للهواتف بنمط التطبيقات (Mobile App-Style Bottom Bar).
 *
 * @package UseIlyes\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Navigation;

defined('ABSPATH') || exit;

final class MobileBarService {

	/**
	 * تسجيل الهوكات والأصول لشريط الهاتف السفلي.
	 */
	public function register(): void {
		if (!NavigationConfig::is_mobile_bar_enabled()) {
			return;
		}

		add_action('wp_footer', [$this, 'render_mobile_bar']);
		add_filter('body_class', [$this, 'filter_body_class']);
	}

	/**
	 * إضافة كلاس مساعدة للـ body لعمل padding سفلي على الهواتف لمنع حجب المحتوى.
	 *
	 * @param array<int, string> $classes
	 * @return array<int, string>
	 */
	public function filter_body_class(array $classes): array {
		if (is_admin()) {
			return $classes;
		}

		$classes[] = 'use-ilyes-has-mobile-bar';
		return $classes;
	}

	/**
	 * حقن قالب الشريط السفلي في نهاية الصفحة (wp_footer).
	 */
	public function render_mobile_bar(): void {
		if (is_admin()) {
			return;
		}

		$template = USE_ILYES_PATH . 'templates/navigation/mobile-bottom-bar.php';
		if (file_exists($template)) {
			include $template;
		}
	}
}
