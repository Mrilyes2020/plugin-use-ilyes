<?php
/**
 * مستودع بيانات إشعارات لوحة التحكم (Notification Repository).
 *
 * يدير جدول قاعدة البيانات {prefix}use_ilyes_notifications
 * لتخزين إشعارات وتنبيهات النظام والتفاعل معها.
 *
 * @package UseIlyes\Repositories
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class NotificationRepository {

	private string $table_name;

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'use_ilyes_notifications';
	}

	/**
	 * إنشاء جدول الإشعارات في قاعدة البيانات.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'use_ilyes_notifications';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			type varchar(50) NOT NULL DEFAULT 'info',
			title varchar(255) NOT NULL,
			message text,
			reference_type varchar(50) DEFAULT '',
			reference_id bigint(20) unsigned DEFAULT 0,
			is_read tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY is_read (is_read),
			KEY type (type),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * إضافة إشعار جديد لمستخدم.
	 *
	 * @param int    $user_id
	 * @param string $type
	 * @param string $title
	 * @param string $message
	 * @param string $ref_type
	 * @param int    $ref_id
	 * @return int معرف الإشعار المنشأ
	 */
	public function create(
		int $user_id,
		string $type,
		string $title,
		string $message = '',
		string $ref_type = '',
		int $ref_id = 0
	): int {
		global $wpdb;

		if ($user_id <= 0 || empty($title)) {
			return 0;
		}

		$inserted = $wpdb->insert(
			$this->table_name,
			[
				'user_id'        => $user_id,
				'type'           => sanitize_key($type),
				'title'          => sanitize_text_field($title),
				'message'        => wp_kses_post($message),
				'reference_type' => sanitize_key($ref_type),
				'reference_id'   => absint($ref_id),
				'is_read'        => 0,
				'created_at'     => current_time('mysql', true),
			],
			['%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s']
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * جلب إشعارات مستخدم محدد.
	 *
	 * @param int  $user_id
	 * @param int  $limit
	 * @param bool $unread_only
	 * @return list<array<string, mixed>>
	 */
	public function get_for_user(int $user_id, int $limit = 20, bool $unread_only = false): array {
		global $wpdb;

		if ($user_id <= 0) {
			return [];
		}

		$where = 'WHERE user_id = %d';
		$args  = [$user_id];

		if ($unread_only) {
			$where .= ' AND is_read = 0';
		}

		$limit = min(100, max(1, $limit));

		$sql = "SELECT * FROM {$this->table_name} {$where} ORDER BY id DESC LIMIT %d";
		$args[] = $limit;

		$results = $wpdb->get_results(
			$wpdb->prepare($sql, ...$args), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			ARRAY_A
		);

		return is_array($results) ? $results : [];
	}

	/**
	 * تحديد إشعار كمقروء.
	 *
	 * @param int $id
	 * @param int $user_id
	 * @return bool
	 */
	public function mark_as_read(int $id, int $user_id): bool {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table_name,
			['is_read' => 1],
			['id' => $id, 'user_id' => $user_id],
			['%d'],
			['%d', '%d']
		);

		return false !== $updated;
	}

	/**
	 * تحديد جميع إشعارات المستخدم كمقروءة.
	 *
	 * @param int $user_id
	 * @return int عدد الإشعارات المحدثة
	 */
	public function mark_all_read(int $user_id): int {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table_name,
			['is_read' => 1],
			['user_id' => $user_id, 'is_read' => 0],
			['%d'],
			['%d', '%d']
		);

		return false !== $updated ? (int) $updated : 0;
	}

	/**
	 * جلب عدد الإشعارات غير المقروءة لمستخدم.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public function get_unread_count(int $user_id): int {
		global $wpdb;

		if ($user_id <= 0) {
			return 0;
		}

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(id) FROM {$this->table_name} WHERE user_id = %d AND is_read = 0",
				$user_id
			)
		);

		return absint($count);
	}

	/**
	 * حذف الإشعارات القديمة (لأعمال الصيانة الدورية).
	 *
	 * @param int $days
	 * @return int
	 */
	public function delete_old(int $days = 90): int {
		global $wpdb;

		$cutoff = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));

		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table_name} WHERE created_at < %s",
				$cutoff
			)
		);

		return false !== $deleted ? (int) $deleted : 0;
	}
}
