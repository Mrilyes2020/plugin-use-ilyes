<?php
/**
 * إعدادات شاشة تسجيل الدخول والتسجيل المنقسمة (Split-Screen Login).
 *
 * @package UseIlyes\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Auth;

defined('ABSPATH') || exit;

final class LoginConfig {

	/**
	 * مفتاح الخيار في جدول wp_options.
	 */
	public const OPTION_KEY = 'use_ilyes_login_settings';

	/**
	 * الحصول على القيم الافتراضية للإعدادات.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'enabled'                => true,
			'logo_url'               => '',
			'banner_image_url'       => '',
			'headline'               => __('مرحباً بك مجدداً في الأكاديمية', 'use-ilyes'),
			'subheadline'            => __('منصة تعليمية وتدريبية متطورة تمنحك الأدوات والمهارات اللازمة للارتقاء بمسيرتك.', 'use-ilyes'),
			'brand_color'            => '#0071e3',
			'enable_registration'    => (bool) get_option('users_can_register', false),
			'allow_emergency_bypass' => true,
		];
	}

	/**
	 * الحصول على كافة الإعدادات مدمجة مع الافتراضيات.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		$saved = get_option(self::OPTION_KEY, []);
		if (!is_array($saved)) {
			$saved = [];
		}

		return wp_parse_args($saved, self::defaults());
	}

	/**
	 * الحصول على قيمة إعداد معين.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public static function get(string $key, mixed $default = null): mixed {
		$settings = self::get_all();
		return $settings[$key] ?? $default;
	}

	/**
	 * هل شاشة الدخول المخصصة مفعلة؟
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		return (bool) self::get('enabled', true);
	}
}
