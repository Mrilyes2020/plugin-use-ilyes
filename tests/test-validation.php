<?php
/**
 * اختبارات مساعد التحقق (ValidationHelper Unit Tests).
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}

// محاكاة دوال WordPress
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) { return trim(strip_tags((string)$str)); }
}
if (!function_exists('sanitize_textarea_field')) {
	function sanitize_textarea_field($str) { return trim(strip_tags((string)$str)); }
}
if (!function_exists('wp_unslash')) {
	function wp_unslash($str) { return $str; }
}
if (!function_exists('absint')) {
	function absint($val) { return abs((int)$val); }
}
if (!function_exists('wp_timezone_string')) {
	function wp_timezone_string() { return 'UTC'; }
}
if (!function_exists('timezone_identifiers_list')) {
	function timezone_identifiers_list() { return ['UTC', 'Africa/Algiers', 'Asia/Riyadh']; }
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') { return $text; }
}
if (!function_exists('esc_url_raw')) {
	function esc_url_raw($url) { return filter_var($url, FILTER_SANITIZE_URL); }
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Helpers\ValidationHelper;

echo "=== بدء اختبارات ValidationHelper ===" . PHP_EOL . PHP_EOL;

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

// اختبار 1: بيانات صحيحة تماماً
run_test('قبول بيانات اجتماع صحيحة وكاملة', function () {
	$data = [
		'title'      => 'جلسة تدريبية مباشرة',
		'start_time' => '2026-09-01 15:00:00',
		'duration'   => 90,
		'timezone'   => 'Africa/Algiers',
		'password'   => 'Secret123',
	];

	$res = ValidationHelper::validate_meeting_data($data);
	return $res['valid'] === true && empty($res['errors']) && $res['sanitized_data']['duration'] === 90;
});

// اختبار 2: رفض عنوان فارغ
run_test('رفض اجتماع بدون عنوان', function () {
	$data = [
		'title'      => '   ',
		'start_time' => '2026-09-01 15:00:00',
	];

	$res = ValidationHelper::validate_meeting_data($data);
	return $res['valid'] === false && isset($res['errors']['title']);
});

// اختبار 3: رفض مدة غير منطقية
run_test('رفض مدة اجتماع أقل من 5 دقائق أو أكثر من 24 ساعة', function () {
	$data = [
		'title'      => 'جلسة سريعة',
		'start_time' => '2026-09-01 15:00:00',
		'duration'   => 2, // أقل من 5
	];

	$res = ValidationHelper::validate_meeting_data($data);
	return $res['valid'] === false && isset($res['errors']['duration']);
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات ValidationHelper نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات ValidationHelper." . PHP_EOL;
	exit(1);
}
