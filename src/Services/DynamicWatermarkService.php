<?php
/**
 * محرك العلامة المائية الديناميكية المقنعة (Dynamic Watermark Service).
 *
 * يتولى:
 * 1. التحميل المشروط لأصول العلامة المائية في صفحات الدروس المؤهلة فقط.
 * 2. قناع حماية الخصوصية للبريد والبيانات الشخصية (Privacy-First Masking).
 * 3. تمرير الإعدادات المأمونة لسكريبت الواجهة الأمامية دون كشف بيانات حساسة.
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use WP_User;

final class DynamicWatermarkService {

	private const OPTION_KEY = 'use_ilyes_security_settings';
	private const SCRIPT_HANDLE = 'use-ilyes-anti-piracy-watermark';

	/**
	 * تسجيل خطافات العلامة المائية.
	 */
	public function register(): void {
		add_action('wp_enqueue_scripts', [$this, 'enqueue_watermark_assets']);
	}

	/**
	 * إخفاء وتقنيع البريد الإلكتروني للمحافظة على الخصوصية (Privacy Masking).
	 *
	 * @param string $email
	 * @return string e.g. u***@domain.com
	 */
	public static function mask_email(string $email): string {
		$parts = explode('@', $email);
		if (count($parts) !== 2) {
			return 'u***@hidden.com';
		}

		$name   = $parts[0];
		$domain = $parts[1];

		$first_char = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
		$masked     = $first_char . '***';

		return $masked . '@' . $domain;
	}

	/**
	 * تحميل أصول العلامة المائية مشروطاً.
	 */
	public function enqueue_watermark_assets(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$is_learning_page = is_singular(['courses', 'lesson', 'tutor_assignments'])
			|| (function_exists('tutor_utils') && tutor_utils()->is_tutor_frontend_dashboard());

		if (!$is_learning_page) {
			return;
		}

		$settings = (array) get_option(self::OPTION_KEY, []);
		$enabled  = !empty($settings['watermark_enabled']);
		if (!$enabled) {
			return;
		}

		$user = wp_get_current_user();
		if (!$user instanceof WP_User || 0 === $user->ID) {
			return;
		}

		$version = defined('USE_ILYES_VERSION') ? USE_ILYES_VERSION : '1.3.0';

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			USE_ILYES_URL . 'assets/js/anti-piracy-watermark.js',
			[],
			$version,
			true
		);

		// تجهيز النص المقنع
		$masked_email = self::mask_email($user->user_email);
		$display_name = sanitize_text_field($user->display_name);
		$session_id   = substr(md5((string) wp_get_session_token()), 0, 6);

		$watermark_text = "{$display_name} • {$masked_email} • #{$session_id}";

		// إضافة الـ IP إذا فُعّل الخيار صراحة من الإدارة
		if (!empty($settings['watermark_include_ip'])) {
			$ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
			$watermark_text .= " • IP: {$ip}";
		}

		$opacity = max(0.10, min(0.80, ((int) ($settings['watermark_opacity'] ?? 35)) / 100));
		$speed   = max(5, min(60, (int) ($settings['watermark_speed'] ?? 15))) * 1000; // Milliseconds

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'useIlyesWatermarkConfig',
			[
				'text'       => $watermark_text,
				'opacity'    => $opacity,
				'intervalMs' => $speed,
				'antiCopy'   => !empty($settings['anti_copy_enabled']),
			]
		);
	}
}
