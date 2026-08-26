<?php
/**
 * إلغاء تفعيل الإضافة.
 *
 * يُنظف الموارد المؤقتة فقط (crons, transients).
 * لا يحذف أي بيانات مستخدم — الحذف يكون فقط عبر uninstall.php.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes;

defined('ABSPATH') || exit;

final class Deactivator {

	/**
	 * تنفيذ إلغاء التفعيل.
	 *
	 * @since 1.0.0
	 */
	public static function deactivate(): void {
		// إزالة أحداث Cron المجدولة.
		$cron_hooks = [
			'use_ilyes_sync_meetings',
			'use_ilyes_cleanup_expired_tokens',
			'use_ilyes_cron_publish_scheduled_posts',
		];

		foreach ($cron_hooks as $hook) {
			$timestamp = wp_next_scheduled($hook);
			if (false !== $timestamp) {
				wp_unschedule_event($timestamp, $hook);
			}
		}

		// حذف جميع Transients الخاصة بالإضافة.
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like('_transient_use_ilyes_') . '%',
				$wpdb->esc_like('_transient_timeout_use_ilyes_') . '%'
			)
		);

		// إزالة rewrite rules المخصصة.
		flush_rewrite_rules();
	}
}
