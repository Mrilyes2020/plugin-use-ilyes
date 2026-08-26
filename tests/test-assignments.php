<?php
/**
 * اختبارات نظام الواجبات والتصحيح (Assignments Engine Test).
 */

if (!defined('ARRAY_A')) {
	define('ARRAY_A', 'ARRAY_A');
}
if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}

// محاكاة دوال WordPress الأساسية
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) { return trim(strip_tags((string)$str)); }
}
if (!function_exists('sanitize_textarea_field')) {
	function sanitize_textarea_field($str) { return trim(strip_tags((string)$str)); }
}
if (!function_exists('sanitize_file_name')) {
	function sanitize_file_name($str) { return preg_replace('/[^a-zA-Z0-9_\.-]/', '', (string)$str); }
}
if (!function_exists('absint')) {
	function absint($val) { return abs((int)$val); }
}
if (!function_exists('current_time')) {
	function current_time($type, $gmt = false) { return date('Y-m-d H:i:s'); }
}
if (!function_exists('wp_kses_post')) {
	function wp_kses_post($str) { return (string)$str; }
}
if (!function_exists('esc_url_raw')) {
	function esc_url_raw($url) { return (string)$url; }
}
if (!function_exists('get_current_user_id')) {
	function get_current_user_id() { return 1; }
}

// Mock WPDB
class MockWPDB_Assign {
	public string $prefix = 'wp_';
	public array $rows = [];
	public int $insert_id = 0;

	public function insert($table, $data, $format) {
		$this->insert_id++;
		$data['id'] = $this->insert_id;
		$this->rows[$this->insert_id] = $data;
		return 1;
	}

	public function update($table, $data, $where, $format, $where_format) {
		$id = $where['id'];
		if (isset($this->rows[$id])) {
			$this->rows[$id] = array_merge($this->rows[$id], $data);
			return 1;
		}
		return 0;
	}

	public function get_row($query, $output = \ARRAY_A) {
		foreach ($this->rows as $r) {
			if (isset($r['id']) && str_contains($query, "id = {$r['id']}")) {
				return $r;
			}
			if (isset($r['assignment_id'], $r['student_id']) && str_contains($query, "assignment_id = {$r['assignment_id']}") && str_contains($query, "student_id = {$r['student_id']}")) {
				return $r;
			}
		}
		return null;
	}

	public function prepare($query, ...$args) {
		return vsprintf(str_replace(['%d', '%s', '%f'], ["%d", "'%s'", "%f"], $query), $args);
	}
}

global $wpdb;
$wpdb = new MockWPDB_Assign();

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Repositories\AssignmentRepository;

echo "=== بدء اختبارات نظام الواجبات (Assignments Engine Test) ===" . PHP_EOL . PHP_EOL;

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

// اختبار 1: إدراج تسليم واجب من الطالب
run_test('إدراج تسليم واجب لطالب مع ملف مرفق', function () use ($wpdb) {
	$repo = new AssignmentRepository();
	$sub_id = $repo->insert([
		'assignment_id' => 101,
		'course_id'     => 20,
		'student_id'    => 5,
		'content'       => 'هذا هو كود المشروع المطلوب',
		'file_url'      => 'https://example.com/project.zip',
		'file_name'     => 'project.zip',
	]);

	return $sub_id > 0;
});

// اختبار 2: جلب تسليم الطالب
run_test('استرجاع تسليم الطالب والتحقق من البيانات', function () {
	$repo = new AssignmentRepository();
	$sub = $repo->get_student_submission(101, 5);

	return $sub !== null && 101 === $sub['assignment_id'] && 5 === $sub['student_id'] && 'submitted' === $sub['status'];
});

// اختبار 3: تصحيح وتقييم الواجب من الأستاذ
run_test('تصحيح الواجب ومنح الدرجة والملاحظات', function () {
	$repo = new AssignmentRepository();
	$sub = $repo->get_student_submission(101, 5);
	$evaluated = $repo->evaluate($sub['id'], [
		'grade'        => 95.0,
		'feedback'     => 'عمل ممتاز جداً وأداء متقن',
		'status'       => 'evaluated',
		'evaluated_by' => 1,
	]);

	$updated = $repo->get_by_id($sub['id']);

	return $evaluated && $updated !== null && 95.0 === $updated['grade'] && 'evaluated' === $updated['status'];
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات الواجبات والتصحيح نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات الواجبات." . PHP_EOL;
	exit(1);
}
