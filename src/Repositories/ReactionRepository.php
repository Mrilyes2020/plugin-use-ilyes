<?php
/**
 * مستودع قاعدة البيانات لتفاعلات الأنشطة (Activity Reactions Repository).
 *
 * تطبيق مستقل 100% مكتوب بالكامل من الصفر لإدارة وتخزين التفاعلات التعبيرية على المنشورات.
 * لا يعتمد على ولا يستدعي أي كود من BuddyBoss Pro أو أي ميزة غير مرخصة.
 *
 * @package UseIlyes\Repositories
 * @since   1.4.1
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class ReactionRepository {

	/**
	 * اسم جدول التفاعلات.
	 */
	public const TABLE_NAME = 'use_ilyes_activity_reactions';

	/**
	 * أنواع التفاعلات المدعومة.
	 */
	public const ALLOWED_REACTIONS = ['like', 'love', 'haha', 'wow', 'sad', 'angry'];

	/**
	 * الحصول على اسم الجدول الكامل مع البادئة.
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * إنشاء جدول التفاعلات في قاعدة البيانات.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			activity_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			reaction varchar(32) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_activity_user (activity_id, user_id),
			KEY idx_activity_reaction (activity_id, reaction),
			KEY idx_user_id (user_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * تبديل أو إضافة تفاعل على منشور نشاط.
	 *
	 * إذا كان التفاعل نفسه موجوداً، يتم حذفه (Toggle off).
	 * إذا كان تفاعلاً مختلفاً، يتم تحديثه.
	 * إذا لم يكن موجوداً، يتم إضافته.
	 *
	 * @param int    $activity_id معرف النشاط/المنشور.
	 * @param int    $user_id     معرف المستخدم.
	 * @param string $reaction    نوع التفاعل (مثل 'like', 'love').
	 * @return array{action: string, current_reaction: ?string, counts: array<string, int>}
	 */
	public function toggle_reaction(int $activity_id, int $user_id, string $reaction): array {
		global $wpdb;

		$table = self::get_table_name();
		$reaction = strtolower(trim($reaction));

		if (!in_array($reaction, self::ALLOWED_REACTIONS, true)) {
			$reaction = 'like';
		}

		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, reaction FROM {$table} WHERE activity_id = %d AND user_id = %d",
				$activity_id,
				$user_id
			),
			ARRAY_A
		);

		$action           = 'added';
		$current_reaction = $reaction;

		if ($existing) {
			if ($existing['reaction'] === $reaction) {
				// إزالة التفاعل (Toggle off)
				$wpdb->delete(
					$table,
					['id' => (int) $existing['id']],
					['%d']
				);
				$action           = 'removed';
				$current_reaction = null;
			} else {
				// تحديث لنوع تفاعل جديد
				$wpdb->update(
					$table,
					[
						'reaction'   => $reaction,
						'created_at' => current_time('mysql'),
					],
					['id' => (int) $existing['id']],
					['%s', '%s'],
					['%d']
				);
				$action           = 'updated';
				$current_reaction = $reaction;
			}
		} else {
			// إضافة تفاعل جديد
			$wpdb->insert(
				$table,
				[
					'activity_id' => $activity_id,
					'user_id'     => $user_id,
					'reaction'    => $reaction,
					'created_at'  => current_time('mysql'),
				],
				['%d', '%d', '%s', '%s']
			);
		}

		$counts = $this->get_counts($activity_id);

		return [
			'action'           => $action,
			'current_reaction' => $current_reaction,
			'counts'           => $counts,
		];
	}

	/**
	 * إحصائيات التفاعلات لمنشور معين.
	 *
	 * @param int $activity_id معرف النشاط.
	 * @return array<string, int> مصفوفة بأنواع التفاعلات وأعدادها.
	 */
	public function get_counts(int $activity_id): array {
		global $wpdb;

		$table = self::get_table_name();

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT reaction, COUNT(*) as count FROM {$table} WHERE activity_id = %d GROUP BY reaction",
				$activity_id
			),
			ARRAY_A
		);

		$counts = [];
		foreach (self::ALLOWED_REACTIONS as $r) {
			$counts[$r] = 0;
		}

		if (is_array($results)) {
			foreach ($results as $row) {
				if (isset($row['reaction'], $row['count'])) {
					$counts[$row['reaction']] = (int) $row['count'];
				}
			}
		}

		return $counts;
	}

	/**
	 * جلب تفاعل المستخدم الحالي على منشور معين.
	 *
	 * @param int $activity_id معرف النشاط.
	 * @param int $user_id     معرف المستخدم.
	 * @return string|null نوع التفاعل أو null.
	 */
	public function get_user_reaction(int $activity_id, int $user_id): ?string {
		global $wpdb;

		$table = self::get_table_name();

		$val = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT reaction FROM {$table} WHERE activity_id = %d AND user_id = %d",
				$activity_id,
				$user_id
			)
		);

		return $val ? (string) $val : null;
	}

	/**
	 * جلب تفاعلات المستخدم لمجموعة من الأنشطة دفعة واحدة.
	 *
	 * @param array<int> $activity_ids قائمة معرفات الأنشطة.
	 * @param int        $user_id      معرف المستخدم.
	 * @return array<int, string> مصفوفة مفتاحها معرف النشاط وقيمتها التفاعل.
	 */
	public function get_user_reactions_batch(array $activity_ids, int $user_id): array {
		if (empty($activity_ids)) {
			return [];
		}

		global $wpdb;
		$table = self::get_table_name();

		$ids_placeholder = implode(',', array_map('absint', $activity_ids));

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT activity_id, reaction FROM {$table} WHERE user_id = %d AND activity_id IN ({$ids_placeholder})",
				$user_id
			),
			ARRAY_A
		);

		$map = [];
		if (is_array($results)) {
			foreach ($results as $row) {
				$map[(int) $row['activity_id']] = (string) $row['reaction'];
			}
		}

		return $map;
	}
}
