<?php
/**
 * اختبارات مسار التعلم والمتطلبات السابقة والجدولة (Learning Path Unit Tests).
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}
if (!defined('DAY_IN_SECONDS')) {
	define('DAY_IN_SECONDS', 86400);
}

// محاكاة دوال WordPress الأساسية
if (!function_exists('get_post_meta')) {
	function get_post_meta($post_id, $key, $single = false) {
		global $mock_post_meta;
		return $mock_post_meta[$post_id][$key] ?? '';
	}
}
if (!function_exists('update_post_meta')) {
	function update_post_meta($post_id, $key, $value) {
		global $mock_post_meta;
		$mock_post_meta[$post_id][$key] = $value;
		return true;
	}
}
if (!function_exists('wp_get_post_parent_id')) {
	function wp_get_post_parent_id($post_id) { return 10; }
}
if (!function_exists('wp_date')) {
	function wp_date($format, $ts) { return date($format, $ts); }
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') { return $text; }
}

$mock_post_meta = [];

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Services\LearningPathService;

echo "=== بدء اختبارات مسار التعلم و Content Drip ===" . PHP_EOL . PHP_EOL;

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

// اختبار 1: درس بدون جدولة (متاح فوراً)
run_test('درس بنمط none يكون مفتوحاً للطالب المسجل فوراً', function () use (&$mock_post_meta) {
	$service = new LearningPathService();
	$mock_post_meta[101]['_use_ilyes_drip_type'] = 'none';

	$res = $service->is_lesson_unlocked_for_student(101, 5);
	return $res['unlocked'] === true;
});

// اختبار 2: درس مجدول بتاريخ مستقبلي (مقفل)
run_test('درس مجدول بتاريخ مستقبلي يكون مقفلاً مع رسالة توضيحية', function () use (&$mock_post_meta) {
	$service = new LearningPathService();
	$future_date = date('Y-m-d H:i', time() + 86400 * 5); // بعد 5 أيام
	$mock_post_meta[102]['_use_ilyes_drip_type'] = 'specific_date';
	$mock_post_meta[102]['_use_ilyes_drip_date'] = $future_date;

	$res = $service->is_lesson_unlocked_for_student(102, 5);
	return $res['unlocked'] === false && str_contains($res['message'], 'مجدول');
});

// اختبار 3: درس مجدول بتاريخ ماضي (مفتوح)
run_test('درس مجدول بتاريخ ماضي يفتح تلقائياً', function () use (&$mock_post_meta) {
	$service = new LearningPathService();
	$past_date = date('Y-m-d H:i', time() - 86400 * 2); // قبل يومين
	$mock_post_meta[103]['_use_ilyes_drip_type'] = 'specific_date';
	$mock_post_meta[103]['_use_ilyes_drip_date'] = $past_date;

	$res = $service->is_lesson_unlocked_for_student(103, 5);
	return $res['unlocked'] === true;
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات مسار التعلم و Content Drip نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات مسار التعلم." . PHP_EOL;
	exit(1);
}
