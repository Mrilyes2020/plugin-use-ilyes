<?php
/**
 * إدارة الأكواد القصيرة (Shortcodes).
 *
 * يوفر:
 * [use_ilyes_zoom_meetings] - عرض قائمة الاجتماعات المجدولة للمستخدم أو لمقرر أو مجموعة
 *
 * @package UseIlyes\Frontend
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Frontend;

use UseIlyes\Repositories\MeetingRepository;
use UseIlyes\Services\MeetingService;

defined('ABSPATH') || exit;

final class Shortcodes {

	private MeetingRepository $repository;
	private MeetingService $service;

	public function __construct() {
		$this->repository = new MeetingRepository();
		$this->service    = new MeetingService($this->repository);
	}

	/**
	 * تسجيل الأكواد القصيرة.
	 */
	public function register(): void {
		add_shortcode('use_ilyes_zoom_meetings', [$this, 'render_meetings_shortcode']);
		add_shortcode('use_ilyes_leaderboard', [$this, 'render_leaderboard_shortcode']);
		add_shortcode('use_ilyes_platform_stats', [$this, 'render_platform_stats_shortcode']);
	}

	/**
	 * عرض الكود القصير [use_ilyes_zoom_meetings].
	 *
	 * @param array<string, mixed>|string $atts
	 * @return string
	 */
	public function render_meetings_shortcode($atts = []): string {
		$attributes = shortcode_atts([
			'course_id' => 0,
			'group_id'  => 0,
			'limit'     => 10,
			'status'    => 'scheduled',
		], (array) $atts, 'use_ilyes_zoom_meetings');

		$course_id = absint($attributes['course_id']);
		$group_id  = absint($attributes['group_id']);
		$limit     = absint($attributes['limit']);
		$status    = sanitize_text_field($attributes['status']);

		$query_args = [
			'per_page' => $limit,
			'status'   => $status,
		];

		if ($course_id > 0) {
			$query_args['course_id'] = $course_id;
		}
		if ($group_id > 0) {
			$query_args['group_id'] = $group_id;
		}

		$results = $this->repository->query($query_args);
		$items   = $results['items'];

		ob_start();
		require USE_ILYES_PATH . 'templates/shortcode-meetings.php';
		return ob_get_clean() ?: '';
	}

	/**
	 * عرض الكود القصير للوحة المتصدرين [use_ilyes_leaderboard].
	 *
	 * @param array<string, mixed>|string $atts
	 * @return string
	 */
	public function render_leaderboard_shortcode($atts = []): string {
		$attributes = shortcode_atts([
			'scope'     => 'global',
			'course_id' => 0,
			'limit'     => 10,
		], (array) $atts, 'use_ilyes_leaderboard');

		$scope     = sanitize_key($attributes['scope']);
		$course_id = absint($attributes['course_id']);
		$limit     = min(50, max(3, absint($attributes['limit'])));

		$leaderboard_service = new \UseIlyes\Services\LeaderboardService();
		$points_repository   = new \UseIlyes\Repositories\PointsRepository();

		$leaderboard         = $leaderboard_service->get_cached_leaderboard($scope, $course_id, $limit);
		$current_user_id     = get_current_user_id();
		$current_user_rank   = $current_user_id > 0 ? $points_repository->get_user_rank($current_user_id, $course_id) : 0;
		$current_user_points = $current_user_id > 0 ? $points_repository->get_user_points($current_user_id, $course_id) : 0;

		ob_start();
		require USE_ILYES_PATH . 'templates/leaderboard-table.php';
		return ob_get_clean() ?: '';
	}

	/**
	 * عرض الكود القصير لإحصائيات المنصة [use_ilyes_platform_stats].
	 *
	 * @param array<string, mixed>|string $atts
	 * @return string
	 */
	public function render_platform_stats_shortcode($atts = []): string {
		wp_enqueue_script(
			'use-ilyes-stats-counter',
			USE_ILYES_URL . 'assets/js/stats-counter.js',
			[],
			defined('USE_ILYES_VERSION') ? USE_ILYES_VERSION : '1.4.0',
			true
		);

		$watch_service     = new \UseIlyes\Services\WatchTimeService();
		$analytics_service = new \UseIlyes\Services\AnalyticsDashboardService();
		$analytics         = $analytics_service->get_platform_analytics();

		$stats = [
			'watch_minutes'      => $watch_service->get_platform_total_minutes(),
			'certificates_count' => (int) ($analytics['total_certificates'] ?? 0),
			'courses_count'      => (int) ($analytics['total_courses'] ?? 0),
			'students_count'     => (int) ($analytics['total_students'] ?? 0),
		];

		ob_start();
		require USE_ILYES_PATH . 'templates/platform-stats-cards.php';
		return ob_get_clean() ?: '';
	}
}
