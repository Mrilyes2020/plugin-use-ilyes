<?php
/**
 * خدمة شريط التنقل الجانبي الذكي (Collapsible Side Panel / Off-Canvas).
 *
 * @package UseIlyes\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Navigation;

defined('ABSPATH') || exit;

final class SidePanelService {

	/**
	 * تسجيل الهوكات والأصول للشريط الجانبي.
	 */
	public function register(): void {
		if (!NavigationConfig::is_side_panel_enabled()) {
			return;
		}

		add_action('wp_footer', [$this, 'render_side_panel']);
		add_filter('body_class', [$this, 'filter_body_class']);
	}

	/**
	 * إضافة كلاسات مساعدة للـ body لتهيئة الهوامش في وضع الـ Desktop.
	 *
	 * @param array<int, string> $classes
	 * @return array<int, string>
	 */
	public function filter_body_class(array $classes): array {
		if (is_admin()) {
			return $classes;
		}

		$classes[] = 'use-ilyes-has-side-panel';
		$default_state = (string) NavigationConfig::get('side_panel_default_state', 'collapsed');
		$classes[] = 'use-ilyes-panel-' . $default_state;

		return $classes;
	}

	/**
	 * حقن قالب الشريط الجانبي في نهاية الصفحة (wp_footer).
	 */
	public function render_side_panel(): void {
		if (is_admin()) {
			return;
		}

		$template = USE_ILYES_PATH . 'templates/navigation/side-panel.php';
		if (file_exists($template)) {
			include $template;
		}
	}
}
