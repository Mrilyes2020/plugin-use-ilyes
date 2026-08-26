<?php
/**
 * خدمة سجل التدقيق الأمني والامتثال للخصوصية (Security Audit & GDPR Compliance Service).
 *
 * تتولى:
 * 1. تسجيل الأحداث الأمنية (إبطال الجلسات، محاولات الوصول غير المصرح، بدء الجلسات).
 * 2. الامتناع الصارم عن تخزين أي أسرار أو كلمات مرور أو كعكات مصادقة.
 * 3. آلية تنظيف دوري ذاتية لحفظ السجل خفيفاً (Auto-Pruning max 200 entries).
 * 4. التكامل مع أدوات خصوصية ووردبريس (GDPR Exporters & Erasers).
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use WP_User;

final class SecurityAuditService {

	private const OPTION_LOGS = 'use_ilyes_security_audit_log';
	private const MAX_LOG_ENTRIES = 200;

	/**
	 * تسجيل خطافات الخصوصية والتدقيق.
	 */
	public function register(): void {
		// خطافات تصدير ومسح البيانات الشخصية (GDPR)
		add_filter('wp_privacy_personal_data_exporters', [$this, 'register_privacy_exporter']);
		add_filter('wp_privacy_personal_data_erasers', [$this, 'register_privacy_eraser']);
	}

	/**
	 * تدوين حدث أمني جديد في السجل.
	 *
	 * @param string               $event_type e.g. 'session_invalidated', 'unauthorized_video_access'
	 * @param int                  $user_id    معرف المستخدم المرتبط
	 * @param array<string, mixed> $context    بيانات السياق المأمونة
	 */
	public static function log_event(string $event_type, int $user_id, array $context = []): void {
		$logs = (array) get_option(self::OPTION_LOGS, []);

		$user = get_userdata($user_id);
		$user_email = $user ? $user->user_email : 'system@local';

		$new_entry = [
			'id'         => uniqid('sec_', true),
			'event'      => sanitize_key($event_type),
			'user_id'    => $user_id,
			'user_email' => sanitize_email($user_email),
			'message'    => sanitize_text_field((string) ($context['message'] ?? '')),
			'ip'         => sanitize_text_field((string) ($context['ip'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')),
			'timestamp'  => current_time('mysql'),
		];

		array_unshift($logs, $new_entry);

		// الحفاظ على الحد الأقصى للسجلات
		if (count($logs) > self::MAX_LOG_ENTRIES) {
			$logs = array_slice($logs, 0, self::MAX_LOG_ENTRIES);
		}

		update_option(self::OPTION_LOGS, $logs, false);
	}

	/**
	 * جلب أحدث السجلات الأمنية.
	 *
	 * @param int $limit
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_logs(int $limit = 50): array {
		$logs = (array) get_option(self::OPTION_LOGS, []);
		return array_slice($logs, 0, max(1, $limit));
	}

	/**
	 * مسح كافة السجلات الأمنية يدوياً.
	 */
	public static function clear_logs(): void {
		delete_option(self::OPTION_LOGS);
	}

	/**
	 * تسجيل مصدّر البيانات لـ GDPR.
	 *
	 * @param array<string, mixed> $exporters
	 * @return array<string, mixed>
	 */
	public function register_privacy_exporter(array $exporters): array {
		$exporters['use-ilyes-security-logs'] = [
			'exporter_friendly_name' => __('سجلات أمان Use Ilyes', 'use-ilyes'),
			'callback'               => [$this, 'export_user_security_logs'],
		];
		return $exporters;
	}

	/**
	 * تصدير السجلات الأمنية الخاصة بمستخدم معين.
	 *
	 * @param string $email_address
	 * @param int    $page
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export_user_security_logs(string $email_address, int $page = 1): array {
		$logs = (array) get_option(self::OPTION_LOGS, []);
		$data_to_export = [];

		foreach ($logs as $entry) {
			if (strcasecmp((string) ($entry['user_email'] ?? ''), $email_address) === 0) {
				$data_to_export[] = [
					'group_id'    => 'use_ilyes_security_logs',
					'group_label' => __('سجلات الأحداث الأمنية', 'use-ilyes'),
					'item_id'     => (string) ($entry['id'] ?? ''),
					'data'        => [
						[
							'name'  => __('نوع الحدث', 'use-ilyes'),
							'value' => (string) ($entry['event'] ?? ''),
						],
						[
							'name'  => __('التفاصيل', 'use-ilyes'),
							'value' => (string) ($entry['message'] ?? ''),
						],
						[
							'name'  => __('التوقيت', 'use-ilyes'),
							'value' => (string) ($entry['timestamp'] ?? ''),
						],
					],
				];
			}
		}

		return [
			'data' => $data_to_export,
			'done' => true,
		];
	}

	/**
	 * تسجيل ماسح البيانات لـ GDPR (حق النسيان).
	 *
	 * @param array<string, mixed> $erasers
	 * @return array<string, mixed>
	 */
	public function register_privacy_eraser(array $erasers): array {
		$erasers['use-ilyes-security-logs'] = [
			'eraser_friendly_name' => __('مسح سجلات أمان Use Ilyes', 'use-ilyes'),
			'callback'             => [$this, 'erase_user_security_logs'],
		];
		return $erasers;
	}

	/**
	 * مسح سجلات مستخدم معين عند طلب حذف بياناته الشخصية.
	 *
	 * @param string $email_address
	 * @param int    $page
	 * @return array{items_removed: int, items_retained: int, messages: array<string>, done: bool}
	 */
	public function erase_user_security_logs(string $email_address, int $page = 1): array {
		$logs = (array) get_option(self::OPTION_LOGS, []);
		$new_logs = [];
		$items_removed = 0;

		foreach ($logs as $entry) {
			if (strcasecmp((string) ($entry['user_email'] ?? ''), $email_address) === 0) {
				$items_removed++;
			} else {
				$new_logs[] = $entry;
			}
		}

		if ($items_removed > 0) {
			update_option(self::OPTION_LOGS, $new_logs, false);
		}

		return [
			'items_removed'  => $items_removed,
			'items_retained' => 0,
			'messages'       => [],
			'done'           => true,
		];
	}
}
