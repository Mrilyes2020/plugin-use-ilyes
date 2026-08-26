<?php
/**
 * إعدادات تكامل ReadyLaunch مع Tutor LMS وميزات BuddyBoss Launch.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class Config {

	/**
	 * مفتاح الخيار في جدول wp_options.
	 */
	public const OPTION_KEY = 'use_ilyes_readylaunch';

	/**
	 * الحصول على القيم الافتراضية للإعدادات.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'enabled'            => false,
			'archive'            => true,
			'single_course'      => true,
			'dashboard'          => true,
			'profile'            => false,
			'learning_area_mode' => 'theme', // 'theme' (تنسيق بدون استيلاء) أو 'takeover' (استيلاء كامل)
			'sidebar'            => true,
			'inherit_rl_colors'  => true,
			'schedule_posts'     => true,     // تفعيل ميزة المنشورات المجدولة في BuddyBoss
		];
	}

	/**
	 * الحصول على كافة الإعدادات الحالية مدمجة مع الافتراضيات.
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
	 * @param string $key مفتاح الإعداد.
	 * @param mixed  $default القيمة الافتراضية في حال عدم وجود الإعداد.
	 * @return mixed
	 */
	public static function get(string $key, mixed $default = null): mixed {
		$settings = self::get_all();
		return $settings[$key] ?? $default;
	}

	/**
	 * فحص ما إذا كان نظام ReadyLaunch مفعل ومتاح بيئياً.
	 *
	 * يشترط:
	 * 1. تفعيل الخيار من إعدادات Use Ilyes.
	 * 2. وجود وتفعيل ReadyLaunch في BuddyBoss Platform.
	 * 3. وجود ونشاط Tutor LMS.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		if (!self::get('enabled', false)) {
			return false;
		}

		if (!function_exists('bb_is_readylaunch_enabled') || !bb_is_readylaunch_enabled()) {
			return false;
		}

		if (!function_exists('tutor')) {
			return false;
		}

		return true;
	}

	/**
	 * فحص تفعيل ميزة فرعية معينة ضمن ReadyLaunch.
	 *
	 * @param string $feature اسم الميزة (مثل 'archive', 'single_course', 'dashboard', 'sidebar').
	 * @return bool
	 */
	public static function is_feature_enabled(string $feature): bool {
		if (!self::is_enabled()) {
			return false;
		}

		return (bool) self::get($feature, true);
	}
}
