<?php
/**
 * إعدادات نظام أشرطة التنقل المتقدمة (Side Panel & Mobile Bottom Bar).
 *
 * @package UseIlyes\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Navigation;

defined('ABSPATH') || exit;

final class NavigationConfig {

	/**
	 * مفتاح الخيار في جدول wp_options.
	 */
	public const OPTION_KEY = 'use_ilyes_navigation';

	/**
	 * القيم الافتراضية لإعدادات التنقل.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'side_panel_enabled'       => true,
			'side_panel_default_state' => 'collapsed', // 'collapsed' (أيقونات فقط) أو 'expanded' (موسعة)
			'mobile_bar_enabled'       => true,
			'show_badges'              => true,
			'hide_on_scroll'           => true,
			'enable_for_guests'        => true,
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
	 * هل الشريط الجانبي مفعل؟
	 *
	 * @return bool
	 */
	public static function is_side_panel_enabled(): bool {
		return (bool) self::get('side_panel_enabled', true);
	}

	/**
	 * هل شريط الجوال السفلي مفعل؟
	 *
	 * @return bool
	 */
	public static function is_mobile_bar_enabled(): bool {
		return (bool) self::get('mobile_bar_enabled', true);
	}
}
