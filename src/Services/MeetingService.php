<?php
/**
 * خدمة إدارة الاجتماعات (Meeting Service).
 *
 * تتولى Business Logic:
 * 1. التحقق من صلاحيات المستخدم وملكية الاجتماع
 * 2. المزامنة الثنائية بين قاعدة البيانات المحلية و Zoom API
 * 3. حماية الروابط السرية (start_url لا تظهر للطلاب)
 * 4. تطبيق قواعد نافذة الانضمام Join Window
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Contracts\MeetingRepositoryInterface;
use UseIlyes\Contracts\ZoomClientInterface;
use UseIlyes\Repositories\MeetingRepository;

defined('ABSPATH') || exit;

final class MeetingService {

	private MeetingRepositoryInterface $repository;
	private ZoomClientInterface $zoom_client;

	public function __construct(
		?MeetingRepositoryInterface $repository = null,
		?ZoomClientInterface $zoom_client = null
	) {
		$this->repository  = $repository ?? new MeetingRepository();
		$this->zoom_client = $zoom_client ?? new ZoomClient();
	}

	/**
	 * إنشاء اجتماع جديد محلياً وفي Zoom.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed> تفاصيل الاجتماع المنشأ
	 *
	 * @throws \RuntimeException
	 */
	public function create_meeting(array $data): array {
		$current_user_id = get_current_user_id();

		if (!current_user_can('use_ilyes_create_meeting') && !current_user_can('use_ilyes_manage_all_meetings') && !current_user_can('manage_options')) {
			throw new \RuntimeException(__('ليس لديك صلاحية لإنشاء اجتماعات Zoom.', 'use-ilyes'));
		}

		// التحقق من المدخلات عبر ValidationHelper
		$validation = ValidationHelper::validate([
			'title'      => 'required|max_length:255',
			'start_time' => 'required',
			'duration'   => 'numeric|gt:0',
		], $data);

		if (!$validation->success) {
			$first_error_list = current($validation->errors);
			$first_msg        = is_array($first_error_list) ? current($first_error_list) : __('بيانات الاجتماع غير صالحة.', 'use-ilyes');
			throw new \RuntimeException((string) $first_msg);
		}

		$data['host_id'] = $current_user_id;

		// 1. إنشاء الاجتماع عبر Zoom API
		$zoom_res = $this->zoom_client->create_meeting($data);

		if (empty($zoom_res['id'])) {
			throw new \RuntimeException(__('فشل إنشاء الاجتماع على خادم Zoom.', 'use-ilyes'));
		}

		// 2. إعداد البيانات للتخزين المحلي
		$data['zoom_meeting_id'] = (string) $zoom_res['id'];
		$data['join_url']        = $zoom_res['join_url'] ?? '';
		$data['start_url']       = $zoom_res['start_url'] ?? '';
		if (empty($data['password']) && !empty($zoom_res['password'])) {
			$data['password'] = $zoom_res['password'];
		}
		$data['status'] = 'scheduled';

		// 3. حفظ السجل في قاعدة البيانات المحلية
		$local_id = $this->repository->insert($data);

		if ($local_id <= 0) {
			// محاولة حذف الاجتماع من Zoom إن تعذر الحفظ المحلي تجنباً للاجتماعات اليتيمة
			try {
				$this->zoom_client->delete_meeting($data['zoom_meeting_id']);
			} catch (\Throwable) {}

			throw new \RuntimeException(__('فشل حفظ بيانات الاجتماع في قاعدة البيانات المحلية.', 'use-ilyes'));
		}

		$meeting = $this->repository->get_by_id($local_id);
		return $meeting ?: array_merge(['id' => $local_id], $data);
	}

	/**
	 * تحديث اجتماع موجود.
	 *
	 * @param int                  $id
	 * @param array<string, mixed> $data
	 * @return bool
	 *
	 * @throws \RuntimeException
	 */
	public function update_meeting(int $id, array $data): bool {
		$existing = $this->repository->get_by_id($id);
		if (null === $existing) {
			throw new \RuntimeException(__('الاجتماع المطلوب غير موجود.', 'use-ilyes'));
		}

		$this->check_edit_permission($existing);

		// 1. تحديث الاجتماع في Zoom إن وجد رقم Zoom
		if (!empty($existing['zoom_meeting_id'])) {
			try {
				$this->zoom_client->update_meeting($existing['zoom_meeting_id'], $data);
			} catch (\Throwable $e) {
				// إذا كان الخطأ 404 في Zoom نستمر بالتحديث المحلي
			}
		}

		// 2. تحديث محلي
		return $this->repository->update($id, $data);
	}

	/**
	 * حذف اجتماع محلياً ومن Zoom.
	 *
	 * @param int $id
	 * @return bool
	 *
	 * @throws \RuntimeException
	 */
	public function delete_meeting(int $id): bool {
		$existing = $this->repository->get_by_id($id);
		if (null === $existing) {
			throw new \RuntimeException(__('الاجتماع المطلوب غير موجود.', 'use-ilyes'));
		}

		$this->check_delete_permission($existing);

		// 1. حذف من Zoom
		if (!empty($existing['zoom_meeting_id'])) {
			try {
				$this->zoom_client->delete_meeting($existing['zoom_meeting_id']);
			} catch (\Throwable) {}
		}

		// 2. حذف من قاعدة البيانات المحلية
		return $this->repository->delete($id);
	}

	/**
	 * جلب تفاصيل اجتماع مع تنقية الروابط الحساسة بناءً على دور المستخدم.
	 *
	 * @param int $id
	 * @return array<string, mixed>|null
	 */
	public function get_meeting_for_user(int $id, ?int $user_id = null): ?array {
		$meeting = $this->repository->get_by_id($id);
		if (null === $meeting) {
			return null;
		}

		$user_id = $user_id ?? get_current_user_id();
		$is_host = ($user_id > 0 && (int) $meeting['host_id'] === $user_id);
		$is_admin = current_user_can('use_ilyes_manage_all_meetings');

		// إخفاء start_url إذا لم يكن المستخدم هو المدرس المضيف أو المدير
		if (!$is_host && !$is_admin) {
			unset($meeting['start_url']);
		}

		// حساب حالة زر الانضمام Join Window
		$meeting['can_join_now'] = $this->is_join_window_open($meeting);

		return $meeting;
	}

	/**
	 * فحص ما إذا كانت نافذة الانضمام مفتوحة حالياً.
	 *
	 * @param array<string, mixed> $meeting
	 * @return bool
	 */
	public function is_join_window_open(array $meeting): bool {
		$settings = (array) get_option('use_ilyes_settings', []);
		$window_before = (int) ($settings['join_window_before'] ?? 15) * 60; // بالثواني
		$window_after  = (int) ($settings['join_window_after'] ?? 5) * 60;

		$start_ts = strtotime((string) $meeting['start_time']);
		$duration = (int) ($meeting['duration'] ?? 60) * 60;
		$end_ts   = $start_ts + $duration;

		$now = time();

		return ($now >= ($start_ts - $window_before)) && ($now <= ($end_ts + $window_after));
	}

	/**
	 * التحقق من إمكانية التعديل.
	 */
	private function check_edit_permission(array $meeting): void {
		if (current_user_can('use_ilyes_manage_all_meetings') || current_user_can('manage_options')) {
			return;
		}

		$current_user_id = get_current_user_id();
		if (current_user_can('use_ilyes_edit_own_meeting') && (int) $meeting['host_id'] === $current_user_id) {
			return;
		}

		throw new \RuntimeException(__('ليس لديك صلاحية لتعديل هذا الاجتماع.', 'use-ilyes'));
	}

	/**
	 * التحقق من إمكانية الحذف.
	 */
	private function check_delete_permission(array $meeting): void {
		if (current_user_can('use_ilyes_manage_all_meetings') || current_user_can('manage_options')) {
			return;
		}

		$current_user_id = get_current_user_id();
		if (current_user_can('use_ilyes_delete_own_meeting') && (int) $meeting['host_id'] === $current_user_id) {
			return;
		}

		throw new \RuntimeException(__('ليس لديك صلاحية لحذف هذا الاجتماع.', 'use-ilyes'));
	}
}
