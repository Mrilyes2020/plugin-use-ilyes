<?php
/**
 * اختبارات نظام الشهادات والتحقق (Certificates Unit Test Suite).
 *
 * @package UseIlyes\Tests
 * @since   1.0.0
 */

declare(strict_types=1);

if (!defined('ARRAY_A')) {
	define('ARRAY_A', 'ARRAY_A');
}
if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}
if (!defined('MINUTE_IN_SECONDS')) {
	define('MINUTE_IN_SECONDS', 60);
}
if (!defined('HOUR_IN_SECONDS')) {
	define('HOUR_IN_SECONDS', 3600);
}
if (!defined('DAY_IN_SECONDS')) {
	define('DAY_IN_SECONDS', 86400);
}
if (!defined('USE_ILYES_PATH')) {
	define('USE_ILYES_PATH', dirname(__DIR__) . '/');
}

date_default_timezone_set('UTC');

// تخزين عام للحالة والمحاكاة
$GLOBALS['transients']    = [];
$GLOBALS['options']       = [];
$GLOBALS['fired_actions'] = [];

// محاكاة دوال WordPress الأساسية
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) { return trim(strip_tags((string)$str)); }
}
if (!function_exists('sanitize_key')) {
	function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/i', '', (string)$key); }
}
if (!function_exists('sanitize_email')) {
	function sanitize_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL) ? (string)$email : ''; }
}
if (!function_exists('wp_unslash')) {
	function wp_unslash($val) { return is_string($val) ? stripslashes($val) : $val; }
}
if (!function_exists('absint')) {
	function absint($val) { return abs((int)$val); }
}
if (!function_exists('wp_json_encode')) {
	function wp_json_encode($data) { return json_encode($data); }
}
if (!function_exists('current_time')) {
	function current_time($type, $gmt = false) {
		return gmdate('Y-m-d H:i:s');
	}
}
if (!function_exists('wp_date')) {
	function wp_date($format, $timestamp) {
		return gmdate($format, (int)$timestamp);
	}
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') { return $text; }
}
if (!function_exists('esc_html')) {
	function esc_html($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_attr')) {
	function esc_attr($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_url')) {
	function esc_url($url) { return filter_var($url, FILTER_SANITIZE_URL) ?: (string)$url; }
}
if (!function_exists('esc_html__')) {
	function esc_html__($text, $domain = 'default') { return $text; }
}
if (!function_exists('esc_html_e')) {
	function esc_html_e($text, $domain = 'default') { echo esc_html($text); }
}
if (!function_exists('add_query_arg')) {
	function add_query_arg($args, $url) { return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($args); }
}
if (!function_exists('home_url')) {
	function home_url($path = '/') { return 'http://localhost/hallal' . $path; }
}
if (!function_exists('get_userdata')) {
	function get_userdata($id) {
		return (object) [
			'ID'           => $id,
			'display_name' => 'أحمد محمد',
			'user_login'   => 'ahmed',
			'user_email'   => 'ahmed@example.com',
		];
	}
}
if (!function_exists('get_post')) {
	function get_post($id) {
		return (object) [
			'ID'          => $id,
			'post_title'  => 'دورة بايثون المتقدمة',
			'post_author' => 1,
		];
	}
}
if (!function_exists('get_current_user_id')) {
	function get_current_user_id() { return 0; }
}
if (!function_exists('current_user_can')) {
	function current_user_can($cap) { return false; }
}
if (!function_exists('get_option')) {
	function get_option($name, $default = false) { return $GLOBALS['options'][$name] ?? $default; }
}
if (!function_exists('update_option')) {
	function update_option($name, $value, $autoload = null) { $GLOBALS['options'][$name] = $value; return true; }
}
if (!function_exists('get_transient')) {
	function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
}
if (!function_exists('set_transient')) {
	function set_transient($key, $value, $expiration = 0) { $GLOBALS['transients'][$key] = $value; return true; }
}
if (!function_exists('delete_transient')) {
	function delete_transient($key) { unset($GLOBALS['transients'][$key]); return true; }
}
if (!function_exists('apply_filters')) {
	function apply_filters($tag, $value, ...$args) { return $value; }
}
if (!function_exists('add_action')) {
	function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {}
}
if (!function_exists('add_filter')) {
	function add_filter($tag, $callback, $priority = 10, $accepted_args = 1) {}
}
if (!function_exists('add_shortcode')) {
	function add_shortcode($tag, $callback) {}
}
if (!function_exists('do_action')) {
	function do_action($tag, ...$args) {
		$GLOBALS['fired_actions'][] = ['tag' => $tag, 'args' => $args];
	}
}
if (!function_exists('number_format_i18n')) {
	function number_format_i18n($number, $decimals = 0) { return number_format((float)$number, $decimals); }
}

// محاكاة MockWPDB_Cert الموسعة
class MockWPDB_Cert {
	public string $prefix = 'wp_';
	public array $rows = [];
	public int $insert_id = 0;
	public string $last_error = '';
	public bool $suppress = false;
	public bool $fail_next_insert = false;
	public string $fail_error = '';

	public function suppress_errors($suppress = true): bool {
		$prev = $this->suppress;
		$this->suppress = (bool) $suppress;
		return $prev;
	}

	public function insert($table, $data, $format = null) {
		if ($this->fail_next_insert) {
			$this->last_error = $this->fail_error;
			$this->fail_next_insert = false;
			return false;
		}

		$this->insert_id++;
		$data['id'] = $this->insert_id;
		$this->rows[$this->insert_id] = $data;
		$this->last_error = '';
		return 1;
	}

	public function update($table, $data, $where, $format = null, $where_format = null) {
		$id = (int) ($where['id'] ?? 0);
		if ($id > 0 && isset($this->rows[$id])) {
			$this->rows[$id] = array_merge($this->rows[$id], $data);
			return 1;
		}
		return 0;
	}

	public function get_row($query, $output = ARRAY_A) {
		foreach ($this->rows as $r) {
			// فحص شرط status عند وجوده في الاستعلام
			if (preg_match("/\bstatus\s*=\s*'([^']+)'/i", $query, $m)) {
				if (($r['status'] ?? '') !== $m[1]) {
					continue;
				}
			}

			// فحص certificate_number
			if (preg_match("/\bcertificate_number\s*=\s*'([^']+)'/i", $query, $m)) {
				if (($r['certificate_number'] ?? '') === $m[1]) {
					return $r;
				}
				continue;
			}

			// فحص id بدقة مع حدود الكلمة \b
			if (preg_match("/\bid\s*=\s*(\d+)/i", $query, $m)) {
				if ((int) ($r['id'] ?? 0) === (int) $m[1]) {
					return $r;
				}
				continue;
			}

			// فحص student_id و course_id
			if (preg_match("/\bstudent_id\s*=\s*(\d+)/i", $query, $m1) && preg_match("/\bcourse_id\s*=\s*(\d+)/i", $query, $m2)) {
				if ((int) ($r['student_id'] ?? 0) === (int) $m1[1] && (int) ($r['course_id'] ?? 0) === (int) $m2[1]) {
					return $r;
				}
				continue;
			}
		}
		return null;
	}

	public function get_var($query) {
		if (stripos($query, 'COUNT(*)') !== false) {
			$count = 0;
			foreach ($this->rows as $r) {
				if (preg_match("/\bstatus\s*=\s*'([^']+)'/i", $query, $m)) {
					if (($r['status'] ?? '') !== $m[1]) {
						continue;
					}
				}
				if (preg_match("/\bstudent_id\s*=\s*(\d+)/i", $query, $m)) {
					if ((int) ($r['student_id'] ?? 0) !== (int) $m[1]) {
						continue;
					}
				}
				if (preg_match("/\bcourse_id\s*=\s*(\d+)/i", $query, $m)) {
					if ((int) ($r['course_id'] ?? 0) !== (int) $m[1]) {
						continue;
					}
				}
				$count++;
			}
			return $count;
		}

		$row = $this->get_row($query);
		return $row ? reset($row) : null;
	}

	public function get_results($query, $output = ARRAY_A) {
		$results = [];
		foreach ($this->rows as $r) {
			if (preg_match("/\bstatus\s*=\s*'([^']+)'/i", $query, $m)) {
				if (($r['status'] ?? '') !== $m[1]) {
					continue;
				}
			}
			if (preg_match("/\bstudent_id\s*=\s*(\d+)/i", $query, $m)) {
				if ((int) ($r['student_id'] ?? 0) !== (int) $m[1]) {
					continue;
				}
			}
			if (preg_match("/\bcourse_id\s*=\s*(\d+)/i", $query, $m)) {
				if ((int) ($r['course_id'] ?? 0) !== (int) $m[1]) {
					continue;
				}
			}
			$results[] = $r;
		}
		return $results;
	}

	public function prepare($query, ...$args) {
		if (empty($args)) {
			return $query;
		}
		if (is_array($args[0]) && count($args) === 1) {
			$args = $args[0];
		}
		$escaped_args = [];
		foreach ($args as $arg) {
			if (is_int($arg) || is_float($arg)) {
				$escaped_args[] = $arg;
			} else {
				$escaped_args[] = addslashes((string)$arg);
			}
		}
		return vsprintf(str_replace(['%d', '%s', '%f'], ['%d', "'%s'", '%f'], $query), $escaped_args);
	}

	public function esc_like($text): string {
		return addcslashes((string)$text, '_%\\');
	}
}

global $wpdb;
$wpdb = new MockWPDB_Cert();

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Repositories\CertificateRepository;
use UseIlyes\Services\CertificateService;

echo "=== بدء اختبارات نظام الشهادات الشاملة (Certificates Engine Test Suite) ===" . PHP_EOL . PHP_EOL;

$tests_passed = 0;
$total_tests  = 0;

function run_test(string $name, callable $callback): void {
	global $tests_passed, $total_tests;
	$total_tests++;
	try {
		$result = $callback();
		if ($result) {
			echo "✅ PASS: {$name}" . PHP_EOL;
			$tests_passed++;
		} else {
			echo "❌ FAIL: {$name}" . PHP_EOL;
		}
	} catch (\Throwable $e) {
		echo "❌ ERROR in {$name}: " . $e->getMessage() . PHP_EOL;
	}
}

// -----------------------------------------------------------------------------
// الاختبارات القائمة (المحدّثة وفق التعاقد الجديد)
// -----------------------------------------------------------------------------

// اختبار 1: توليد رقم شهادة فريد بتنسيق CERT-YYYYMM-XXXXX
run_test('توليد رقم شهادة فريد بتنسيق CERT-YYYYMM-XXXXX', function () {
	$num = CertificateRepository::generate_certificate_number();
	return str_starts_with($num, 'CERT-') && strlen($num) >= 15;
});

// اختبار 2: إصدار شهادة لطالب
run_test('إصدار شهادة وحفظها في قاعدة البيانات', function () {
	$service = new CertificateService();
	$cert = $service->issue_certificate(10, 50, ['grade' => '95%']);
	return $cert !== null && isset($cert['id']) && $cert['id'] > 0 && !empty($cert['certificate_number']);
});

// اختبار 3: التحقق من صحة الشهادة برقم التحقق
run_test('التحقق من الشهادة بالرقم الفريد وتجهيز الروابط العامة وإسقاط الحقول', function () {
	global $GLOBALS;
	$GLOBALS['transients'] = [];

	$service = new CertificateService();
	$cert = $service->issue_certificate(12, 55);
	if (null === $cert) {
		return false;
	}

	$verified = $service->verify_certificate($cert['certificate_number']);

	return $verified !== null
		&& $verified['certificate_number'] === $cert['certificate_number']
		&& !empty($verified['verification_url'])
		&& !empty($verified['view_url'])
		&& !array_key_exists('meta_data', $verified)
		&& !array_key_exists('instructor_id', $verified);
});

// اختبار 4: التحقق من شهادة وهمية غير موجودة
run_test('رفض شهادة وهمية غير مسجلة', function () {
	global $GLOBALS;
	$GLOBALS['transients'] = [];

	$service = new CertificateService();
	$verified = $service->verify_certificate('CERT-FAKE-99999');
	return $verified === null;
});

// -----------------------------------------------------------------------------
// الاختبارات الـ 8 الجديدة
// -----------------------------------------------------------------------------

// اختبار 5 (جديد 1): صيغة الرقم وأبجدية Crockford Base32
run_test('صيغة الرقم: CERT-YYYYMM- + 12 حرفاً وخلوه من الأحرف الملتبسة (I, L, O, U)', function () {
	$num = CertificateRepository::generate_certificate_number();
	$parts = explode('-', $num);

	if (count($parts) !== 3 || $parts[0] !== 'CERT' || strlen($parts[1]) !== 6 || strlen($parts[2]) !== 12) {
		return false;
	}

	// التأكد من مطابقة الـ 12 حرفاً لـ Crockford Base32 وخلوها من I, L, O, U
	$matches_regex = (bool) preg_match('/^[0123456789ABCDEFGHJKMNPQRSTVWXYZ]{12}$/', $parts[2]);
	$no_forbidden  = !preg_match('/[ILOU]/', $parts[2]);

	return $matches_regex && $no_forbidden;
});

// اختبار 6 (جديد 2): تطبيع رقم الشهادة وطي الأحرف
run_test('التطبيع: مطابقة الحروف الصغيرة والمسافات وطي O->0 و I/L->1 و U->V', function () {
	$norm1 = CertificateRepository::normalize_certificate_number('cert 202608 7k9mq2wxyz34');
	$norm2 = CertificateRepository::normalize_certificate_number('CERT-202608-7K9MQ2WXYZ34');

	$norm_fold = CertificateRepository::normalize_certificate_number('cert-202608-oilu');
	// O->0, I->1, L->1, U->V => 'CERT-202608-011V'
	return $norm1 === 'CERT-202608-7K9MQ2WXYZ34'
		&& $norm1 === $norm2
		&& $norm_fold === 'CERT-202608-011V';
});

// اختبار 7 (جديد 3): التوافق الرجعي مع أرقام HEX القديمة
run_test('توافق رجعي: رقم قديم بصيغة hex يبقى قابلاً للتحقق بعد التطبيع', function () {
	$old_hex = 'CERT-202501-A1B2C3D4';
	$normalized = CertificateRepository::normalize_certificate_number($old_hex);
	return $normalized === $old_hex;
});

// اختبار 8 (جديد 4): توقيت وتنسيق تاريخ الإصدار
run_test('التوقيت: format_issued_date ينسق التاريخ بدون إزاحة مزدوجة ويتعامل مع التواريخ الفارغة', function () {
	$formatted = CertificateService::format_issued_date('2026-08-26 22:30:00', 'Y-m-d');
	$empty1    = CertificateService::format_issued_date('', 'Y-m-d');
	$empty2    = CertificateService::format_issued_date('0000-00-00 00:00:00', 'Y-m-d');

	return $formatted === '2026-08-26' && $empty1 === '' && $empty2 === '';
});

// اختبار 9 (جديد 5): فشل الإدراج وعدم إطلاق هوك الإشعار
run_test('فشل الإدراج: إرجاع null عند فشل قاعدة البيانات وعدم إطلاق حدث الإصدار', function () {
	global $wpdb, $GLOBALS;
	$GLOBALS['fired_actions'] = [];

	$wpdb->fail_next_insert = true;
	$wpdb->fail_error       = 'Table is full';

	$service = new CertificateService();
	$result  = $service->issue_certificate(100, 200);

	$action_fired = false;
	foreach ($GLOBALS['fired_actions'] as $act) {
		if ($act['tag'] === 'use_ilyes_certificate_issued') {
			$action_fired = true;
			break;
		}
	}

	return $result === null && !$action_fired;
});

// اختبار 10 (جديد 6): إصدار مكرر مع وجود شهادة نشطة
run_test('إصدار مكرر: عند تعارض active_key تُرجع الشهادة القائمة دون إنشاء صف جديد', function () {
	global $wpdb;

	$service = new CertificateService();
	// إصدار الشهادة الأولى بنجاح
	$first_cert = $service->issue_certificate(15, 60);
	if (null === $first_cert) {
		return false;
	}

	$rows_count_before = count($wpdb->rows);

	// محاكاة محاولة ثانية ينتج عنها تعارض active_key
	$wpdb->fail_next_insert = true;
	$wpdb->fail_error       = "Duplicate entry for key 'active_key'";

	$second_cert = $service->issue_certificate(15, 60);

	return $second_cert !== null
		&& (int) $second_cert['student_id'] === 15
		&& (int) $second_cert['course_id'] === 60
		&& count($wpdb->rows) === $rows_count_before;
});

// اختبار 11 (جديد 7): سحب الشهادة والتحقق من حالة STATE_REVOKED
run_test('السحب: سحب شهادة يجعل lookup_certificate يرجع STATE_REVOKED لا STATE_NOT_FOUND', function () {
	global $GLOBALS;
	$GLOBALS['transients'] = [];

	$repo    = new CertificateRepository();
	$service = new CertificateService($repo);

	$cert = $service->issue_certificate(20, 70);
	if (null === $cert) {
		return false;
	}

	$revoked = $repo->revoke((int) $cert['id'], 1, 'تم السحب بسبب إعادة الاختبار');
	if (!$revoked) {
		return false;
	}

	// تصفير الكاش قبل الاستعلام الثاني
	$GLOBALS['transients'] = [];

	$lookup = $service->lookup_certificate((string) $cert['certificate_number']);

	return $lookup['state'] === CertificateService::STATE_REVOKED
		&& $lookup['certificate'] !== null
		&& $lookup['certificate']['status'] === CertificateRepository::STATUS_REVOKED;
});

// اختبار 12 (جديد 8): تحديد المعدّل (Rate Limiting / Throttling)
run_test('تحديد المعدّل: الحجب بعد 10 محاولات فاشلة بينما المحاولات الناجحة لا تفعل الحجب', function () {
	global $GLOBALS;
	$GLOBALS['transients'] = [];

	$_SERVER['REMOTE_ADDR'] = '192.168.1.50';

	$service = new CertificateService();

	// 10 محاولات بأرقام غير موجودة
	for ($i = 1; $i <= 10; $i++) {
		$res = $service->lookup_certificate('CERT-NONEXISTENT-' . $i);
		if ($res['state'] !== CertificateService::STATE_NOT_FOUND) {
			return false;
		}
	}

	// المحاولة 11 يجب أن تكون محجوبة
	$res11 = $service->lookup_certificate('CERT-NONEXISTENT-99');
	if ($res11['state'] !== CertificateService::STATE_THROTTLED) {
		return false;
	}

	// اختبار عنوان IP جديد مع شهادة صالحة (15 محاولة صحيحة لا تُفعّل الحجب)
	$_SERVER['REMOTE_ADDR'] = '192.168.1.51';
	$GLOBALS['transients']  = [];

	$valid_cert = $service->issue_certificate(30, 80);
	if (null === $valid_cert) {
		return false;
	}

	for ($i = 1; $i <= 15; $i++) {
		$lookup = $service->lookup_certificate((string) $valid_cert['certificate_number']);
		if ($lookup['state'] !== CertificateService::STATE_VALID) {
			return false;
		}
	}

	return true;
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات الشهادات نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات الشهادات ({$tests_passed}/{$total_tests})." . PHP_EOL;
	exit(1);
}
