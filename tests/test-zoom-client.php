<?php
/**
 * اختبارات Zoom OAuth و Zoom Client مع محاكاة استجابات الشبكة (HTTP Mocks).
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}
if (!defined('WP_CONTENT_DIR')) {
	define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

// محاكاة دوال WordPress الأساسية للاختبارات المعزولة
if (!function_exists('add_query_arg')) {
	function add_query_arg($args, $url) {
		return $url . '?' . http_build_query($args);
	}
}
if (!function_exists('is_wp_error')) {
	function is_wp_error($thing) {
		return is_object($thing) && isset($thing->is_error) && $thing->is_error;
	}
}
if (!function_exists('wp_remote_retrieve_response_code')) {
	function wp_remote_retrieve_response_code($response) {
		return is_array($response) && isset($response['response']['code']) ? $response['response']['code'] : 200;
	}
}
if (!function_exists('wp_remote_retrieve_body')) {
	function wp_remote_retrieve_body($response) {
		return is_array($response) && isset($response['body']) ? $response['body'] : '';
	}
}
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) {
		return trim(strip_tags((string)$str));
	}
}
if (!function_exists('sanitize_textarea_field')) {
	function sanitize_textarea_field($str) {
		return trim(strip_tags((string)$str));
	}
}
if (!function_exists('absint')) {
	function absint($maybeint) {
		return abs((int)$maybeint);
	}
}
if (!function_exists('wp_json_encode')) {
	function wp_json_encode($data) {
		return json_encode($data);
	}
}
if (!function_exists('esc_html')) {
	function esc_html($str) {
		return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
	}
}
if (!function_exists('__')) {
	function __($text, $domain = 'default') {
		return $text;
	}
}

// محاكاة الخيارات و Transients
$mock_options = [
	'use_ilyes_zoom_account_id' => 'test_account_123',
	'use_ilyes_zoom_client_id'  => 'test_client_456',
	'use_ilyes_zoom_client_secret' => '',
];
$mock_transients = [];

if (!function_exists('get_option')) {
	function get_option($key, $default = false) {
		global $mock_options;
		return $mock_options[$key] ?? $default;
	}
}
if (!function_exists('update_option')) {
	function update_option($key, $val, $autoload = false) {
		global $mock_options;
		$mock_options[$key] = $val;
		return true;
	}
}
if (!function_exists('get_transient')) {
	function get_transient($key) {
		global $mock_transients;
		return $mock_transients[$key] ?? false;
	}
}
if (!function_exists('set_transient')) {
	function set_transient($key, $val, $exp = 0) {
		global $mock_transients;
		$mock_transients[$key] = $val;
		return true;
	}
}
if (!function_exists('delete_transient')) {
	function delete_transient($key) {
		global $mock_transients;
		unset($mock_transients[$key]);
		return true;
	}
}

// محاكاة طلبات الشبكة
$mock_http_response = null;

if (!function_exists('wp_remote_post')) {
	function wp_remote_post($url, $args = []) {
		global $mock_http_response;
		return $mock_http_response;
	}
}
if (!function_exists('wp_remote_request')) {
	function wp_remote_request($url, $args = []) {
		global $mock_http_response;
		return $mock_http_response;
	}
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Services\Encryption;
use UseIlyes\Services\ZoomOAuth;
use UseIlyes\Services\ZoomClient;

echo "=== بدء اختبارات Zoom OAuth & Client (Mocked API) ===" . PHP_EOL . PHP_EOL;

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

// إعداد السر المشفر
$plain_secret = 'zoom_secret_xyz789';
$mock_options['use_ilyes_zoom_client_secret'] = Encryption::encrypt($plain_secret);

// اختبار 1: جلب Access Token بنجاح
run_test('جلب Access Token من OAuth وتخزينه في الكاش', function () {
	global $mock_http_response;
	$mock_http_response = [
		'response' => ['code' => 200],
		'body'     => json_encode(['access_token' => 'mock_token_abc_123', 'expires_in' => 3600]),
	];

	ZoomOAuth::clear_token_cache();
	$token = ZoomOAuth::get_access_token();

	if ('mock_token_abc_123' !== $token) {
		return false;
	}

	// اختبار استرجاع التوكن من الكاش دون طلب شبكة جديد
	$mock_http_response = null; // سيسبب خطأ لو استدعى الشبكة
	$cached_token = ZoomOAuth::get_access_token();

	return 'mock_token_abc_123' === $cached_token;
});

// اختبار 2: اختبار الاتصال عبر ZoomClient
run_test('اختبار فحص الاتصال test_connection()', function () {
	global $mock_http_response;
	$mock_http_response = [
		'response' => ['code' => 200],
		'body'     => json_encode([
			'id'         => 'host_123',
			'first_name' => 'Ilyes',
			'email'      => 'ilyes@example.com',
		]),
	];

	$client = new ZoomClient();
	$res = $client->test_connection();

	return $res['success'] && str_contains($res['message'], 'Ilyes');
});

// اختبار 3: إنشاء اجتماع Zoom جديد
run_test('إنشاء اجتماع create_meeting()', function () {
	global $mock_http_response;
	$mock_http_response = [
		'response' => ['code' => 201],
		'body'     => json_encode([
			'id'         => 987654321,
			'topic'      => 'درس الرياضيات المباشر',
			'join_url'   => 'https://zoom.us/j/987654321',
			'start_url'  => 'https://zoom.us/s/987654321?zak=token',
			'password'   => 'math123',
		]),
	];

	$client = new ZoomClient();
	$meeting = $client->create_meeting([
		'title'       => 'درس الرياضيات المباشر',
		'duration'    => 45,
		'timezone'    => 'Africa/Algiers',
		'password'    => 'math123',
	]);

	return isset($meeting['id']) && 987654321 === $meeting['id'] && isset($meeting['join_url']);
});

// اختبار 4: حذف اجتماع Zoom
run_test('حذف اجتماع delete_meeting()', function () {
	global $mock_http_response;
	$mock_http_response = [
		'response' => ['code' => 204],
		'body'     => '',
	];

	$client = new ZoomClient();
	return $client->delete_meeting(987654321);
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات Zoom OAuth & Client نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات Zoom ({$tests_passed}/{$total_tests})." . PHP_EOL;
	exit(1);
}
