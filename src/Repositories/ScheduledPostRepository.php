<?php
/**
 * مستودع قاعدة البيانات للمنشورات المجدولة (Scheduled Posts Repository).
 *
 * تطبيق مستقل 100% مكتوب بالكامل من الصفر لإدارة وتخزين المنشورات المجدولة.
 * لا يعتمد على ولا يستدعي أي كود من BuddyBoss Pro أو أي إضافة تجارية مغلقة المصدر.
 *
 * @package UseIlyes\Repositories
 * @since   1.4.1
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class ScheduledPostRepository {

	/**
	 * اسم جدول المنشورات المجدولة.
	 */
	public const TABLE_NAME = 'use_ilyes_scheduled_posts';

	/**
	 * الحصول على اسم الجدول الكامل مع البادئة.
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * إنشاء جدول المنشورات المجدولة في قاعدة البيانات.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			content longtext NOT NULL,
			post_type varchar(50) NOT NULL DEFAULT 'activity',
			item_id bigint(20) unsigned DEFAULT NULL,
			media_ids text DEFAULT NULL,
			scheduled_at datetime NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			published_at datetime DEFAULT NULL,
			error_message text DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY idx_scheduled_status (status, scheduled_at),
			KEY idx_user_id (user_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * إضافة منشور مجدول جديد.
	 *
	 * @param array{
	 *     user_id: int,
	 *     content: string,
	 *     post_type?: string,
	 *     item_id?: int|null,
	 *     media_ids?: string|null,
	 *     scheduled_at: string,
	 * } $data
	 * @return int|false معرف المنشور المجدول أو false عند الفشل.
	 */
	public function create(array $data): int|false {
		global $wpdb;

		$table = self::get_table_name();

		$inserted = $wpdb->insert(
			$table,
			[
				'user_id'      => absint($data['user_id']),
				'content'      => wp_kses_post($data['content']),
				'post_type'    => sanitize_key($data['post_type'] ?? 'activity'),
				'item_id'      => isset($data['item_id']) && $data['item_id'] ? absint($data['item_id']) : null,
				'media_ids'    => !empty($data['media_ids']) ? sanitize_text_field($data['media_ids']) : null,
				'scheduled_at' => sanitize_text_field($data['scheduled_at']),
				'status'       => 'pending',
				'created_at'   => current_time('mysql'),
			],
			[
				'%d',
				'%s',
				'%s',
				isset($data['item_id']) && $data['item_id'] ? '%d' : null,
				'%s',
				'%s',
				'%s',
				'%s',
			]
		);

		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * جلب المنشورات المستحقة للنشر (Pending and scheduled_at <= now).
	 *
	 * @param int $limit الحد الأقصى للمنشورات.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_due_posts(int $limit = 20): array {
		global $wpdb;

		$table = self::get_table_name();
		$now   = current_time('mysql');

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'pending' AND scheduled_at <= %s ORDER BY scheduled_at ASC LIMIT %d",
				$now,
				$limit
			),
			ARRAY_A
		);

		return is_array($results) ? $results : [];
	}

	/**
	 * تعيين حالة المنشور كمنشور بنجاح.
	 *
	 * @param int $id معرف السجل.
	 * @return bool
	 */
	public function mark_published(int $id): bool {
		global $wpdb;

		$table = self::get_table_name();

		$updated = $wpdb->update(
			$table,
			[
				'status'       => 'published',
				'published_at' => current_time('mysql'),
			],
			['id' => $id],
			['%s', '%s'],
			['%d']
		);

		return false !== $updated;
	}

	/**
	 * تعيين حالة المنشور كفاشل مع تسجيل الخطأ.
	 *
	 * @param int    $id    معرف السجل.
	 * @param string $error رسالة الخطأ.
	 * @return bool
	 */
	public function mark_failed(int $id, string $error): bool {
		global $wpdb;

		$table = self::get_table_name();

		$updated = $wpdb->update(
			$table,
			[
				'status'        => 'failed',
				'error_message' => sanitize_text_field($error),
			],
			['id' => $id],
			['%s', '%s'],
			['%d']
		);

		return false !== $updated;
	}

	/**
	 * جلب المنشورات المجدولة لمستخدم معين.
	 *
	 * @param int    $user_id معرف المستخدم.
	 * @param string $status  الحالة (افتراضياً 'pending').
	 * @param int    $limit   الحد الأقصى.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_by_user(int $user_id, string $status = 'pending', int $limit = 20): array {
		global $wpdb;

		$table = self::get_table_name();

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d AND status = %s ORDER BY scheduled_at ASC LIMIT %d",
				$user_id,
				$status,
				$limit
			),
			ARRAY_A
		);

		return is_array($results) ? $results : [];
	}

	/**
	 * حذف أو إلغاء منشور مجدول.
	 *
	 * @param int $id      معرف المنشور المجدول.
	 * @param int $user_id معرف المستخدم للتحقق من الملكية.
	 * @return bool
	 */
	public function delete(int $id, int $user_id): bool {
		global $wpdb;

		$table = self::get_table_name();

		$deleted = $wpdb->delete(
			$table,
			[
				'id'      => $id,
				'user_id' => $user_id,
			],
			['%d', '%d']
		);

		return (bool) $deleted;
	}
}
