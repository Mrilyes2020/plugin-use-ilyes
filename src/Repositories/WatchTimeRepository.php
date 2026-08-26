<?php
/**
 * مستودع بيانات تتبع دقائق وثواني المشاهدة (Watch Time Repository).
 *
 * يدير جدول قاعدة البيانات المخصص {prefix}use_ilyes_watch_time
 * لتسجيل، تراكم، وتجميع ثواني المشاهدة الفعلية للطلاب عبر الدروس والدورات.
 *
 * @package UseIlyes\Repositories
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class WatchTimeRepository {

	private string $table_name;

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'use_ilyes_watch_time';
	}

	/**
	 * زيادة وتراكم ثواني المشاهدة للدرس بصورة آمنة ومجمعة.
	 *
	 * @param int $user_id
	 * @param int $lesson_id
	 * @param int $course_id
	 * @param int $seconds_delta عدد الثواني الإضافية (e.g. 30s)
	 * @return int إجمالي الثواني التراكمية المسجلة لهذا الدرس
	 */
	public function upsert_watch_seconds(int $user_id, int $lesson_id, int $course_id, int $seconds_delta): int {
		global $wpdb;

		$now = current_time('mysql');

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$this->table_name} (user_id, lesson_id, course_id, seconds_watched, updated_at)
				 VALUES (%d, %d, %d, %d, %s)
				 ON DUPLICATE KEY UPDATE 
				   seconds_watched = seconds_watched + VALUES(seconds_watched),
				   course_id = VALUES(course_id),
				   updated_at = VALUES(updated_at)",
				$user_id,
				$lesson_id,
				$course_id,
				$seconds_delta,
				$now
			)
		);

		return $this->get_user_lesson_seconds($user_id, $lesson_id);
	}

	/**
	 * جلب ثواني المشاهدة لمستخدم في درس محدد.
	 *
	 * @param int $user_id
	 * @param int $lesson_id
	 * @return int
	 */
	public function get_user_lesson_seconds(int $user_id, int $lesson_id): int {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT seconds_watched FROM {$this->table_name} WHERE user_id = %d AND lesson_id = %d LIMIT 1",
			$user_id,
			$lesson_id
		);

		return (int) $wpdb->get_var($query);
	}

	/**
	 * جلب إجمالي ثواني المشاهدة لمستخدم (لكافة الدورات أو لدورة محددة).
	 *
	 * @param int $user_id
	 * @param int $course_id (0 لكافة الدورات)
	 * @return int
	 */
	public function get_user_total_seconds(int $user_id, int $course_id = 0): int {
		global $wpdb;

		if ($course_id > 0) {
			$query = $wpdb->prepare(
				"SELECT COALESCE(SUM(seconds_watched), 0) FROM {$this->table_name} WHERE user_id = %d AND course_id = %d",
				$user_id,
				$course_id
			);
		} else {
			$query = $wpdb->prepare(
				"SELECT COALESCE(SUM(seconds_watched), 0) FROM {$this->table_name} WHERE user_id = %d",
				$user_id
			);
		}

		return (int) $wpdb->get_var($query);
	}

	/**
	 * جلب الإجمالي الكلي لثواني المشاهدة عبر المنصة بالكامل (لكافة الطلاب).
	 *
	 * @return int
	 */
	public function get_platform_total_seconds(): int {
		global $wpdb;

		$query = "SELECT COALESCE(SUM(seconds_watched), 0) FROM {$this->table_name}";
		return (int) $wpdb->get_var($query);
	}

	/**
	 * جلب إجمالي ثواني المشاهدة لدورة معينة (لكافة طلابها).
	 *
	 * @param int $course_id
	 * @return int
	 */
	public function get_course_total_seconds(int $course_id): int {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT COALESCE(SUM(seconds_watched), 0) FROM {$this->table_name} WHERE course_id = %d",
			$course_id
		);

		return (int) $wpdb->get_var($query);
	}
}
