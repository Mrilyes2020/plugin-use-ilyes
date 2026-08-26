<?php
/**
 * Plugin Name: Use Ilyes
 * Plugin URI:  https://useilyes.com
 * Description: تكامل Zoom المتقدم مع Tutor LMS و BuddyBoss Platform — اجتماعات مباشرة مرتبطة بالمقررات والمجموعات.
 * Version:     1.5.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author:      Use Ilyes
 * Author URI:  https://useilyes.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: use-ilyes
 * Domain Path: /languages
 *
 * @package UseIlyes
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ثوابت الإضافة.
 *
 * @since 1.0.0
 */
define('USE_ILYES_VERSION', '1.5.0');
define('USE_ILYES_FILE', __FILE__);
define('USE_ILYES_PATH', plugin_dir_path(__FILE__));
define('USE_ILYES_URL', plugin_dir_url(__FILE__));
define('USE_ILYES_BASENAME', plugin_basename(__FILE__));
define('USE_ILYES_DB_VERSION', '1.5.0');

/**
 * فحص إصدار PHP مبكرًا قبل تحميل أي كلاس.
 *
 * @since 1.0.0
 */
if (version_compare(PHP_VERSION, '8.1', '<')) {
	add_action('admin_notices', static function (): void {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required PHP version, 2: Current PHP version */
					'إضافة Use Ilyes تتطلب PHP %1$s أو أحدث. الإصدار الحالي: %2$s',
					'8.1',
					PHP_VERSION
				)
			)
		);
	});
	return;
}

/**
 * تحميل Composer autoloader.
 *
 * @since 1.0.0
 */
if (file_exists(USE_ILYES_PATH . 'vendor/autoload.php')) {
	require_once USE_ILYES_PATH . 'vendor/autoload.php';
} else {
	add_action('admin_notices', static function (): void {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__(
				'إضافة Use Ilyes: ملف Composer autoload غير موجود. يرجى تشغيل "composer dump-autoload" في مجلد الإضافة.',
				'use-ilyes'
			)
		);
	});
	return;
}

/**
 * تسجيل hooks التفعيل وإلغاء التفعيل في المستوى الأعلى.
 *
 * يجب أن يكون التسجيل هنا وليس داخل hook آخر
 * (حسب تعليمات wp-plugin-development/references/lifecycle.md).
 *
 * @since 1.0.0
 */
register_activation_hook(USE_ILYES_FILE, [UseIlyes\Activator::class, 'activate']);
register_deactivation_hook(USE_ILYES_FILE, [UseIlyes\Deactivator::class, 'deactivate']);

/**
 * تهيئة الإضافة على hook plugins_loaded.
 *
 * الأولوية 20 لضمان تحميل Tutor LMS وBuddyBoss Platform أولاً.
 *
 * @since 1.0.0
 */
add_action('plugins_loaded', static function (): void {
	// تحميل ملفات الترجمة.
	load_plugin_textdomain(
		'use-ilyes',
		false,
		dirname(USE_ILYES_BASENAME) . '/languages'
	);

	// تشغيل الإضافة.
	UseIlyes\Plugin::get_instance()->init();
}, 20);
