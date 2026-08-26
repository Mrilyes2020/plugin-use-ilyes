<?php
/**
 * إدارة شاشات الاجتماعات في لوحة التحكم (Admin Meetings Management).
 *
 * تتولى:
 * 1. عرض جدول الاجتماعات المجدولة والمنتهية مع البحث والترقيم
 * 2. إضافة وتعديل وحذف الاجتماعات بواسطة المدرسين والمسؤولين
 * 3. المزامنة المباشرة مع Zoom
 *
 * @package UseIlyes\Admin
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin;

use UseIlyes\Repositories\MeetingRepository;
use UseIlyes\Services\MeetingService;

defined('ABSPATH') || exit;

final class MeetingAdmin {

	private MeetingService $meeting_service;
	private MeetingRepository $repository;

	public function __construct() {
		$this->repository      = new MeetingRepository();
		$this->meeting_service = new MeetingService($this->repository);
	}

	/**
	 * تسجيل إجراءات الـ Admin.
	 */
	public function register(): void {
		add_action('admin_post_use_ilyes_save_meeting', [$this, 'handle_save_meeting']);
		add_action('admin_post_use_ilyes_delete_meeting', [$this, 'handle_delete_meeting']);
	}

	/**
	 * عرض الشاشة الرئيسية (القائمة أو نموذج الإضافة/التعديل).
	 */
	public function render_page(): void {
		if (!current_user_can('use_ilyes_view_meeting') && !current_user_can('manage_options')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول لهذه الصفحة.', 'use-ilyes'));
		}

		$action = sanitize_key($_GET['action'] ?? 'list');

		if ('new' === $action || 'edit' === $action) {
			$this->render_form();
			return;
		}

		$this->render_list();
	}

	/**
	 * عرض قائمة الاجتماعات.
	 */
	private function render_list(): void {
		$current_user_id = get_current_user_id();
		$is_admin        = current_user_can('use_ilyes_manage_all_meetings') || current_user_can('manage_options');

		$page    = max(1, absint($_GET['paged'] ?? 1));
		$search  = sanitize_text_field(wp_unslash($_GET['s'] ?? ''));
		$status  = sanitize_text_field(wp_unslash($_GET['meeting_status'] ?? ''));

		$query_args = [
			'page'     => $page,
			'per_page' => 15,
			'search'   => $search,
			'status'   => $status,
		];

		// المدرس يرى اجتماعاته فقط، المسؤول يرى الكل
		if (!$is_admin) {
			$query_args['host_id'] = $current_user_id;
		}

		$results = $this->repository->query($query_args);

		require USE_ILYES_PATH . 'src/Admin/views/meeting-list.php';
	}

	/**
	 * عرض نموذج إنشاء / تعديل اجتماع.
	 */
	private function render_form(): void {
		$id = absint($_GET['id'] ?? 0);
		$meeting = null;

		if ($id > 0) {
			$meeting = $this->repository->get_by_id($id);
			if (null === $meeting) {
				wp_die(esc_html__('الاجتماع المطلوب غير موجود.', 'use-ilyes'));
			}
		}

		require USE_ILYES_PATH . 'src/Admin/views/meeting-form.php';
	}

	/**
	 * معالجة حفظ الاجتماع (إنشاء أو تعديل).
	 */
	public function handle_save_meeting(): void {
		check_admin_referer('use_ilyes_save_meeting_action', 'use_ilyes_meeting_nonce');

		if (!current_user_can('use_ilyes_create_meeting') && !current_user_can('use_ilyes_manage_all_meetings') && !current_user_can('manage_options')) {
			wp_die(esc_html__('ليس لديك صلاحية لحفظ الاجتماع.', 'use-ilyes'));
		}

		$id = absint($_POST['meeting_id'] ?? 0);

		$validation = \UseIlyes\Helpers\ValidationHelper::validate_meeting_data($_POST);
		if (!$validation['valid']) {
			$first_error = reset($validation['errors']);
			wp_die(
				esc_html($first_error),
				esc_html__('خطأ في التحقق من البيانات', 'use-ilyes'),
				['back_link' => true]
			);
		}

		$data = array_merge($validation['sanitized_data'], [
			'settings' => [
				'host_video'        => !empty($_POST['settings_host_video']),
				'participant_video' => !empty($_POST['settings_participant_video']),
				'join_before_host'  => !empty($_POST['settings_join_before_host']),
				'mute_upon_entry'   => !empty($_POST['settings_mute_upon_entry']),
				'waiting_room'      => !empty($_POST['settings_waiting_room']),
			],
		]);

		try {
			if ($id > 0) {
				$this->meeting_service->update_meeting($id, $data);
				$message = 'updated';
			} else {
				$this->meeting_service->create_meeting($data);
				$message = 'created';
			}

			wp_safe_redirect(add_query_arg([
				'page'    => 'use-ilyes',
				'message' => $message,
			], admin_url('admin.php')));
			exit;
		} catch (\Throwable $e) {
			wp_die(
				esc_html(sprintf(__('خطأ أثناء حفظ الاجتماع: %s', 'use-ilyes'), $e->getMessage())),
				esc_html__('خطأ', 'use-ilyes'),
				['back_link' => true]
			);
		}
	}

	/**
	 * معالجة حذف الاجتماع.
	 */
	public function handle_delete_meeting(): void {
		$id = absint($_GET['id'] ?? 0);
		check_admin_referer('use_ilyes_delete_meeting_' . $id);

		try {
			$this->meeting_service->delete_meeting($id);
			wp_safe_redirect(add_query_arg([
				'page'    => 'use-ilyes',
				'message' => 'deleted',
			], admin_url('admin.php')));
			exit;
		} catch (\Throwable $e) {
			wp_die(
				esc_html(sprintf(__('خطأ أثناء حذف الاجتماع: %s', 'use-ilyes'), $e->getMessage())),
				esc_html__('خطأ', 'use-ilyes'),
				['back_link' => true]
			);
		}
	}
}
