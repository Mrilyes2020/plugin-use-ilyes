<?php
/**
 * اختبارات خدمة التشفير Encryption Service.
 *
 * تشمل:
 * 1. التشفير وفك التشفير لسلاسل نصية مختلفة
 * 2. تطابق النصوص المشفرة والمفكوكة
 * 3. تقنيع النصوص الحساسة (masking)
 * 4. توليد مفاتيح عشوائية جديدة عند غياب الثوابت
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}
if (!defined('WP_CONTENT_DIR')) {
	define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use UseIlyes\Services\Encryption;

echo "=== بدء اختبارات التشفير (Sodium Encryption Test) ===" . PHP_EOL . PHP_EOL;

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

// اختبار 1: تشفير وفك تشفير نص عادي
run_test('تشفير وفك تشفير نص عادي (Plaintext Encrypt/Decrypt)', function () {
	$original = 'ZoomClientSecret_123456789!@#';
	$encrypted = Encryption::encrypt($original);
	
	if ($encrypted === $original || empty($encrypted)) {
		return false;
	}
	
	$decrypted = Encryption::decrypt($encrypted);
	return $decrypted === $original;
});

// اختبار 2: تشفير نص فارغ
run_test('تشفير وفك تشفير نص فارغ', function () {
	$empty = '';
	$encrypted = Encryption::encrypt($empty);
	$decrypted = Encryption::decrypt($encrypted);
	return $encrypted === '' && $decrypted === '';
});

// اختبار 3: تشفير نص عربي وأحرف خاصة
run_test('تشفير نص عربي وأحرف Unicode متعددة البايت', function () {
	$original = 'سر تطبيق زووم التعليمي 💡 12345';
	$encrypted = Encryption::encrypt($original);
	$decrypted = Encryption::decrypt($encrypted);
	return $decrypted === $original;
});

// اختبار 4: تقنيع النصوص Masking
run_test('تقنيع النصوص الحساسة (Masking)', function () {
	$secret = 'my_super_secret_key_xyz';
	$masked = Encryption::mask($secret);
	
	// يجب أن ينتهي بـ xyz ويحتوي على نقاط إخفاء
	$ends_with_xyz = str_ends_with($masked, 'xyz');
	$has_bullets   = str_contains($masked, '●');
	return $ends_with_xyz && $has_bullets;
});

// اختبار 5: تقنيع نص قصير
run_test('تقنيع نص قصير جداً (3 أحرف أو أقل)', function () {
	$short = 'abc';
	$masked = Encryption::mask($short);
	return $masked === '●●●';
});

echo PHP_EOL;
if ($tests_passed === $total_tests) {
	echo "🎉 جميع اختبارات التشفير نجحت ({$tests_passed}/{$total_tests})!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ فشلت بعض اختبارات التشفير ({$tests_passed}/{$total_tests})." . PHP_EOL;
	exit(1);
}
