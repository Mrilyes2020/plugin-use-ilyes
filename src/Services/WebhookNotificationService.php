<?php
/**
 * خدمة إشعارات WhatsApp و Telegram و Webhooks (Webhook Notification Service).
 *
 * تتولى:
 * 1. إرسال تنبيهات فورية عبر Telegram Bot API عند (التسجيل، المحاضرات، الشهادات).
 * 2. إرسال تنبيهات فورية عبر WhatsApp Webhook / Gateway API.
 * 3. اختبار الإرسال اللحظي من شاشة الإعدادات (Test Dispatch).
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Services\Encryption;

defined('ABSPATH') || exit;

final class WebhookNotificationService {

	private const OPTION_KEY = 'use_ilyes_webhook_settings';

	/**
	 * تسجيل hooks خدمة التنبيهات.
	 */
	public function register(): void {
		// 1. عند تسجيل طالب في دورة
		add_action('tutor_after_enrolled', [$this, 'handle_enrollment_notification'], 10, 2);

		// 2. عند صدور شهادة إتمام
		add_action('use_ilyes_certificate_issued', [$this, 'handle_certificate_notification'], 10, 3);

		// 3. عند إنشاء أو تذكير بمحاضرة مباشرة
		add_action('use_ilyes_meeting_created', [$this, 'handle_meeting_notification'], 10, 2);

		// 4. AJAX: اختبار الإرسال
		add_action('wp_ajax_use_ilyes_test_telegram', [$this, 'ajax_test_telegram']);
		add_action('wp_ajax_use_ilyes_test_whatsapp', [$this, 'ajax_test_whatsapp']);
		add_action('wp_ajax_use_ilyes_save_webhook_settings', [$this, 'ajax_save_settings']);
	}

	/**
	 * الإعدادات الافتراضية.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'telegram_enabled'      => false,
			'telegram_bot_token'    => '',
			'telegram_chat_id'      => '',
			'telegram_on_enroll'    => true,
			'telegram_on_cert'      => true,
			'telegram_on_meeting'   => true,

			'whatsapp_enabled'      => false,
			'whatsapp_webhook_url'  => '',
			'whatsapp_api_key'      => '',
			'whatsapp_on_enroll'    => true,
			'whatsapp_on_cert'      => true,
			'whatsapp_on_meeting'   => true,
		];
	}

	/**
	 * جلب الإعدادات المحفوظة.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option(self::OPTION_KEY, []);
		return wp_parse_args($saved, self::defaults());
	}

	/* ---------------------------------------------------------------
	 * Event Handlers
	 * ------------------------------------------------------------- */

	/**
	 * معالجة إشعار تسجيل الطالب في الدورة.
	 *
	 * @param int $course_id
	 * @param int $student_id
	 */
	public function handle_enrollment_notification(int $course_id, int $student_id): void {
		$settings = self::get_settings();
		$student  = get_userdata($student_id);
		$course   = get_post($course_id);

		if (!$student || !$course) {
			return;
		}

		$site_name    = get_bloginfo('name');
		$student_name = $student->display_name;
		$course_title = $course->post_title;
		$course_url   = get_permalink($course_id);

		// Telegram
		if (!empty($settings['telegram_enabled']) && !empty($settings['telegram_on_enroll'])) {
			$msg = "🎉 *تسجيل جديد في الدورة!*\n\n"
				. "👤 *الطالب:* {$student_name}\n"
				. "📚 *الدورة:* {$course_title}\n"
				. "🌐 *المنصة:* {$site_name}\n\n"
				. "🔗 [رابط الدورة]({$course_url})";

			$this->send_telegram_message($msg);
		}

		// WhatsApp Webhook
		if (!empty($settings['whatsapp_enabled']) && !empty($settings['whatsapp_on_enroll'])) {
			$payload = [
				'event'        => 'student_enrolled',
				'student_name' => $student_name,
				'student_phone'=> get_user_meta($student_id, 'phone_number', true) ?: '',
				'course_title' => $course_title,
				'course_url'   => $course_url,
				'timestamp'    => time(),
			];
			$this->send_whatsapp_webhook($payload);
		}
	}

	/**
	 * معالجة إشعار صدور الشهادة.
	 *
	 * @param int $cert_id
	 * @param int $student_id
	 * @param int $course_id
	 */
	public function handle_certificate_notification(int $cert_id, int $student_id, int $course_id): void {
		$settings = self::get_settings();
		$student  = get_userdata($student_id);
		$course   = get_post($course_id);

		if (!$student || !$course) {
			return;
		}

		global $wpdb;
		$cert_num = $wpdb->get_var(
			$wpdb->prepare("SELECT certificate_number FROM {$wpdb->prefix}use_ilyes_certificates WHERE id = %d", $cert_id)
		);

		$student_name = $student->display_name;
		$course_title = $course->post_title;
		$view_url     = CertificateService::get_certificate_view_url($cert_num ?: '');

		// Telegram
		if (!empty($settings['telegram_enabled']) && !empty($settings['telegram_on_cert'])) {
			$msg = "🎓 *صدور شهادة إتمام معتمدة!*\n\n"
				. "👤 *الطالب:* {$student_name}\n"
				. "📚 *الدورة:* {$course_title}\n"
				. "🔖 *رقم الشهادة:* `{$cert_num}`\n\n"
				. "🔗 [عرض وتحميل الشهادة]({$view_url})";

			$this->send_telegram_message($msg);
		}

		// WhatsApp Webhook
		if (!empty($settings['whatsapp_enabled']) && !empty($settings['whatsapp_on_cert'])) {
			$payload = [
				'event'              => 'certificate_issued',
				'student_name'       => $student_name,
				'student_phone'      => get_user_meta($student_id, 'phone_number', true) ?: '',
				'course_title'       => $course_title,
				'certificate_number' => $cert_num,
				'certificate_url'    => $view_url,
				'timestamp'          => time(),
			];
			$this->send_whatsapp_webhook($payload);
		}
	}

	/**
	 * معالجة إشعار إنشاء جلسة مباشرة.
	 *
	 * @param int                  $meeting_id
	 * @param array<string, mixed> $meeting_data
	 */
	public function handle_meeting_notification(int $meeting_id, array $meeting_data): void {
		$settings = self::get_settings();
		$topic    = $meeting_data['topic'] ?? __('محاضرة مباشرة', 'use-ilyes');
		$start    = $meeting_data['start_time'] ?? '';
		$join_url = $meeting_data['join_url'] ?? '';

		if (!empty($settings['telegram_enabled']) && !empty($settings['telegram_on_meeting'])) {
			$msg = "📹 *موعد محاضرة مباشرة جديدة!*\n\n"
				. "📌 *الموضوع:* {$topic}\n"
				. "⏰ *الموعد:* {$start}\n\n"
				. "🔗 [رابط الانضمام للجلسة]({$join_url})";

			$this->send_telegram_message($msg);
		}

		if (!empty($settings['whatsapp_enabled']) && !empty($settings['whatsapp_on_meeting'])) {
			$payload = [
				'event'      => 'meeting_reminder',
				'topic'      => $topic,
				'start_time' => $start,
				'join_url'   => $join_url,
				'timestamp'  => time(),
			];
			$this->send_whatsapp_webhook($payload);
		}
	}

	/* ---------------------------------------------------------------
	 * Dispatchers
	 * ------------------------------------------------------------- */

	/**
	 * إرسال رسالة عبر Telegram Bot API.
	 *
	 * @param string $message
	 * @param string $chat_id_override
	 * @return bool
	 */
	public function send_telegram_message(string $message, string $chat_id_override = ''): bool {
		$settings = self::get_settings();
		$token    = trim((string) ($settings['telegram_bot_token'] ?? ''));
		$chat_id  = '' !== $chat_id_override ? $chat_id_override : trim((string) ($settings['telegram_chat_id'] ?? ''));

		if ('' === $token || '' === $chat_id) {
			return false;
		}

		$url = "https://api.telegram.org/bot{$token}/sendMessage";
		$body = [
			'chat_id'                  => $chat_id,
			'text'                     => $message,
			'parse_mode'               => 'Markdown',
			'disable_web_page_preview' => false,
		];

		$response = wp_remote_post($url, [
			'timeout' => 8,
			'body'    => $body,
		]);

		return !is_wp_error($response) && 200 === wp_remote_retrieve_response_code($response);
	}

	/**
	 * إرسال حمولة Webhook لـ WhatsApp / Custom Gateway.
	 *
	 * @param array<string, mixed> $payload
	 * @return bool
	 */
	public function send_whatsapp_webhook(array $payload): bool {
		$settings = self::get_settings();
		$url      = trim((string) ($settings['whatsapp_webhook_url'] ?? ''));

		if ('' === $url) {
			return false;
		}

		$headers = [
			'Content-Type' => 'application/json; charset=utf-8',
		];

		if (!empty($settings['whatsapp_api_key'])) {
			$headers['Authorization'] = 'Bearer ' . $settings['whatsapp_api_key'];
		}

		$response = wp_remote_post($url, [
			'timeout' => 8,
			'headers' => $headers,
			'body'    => wp_json_encode($payload),
		]);

		return !is_wp_error($response) && in_array(wp_remote_retrieve_response_code($response), [200, 201, 202], true);
	}

	/* ---------------------------------------------------------------
	 * AJAX Handlers
	 * ------------------------------------------------------------- */

	/**
	 * AJAX: اختبار إرسال Telegram.
	 */
	public function ajax_test_telegram(): void {
		check_ajax_referer('use_ilyes_webhook_settings', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$test_msg = "✅ *اختبار اتصال ناجح من Use Ilyes LMS!*\n\n"
			. "تم ربط Telegram Bot بنجاح وجاهز لإرسال إشعارات المنصة الفورية.";

		$success = $this->send_telegram_message($test_msg);

		if ($success) {
			wp_send_json_success(['message' => __('تم إرسال رسالة الاختبار بنجاح إلى Telegram!', 'use-ilyes')]);
		} else {
			wp_send_json_error(['message' => __('فشل الإرسال. يرجى التأكد من صحة Bot Token و Chat ID.', 'use-ilyes')]);
		}
	}

	/**
	 * AJAX: اختبار إرسال WhatsApp.
	 */
	public function ajax_test_whatsapp(): void {
		check_ajax_referer('use_ilyes_webhook_settings', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$payload = [
			'event'     => 'test_connection',
			'message'   => 'اختبار اتصال Webhook ناجح من منصة Use Ilyes التعليمية.',
			'timestamp' => time(),
		];

		$success = $this->send_whatsapp_webhook($payload);

		if ($success) {
			wp_send_json_success(['message' => __('تم إرسال حمولة الاختبار بنجاح إلى رابط Webhook!', 'use-ilyes')]);
		} else {
			wp_send_json_error(['message' => __('فشل الاتصال برابط Webhook. يرجى التحقق من صحة الرابط والاستجابة.', 'use-ilyes')]);
		}
	}

	/**
	 * AJAX: حفظ إعدادات Webhooks.
	 */
	public function ajax_save_settings(): void {
		check_ajax_referer('use_ilyes_webhook_settings', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$settings = [
			'telegram_enabled'     => !empty($_POST['telegram_enabled']),
			'telegram_bot_token'   => sanitize_text_field(wp_unslash($_POST['telegram_bot_token'] ?? '')),
			'telegram_chat_id'     => sanitize_text_field(wp_unslash($_POST['telegram_chat_id'] ?? '')),
			'telegram_on_enroll'   => !empty($_POST['telegram_on_enroll']),
			'telegram_on_cert'     => !empty($_POST['telegram_on_cert']),
			'telegram_on_meeting'  => !empty($_POST['telegram_on_meeting']),

			'whatsapp_enabled'     => !empty($_POST['whatsapp_enabled']),
			'whatsapp_webhook_url' => esc_url_raw(wp_unslash($_POST['whatsapp_webhook_url'] ?? '')),
			'whatsapp_api_key'     => sanitize_text_field(wp_unslash($_POST['whatsapp_api_key'] ?? '')),
			'whatsapp_on_enroll'   => !empty($_POST['whatsapp_on_enroll']),
			'whatsapp_on_cert'     => !empty($_POST['whatsapp_on_cert']),
			'whatsapp_on_meeting'  => !empty($_POST['whatsapp_on_meeting']),
		];

		update_option(self::OPTION_KEY, $settings);

		wp_send_json_success(['message' => __('تم حفظ إعدادات Webhooks بنجاح.', 'use-ilyes')]);
	}
}
