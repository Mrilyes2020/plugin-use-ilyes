<?php
/**
 * مستودع بيانات الشهادات (Certificate Repository).
 *
 * يدير جدول قاعدة البيانات المخصص {prefix}use_ilyes_certificates
 * لإنشاء، استرجاع، توثيق، وسحب الشهادات الصادرة للطلاب.
 *
 * @package UseIlyes\Repositories
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

use UseIlyes\Contracts\CertificateRepositoryInterface;

defined('ABSPATH') || exit;

final class CertificateRepository implements CertificateRepositoryInterface {

	/**
	 * حالات الشهادة الممكنة.
	 */
	public const STATUS_ACTIVE     = 'active';
	public const STATUS_REVOKED    = 'revoked';
	public const STATUS_SUPERSEDED = 'superseded';

	/**
	 * أبجدية Crockford Base32 — بلا الأحرف الملتبسة I و L و O و U.
	 *
	 * مقصودة: رمز التحقق يُقرأ من ورقة مطبوعة ويُكتب يدوياً،
	 * وحذف الأحرف الملتبسة يقلّل أخطاء الإدخال بشكل ملحوظ.
	 *
	 * @since 1.5.0
	 */
	private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

	/**
	 * طول الجزء العشوائي من رقم الشهادة.
	 *
	 * 12 حرفاً × 5 بت = 60 بت من العشوائية (كان 32 بت قبل 1.5.0).
	 *
	 * @since 1.5.0
	 */
	private const CODE_LENGTH = 12;

	/**
	 * أقصى عدد محاولات إدراج عند تعارض رقم الشهادة.
	 *
	 * @since 1.5.0
	 */
	private const MAX_INSERT_ATTEMPTS = 5;

	/**
	 * مفتاح الخيار الذي يحفظ إصدار الترحيل المنفَّذ.
	 *
	 * @since 1.5.0
	 */
	private const OPTION_MIGRATION = 'use_ilyes_cert_migration';

	/**
	 * إصدار الترحيل الحالي.
	 *
	 * @since 1.5.0
	 */
	private const MIGRATION_VERSION = '1.5.0';

	/**
	 * اسم جدول الشهادات.
	 */
	private string $table_name;

	public function __construct() {
		$this->table_name = self::table_name();
	}

	/**
	 * اسم جدول الشهادات الكامل مع بادئة قاعدة البيانات.
	 *
	 * @since 1.5.0
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'use_ilyes_certificates';
	}

	/**
	 * إنشاء جدول الشهادات في قاعدة البيانات.
	 *
	 * ملاحظة حول active_key: قيمته "{student_id}:{course_id}" طالما الشهادة نشطة،
	 * و NULL عند سحبها. لأن MySQL يتجاهل القيم NULL في المفاتيح الفريدة، فإن
	 * UNIQUE KEY على هذا العمود يضمن وجود شهادة نشطة واحدة فقط لكل (طالب، دورة)
	 * مع السماح بعدد غير محدود من صفوف التاريخ المسحوبة — وهو ما كان قيد
	 * UNIQUE (student_id, course_id) المباشر سيمنعه.
	 *
	 * تحذير: dbDelta حسّاس للتنسيق — مسافتان في "PRIMARY KEY  (id)"،
	 * وكل حقل ومفتاح في سطر مستقل، واسم المفتاح مطابق لاسم العمود.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			certificate_number varchar(64) NOT NULL,
			student_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			instructor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			issued_at datetime NOT NULL,
			template varchar(50) NOT NULL DEFAULT 'classic',
			status varchar(20) NOT NULL DEFAULT 'active',
			meta_data longtext,
			revoked_at datetime DEFAULT NULL,
			revoked_by bigint(20) unsigned NOT NULL DEFAULT 0,
			revoke_reason varchar(255) NOT NULL DEFAULT '',
			active_key varchar(48) DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY certificate_number (certificate_number),
			UNIQUE KEY active_key (active_key),
			KEY student_id (student_id),
			KEY course_id (course_id),
			KEY instructor_id (instructor_id),
			KEY status (status),
			KEY issued_at (issued_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * ترحيل الشهادات القائمة لتعبئة active_key وتنظيف المكررات (v1.5.0).
	 *
	 * غير مُدمِّر: لا يُحذف أي صف. الشهادات النشطة المكررة لنفس (الطالب، الدورة)
	 * تُحوَّل إلى status='superseded' مع الاحتفاظ بأقدمها نشطة، فيبقى سجل التدقيق كاملاً.
	 *
	 * قابلة لإعادة النداء بأمان (idempotent) — تُعلّم نفسها كمكتملة عبر خيار.
	 *
	 * @since 1.5.0
	 */
	public static function migrate_active_keys(): void {
		global $wpdb;

		if (self::MIGRATION_VERSION === (string) get_option(self::OPTION_MIGRATION, '')) {
			return;
		}

		$table = self::table_name();

		// دفاع: لا تكتب شيئاً إن لم يُنشئ dbDelta العمود بعد.
		$has_column = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM information_schema.COLUMNS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = 'active_key'",
				$table
			)
		);

		if (1 !== $has_column) {
			// لا تُعلّم الترحيل كمكتمل — يُعاد في المحاولة القادمة.
			return;
		}

		// 1. تحويل الشهادات النشطة المكررة إلى superseded مع الاحتفاظ بأقدمها.
		$duplicates = $wpdb->get_results(
			"SELECT student_id, course_id, MIN(id) AS keep_id
			FROM {$table}
			WHERE status = '" . self::STATUS_ACTIVE . "'
			GROUP BY student_id, course_id
			HAVING COUNT(*) > 1",
			\ARRAY_A
		);

		foreach ($duplicates ?: [] as $duplicate) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table}
					SET status = %s, active_key = NULL
					WHERE student_id = %d AND course_id = %d AND status = %s AND id <> %d",
					self::STATUS_SUPERSEDED,
					(int) $duplicate['student_id'],
					(int) $duplicate['course_id'],
					self::STATUS_ACTIVE,
					(int) $duplicate['keep_id']
				)
			);
		}

		// 2. تعبئة active_key لكل شهادة نشطة (صف واحد لكل مجموعة الآن).
		$filled = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET active_key = CONCAT(student_id, ':', course_id)
				WHERE status = %s AND active_key IS NULL",
				self::STATUS_ACTIVE
			)
		);

		if (false === $filled) {
			// فشل غير متوقع — لا تُعلّم كمكتمل ليُعاد لاحقاً.
			return;
		}

		update_option(self::OPTION_MIGRATION, self::MIGRATION_VERSION, false);
	}

	/**
	 * بناء قيمة active_key لطالب في دورة.
	 *
	 * @since 1.5.0
	 */
	private static function build_active_key(int $student_id, int $course_id): string {
		return $student_id . ':' . $course_id;
	}

	/**
	 * إدراج شهادة جديدة.
	 *
	 * يفرّق بين سببي الفشل:
	 * - تعارض certificate_number → يولّد رقماً جديداً ويعيد المحاولة.
	 * - تعارض active_key → يرجع 0 فوراً (الطالب لديه شهادة نشطة أصلاً).
	 *
	 * @param array<string, mixed> $data
	 * @return int معرف الشهادة المنشأة أو 0 في حال الفشل
	 */
	public function insert(array $data): int {
		global $wpdb;

		$student_id = absint($data['student_id'] ?? 0);
		$course_id  = absint($data['course_id'] ?? 0);
		$status     = sanitize_key((string) ($data['status'] ?? self::STATUS_ACTIVE));

		$meta_json = isset($data['meta_data']) && is_array($data['meta_data'])
			? (string) wp_json_encode($data['meta_data'])
			: (string) ($data['meta_data'] ?? '{}');

		$row = [
			'certificate_number' => self::normalize_certificate_number(
				(string) ($data['certificate_number'] ?? self::generate_certificate_number())
			),
			'student_id'         => $student_id,
			'course_id'          => $course_id,
			'instructor_id'      => absint($data['instructor_id'] ?? 0),
			'issued_at'          => (string) ($data['issued_at'] ?? current_time('mysql', true)),
			'template'           => sanitize_key((string) ($data['template'] ?? 'classic')),
			'status'             => $status,
			'meta_data'          => $meta_json,
			'active_key'         => self::STATUS_ACTIVE === $status
				? self::build_active_key($student_id, $course_id)
				: null,
		];

		// الترتيب مطابق لترتيب مفاتيح $row أعلاه — wpdb يوزّع الصيغ بالموضع.
		$formats = ['%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s'];

		$suppress = $wpdb->suppress_errors(true);

		try {
			for ($attempt = 1; $attempt <= self::MAX_INSERT_ATTEMPTS; $attempt++) {
				if ($wpdb->insert($this->table_name, $row, $formats)) {
					return (int) $wpdb->insert_id;
				}

				$error = (string) $wpdb->last_error;

				// تعارض على active_key: شهادة نشطة موجودة أصلاً — إعادة المحاولة بلا جدوى.
				if (false !== stripos($error, 'active_key')) {
					return 0;
				}

				// تعارض على رقم الشهادة: ولّد رقماً جديداً وأعد المحاولة.
				if (false !== stripos($error, 'certificate_number') || false !== stripos($error, 'Duplicate entry')) {
					$row['certificate_number'] = self::generate_certificate_number();
					continue;
				}

				// خطأ آخر (جدول أو عمود مفقود) — لا جدوى من التكرار.
				return 0;
			}
		} finally {
			$wpdb->suppress_errors($suppress);
		}

		return 0;
	}

	/**
	 * جلب شهادة بواسطة معرف السجل (ID).
	 *
	 * @param int $id
	 * @return array<string, mixed>|null
	 */
	public function get_by_id(int $id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $id),
			\ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب شهادة بواسطة رقم التحقق الفريد (Certificate Number).
	 *
	 * يطبّع المُدخل أولاً ليتحمّل الحروف الصغيرة والمسافات والأحرف الملتبسة.
	 *
	 * @param string $number
	 * @return array<string, mixed>|null
	 */
	public function get_by_number(string $number): ?array {
		global $wpdb;

		$normalized = self::normalize_certificate_number($number);
		if ('' === $normalized) {
			return null;
		}

		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE certificate_number = %s", $normalized),
			\ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب الشهادة النشطة لطالب في دورة معينة.
	 *
	 * @param int $student_id
	 * @param int $course_id
	 * @return array<string, mixed>|null
	 */
	public function get_student_course_certificate(int $student_id, int $course_id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name}
				WHERE student_id = %d AND course_id = %d AND status = %s
				LIMIT 1",
				$student_id,
				$course_id,
				self::STATUS_ACTIVE
			),
			\ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب شهادات طالب معين.
	 *
	 * @param int    $student_id
	 * @param string $status الحالة المطلوبة، أو 'any' لكل الحالات.
	 * @return list<array<string, mixed>>
	 */
	public function get_by_student(int $student_id, string $status = self::STATUS_ACTIVE): array {
		global $wpdb;

		if ('any' === $status) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->table_name} WHERE student_id = %d ORDER BY issued_at DESC",
					$student_id
				),
				\ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->table_name}
					WHERE student_id = %d AND status = %s
					ORDER BY issued_at DESC",
					$student_id,
					sanitize_key($status)
				),
				\ARRAY_A
			);
		}

		return array_map([$this, 'format_row'], $rows ?: []);
	}

	/**
	 * استعلام وتصفية الشهادات مع الترقيم.
	 *
	 * @param array<string, mixed> $args
	 * @return array{items: list<array<string, mixed>>, total: int, total_pages: int}
	 */
	public function query(array $args = []): array {
		global $wpdb;

		$where_clauses = ['1=1'];
		$params        = [];

		if (!empty($args['student_id'])) {
			$where_clauses[] = 'student_id = %d';
			$params[] = absint($args['student_id']);
		}
		if (!empty($args['course_id'])) {
			$where_clauses[] = 'course_id = %d';
			$params[] = absint($args['course_id']);
		}
		if (!empty($args['status']) && 'any' !== $args['status']) {
			$where_clauses[] = 'status = %s';
			$params[] = sanitize_key((string) $args['status']);
		}
		if (!empty($args['search'])) {
			$search = '%' . $wpdb->esc_like(self::normalize_certificate_number((string) $args['search'])) . '%';
			$where_clauses[] = 'certificate_number LIKE %s';
			$params[] = $search;
		}

		$where_sql = implode(' AND ', $where_clauses);

		$count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}";
		$total = !empty($params)
			? (int) $wpdb->get_var($wpdb->prepare($count_sql, ...$params))
			: (int) $wpdb->get_var($count_sql);

		$per_page = max(1, absint($args['per_page'] ?? 20));
		$page     = max(1, absint($args['page'] ?? 1));
		$offset   = ($page - 1) * $per_page;

		$query_sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY issued_at DESC LIMIT %d OFFSET %d";
		$query_params = array_merge($params, [$per_page, $offset]);

		$rows = $wpdb->get_results(
			$wpdb->prepare($query_sql, ...$query_params),
			\ARRAY_A
		);

		return [
			'items'       => array_map([$this, 'format_row'], $rows ?: []),
			'total'       => $total,
			'total_pages' => (int) ceil($total / $per_page),
		];
	}

	/**
	 * سحب شهادة وإلغاء اعتمادها.
	 *
	 * تصفير active_key يُحرر (الطالب، الدورة) لإصدار شهادة نشطة جديدة،
	 * ويحفظ الصف كسجل تدقيق بدل حذفه.
	 *
	 * @since 1.5.0
	 *
	 * @param int    $id
	 * @param int    $revoked_by
	 * @param string $reason
	 * @return bool
	 */
	public function revoke(int $id, int $revoked_by, string $reason = ''): bool {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table_name,
			[
				'status'        => self::STATUS_REVOKED,
				'revoked_at'    => current_time('mysql', true),
				'revoked_by'    => absint($revoked_by),
				'revoke_reason' => sanitize_text_field($reason),
				'active_key'    => null,
			],
			['id' => $id],
			['%s', '%s', '%d', '%s', '%s'],
			['%d']
		);

		return false !== $updated && $updated > 0;
	}

	/**
	 * إعادة تنشيط شهادة مسحوبة.
	 *
	 * تفشل بأمان إذا كانت هناك شهادة نشطة أخرى لنفس (الطالب، الدورة) —
	 * يمنعها المفتاح الفريد على active_key.
	 *
	 * @since 1.5.0
	 *
	 * @param int $id
	 * @return bool
	 */
	public function restore(int $id): bool {
		global $wpdb;

		$certificate = $this->get_by_id($id);
		if (null === $certificate) {
			return false;
		}

		$suppress = $wpdb->suppress_errors(true);

		try {
			$updated = $wpdb->update(
				$this->table_name,
				[
					'status'        => self::STATUS_ACTIVE,
					'revoked_at'    => null,
					'revoked_by'    => 0,
					'revoke_reason' => '',
					'active_key'    => self::build_active_key(
						(int) $certificate['student_id'],
						(int) $certificate['course_id']
					),
				],
				['id' => $id],
				['%s', '%s', '%d', '%s', '%s'],
				['%d']
			);
		} finally {
			$wpdb->suppress_errors($suppress);
		}

		return false !== $updated && $updated > 0;
	}

	/**
	 * تحديث نمط عرض الشهادة.
	 *
	 * @since 1.5.0
	 *
	 * @param int    $id
	 * @param string $template
	 * @return bool
	 */
	public function update_template(int $id, string $template): bool {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table_name,
			['template' => sanitize_key($template)],
			['id' => $id],
			['%s'],
			['%d']
		);

		return false !== $updated;
	}

	/**
	 * توليد رقم شهادة فريد بتنسيق CERT-YYYYMM-XXXXXXXXXXXX.
	 *
	 * 12 حرفاً من أبجدية Crockford Base32 = 60 بت من العشوائية.
	 * random_int مدعومة بمولّد عشوائي آمن تشفيرياً، واستخدامها لكل حرف
	 * على حدة يتجنّب انحياز باقي القسمة (modulo bias).
	 */
	public static function generate_certificate_number(): string {
		$code = '';
		$max  = strlen(self::ALPHABET) - 1;

		for ($i = 0; $i < self::CODE_LENGTH; $i++) {
			$code .= self::ALPHABET[random_int(0, $max)];
		}

		return sprintf('CERT-%s-%s', gmdate('Ym'), $code);
	}

	/**
	 * تطبيع رقم شهادة قبل البحث عنه.
	 *
	 * يتحمّل الحروف الصغيرة، المسافات الزائدة، الشُرَط المتعددة، والأحرف
	 * الملتبسة عند الإدخال اليدوي من ورقة مطبوعة.
	 *
	 * متوافق رجعياً: الأرقام القديمة بصيغة hex تحتوي 0-9 و A-F فقط،
	 * فلا يمسّها طيّ الأحرف الملتبسة.
	 *
	 * @since 1.5.0
	 */
	public static function normalize_certificate_number(string $number): string {
		$normalized = strtoupper(trim($number));

		// المسافات والشرطات السفلية تُعامل كفواصل.
		$normalized = (string) preg_replace('/[\s_]+/', '-', $normalized);
		// حذف كل ما ليس حرفاً لاتينياً أو رقماً أو شرطة.
		$normalized = (string) preg_replace('/[^A-Z0-9\-]/', '', $normalized);
		// توحيد الشرطات المتعددة وإزالتها من الأطراف.
		$normalized = trim((string) preg_replace('/-+/', '-', $normalized), '-');

		// طيّ الأحرف الملتبسة على نمط Crockford Base32.
		return strtr($normalized, ['I' => '1', 'L' => '1', 'O' => '0', 'U' => 'V']);
	}

	/**
	 * تهيئة وتنسيق صف البيانات.
	 *
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private function format_row(array $row): array {
		$row['id']            = (int) ($row['id'] ?? 0);
		$row['student_id']    = (int) ($row['student_id'] ?? 0);
		$row['course_id']     = (int) ($row['course_id'] ?? 0);
		$row['instructor_id'] = (int) ($row['instructor_id'] ?? 0);
		$row['revoked_by']    = (int) ($row['revoked_by'] ?? 0);
		$row['status']        = (string) ($row['status'] ?? self::STATUS_ACTIVE);

		// فك JSON محصَّن: بيانات تالفة تُنتج مصفوفة فارغة، لا null.
		// السلوك السابق كان يولّد تحذير PHP 8 عند الوصول لمفتاح داخل null.
		$decoded = json_decode((string) ($row['meta_data'] ?? ''), true);
		$row['meta_data'] = is_array($decoded) ? $decoded : [];

		return $row;
	}
}
