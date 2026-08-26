<?php
/**
 * خدمة إدارة وإصدار والتحقق من الشهادات (Certificate Service).
 *
 * تتولى:
 * 1. الاستماع لحدث إكمال الدورة في Tutor LMS وإصدار الشهادة تلقائياً.
 * 2. التحقق من صحة الشهادات برقم التحقق الفريد، مع تحديد معدّل يمنع التخمين الآلي.
 * 3. حقن تبويب "شهاداتي" في لوحة تحكم الطالب بـ Tutor LMS.
 * 4. توليد عرض الشهادة القابل للطباعة والتحميل.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Contracts\CertificateRepositoryInterface;
use UseIlyes\Repositories\CertificateRepository;

defined('ABSPATH') || exit;

final class CertificateService {

	/**
	 * حالات نتيجة البحث عن شهادة.
	 *
	 * @since 1.5.0
	 */
	public const STATE_VALID     = 'valid';
	public const STATE_REVOKED   = 'revoked';
	public const STATE_NOT_FOUND = 'not_found';
	public const STATE_THROTTLED = 'throttled';

	/**
	 * أنماط عرض الشهادة المتوفرة.
	 *
	 * @since 1.5.0
	 */
	private const DEFAULT_STYLES = ['classic', 'modern', 'elegant'];

	/**
	 * أقصى عدد محاولات تحقق فاشلة قبل الحجب.
	 *
	 * @since 1.5.0
	 */
	private const VERIFY_MAX_ATTEMPTS = 10;

	/**
	 * نافذة تحديد المعدّل بالثواني.
	 *
	 * @since 1.5.0
	 */
	private const VERIFY_WINDOW = 10 * MINUTE_IN_SECONDS;

	/**
	 * مدة كاش نتيجة التحقق بالثواني.
	 *
	 * @since 1.5.0
	 */
	private const CACHE_TTL = 5 * MINUTE_IN_SECONDS;

	private CertificateRepositoryInterface $repository;

	public function __construct(?CertificateRepositoryInterface $repository = null) {
		$this->repository = $repository ?? new CertificateRepository();
	}

	/**
	 * تسجيل hooks الشهادات.
	 */
	public function register(): void {
		// 1. الاستماع لحدث إكمال الدورة في Tutor LMS
		add_action('tutor_course_complete_after', [$this, 'handle_auto_course_completion'], 10, 2);

		// 2. إضافة تبويب "شهاداتي" في لوحة تحكم الطالب
		add_filter('tutor_dashboard_account_pages', [$this, 'add_student_certificate_tab']);
		add_action('tutor_load_dashboard_template_use_ilyes_certificates', [$this, 'render_dashboard_certificates_tab']);

		// 3. عرض وطباعة الشهادة عبر رابط مخصص
		add_action('init', [$this, 'handle_certificate_view_request']);

		// 4. تسجيل كود التحقق من الشهادات
		add_shortcode('use_ilyes_verify_certificate', [$this, 'render_verification_shortcode']);
		add_shortcode('use_ilyes_my_certificates', [$this, 'render_my_certificates_shortcode']);

		// 5. إبطال كاش التحقق عند تغيّر حالة الشهادة (يُطلقه CertificateAdmin)
		add_action('use_ilyes_certificate_revoked', [$this, 'handle_certificate_status_change'], 10, 2);
		add_action('use_ilyes_certificate_restored', [$this, 'handle_certificate_status_change'], 10, 2);
	}

	/**
	 * إصدار شهادة تلقائياً عند إكمال الطالب للدورة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 */
	public function handle_auto_course_completion(int $course_id, int $user_id): void {
		if ($course_id <= 0 || $user_id <= 0) {
			return;
		}

		// مسار سريع: تجنّب محاولة إدراج فاشلة. القيد الفريد في قاعدة
		// البيانات هو الضمان الفعلي ضد التسابق (race condition).
		$existing = $this->repository->get_student_course_certificate($user_id, $course_id);
		if (null !== $existing) {
			return;
		}

		$this->issue_certificate($user_id, $course_id);
	}

	/**
	 * إصدار شهادة لطالب في دورة محددة.
	 *
	 * لا يُطلق الحدث `use_ilyes_certificate_issued` إلا بعد إدراج مؤكد في
	 * قاعدة البيانات — قبل 1.5.0 كان يُطلق حتى عند الفشل، فتُرسل رسائل بريد
	 * وويب هوك عن شهادة معرّفها 0 لا وجود لها.
	 *
	 * @since 1.5.0 يرجع null عند الفشل بدل مصفوفة بمعرّف 0.
	 *
	 * @param int                  $student_id
	 * @param int                  $course_id
	 * @param array<string, mixed> $meta
	 * @return array<string, mixed>|null الشهادة الصادرة، أو القائمة إن وُجدت، أو null عند الفشل.
	 */
	public function issue_certificate(int $student_id, int $course_id, array $meta = []): ?array {
		$course = get_post($course_id);
		$instructor_id = $course ? (int) $course->post_author : 0;

		$student = get_userdata($student_id);
		$student_name = $student ? $student->display_name : __('طالب', 'use-ilyes');
		$course_title = $course ? $course->post_title : __('دورة تدريبية', 'use-ilyes');

		$issued_at = current_time('mysql', true);

		$certificate_data = [
			'certificate_number' => CertificateRepository::generate_certificate_number(),
			'student_id'         => $student_id,
			'course_id'          => $course_id,
			'instructor_id'      => $instructor_id,
			'issued_at'          => $issued_at,
			'template'           => 'classic',
			'status'             => CertificateRepository::STATUS_ACTIVE,
			'meta_data'          => array_merge([
				'student_name'    => $student_name,
				'course_title'    => $course_title,
				// مشتق من طابع GMT نفسه، لا من current_time المحلي، حتى لا
				// يختلف تاريخ الإتمام عن تاريخ الإصدار بيوم كامل.
				'completion_date' => self::format_issued_date($issued_at, 'Y-m-d'),
			], $meta),
		];

		$id = $this->repository->insert($certificate_data);

		if ($id <= 0) {
			// السبب الأغلب: شهادة نشطة موجودة أصلاً (منعها القيد الفريد).
			$existing = $this->repository->get_student_course_certificate($student_id, $course_id);
			if (null !== $existing) {
				return $existing;
			}

			SecurityAuditService::log_event('certificate_issue_failed', $student_id, [
				'message' => sprintf(
					/* translators: 1: Course ID, 2: Student ID */
					__('فشل إصدار شهادة للدورة %1$d والطالب %2$d.', 'use-ilyes'),
					$course_id,
					$student_id
				),
			]);

			return null;
		}

		$certificate_data['id'] = $id;

		do_action('use_ilyes_certificate_issued', $id, $student_id, $course_id);

		return $certificate_data;
	}

	/**
	 * البحث عن شهادة مع تمييز صريح بين «غير موجودة» و«مسحوبة».
	 *
	 * verify_certificate() ترجع null للحالتين، فلا يستطيع المستخدم التمييز
	 * بين رمز خاطئ وشهادة سُحبت — وهما رسالتان مختلفتان تماماً في نظام موثوقية.
	 *
	 * @since 1.5.0
	 *
	 * @param string $certificate_number
	 * @return array{state: string, certificate: array<string, mixed>|null}
	 */
	public function lookup_certificate(string $certificate_number): array {
		$number = CertificateRepository::normalize_certificate_number($certificate_number);

		if ('' === $number) {
			return ['state' => self::STATE_NOT_FOUND, 'certificate' => null];
		}

		if ($this->is_verify_throttled()) {
			return ['state' => self::STATE_THROTTLED, 'certificate' => null];
		}

		$cache_key = self::cache_key($number);
		$cached    = get_transient($cache_key);
		if (is_array($cached) && isset($cached['state'])) {
			return $cached;
		}

		$cert = $this->repository->get_by_number($number);

		if (null === $cert) {
			// المحاولات الفاشلة فقط تُحتسب، حتى لا يُحجب من يفتح شهادته الصحيحة مراراً.
			$this->record_failed_verification();
			return ['state' => self::STATE_NOT_FOUND, 'certificate' => null];
		}

		$state = CertificateRepository::STATUS_ACTIVE === $cert['status']
			? self::STATE_VALID
			: self::STATE_REVOKED;

		$result = ['state' => $state, 'certificate' => $this->to_public_array($cert)];

		set_transient($cache_key, $result, self::CACHE_TTL);

		return $result;
	}

	/**
	 * التحقق من شهادة بواسطة رقمها الفريد.
	 *
	 * يبقى التعاقد كما هو (غير فارغة للنشطة فقط) حفاظاً على التوافق،
	 * لكن القيمة المرجعة أصبحت إسقاطاً للحقول العامة لا صف قاعدة البيانات كاملاً.
	 *
	 * @param string $certificate_number
	 * @return array<string, mixed>|null
	 */
	public function verify_certificate(string $certificate_number): ?array {
		$result = $this->lookup_certificate($certificate_number);

		return self::STATE_VALID === $result['state'] ? $result['certificate'] : null;
	}

	/**
	 * إسقاط الحقول العامة للشهادة.
	 *
	 * قبل 1.5.0 كان صف قاعدة البيانات يُرجَع كاملاً، بما فيه instructor_id
	 * وكل meta_data — فأي درجات أو ملاحظات مُرّرت عند الإصدار تُعرض علناً
	 * على صفحة التحقق.
	 *
	 * @since 1.5.0
	 *
	 * @param array<string, mixed> $cert
	 * @return array<string, mixed>
	 */
	private function to_public_array(array $cert): array {
		$student = get_userdata((int) $cert['student_id']);
		$course  = get_post((int) $cert['course_id']);

		$meta = is_array($cert['meta_data'] ?? null) ? $cert['meta_data'] : [];

		$public = [
			'id'                 => (int) ($cert['id'] ?? 0),
			'certificate_number' => (string) ($cert['certificate_number'] ?? ''),
			'student_id'         => (int) ($cert['student_id'] ?? 0),
			'course_id'          => (int) ($cert['course_id'] ?? 0),
			'status'             => (string) ($cert['status'] ?? CertificateRepository::STATUS_ACTIVE),
			'template'           => (string) ($cert['template'] ?? 'classic'),
			'issued_at'          => (string) ($cert['issued_at'] ?? ''),
			'issued_date'        => self::format_issued_date((string) ($cert['issued_at'] ?? '')),
			'revoked_at'         => $cert['revoked_at'] ?? null,
			'revoked_date'       => empty($cert['revoked_at'])
				? ''
				: self::format_issued_date((string) $cert['revoked_at']),
			'student_name'       => $student ? $student->display_name : (string) ($meta['student_name'] ?? ''),
			'course_title'       => $course ? $course->post_title : (string) ($meta['course_title'] ?? ''),
			'verification_url'   => self::get_verification_url((string) ($cert['certificate_number'] ?? '')),
			'view_url'           => self::get_certificate_view_url((string) ($cert['certificate_number'] ?? '')),
		];

		return (array) apply_filters('use_ilyes_certificate_public_data', $public, $cert);
	}

	/**
	 * تنسيق تاريخ محفوظ بتوقيت GMT إلى توقيت الموقع.
	 *
	 * الخطأ المُصلَح: `wp_date($f, strtotime($gmt))` يُطبّق إزاحة المنطقة الزمنية
	 * مرتين — مرة عند تفسير النص كتوقيت محلي، ومرة في wp_date نفسها. شهادة
	 * صادرة الساعة 10 مساءً تظهر بتاريخ اليوم التالي. إضافة ' UTC' هي الإصلاح.
	 *
	 * (get_date_from_gmt يحل التوقيت لكنه لا يُعرّب أسماء الأشهر، ولذلك نحتاج
	 * wp_date فوق طابع زمني مصحّح.)
	 *
	 * @since 1.5.0
	 *
	 * @param string $issued_at_gmt تاريخ MySQL بتوقيت GMT.
	 * @param string $format        صيغة التاريخ.
	 */
	public static function format_issued_date(string $issued_at_gmt, string $format = 'Y-m-d'): string {
		$issued_at_gmt = trim($issued_at_gmt);

		if ('' === $issued_at_gmt || '0000-00-00 00:00:00' === $issued_at_gmt) {
			return '';
		}

		$timestamp = strtotime($issued_at_gmt . ' UTC');

		return false === $timestamp ? '' : (string) wp_date($format, $timestamp);
	}

	/**
	 * أنماط عرض الشهادة المسموحة.
	 *
	 * @since 1.5.0
	 *
	 * @return list<string>
	 */
	public static function get_styles(): array {
		$styles = (array) apply_filters('use_ilyes_certificate_styles', self::DEFAULT_STYLES);
		$styles = array_values(array_filter(array_map('sanitize_key', $styles)));

		return $styles ?: self::DEFAULT_STYLES;
	}

	/**
	 * إضافة تبويب "شهاداتي" إلى لوحة تحكم الطالب في Tutor LMS.
	 *
	 * @param array<string, array<string, mixed>> $pages
	 * @return array<string, array<string, mixed>>
	 */
	public function add_student_certificate_tab(array $pages): array {
		$pages['use_ilyes_certificates'] = [
			'title'    => __('شهاداتي', 'use-ilyes'),
			'auth_cap' => 'read',
			'icon'     => 'tutor-icon-award',
		];
		return $pages;
	}

	/**
	 * عرض محتوى تبويب "شهاداتي" داخل لوحة تحكم الطالب.
	 */
	public function render_dashboard_certificates_tab(): void {
		$student_id = get_current_user_id();
		$certificates = $this->get_visible_student_certificates($student_id);

		require USE_ILYES_PATH . 'templates/student-certificates-tab.php';
	}

	/**
	 * شهادات الطالب التي يجدر عرضها له.
	 *
	 * تُعرض المسحوبة موسومة بوضوح — إخفاؤها يجعل الشهادة تختفي بلا تفسير.
	 * أما صفوف superseded (ناتجة عن ترحيل المكررات في 1.5.0) فهي ضجيج
	 * لا معنى له للطالب، وتُستثنى.
	 *
	 * @since 1.5.0
	 *
	 * @return list<array<string, mixed>>
	 */
	private function get_visible_student_certificates(int $student_id): array {
		$certificates = $this->repository->get_by_student($student_id, 'any');

		return array_values(array_filter(
			$certificates,
			static fn (array $cert): bool =>
				CertificateRepository::STATUS_SUPERSEDED !== ($cert['status'] ?? '')
		));
	}

	/**
	 * معالجة طلب عرض الشهادة وطباعتها بصيغة قابلة للتحميل.
	 */
	public function handle_certificate_view_request(): void {
		$action = isset($_GET['use_ilyes_action'])
			? sanitize_key(wp_unslash((string) $_GET['use_ilyes_action']))
			: '';

		if ('view_certificate' !== $action) {
			return;
		}

		// صفحة الشهادة تحمل اسم طالب حقيقياً — لا تُخزَّن في كاش ولا تُفهرَس.
		nocache_headers();
		header('X-Robots-Tag: noindex, nofollow, noarchive', true);

		$cert_num = sanitize_text_field(wp_unslash((string) ($_GET['cert_num'] ?? '')));

		if ('' === $cert_num) {
			$this->die_with_status(
				__('رقم الشهادة مطلوب.', 'use-ilyes'),
				__('طلب غير مكتمل', 'use-ilyes'),
				400
			);
		}

		$result      = $this->lookup_certificate($cert_num);
		$certificate = $result['certificate'];

		switch ($result['state']) {
			case self::STATE_VALID:
				break;

			case self::STATE_REVOKED:
				$this->die_with_status(
					__('هذه الشهادة تم سحبها وإلغاء اعتمادها، ولم تعد صالحة.', 'use-ilyes'),
					__('شهادة مسحوبة', 'use-ilyes'),
					410
				);
				break;

			case self::STATE_THROTTLED:
				$this->die_with_status(
					__('عدد محاولات كبير في وقت قصير. يرجى المحاولة بعد قليل.', 'use-ilyes'),
					__('محاولات كثيرة', 'use-ilyes'),
					429
				);
				break;

			default:
				$this->die_with_status(
					__('عذراً، هذه الشهادة غير صالحة أو لم يتم العثور عليها.', 'use-ilyes'),
					__('شهادة غير موجودة', 'use-ilyes'),
					404
				);
		}

		/** @var array<string, mixed> $certificate */
		if (!is_array($certificate)) {
			return;
		}

		$active_style  = $this->resolve_certificate_style($certificate);
		$style_options = $this->get_style_options($certificate, $active_style);

		require USE_ILYES_PATH . 'templates/certificate-printable.php';
		exit;
	}

	/**
	 * إنهاء الطلب برمز حالة HTTP صحيح.
	 *
	 * قبل 1.5.0 كانت الشهادة غير الموجودة تُرجع HTTP 200، فتعتبرها الأدوات
	 * الآلية ومحركات البحث صفحة صالحة.
	 *
	 * @since 1.5.0
	 */
	private function die_with_status(string $message, string $title, int $status): void {
		wp_die(
			esc_html($message),
			esc_html($title),
			['response' => $status, 'back_link' => true]
		);
	}

	/**
	 * تحديد النمط المعروض، وحفظه إن كان الطلب موقّعاً ومصرّحاً به.
	 *
	 * بدون nonce صحيح وملكية للشهادة يبقى `?style=` معاينة مؤقتة فقط.
	 *
	 * @since 1.5.0
	 *
	 * @param array<string, mixed> $certificate
	 */
	private function resolve_certificate_style(array $certificate): string {
		$styles   = self::get_styles();
		$fallback = in_array((string) $certificate['template'], $styles, true)
			? (string) $certificate['template']
			: (string) $styles[0];

		$requested = isset($_GET['style']) ? sanitize_key(wp_unslash((string) $_GET['style'])) : '';

		if ('' === $requested || !in_array($requested, $styles, true)) {
			return $fallback;
		}

		$nonce = isset($_GET['_wpnonce'])
			? sanitize_text_field(wp_unslash((string) $_GET['_wpnonce']))
			: '';

		$owns_certificate = get_current_user_id() === (int) $certificate['student_id'];
		$can_persist      = $owns_certificate || current_user_can('use_ilyes_manage_settings');

		if ($can_persist && wp_verify_nonce($nonce, 'use_ilyes_cert_style_' . (int) $certificate['id'])) {
			$this->repository->update_template((int) $certificate['id'], $requested);
			self::flush_verification_cache((string) $certificate['certificate_number']);
		}

		return $requested;
	}

	/**
	 * بناء روابط مبدّل الأنماط.
	 *
	 * تُبنى من رابط الشهادة القانوني لا من REQUEST_URI، فلا يُعاد أي مُدخل
	 * من المستخدم إلى الصفحة.
	 *
	 * @since 1.5.0
	 *
	 * @param array<string, mixed> $certificate
	 * @return list<array{slug: string, label: string, url: string, active: bool}>
	 */
	private function get_style_options(array $certificate, string $active): array {
		$labels = [
			'classic' => __('كلاسيكي', 'use-ilyes'),
			'modern'  => __('عصري', 'use-ilyes'),
			'elegant' => __('ملكي ذهبي', 'use-ilyes'),
		];

		$base    = self::get_certificate_view_url((string) $certificate['certificate_number']);
		$action  = 'use_ilyes_cert_style_' . (int) $certificate['id'];
		$options = [];

		foreach (self::get_styles() as $style) {
			$options[] = [
				'slug'   => $style,
				'label'  => $labels[$style] ?? ucfirst($style),
				'url'    => wp_nonce_url(add_query_arg('style', $style, $base), $action),
				'active' => $style === $active,
			];
		}

		return $options;
	}

	/**
	 * عرض نموذج الكود القصير للتحقق من صحة الشهادة [use_ilyes_verify_certificate].
	 */
	public function render_verification_shortcode(): string {
		$cert_num = sanitize_text_field(wp_unslash((string) ($_GET['cert_code'] ?? '')));
		$lookup   = ['state' => self::STATE_NOT_FOUND, 'certificate' => null];

		if ('' !== $cert_num) {
			$lookup = $this->lookup_certificate($cert_num);
		}

		$state = $lookup['state'];
		// متوافق مع أي قالب مخصص يعتمد على $result.
		$result = self::STATE_VALID === $state ? $lookup['certificate'] : null;
		$certificate = $lookup['certificate'];

		ob_start();
		require USE_ILYES_PATH . 'templates/certificate-verification-form.php';
		return ob_get_clean() ?: '';
	}

	/**
	 * عرض كود استعراض شهادات الطالب المسجل [use_ilyes_my_certificates].
	 */
	public function render_my_certificates_shortcode(): string {
		if (!is_user_logged_in()) {
			return '<div class="use-ilyes-notice info"><p>' . esc_html__('يرجى تسجيل الدخول لمشاهدة شهاداتك.', 'use-ilyes') . '</p></div>';
		}

		$student_id   = get_current_user_id();
		$certificates = $this->get_visible_student_certificates($student_id);

		ob_start();
		require USE_ILYES_PATH . 'templates/student-certificates-tab.php';
		return ob_get_clean() ?: '';
	}

	/**
	 * إبطال كاش التحقق عند سحب شهادة أو إعادة تنشيطها.
	 *
	 * @since 1.5.0
	 *
	 * @param int    $certificate_id
	 * @param string $certificate_number
	 */
	public function handle_certificate_status_change(int $certificate_id, string $certificate_number): void {
		self::flush_verification_cache($certificate_number);
	}

	/**
	 * حذف نتيجة التحقق المخزّنة لرقم شهادة.
	 *
	 * @since 1.5.0
	 */
	public static function flush_verification_cache(string $certificate_number): void {
		$number = CertificateRepository::normalize_certificate_number($certificate_number);

		if ('' !== $number) {
			delete_transient(self::cache_key($number));
		}
	}

	/**
	 * مفتاح كاش نتيجة التحقق.
	 *
	 * @since 1.5.0
	 */
	private static function cache_key(string $normalized_number): string {
		return 'use_ilyes_cert_v_' . md5($normalized_number);
	}

	/**
	 * الحد الأقصى للمحاولات الفاشلة، قابل للتعديل.
	 *
	 * @since 1.5.0
	 */
	private function verify_max_attempts(): int {
		return max(1, (int) apply_filters(
			'use_ilyes_certificate_verify_max_attempts',
			self::VERIFY_MAX_ATTEMPTS
		));
	}

	/**
	 * مفتاح عدّاد تحديد المعدّل، مرتبط بعنوان IP الطالب.
	 *
	 * @since 1.5.0
	 */
	private function verify_throttle_key(): string {
		$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
		return 'use_ilyes_cert_rl_' . md5($ip);
	}

	/**
	 * هل تجاوز هذا العنوان حد المحاولات الفاشلة؟
	 *
	 * @since 1.5.0
	 */
	private function is_verify_throttled(): bool {
		return (int) get_transient($this->verify_throttle_key()) >= $this->verify_max_attempts();
	}

	/**
	 * احتساب محاولة تحقق فاشلة.
	 *
	 * بدون هذا العدّاد تصبح صفحة التحقق العامة واجهة لحصاد أسماء الطلاب
	 * وعناوين دوراتهم بالتخمين الآلي.
	 *
	 * @since 1.5.0
	 */
	private function record_failed_verification(): void {
		$key      = $this->verify_throttle_key();
		$attempts = (int) get_transient($key) + 1;
		$max      = $this->verify_max_attempts();

		set_transient($key, $attempts, self::VERIFY_WINDOW);

		// يُسجَّل عند بلوغ الحد فقط، لا مع كل محاولة بعده، حتى لا يُغرق السجل.
		if ($attempts === $max) {
			SecurityAuditService::log_event('certificate_verify_throttled', get_current_user_id(), [
				'message' => sprintf(
					/* translators: %d: Number of failed attempts */
					__('تجاوز حد محاولات التحقق من الشهادات (%d محاولة فاشلة).', 'use-ilyes'),
					$attempts
				),
			]);
		}
	}

	/**
	 * رابط عرض الشهادة للطباعة.
	 */
	public static function get_certificate_view_url(string $certificate_number): string {
		return add_query_arg([
			'use_ilyes_action' => 'view_certificate',
			'cert_num'         => rawurlencode($certificate_number),
		], home_url('/'));
	}

	/**
	 * رابط التحقق من صحة الشهادة.
	 */
	public static function get_verification_url(string $certificate_number): string {
		return add_query_arg([
			'cert_code' => rawurlencode($certificate_number),
		], home_url('/verify-certificate/'));
	}
}
