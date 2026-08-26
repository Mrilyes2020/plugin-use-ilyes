<?php
/**
 * طبقة حماية ومصادقة وتوقيع بث الفيديو (Video Access & Streaming Service).
 *
 * تتولى:
 * 1. تسجيل وإدارة مزودي بث الفيديو (Local Private, Cloudflare Stream, Bunny.net).
 * 2. توفير نقطة نهاية REST محمية للبث المحلي بدعم كامل لـ HTTP 206 Partial Content.
 * 3. توليد الـ Signed URLs / Signed Tokens قصيرة العمر بدون تسريب المفاتيح للواجهة.
 * 4. التحقق الصارم من التحاق الطالب بالدورة قبل الإذن بالبث.
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use UseIlyes\Contracts\VideoAccessProviderInterface;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

final class VideoAccessService implements VideoAccessProviderInterface {

	private const OPTION_KEY = 'use_ilyes_security_settings';
	private const REST_NAMESPACE = 'use-ilyes/v1';

	/**
	 * مصفوفة المزودين المسجلين.
	 *
	 * @var array<string, VideoAccessProviderInterface>
	 */
	private array $providers = [];

	/**
	 * تسجيل الخطافات ونقاط النهاية.
	 */
	public function register(): void {
		// تسجيل مسارات REST API
		add_action('rest_api_init', [$this, 'register_rest_routes']);

		// اعتراض وتأمين روابط الفيديو داخل Tutor LMS
		add_filter('tutor_lesson/video_info', [$this, 'filter_tutor_video_info'], 20, 2);
	}

	/**
	 * تسجيل مسارات REST الخاصة بالبث المباشر.
	 */
	public function register_rest_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/stream/(?P<lesson_id>\d+)',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [$this, 'handle_stream_request'],
				'permission_callback' => [$this, 'check_stream_permission'],
				'args'                => [
					'lesson_id' => [
						'required'          => true,
						'validate_callback' => static fn($v) => is_numeric($v) && (int) $v > 0,
					],
				],
			]
		);
	}

	/**
	 * فحص صلاحية الوصول للدرس قبل بث الفيديو.
	 *
	 * @param WP_REST_Request $request
	 * @return bool|WP_Error
	 */
	public function check_stream_permission(WP_REST_Request $request): bool|WP_Error {
		if (!is_user_logged_in()) {
			return new WP_Error(
				'unauthorized',
				__('يجب تسجيل الدخول لمشاهدة محتوى هذا الدرس.', 'use-ilyes'),
				['status' => 401]
			);
		}

		$lesson_id = (int) $request->get_param('lesson_id');
		$user_id   = get_current_user_id();

		if (!$this->validate_access($lesson_id, $user_id)) {
			SecurityAuditService::log_event(
				'unauthorized_video_access',
				$user_id,
				[
					'lesson_id' => $lesson_id,
					'message'   => sprintf(__('محاولة وصول غير مصرح لفيديو الدرس #%d', 'use-ilyes'), $lesson_id),
					'ip'        => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
				]
			);

			return new WP_Error(
				'forbidden',
				__('ليس لديك صلاحية لمشاهدة فيديو هذا الدرس.', 'use-ilyes'),
				['status' => 403]
			);
		}

		return true;
	}

	/**
	 * التحقق من أحقية الطالب بالوصول للدرس.
	 *
	 * @param int $lesson_id
	 * @param int $user_id
	 * @return bool
	 */
	public function validate_access(int $lesson_id, int $user_id): bool {
		if (user_can($user_id, 'manage_options')) {
			return true;
		}

		$course_id = (int) get_post_meta($lesson_id, '_tutor_course_id_for_lesson', true);
		if (0 === $course_id) {
			$course_id = (int) wp_get_post_parent_id($lesson_id);
		}

		// فحص ما إذا كان المستخدم مؤلف الدورة
		$course = get_post($course_id);
		if ($course && (int) $course->post_author === $user_id) {
			return true;
		}

		// فحص ما إذا كان الدرس معاينة مجانية (Free Preview)
		$is_preview = (bool) get_post_meta($lesson_id, '_use_ilyes_is_preview', true);
		if ($is_preview) {
			return true;
		}

		// فحص التحاق الطالب بالدورة عبر Tutor LMS
		if (function_exists('tutor_utils') && tutor_utils()->is_enrolled($course_id, $user_id)) {
			return true;
		}

		return false;
	}

	/**
	 * معالجة طلب البث وتطبيق بروتوكول HTTP 206 Partial Content.
	 *
	 * @param WP_REST_Request $request
	 */
	public function handle_stream_request(WP_REST_Request $request): void {
		$lesson_id = (int) $request->get_param('lesson_id');
		$file_path = $this->get_lesson_video_file_path($lesson_id);

		if (empty($file_path) || !file_exists($file_path) || !is_readable($file_path)) {
			status_header(404);
			wp_send_json_error(['message' => __('ملف الفيديو غير موجود أو يتعذر الوصول إليه.', 'use-ilyes')], 404);
			exit;
		}

		$this->stream_file_range($file_path);
		exit;
	}

	/**
	 * استخراج المسار المحلي لملف الفيديو للدرس.
	 *
	 * @param int $lesson_id
	 * @return string
	 */
	private function get_lesson_video_file_path(int $lesson_id): string {
		$video_info = get_post_meta($lesson_id, '_video', true);
		if (!is_array($video_info)) {
			return '';
		}

		$source_video_id = (int) ($video_info['source_video_id'] ?? 0);
		if ($source_video_id > 0) {
			$attached = get_attached_file($source_video_id);
			if (!empty($attached) && file_exists($attached)) {
				return $attached;
			}
		}

		// فحص الرابط الخارجي المباشر إن كان ملفاً محلياً
		$source_external = (string) ($video_info['source_external_url'] ?? '');
		if (!empty($source_external)) {
			$uploads = wp_get_upload_dir();
			if (str_starts_with($source_external, $uploads['baseurl'])) {
				$rel = str_replace($uploads['baseurl'], $uploads['basedir'], $source_external);
				if (file_exists($rel)) {
					return $rel;
				}
			}
		}

		return '';
	}

	/**
	 * بث الملف بدعم Range Requests (HTTP 206).
	 *
	 * @param string $file_path
	 */
	private function stream_file_range(string $file_path): void {
		$file_size = (int) filesize($file_path);
		$mime_type = wp_check_filetype($file_path)['type'] ?: 'video/mp4';

		$start = 0;
		$end   = $file_size - 1;

		$http_range = sanitize_text_field($_SERVER['HTTP_RANGE'] ?? '');
		$is_range   = false;

		if (!empty($http_range) && preg_match('/bytes=\h*(\d+)-(\d*)[\D.*]?/i', $http_range, $matches)) {
			$start = (int) $matches[1];
			if (!empty($matches[2])) {
				$end = (int) $matches[2];
			}
			$is_range = true;
		}

		if ($start > $end || $start > $file_size - 1 || $end >= $file_size) {
			status_header(416);
			header("Content-Range: bytes */{$file_size}");
			exit;
		}

		$length = $end - $start + 1;

		// تنظيف المخرجات السابقة
		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		if ($is_range) {
			status_header(206);
			header("Content-Range: bytes {$start}-{$end}/{$file_size}");
		} else {
			status_header(200);
		}

		header("Content-Type: {$mime_type}");
		header("Content-Length: {$length}");
		header('Accept-Ranges: bytes');
		header('Cache-Control: private, max-age=10800, no-transform');
		header('X-Content-Type-Options: nosniff');

		$fp = fopen($file_path, 'rb');
		if (false === $fp) {
			status_header(500);
			exit;
		}

		fseek($fp, $start);

		$buffer_size = 64 * 1024; // 64KB Chunks
		$bytes_sent  = 0;

		while (!feof($fp) && ($bytes_sent < $length) && (connection_status() === 0)) {
			$read_size = min($buffer_size, $length - $bytes_sent);
			$data      = fread($fp, $read_size);
			if (false === $data) {
				break;
			}
			echo $data;
			flush();
			$bytes_sent += strlen($data);
		}

		fclose($fp);
	}

	/**
	 * توليد رابط موقع ومحمي حسب المزود المختار.
	 *
	 * @param int                  $lesson_id
	 * @param int                  $user_id
	 * @param array<string, mixed> $video_data
	 * @return string|WP_Error
	 */
	public function get_signed_playback_url(int $lesson_id, int $user_id, array $video_data): string|WP_Error {
		$settings = (array) get_option(self::OPTION_KEY, []);
		$provider = (string) ($settings['video_provider'] ?? 'local_private');
		$ttl      = max(300, min(86400, (int) ($settings['token_ttl'] ?? 1800))); // Default 30 mins

		switch ($provider) {
			case 'cloudflare_stream':
				return $this->generate_cloudflare_signed_url($video_data, $user_id, $ttl, $settings);

			case 'bunny_stream':
				return $this->generate_bunny_signed_url($video_data, $user_id, $ttl, $settings);

			case 'local_private':
			default:
				// نقطة نهاية REST الآمنة
				return rest_url(self::REST_NAMESPACE . "/stream/{$lesson_id}");
		}
	}

	/**
	 * توليد رابط موقع لـ Cloudflare Stream.
	 */
	private function generate_cloudflare_signed_url(array $video_data, int $user_id, int $ttl, array $settings): string|WP_Error {
		$video_uid = (string) ($video_data['source_video_id'] ?? $video_data['source_external_url'] ?? '');
		$key_id    = (string) ($settings['cf_signing_key_id'] ?? '');
		$key_pem   = (string) ($settings['cf_signing_key_pem'] ?? '');

		if (empty($video_uid) || empty($key_id) || empty($key_pem)) {
			return new WP_Error('cf_config_missing', __('بيانات توقيع Cloudflare Stream غير مكتملة.', 'use-ilyes'));
		}

		$expires = time() + $ttl;
		$header  = base64_encode((string) json_encode(['alg' => 'RS256', 'kid' => $key_id]));
		$payload = base64_encode((string) json_encode([
			'sub' => $video_uid,
			'kid' => $key_id,
			'exp' => $expires,
			'uid' => $user_id,
		]));

		$data_to_sign = $header . '.' . $payload;
		$signature    = '';

		$private_key = openssl_pkey_get_private($key_pem);
		if (!$private_key) {
			return new WP_Error('cf_invalid_pem', __('مفتاح PEM لـ Cloudflare غير صالح.', 'use-ilyes'));
		}

		openssl_sign($data_to_sign, $signature, $private_key, OPENSSL_ALGO_SHA256);
		$jwt = $data_to_sign . '.' . base64_encode($signature);

		return "https://iframe.videodelivery.net/{$jwt}";
	}

	/**
	 * توليد رابط موقع لـ Bunny.net Stream.
	 */
	private function generate_bunny_signed_url(array $video_data, int $user_id, int $ttl, array $settings): string|WP_Error {
		$video_url     = (string) ($video_data['source_external_url'] ?? '');
		$security_key  = (string) ($settings['bunny_token_auth_key'] ?? '');

		if (empty($video_url) || empty($security_key)) {
			return new WP_Error('bunny_config_missing', __('مفتاح Bunny Token Authentication غير مهيأ.', 'use-ilyes'));
		}

		$expires    = time() + $ttl;
		$parsed_url = wp_parse_url($video_url);
		$path       = $parsed_url['path'] ?? '';

		$hashable   = $security_key . $path . $expires;
		$token      = base64_encode(hash('sha256', $hashable, true));
		$token      = str_replace(['+', '/', '='], ['-', '_', ''], $token);

		return add_query_arg(['token' => $token, 'expires' => $expires], $video_url);
	}

	/**
	 * استبدال رابط الفيديو في كائن فيديو Tutor LMS برابط مشفر وموقع.
	 *
	 * @param mixed $video_info
	 * @param int   $lesson_id
	 * @return mixed
	 */
	public function filter_tutor_video_info(mixed $video_info, int $lesson_id): mixed {
		if (!is_object($video_info) || empty($lesson_id)) {
			return $video_info;
		}

		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			return $video_info;
		}

		$settings = (array) get_option(self::OPTION_KEY, []);
		if (empty($settings['video_protection_enabled'])) {
			return $video_info;
		}

		$signed_url = $this->get_signed_playback_url($lesson_id, $user_id, (array) $video_info);
		if (!is_wp_error($signed_url)) {
			// استبدال الرابط الصريح
			if ('html5' === ($video_info->source ?? '')) {
				$video_info->source_external_url = $signed_url;
				$video_info->source_video_id     = 0;
			} elseif ('external_url' === ($video_info->source ?? '')) {
				$video_info->source_external_url = $signed_url;
			}
		}

		return $video_info;
	}

	public function get_provider_id(): string {
		return 'local_private';
	}

	public function get_name(): string {
		return __('محرك البث المحلي المحمي (HTTP 206 Stream)', 'use-ilyes');
	}

	public function is_configured(): bool {
		return true;
	}
}
