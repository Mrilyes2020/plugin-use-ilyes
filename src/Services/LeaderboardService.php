<?php
/**
 * خدمة النقاط ولوحة المتصدرين (Leaderboard & Gamification Service).
 *
 * تتولى:
 * 1. الاستماع لأحداث إنجازات الطلاب (إكمال الدروس، الاختبارات، الواجبات، التخرج، الحضور اليومي).
 * 2. منح النقاط بدقة مع فحص مانع للتكرار (Idempotency).
 * 3. إدارة كاش لوحة المتصدرين عبر Transients.
 * 4. توفير نقطة AJAX لجلب المتصدرين حياً.
 *
 * @package UseIlyes\Services
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use UseIlyes\Repositories\PointsRepository;
use WP_User;

final class LeaderboardService {

	private PointsRepository $repository;

	public function __construct(?PointsRepository $repository = null) {
		$this->repository = $repository ?? new PointsRepository();
	}

	/**
	 * تسجيل خطافات الإنجازات ونقاط النهاية.
	 */
	public function register(): void {
		// 1. إكمال درس في Tutor LMS
		add_action('tutor_lesson_completed_after', [$this, 'on_lesson_completed'], 10, 2);

		// 2. إنهاء محاولة اختبار في Tutor LMS
		add_action('tutor_quiz/attempt_ended', [$this, 'on_quiz_attempt_ended'], 10, 1);

		// 3. إكمال دورة تدريبية كاملة
		add_action('tutor_course_complete_after', [$this, 'on_course_completed'], 10, 2);

		// 4. تقييم واعتماد حل واجب
		add_action('use_ilyes_assignment_evaluated', [$this, 'on_assignment_evaluated'], 10, 2);

		// 5. تسجيل الدخول اليومي
		add_action('wp_login', [$this, 'on_daily_login'], 10, 2);

		// 6. تراكم دقائق المشاهدة
		add_action('use_ilyes_watch_time_updated', [$this, 'on_watch_time_updated'], 10, 4);

		// AJAX: جلب لوحة المتصدرين
		add_action('wp_ajax_use_ilyes_get_leaderboard', [$this, 'ajax_get_leaderboard']);
		add_action('wp_ajax_nopriv_use_ilyes_get_leaderboard', [$this, 'ajax_get_leaderboard']);
	}

	/**
	 * جلب جدول قيم النقاط الافتراضية مع دعم فلاتر التخصيص.
	 *
	 * @return array<string, int>
	 */
	public static function get_points_values(): array {
		$defaults = [
			'lesson_completed'   => 10,
			'quiz_passed'        => 20,
			'course_completed'   => 100,
			'assignment_graded'  => 30,
			'daily_login'        => 5,
			'watch_10_minutes'   => 1,
		];

		return (array) apply_filters('use_ilyes_points_values', $defaults);
	}

	/**
	 * منح نقاط للمستخدم وتحديث السجلات والكاش.
	 *
	 * @param int    $user_id
	 * @param int    $points
	 * @param string $action_type
	 * @param int    $course_id
	 * @param int    $reference_id
	 * @param bool   $check_duplicate
	 * @return bool
	 */
	public function award_points(int $user_id, int $points, string $action_type, int $course_id = 0, int $reference_id = 0, bool $check_duplicate = true): bool {
		if ($user_id <= 0 || $points <= 0) {
			return false;
		}

		// فحص مانع التكرار إن طُلب
		if ($check_duplicate && $this->repository->has_action_logged($user_id, $action_type, $reference_id, $course_id)) {
			return false;
		}

		// 1. تسجيل الحركة في السجل
		$log_id = $this->repository->log_points($user_id, $points, $action_type, $course_id, $reference_id);
		if (false === $log_id) {
			return false;
		}

		// 2. تحديث الملخص المجمع
		$this->repository->upsert_summary($user_id, $course_id, $points);

		// 3. إبطال كاش المتصدرين
		$this->invalidate_leaderboard_cache($course_id);

		// 4. إطلاق الحدث العام
		do_action('use_ilyes_points_awarded', $user_id, $points, $action_type, $course_id, $reference_id);

		return true;
	}

	/**
	 * معالجة إكمال درس.
	 *
	 * @param int $lesson_id
	 * @param int $user_id
	 */
	public function on_lesson_completed(int $lesson_id, int $user_id): void {
		$course_id = (int) get_post_meta($lesson_id, '_tutor_course_id_for_lesson', true);
		if (0 === $course_id) {
			$course_id = (int) wp_get_post_parent_id($lesson_id);
		}

		$points = self::get_points_values()['lesson_completed'] ?? 10;
		$this->award_points($user_id, $points, 'lesson_completed', $course_id, $lesson_id, true);
	}

	/**
	 * معالجة إنهاء اختبار في Tutor LMS ومنح النقاط عند النجاح.
	 *
	 * @param mixed $attempt
	 */
	public function on_quiz_attempt_ended(mixed $attempt): void {
		if (!is_object($attempt)) {
			return;
		}

		$user_id   = (int) ($attempt->user_id ?? 0);
		$quiz_id   = (int) ($attempt->quiz_id ?? 0);
		$course_id = (int) ($attempt->course_id ?? 0);

		// التحقق من حالة النجاح
		$earned_marks = (float) ($attempt->earned_marks ?? 0);
		$total_marks  = (float) ($attempt->total_marks ?? 0);
		$passing_rate = 50.0; // افتراضي

		$is_pass = ($total_marks > 0) ? (($earned_marks / $total_marks) * 100 >= $passing_rate) : ($earned_marks > 0);

		if ($is_pass && $user_id > 0 && $quiz_id > 0) {
			$points = self::get_points_values()['quiz_passed'] ?? 20;
			$this->award_points($user_id, $points, 'quiz_passed', $course_id, $quiz_id, true);
		}
	}

	/**
	 * معالجة إكمال دورة تدريبية كاملة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 */
	public function on_course_completed(int $course_id, int $user_id): void {
		$points = self::get_points_values()['course_completed'] ?? 100;
		$this->award_points($user_id, $points, 'course_completed', $course_id, $course_id, true);
	}

	/**
	 * معالجة تقييم واعتماد واجب.
	 *
	 * @param int   $submission_id
	 * @param mixed $grade
	 */
	public function on_assignment_evaluated(int $submission_id, mixed $grade): void {
		global $wpdb;
		$table = $wpdb->prefix . 'use_ilyes_assignment_submissions';
		$sub   = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $submission_id), ARRAY_A);

		if (!empty($sub)) {
			$user_id   = (int) $sub['student_id'];
			$course_id = (int) $sub['course_id'];
			$points    = self::get_points_values()['assignment_graded'] ?? 30;

			$this->award_points($user_id, $points, 'assignment_graded', $course_id, $submission_id, true);
		}
	}

	/**
	 * منح نقاط الحضور والتسجيل اليومي (مرة واحدة في اليوم).
	 *
	 * @param string  $user_login
	 * @param WP_User $user
	 */
	public function on_daily_login(string $user_login, WP_User $user): void {
		$today = current_time('Y-m-d');
		$last_login_date = (string) get_user_meta($user->ID, '_use_ilyes_last_login_points_date', true);

		if ($last_login_date !== $today) {
			update_user_meta($user->ID, '_use_ilyes_last_login_points_date', $today);
			$points = self::get_points_values()['daily_login'] ?? 5;
			$this->award_points($user->ID, $points, 'daily_login', 0, 0, false);
		}
	}

	/**
	 * معالجة دقائق المشاهدة ومنح نقاط لكل 10 دقائق (600 ثانية) مشاهدة جديدة.
	 *
	 * @param int $user_id
	 * @param int $course_id
	 * @param int $total_seconds
	 * @param int $seconds_added
	 */
	public function on_watch_time_updated(int $user_id, int $course_id, int $total_seconds, int $seconds_added): void {
		$meta_key = '_use_ilyes_rewarded_watch_chunks';
		$rewarded_chunks = (int) get_user_meta($user_id, $meta_key, true);

		// كل Chunk هو 600 ثانية (10 دقائق)
		$current_chunks = (int) floor($total_seconds / 600);

		if ($current_chunks > $rewarded_chunks) {
			$diff = $current_chunks - $rewarded_chunks;
			update_user_meta($user_id, $meta_key, $current_chunks);

			$pts_per_chunk = self::get_points_values()['watch_10_minutes'] ?? 1;
			$total_awarded = $diff * $pts_per_chunk;

			$this->award_points($user_id, $total_awarded, 'watch_time_reward', $course_id, $current_chunks, false);
		}
	}

	/**
	 * جلب قائمة المتصدرين مع دعم الكاش (Transients).
	 *
	 * @param string $scope
	 * @param int    $course_id
	 * @param int    $limit
	 * @return array<int, array<string, mixed>>
	 */
	public function get_cached_leaderboard(string $scope = 'global', int $course_id = 0, int $limit = 10): array {
		$cache_key = sprintf('use_ilyes_leaderboard_%s_%d_%d', $scope, $course_id, $limit);
		$cached    = get_transient($cache_key);

		if (false !== $cached && is_array($cached)) {
			return $cached;
		}

		$data = $this->repository->get_leaderboard($scope, $course_id, $limit);

		// إثراء البيانات بمعلومات المستخدمين والـ Avatar
		$enriched = [];
		foreach ($data as $row) {
			$u = get_userdata((int) $row['user_id']);
			if (!$u) {
				continue;
			}

			$enriched[] = [
				'user_id'      => (int) $row['user_id'],
				'display_name' => $u->display_name,
				'avatar_url'   => get_avatar_url((int) $row['user_id'], ['size' => 80]),
				'total_points' => (int) $row['total_points'],
			];
		}

		set_transient($cache_key, $enriched, 10 * MINUTE_IN_SECONDS);
		return $enriched;
	}

	/**
	 * إبطال كاش المتصدرين لدورة معينة أو عالمياً.
	 *
	 * @param int $course_id
	 */
	private function invalidate_leaderboard_cache(int $course_id = 0): void {
		delete_transient('use_ilyes_leaderboard_global_0_10');
		delete_transient('use_ilyes_leaderboard_global_0_20');
		delete_transient('use_ilyes_leaderboard_global_0_50');

		if ($course_id > 0) {
			delete_transient(sprintf('use_ilyes_leaderboard_course_%d_10', $course_id));
			delete_transient(sprintf('use_ilyes_leaderboard_course_%d_20', $course_id));
			delete_transient(sprintf('use_ilyes_leaderboard_course_%d_50', $course_id));
		}
	}

	/**
	 * معالج AJAX لجلب المتصدرين.
	 */
	public function ajax_get_leaderboard(): void {
		check_ajax_referer('use_ilyes_leaderboard', 'nonce');

		$scope     = sanitize_key($_POST['scope'] ?? 'global');
		$course_id = absint($_POST['course_id'] ?? 0);
		$limit     = min(50, max(5, absint($_POST['limit'] ?? 10)));

		$leaderboard = $this->get_cached_leaderboard($scope, $course_id, $limit);
		wp_send_json_success(['leaderboard' => $leaderboard]);
	}
}
