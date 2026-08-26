<?php
/**
 * خدمة جدولة المنشورات المستقلة (Independent Scheduled Posts Service).
 *
 * تطبيق مستقل 100% مكتوب بالكامل من الصفر لإتاحة جدولة المنشورات للمستخدمين عبر WP-Cron.
 * لا يعتمد على، لا يستورد، ولا يستدعي أي كود أو فلاتر أو كلاسات من BuddyBoss Pro أو أي منتج تجاري آخر.
 *
 * @package UseIlyes\Services
 * @since   1.4.1
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Repositories\ScheduledPostRepository;

defined('ABSPATH') || exit;

final class ScheduledPostsService {

	/**
	 * اسم حدث WP-Cron.
	 */
	public const CRON_HOOK = 'use_ilyes_cron_publish_scheduled_posts';

	/**
	 * مستودع المنشورات المجدولة.
	 */
	private ScheduledPostRepository $repository;

	/**
	 * البناء وتهيئة المستودع.
	 */
	public function __construct(?ScheduledPostRepository $repository = null) {
		$this->repository = $repository ?? new ScheduledPostRepository();
	}

	/**
	 * تسجيل hooks والأحداث.
	 */
	public function register(): void {
		// 1. تسجيل الفترات المخصصة لـ WP-Cron
		add_filter('cron_schedules', [$this, 'add_cron_intervals']);

		// 2. ربط حدث تنفيذ الجدولة
		add_action(self::CRON_HOOK, [$this, 'process_due_posts']);

		// 3. التأكد من جدولة الحدث الدوري إذا لم يكن مجدولاً
		if (!wp_next_scheduled(self::CRON_HOOK)) {
			wp_schedule_event(time(), 'use_ilyes_every_minute', self::CRON_HOOK);
		}

		// 4. AJAX Endpoints
		add_action('wp_ajax_use_ilyes_schedule_activity_post', [$this, 'ajax_schedule_post']);
		add_action('wp_ajax_use_ilyes_get_scheduled_posts', [$this, 'ajax_get_scheduled_posts']);
		add_action('wp_ajax_use_ilyes_delete_scheduled_post', [$this, 'ajax_delete_scheduled_post']);

		// 5. تحميل واجهة الجدولة
		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('bp_after_activity_post_form', [$this, 'render_schedule_button']);
	}

	/**
	 * إضافة فترات زمنية دقيقة لـ WP-Cron (كل دقيقة).
	 *
	 * @param array<string, array<string, mixed>> $schedules
	 * @return array<string, array<string, mixed>>
	 */
	public function add_cron_intervals(array $schedules): array {
		if (!isset($schedules['use_ilyes_every_minute'])) {
			$schedules['use_ilyes_every_minute'] = [
				'interval' => 60,
				'display'  => __('كل دقيقة (Use Ilyes)', 'use-ilyes'),
			];
		}
		return $schedules;
	}

	/**
	 * معالجة ونشر المنشورات المجدولة المستحقة.
	 *
	 * يستدعى تلقائياً عبر WP-Cron.
	 */
	public function process_due_posts(): void {
		$due_posts = $this->repository->get_due_posts(20);

		if (empty($due_posts)) {
			return;
		}

		foreach ($due_posts as $post) {
			$id      = (int) $post['id'];
			$user_id = (int) $post['user_id'];
			$content = (string) $post['content'];
			$type    = (string) ($post['post_type'] ?? 'activity');
			$item_id = !empty($post['item_id']) ? (int) $post['item_id'] : 0;

			$published = false;

			// النشر عبر وظيفة BuddyPress / BuddyBoss Platform Free العامة إن وجدت
			if (function_exists('bp_activity_add')) {
				$activity_args = [
					'user_id'   => $user_id,
					'content'   => $content,
					'component' => 'activity',
					'type'      => 'activity_update',
				];

				if ('group_activity' === $type && $item_id > 0) {
					$activity_args['component'] = 'groups';
					$activity_args['item_id']   = $item_id;
				}

				$activity_id = bp_activity_add($activity_args);
				$published   = !empty($activity_id);
			} else {
				// بديل قياسي لو لم يكن BuddyBoss نشطاً
				$post_id = wp_insert_post([
					'post_author'  => $user_id,
					'post_content' => $content,
					'post_status'  => 'publish',
					'post_type'    => 'post',
				]);
				$published = !is_wp_error($post_id) && $post_id > 0;
			}

			if ($published) {
				$this->repository->mark_published($id);
			} else {
				$this->repository->mark_failed($id, 'Failed to publish activity via standard handler.');
			}
		}
	}

	/**
	 * استقبال طلب جدولة منشور جديد عبر AJAX.
	 */
	public function ajax_schedule_post(): void {
		check_ajax_referer('use_ilyes_schedule_nonce', 'nonce');

		if (!is_user_logged_in()) {
			wp_send_json_error(['message' => __('يجب تسجيل الدخول لجدولة المنشورات.', 'use-ilyes')], 403);
		}

		$user_id      = get_current_user_id();
		$content      = isset($_POST['content']) ? wp_kses_post(wp_unslash($_POST['content'])) : '';
		$scheduled_at = isset($_POST['scheduled_at']) ? sanitize_text_field(wp_unslash($_POST['scheduled_at'])) : '';
		$post_type    = isset($_POST['post_type']) ? sanitize_key(wp_unslash($_POST['post_type'])) : 'activity';
		$item_id      = isset($_POST['item_id']) ? absint($_POST['item_id']) : null;

		if (empty(trim($content))) {
			wp_send_json_error(['message' => __('محتوى المنشور لا يمكن أن يكون فارغاً.', 'use-ilyes')], 400);
		}

		$scheduled_ts = strtotime($scheduled_at);
		if (!$scheduled_ts || $scheduled_ts <= time()) {
			wp_send_json_error(['message' => __('يرجى تحديد وقت جدولة مستقبلي صحيح.', 'use-ilyes')], 400);
		}

		$id = $this->repository->create([
			'user_id'      => $user_id,
			'content'      => $content,
			'post_type'    => $post_type,
			'item_id'      => $item_id,
			'scheduled_at' => wp_date('Y-m-d H:i:s', $scheduled_ts),
		]);

		if ($id) {
			wp_send_json_success([
				'message'      => __('تمت جدولة المنشور بنجاح!', 'use-ilyes'),
				'scheduled_id' => $id,
				'scheduled_at' => wp_date('Y-m-d H:i', $scheduled_ts),
			]);
		} else {
			wp_send_json_error(['message' => __('حدث خطأ أثناء حفظ الجدولة في قاعدة البيانات.', 'use-ilyes')], 500);
		}
	}

	/**
	 * جلب قائمة المنشورات المجدولة للمستخدم الحالي.
	 */
	public function ajax_get_scheduled_posts(): void {
		check_ajax_referer('use_ilyes_schedule_nonce', 'nonce');

		if (!is_user_logged_in()) {
			wp_send_json_error(['message' => __('غير مصرح.', 'use-ilyes')], 403);
		}

		$user_id = get_current_user_id();
		$posts   = $this->repository->get_by_user($user_id, 'pending', 50);

		wp_send_json_success(['posts' => $posts]);
	}

	/**
	 * حذف أو إلغاء منشور مجدول للمستخدم الحالي.
	 */
	public function ajax_delete_scheduled_post(): void {
		check_ajax_referer('use_ilyes_schedule_nonce', 'nonce');

		if (!is_user_logged_in()) {
			wp_send_json_error(['message' => __('غير مصرح.', 'use-ilyes')], 403);
		}

		$user_id = get_current_user_id();
		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

		if (!$post_id) {
			wp_send_json_error(['message' => __('معرف غير صالح.', 'use-ilyes')], 400);
		}

		$deleted = $this->repository->delete($post_id, $user_id);

		if ($deleted) {
			wp_send_json_success(['message' => __('تم إلغاء المنشور المجدول بنجاح.', 'use-ilyes')]);
		} else {
			wp_send_json_error(['message' => __('تعذر إلغاء المنشور.', 'use-ilyes')], 400);
		}
	}

	/**
	 * تحميل الأنماط والسكربتات في صفحات النشاط.
	 */
	public function enqueue_assets(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$version = defined('USE_ILYES_VERSION') ? USE_ILYES_VERSION : '1.4.1';

		wp_enqueue_script(
			'use-ilyes-scheduled-posts',
			USE_ILYES_URL . 'assets/js/scheduled-posts.js',
			['jquery'],
			$version,
			true
		);

		wp_localize_script('use-ilyes-scheduled-posts', 'useIlyesSchedule', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('use_ilyes_schedule_nonce'),
			'i18n'    => [
				'scheduleBtn'   => __('📅 جدولة المنشور', 'use-ilyes'),
				'scheduleTitle' => __('تحديد موعد نشر المنشور', 'use-ilyes'),
				'confirmCancel' => __('هل أنت متأكد من رغبتك في إلغاء هذا المنشور المجدول؟', 'use-ilyes'),
				'success'       => __('تمت الجدولة بنجاح!', 'use-ilyes'),
			],
		]);
	}

	/**
	 * عرض زر الجدولة أسفل صندوق كتابة المنشور.
	 */
	public function render_schedule_button(): void {
		if (!is_user_logged_in()) {
			return;
		}

		echo '<div class="use-ilyes-schedule-post-wrapper" style="display:inline-block; margin-top:8px;">
			<button type="button" class="button use-ilyes-btn-schedule-post" style="display:inline-flex; align-items:center; gap:6px; font-size:13px;">
				<span>📅</span> ' . esc_html__('جدولة المنشور', 'use-ilyes') . '
			</button>
		</div>';
	}
}
