<?php
/**
 * المنسق العام لخدمات أشرطة التنقل المتقدمة (Navigation Service Orchestrator).
 *
 * @package UseIlyes\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Navigation;

defined('ABSPATH') || exit;

final class NavigationService {

	/**
	 * تسجيل وتفعيل خدمات التنقل والأصول.
	 */
	public function register(): void {
		$side_panel_on = NavigationConfig::is_side_panel_enabled();
		$mobile_bar_on = NavigationConfig::is_mobile_bar_enabled();

		if (!$side_panel_on && !$mobile_bar_on) {
			return;
		}

		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets'], 15);

		if ($side_panel_on) {
			(new SidePanelService())->register();
		}

		if ($mobile_bar_on) {
			(new MobileBarService())->register();
		}
	}

	/**
	 * تحميل ملفات CSS و JavaScript الخاصة بأشرطة التنقل.
	 */
	public function enqueue_assets(): void {
		if (is_admin()) {
			return;
		}

		// CSS
		wp_enqueue_style(
			'use-ilyes-navigation',
			USE_ILYES_URL . 'assets/css/navigation.css',
			['dashicons'],
			USE_ILYES_VERSION
		);

		if (is_rtl()) {
			wp_style_add_data('use-ilyes-navigation', 'rtl', 'replace');
		}

		// JS
		wp_enqueue_script(
			'use-ilyes-navigation',
			USE_ILYES_URL . 'assets/js/navigation.js',
			[],
			USE_ILYES_VERSION,
			true
		);

		$user_id = get_current_user_id();

		wp_localize_script('use-ilyes-navigation', 'useIlyesNav', [
			'isRtl'        => is_rtl(),
			'isLoggedIn'   => $user_id > 0,
			'defaultState' => NavigationConfig::get('side_panel_default_state', 'collapsed'),
			'hideOnScroll' => (bool) NavigationConfig::get('hide_on_scroll', true),
			'showBadges'   => (bool) NavigationConfig::get('show_badges', true),
			'notifCount'   => NavigationData::get_unread_notifications_count($user_id),
			'msgCount'     => NavigationData::get_unread_messages_count($user_id),
			'i18n'         => [
				'expand'   => __('توسيع القائمة', 'use-ilyes'),
				'collapse' => __('طي القائمة', 'use-ilyes'),
				'close'    => __('إغلاق', 'use-ilyes'),
			],
		]);
	}
}
