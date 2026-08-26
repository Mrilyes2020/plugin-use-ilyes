<?php
/**
 * كتلة غوتنبرغ للاجتماعات المباشرة (Zoom Meeting Gutenberg Block).
 *
 * تتولى تسجيل Dynamic Block `use-ilyes/zoom-meeting` وتقديم العرض التفاعلي على الواجهة الأمامية والمحرر.
 *
 * @package UseIlyes\Blocks
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Blocks;

use UseIlyes\Services\MeetingService;

defined('ABSPATH') || exit;

final class ZoomMeetingBlock {

	private MeetingService $service;

	public function __construct(?MeetingService $service = null) {
		$this->service = $service ?? new MeetingService();
	}

	/**
	 * تسجيل البلوك والسكربتات المصاحبة له.
	 */
	public function register(): void {
		add_action('init', [$this, 'register_block']);
	}

	/**
	 * تسجيل نوع البلوك في WordPress.
	 */
	public function register_block(): void {
		$block_dir = USE_ILYES_PATH . 'blocks/zoom-meeting';

		wp_register_script(
			'use-ilyes-zoom-meeting-block',
			USE_ILYES_URL . 'blocks/zoom-meeting/index.js',
			['wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render'],
			USE_ILYES_VERSION,
			true
		);

		register_block_type($block_dir, [
			'render_callback' => [$this, 'render_block'],
		]);
	}

	/**
	 * دالة التوليد الديناميكي للبلوك (Render Callback).
	 *
	 * @param array<string, mixed> $attributes
	 * @param string               $content
	 * @return string
	 */
	public function render_block(array $attributes, string $content = ''): string {
		$meeting_id = absint($attributes['meetingId'] ?? 0);
		if ($meeting_id <= 0) {
			return is_admin()
				? '<div class="components-placeholder"><p>' . esc_html__('يرجى تحديد معرف الاجتماع في إعدادات الكتلة.', 'use-ilyes') . '</p></div>'
				: '';
		}

		$meeting = $this->service->get_meeting_for_user($meeting_id);
		if (null === $meeting) {
			return is_admin()
				? '<div class="components-placeholder"><p>' . esc_html__('لم يتم العثور على الاجتماع المحدد.', 'use-ilyes') . '</p></div>'
				: '';
		}

		$user_id     = get_current_user_id();
		$is_enrolled = ($user_id > 0) && (
			current_user_can('use_ilyes_manage_all_meetings') ||
			((int) $meeting['host_id'] === $user_id) ||
			(!empty($meeting['course_id']) && \UseIlyes\Integrations\TutorAdapter::is_user_enrolled((int) $meeting['course_id'], $user_id)) ||
			empty($meeting['course_id']) // اجتماع عام إذا لم يكن مربوطاً بدورة
		);

		ob_start();
		require USE_ILYES_PATH . 'templates/single-meeting-card.php';
		return (string) ob_get_clean();
	}
}
