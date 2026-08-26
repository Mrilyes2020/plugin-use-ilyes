<?php
/**
 * إدارة وتضمين ملفات CSS و JavaScript لنظام ReadyLaunch مع Tutor LMS.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class Assets {

	/**
	 * تسجيل هوكات تحميل الأصول.
	 */
	public function register(): void {
		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets'], 20);
	}

	/**
	 * تحميل ملفات الأنماط والسكربتات عند الحاجة.
	 */
	public function enqueue_assets(): void {
		if (!Config::is_enabled()) {
			return;
		}

		$type = PageDetector::current_type();
		if (empty($type)) {
			return;
		}

		$learning_mode = (string) Config::get('learning_area_mode', 'theme');

		// 1. تحميل ملف lms.css العام من BuddyBoss Platform (Idempotent Handle)
		if (function_exists('buddypress')) {
			$bp_url = buddypress()->plugin_url;
			$lms_css_url = $bp_url . 'bp-templates/bp-nouveau/readylaunch/css/lms.css';

			if (!wp_style_is('bb-readylaunch-lms', 'enqueued') && !wp_style_is('bb-readylaunch-lms', 'to_do')) {
				wp_enqueue_style(
					'bb-readylaunch-lms',
					$lms_css_url,
					[],
					defined('BP_PLATFORM_VERSION') ? BP_PLATFORM_VERSION : USE_ILYES_VERSION
				);
			}
		}

		// 2. تحميل ملف CSS الخاص بفروق Tutor LMS مع ReadyLaunch
		wp_enqueue_style(
			'use-ilyes-rl-tutor',
			USE_ILYES_URL . 'assets/css/readylaunch-tutor.css',
			['bb-readylaunch-lms'],
			USE_ILYES_VERSION
		);

		// 3. دعم RTL
		if (is_rtl()) {
			wp_style_add_data('use-ilyes-rl-tutor', 'rtl', 'replace');
		}

		// 4. تحميل JS التفاعلي (تبديل Grid/List والبوب اب)
		wp_enqueue_script(
			'use-ilyes-rl-tutor',
			USE_ILYES_URL . 'assets/js/readylaunch-tutor.js',
			['jquery'],
			USE_ILYES_VERSION,
			true
		);

		wp_localize_script('use-ilyes-rl-tutor', 'useIlyesRL', [
			'ajaxUrl'  => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('use_ilyes_rl_nonce'),
			'isRtl'    => is_rtl(),
			'i18n'     => [
				'enrolled'  => __('مسجل', 'use-ilyes'),
				'continue'  => __('متابعة الدورة', 'use-ilyes'),
				'view'      => __('عرض الدورة', 'use-ilyes'),
			],
		]);

		// 5. حقن متغيرات الألوان والوضع الليلي لـ Learning Area في وضع theme
		if (PageDetector::is_learning_area() && 'theme' === $learning_mode) {
			$this->inject_learning_area_theme_styles();
		}
	}

	/**
	 * حقن أنماط ألوان ReadyLaunch داخل مشغل دروس Tutor LMS عند العمل بنمط Theme Mode.
	 */
	private function inject_learning_area_theme_styles(): void {
		$inherit_colors = (bool) Config::get('inherit_rl_colors', true);
		if (!$inherit_colors) {
			return;
		}

		$primary_color   = '#4946fe';
		$secondary_color = '#dde4ff';

		// قراءة ألوان BuddyBoss المخصصة إن وجدت
		if (function_exists('bp_get_option')) {
			$light_colors = bp_get_option('bb_rl_color_light', []);
			if (!empty($light_colors['primary'])) {
				$primary_color = (string) $light_colors['primary'];
			}
		}

		$inline_css = "
			:root {
				--tutor-color-primary: {$primary_color};
				--tutor-color-primary-hover: {$primary_color};
				--bb-rl-primary-color: {$primary_color};
				--bb-rl-secondary-color: {$secondary_color};
			}
			.tutor-course-topics-wrap, .tutor-learning-sidebar {
				border-color: rgba(0, 0, 0, 0.08) !important;
			}
			.tutor-single-lesson-wrap .tutor-topbar-item-btn {
				background-color: {$primary_color} !important;
			}
		";

		wp_add_inline_style('use-ilyes-rl-tutor', $inline_css);
	}
}
