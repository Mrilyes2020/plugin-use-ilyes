<?php
/**
 * مستودع بيانات النقاط والمتصدرين (Points & Leaderboard Repository).
 *
 * يدير جداول قاعدة البيانات المخصصة:
 * 1. {prefix}use_ilyes_points_log (سجل الحركات)
 * 2. {prefix}use_ilyes_points_summary (ملخص النقاط)
 *
 * @package UseIlyes\Repositories
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class PointsRepository {

	private string $table_log;
	private string $table_summary;

	public function __construct() {
		global $wpdb;
		$this->table_log     = $wpdb->prefix . 'use_ilyes_points_log';
		$this->table_summary = $wpdb->prefix . 'use_ilyes_points_summary';
	}

	/**
	 * إدراج حركة نقاط جديدة في السجل التفصيلي.
	 *
	 * @param int    $user_id      معرف المستخدم
	 * @param int    $points       عدد النقاط
	 * @param string $action_type  نوع الحركة (e.g. 'lesson_completed', 'quiz_passed')
	 * @param int    $course_id    معرف الدورة (0 إن كانت عامة)
	 * @param int    $reference_id معرف الكائن المرتبط (معرف الدرس/الاختبار/الشهادة)
	 * @return int|false معرف السجل المنشأ أو false عند الفشل
	 */
	public function log_points(int $user_id, int $points, string $action_type, int $course_id = 0, int $reference_id = 0): int|false {
		global $wpdb;

		$inserted = $wpdb->insert(
			$this->table_log,
			[
				'user_id'      => $user_id,
				'course_id'    => $course_id,
				'points'       => $points,
				'action_type'  => sanitize_key($action_type),
				'reference_id' => $reference_id,
				'created_at'   => current_time('mysql'),
			],
			['%d', '%d', '%d', '%s', '%d', '%s']
		);

		if (false === $inserted) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * التحقق من وجود حركة نقاط مسجلة مسبقاً لمنع التكرار (Idempotency Check).
	 *
	 * @param int    $user_id
	 * @param string $action_type
	 * @param int    $reference_id
	 * @param int    $course_id
	 * @return bool
	 */
	public function has_action_logged(int $user_id, string $action_type, int $reference_id = 0, int $course_id = 0): bool {
		global $wpdb;

		if ($course_id > 0) {
			$query = $wpdb->prepare(
				"SELECT id FROM {$this->table_log} WHERE user_id = %d AND action_type = %s AND reference_id = %d AND course_id = %d LIMIT 1",
				$user_id,
				$action_type,
				$reference_id,
				$course_id
			);
		} else {
			$query = $wpdb->prepare(
				"SELECT id FROM {$this->table_log} WHERE user_id = %d AND action_type = %s AND reference_id = %d LIMIT 1",
				$user_id,
				$action_type,
				$reference_id
			);
		}

		return (int) $wpdb->get_var($query) > 0;
	}

	/**
	 * تحديث أو إدراج ملخص النقاط المجمع (Upsert Summary).
	 *
	 * يقوم بتحديث السجل الخاص بالدورة المحددة (إن وُجدت) وأيضاً السجل العالمي العام (course_id = 0).
	 *
	 * @param int $user_id
	 * @param int $course_id
	 * @param int $points_delta
	 * @return bool
	 */
	public function upsert_summary(int $user_id, int $course_id, int $points_delta): bool {
		global $wpdb;

		$now = current_time('mysql');

		// 1. تحديث نقاط الدورة المحددة (إذا كانت course_id > 0)
		if ($course_id > 0) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$this->table_summary} (user_id, course_id, total_points, updated_at)
					 VALUES (%d, %d, %d, %s)
					 ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points), updated_at = VALUES(updated_at)",
					$user_id,
					$course_id,
					$points_delta,
					$now
				)
			);
		}

		// 2. تحديث النقاط الإجمالية العامة للمستخدم عبر المنصة (course_id = 0)
		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$this->table_summary} (user_id, course_id, total_points, updated_at)
				 VALUES (%d, 0, %d, %s)
				 ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points), updated_at = VALUES(updated_at)",
				$user_id,
				$points_delta,
				$now
			)
		);

		return false !== $result;
	}

	/**
	 * جلب قائمة المتصدرين (Leaderboard).
	 *
	 * @param string $scope     'global' أو 'course'
	 * @param int    $course_id معرف الدورة إن كان النطاق course
	 * @param int    $limit     الحد الأقصى للنتائج
	 * @return array<int, array<string, mixed>>
	 */
	public function get_leaderboard(string $scope = 'global', int $course_id = 0, int $limit = 10): array {
		global $wpdb;

		$target_course = ('course' === $scope && $course_id > 0) ? $course_id : 0;
		$limit         = max(1, min(100, $limit));

		$query = $wpdb->prepare(
			"SELECT user_id, total_points, updated_at
			 FROM {$this->table_summary}
			 WHERE course_id = %d AND total_points > 0
			 ORDER BY total_points DESC, updated_at ASC
			 LIMIT %d",
			$target_course,
			$limit
		);

		$results = $wpdb->get_results($query, ARRAY_A);
		return is_array($results) ? $results : [];
	}

	/**
	 * جلب رصيد نقاط مستخدم محدد لدورة معينة أو إجمالياً.
	 *
	 * @param int $user_id
	 * @param int $course_id (0 للنقاط العامة)
	 * @return int
	 */
	public function get_user_points(int $user_id, int $course_id = 0): int {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT total_points FROM {$this->table_summary} WHERE user_id = %d AND course_id = %d LIMIT 1",
			$user_id,
			$course_id
		);

		return (int) $wpdb->get_var($query);
	}

	/**
	 * جلب ترتيب المستخدم بين المتصدرين (Rank).
	 *
	 * @param int $user_id
	 * @param int $course_id (0 للترتيب العام)
	 * @return int الترتيب (1-indexed) أو 0 إن لم يكن مصنفاً
	 */
	public function get_user_rank(int $user_id, int $course_id = 0): int {
		global $wpdb;

		$user_points = $this->get_user_points($user_id, $course_id);
		if ($user_points <= 0) {
			return 0;
		}

		$query = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$this->table_summary}
			 WHERE course_id = %d AND total_points > %d",
			$course_id,
			$user_points
		);

		$higher_count = (int) $wpdb->get_var($query);
		return $higher_count + 1;
	}

	/**
	 * جلب سجل حركات النقاط لمستخدم معين.
	 *
	 * @param int $user_id
	 * @param int $limit
	 * @return array<int, array<string, mixed>>
	 */
	public function get_user_points_history(int $user_id, int $limit = 20): array {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT * FROM {$this->table_log}
			 WHERE user_id = %d
			 ORDER BY id DESC
			 LIMIT %d",
			$user_id,
			max(1, min(100, $limit))
		);

		$results = $wpdb->get_results($query, ARRAY_A);
		return is_array($results) ? $results : [];
	}
}
