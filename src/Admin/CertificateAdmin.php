<?php
/**
 * إدارة شاشة الشهادات في لوحة التحكم (Admin Certificates Management).
 *
 * تتولى:
 * 1. عرض جدول الشهادات الصادرة مع البحث والتصفية بالحالة والترقيم.
 * 2. سحب شهادة (إلغاء اعتمادها) مع تسجيل السبب والمنفّذ.
 * 3. إعادة تنشيط شهادة مسحوبة.
 *
 * قبل 1.5.0 كان عمود `status` معطّلاً تماماً — لا توجد أي دالة تكتب فيه ولا
 * واجهة تستخدمه، فالشهادة الصادرة بالخطأ لا يمكن سحبها أبداً.
 *
 * @package UseIlyes\Admin
 * @since   1.5.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin;

use UseIlyes\Contracts\CertificateRepositoryInterface;
use UseIlyes\Repositories\CertificateRepository;
use UseIlyes\Services\SecurityAuditService;

defined('ABSPATH') || exit;

final class CertificateAdmin {

	/**
	 * الصلاحية المطلوبة — نفس صلاحية صفحة الإعدادات.
	 */
	private const CAPABILITY = 'use_ilyes_manage_settings';

	/**
	 * معرّف صفحة الشهادات في القائمة.
	 */
	private const PAGE_SLUG = 'use-ilyes-certificates';

	/**
	 * عدد الصفوف في الصفحة.
	 */
	private const PER_PAGE = 20;

	private CertificateRepositoryInterface $repository;

	public function __construct(?CertificateRepositoryInterface $repository = null) {
		$this->repository = $repository ?? new CertificateRepository();
	}

	/**
	 * تسجيل إجراءات الـ Admin.
	 */
	public function register(): void {
		// الأولوية 11 لضمان وجود القائمة الأم التي يسجلها Plugin على 10.
		add_action('admin_menu', [$this, 'register_menu'], 11);
		add_action('admin_post_use_ilyes_revoke_certificate', [$this, 'handle_revoke_certificate']);
		add_action('admin_post_use_ilyes_restore_certificate', [$this, 'handle_restore_certificate']);
	}

	/**
	 * إضافة صفحة الشهادات تحت قائمة Use Ilyes.
	 */
	public function register_menu(): void {
		add_submenu_page(
			'use-ilyes',
			__('الشهادات', 'use-ilyes'),
			__('الشهادات', 'use-ilyes'),
			self::CAPABILITY,
			self::PAGE_SLUG,
			[$this, 'render_page']
		);
	}

	/**
	 * رابط صفحة الشهادات.
	 *
	 * @param array<string, string|int> $args
	 */
	public static function page_url(array $args = []): string {
		return add_query_arg(
			array_merge(['page' => self::PAGE_SLUG], $args),
			admin_url('admin.php')
		);
	}

	/**
	 * عرض الشاشة (القائمة أو شاشة تأكيد السحب).
	 */
	public function render_page(): void {
		$this->require_capability();

		$action = sanitize_key(wp_unslash((string) ($_GET['action'] ?? 'list')));

		if ('revoke' === $action) {
			$this->render_revoke_confirm();
			return;
		}

		$this->render_list();
	}

	/**
	 * عرض جدول الشهادات.
	 */
	private function render_list(): void {
		$page   = max(1, absint($_GET['paged'] ?? 1));
		$search = sanitize_text_field(wp_unslash((string) ($_GET['s'] ?? '')));
		$status = sanitize_key(wp_unslash((string) ($_GET['cert_status'] ?? '')));

		$results = $this->repository->query([
			'page'     => $page,
			'per_page' => self::PER_PAGE,
			'search'   => $search,
			'status'   => $status,
		]);

		require USE_ILYES_PATH . 'src/Admin/views/certificate-list.php';
	}

	/**
	 * عرض شاشة تأكيد سحب الشهادة.
	 *
	 * السحب إجراء غير قابل للتراجع تلقائياً ويُبطل شهادة معتمدة، فيمرّ
	 * بخطوة تأكيد صريحة تُظهر بيانات الشهادة وتطلب سبب السحب.
	 */
	private function render_revoke_confirm(): void {
		$id = absint($_GET['id'] ?? 0);

		$certificate = $id > 0 ? $this->repository->get_by_id($id) : null;

		if (null === $certificate) {
			wp_die(
				esc_html__('الشهادة المطلوبة غير موجودة.', 'use-ilyes'),
				esc_html__('شهادة غير موجودة', 'use-ilyes'),
				['response' => 404, 'back_link' => true]
			);
		}

		if (CertificateRepository::STATUS_ACTIVE !== $certificate['status']) {
			wp_die(
				esc_html__('هذه الشهادة غير نشطة، فلا يمكن سحبها.', 'use-ilyes'),
				esc_html__('إجراء غير ممكن', 'use-ilyes'),
				['back_link' => true]
			);
		}

		$details = $this->describe($certificate);

		require USE_ILYES_PATH . 'src/Admin/views/certificate-revoke.php';
	}

	/**
	 * معالجة سحب الشهادة.
	 */
	public function handle_revoke_certificate(): void {
		$id = absint($_POST['certificate_id'] ?? 0);

		check_admin_referer('use_ilyes_revoke_certificate_' . $id);
		$this->require_capability();

		$certificate = $id > 0 ? $this->repository->get_by_id($id) : null;

		if (null === $certificate) {
			$this->redirect_with_message('revoke_failed');
		}

		$reason  = sanitize_text_field(wp_unslash((string) ($_POST['revoke_reason'] ?? '')));
		$revoked = $this->repository->revoke($id, get_current_user_id(), $reason);

		if (!$revoked) {
			$this->redirect_with_message('revoke_failed');
		}

		$number = (string) $certificate['certificate_number'];

		SecurityAuditService::log_event('certificate_revoked', get_current_user_id(), [
			'message' => sprintf(
				/* translators: 1: Certificate number, 2: Reason */
				__('سحب الشهادة %1$s. السبب: %2$s', 'use-ilyes'),
				$number,
				'' !== $reason ? $reason : __('غير مذكور', 'use-ilyes')
			),
		]);

		do_action('use_ilyes_certificate_revoked', $id, $number);

		$this->redirect_with_message('revoked');
	}

	/**
	 * معالجة إعادة تنشيط شهادة مسحوبة.
	 */
	public function handle_restore_certificate(): void {
		$id = absint($_GET['id'] ?? 0);

		check_admin_referer('use_ilyes_restore_certificate_' . $id);
		$this->require_capability();

		$certificate = $id > 0 ? $this->repository->get_by_id($id) : null;

		if (null === $certificate) {
			$this->redirect_with_message('restore_failed');
		}

		// يفشل إذا كانت هناك شهادة نشطة أخرى لنفس (الطالب، الدورة) —
		// يمنعها المفتاح الفريد على active_key.
		if (!$this->repository->restore($id)) {
			$this->redirect_with_message('restore_conflict');
		}

		$number = (string) $certificate['certificate_number'];

		SecurityAuditService::log_event('certificate_restored', get_current_user_id(), [
			'message' => sprintf(
				/* translators: %s: Certificate number */
				__('إعادة تنشيط الشهادة %s.', 'use-ilyes'),
				$number
			),
		]);

		do_action('use_ilyes_certificate_restored', $id, $number);

		$this->redirect_with_message('restored');
	}

	/**
	 * بيانات معروضة عن شهادة (اسم الطالب وعنوان الدورة).
	 *
	 * تُقرأ من ووردبريس أولاً ثم من meta_data المحفوظة كنسخة احتياطية،
	 * فتبقى الشهادة مقروءة حتى بعد حذف المستخدم أو الدورة.
	 *
	 * عامة لأن قوالب العرض تناديها لكل صف.
	 *
	 * @param array<string, mixed> $certificate
	 * @return array{student_name: string, course_title: string}
	 */
	public function describe(array $certificate): array {
		$meta = is_array($certificate['meta_data'] ?? null) ? $certificate['meta_data'] : [];

		$student = get_userdata((int) $certificate['student_id']);
		$course  = get_post((int) $certificate['course_id']);

		return [
			'student_name' => $student
				? (string) $student->display_name
				: (string) ($meta['student_name'] ?? __('(مستخدم محذوف)', 'use-ilyes')),
			'course_title' => $course
				? (string) $course->post_title
				: (string) ($meta['course_title'] ?? __('(دورة محذوفة)', 'use-ilyes')),
		];
	}

	/**
	 * التحقق من الصلاحية.
	 */
	private function require_capability(): void {
		if (!current_user_can(self::CAPABILITY)) {
			wp_die(
				esc_html__('ليس لديك صلاحية لإدارة الشهادات.', 'use-ilyes'),
				esc_html__('صلاحية غير كافية', 'use-ilyes'),
				['response' => 403]
			);
		}
	}

	/**
	 * إعادة التوجيه لقائمة الشهادات برسالة، وإنهاء التنفيذ.
	 */
	private function redirect_with_message(string $message): void {
		wp_safe_redirect(self::page_url(['message' => $message]));
		exit;
	}

	/**
	 * تسميات حالات الشهادة.
	 *
	 * @return array<string, string>
	 */
	public static function status_labels(): array {
		return [
			CertificateRepository::STATUS_ACTIVE     => __('نشطة', 'use-ilyes'),
			CertificateRepository::STATUS_REVOKED    => __('مسحوبة', 'use-ilyes'),
			CertificateRepository::STATUS_SUPERSEDED => __('مُستبدلة', 'use-ilyes'),
		];
	}
}
