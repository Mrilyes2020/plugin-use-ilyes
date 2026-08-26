<?php
/**
 * خدمة التشفير وحماية البيانات الحساسة.
 *
 * تستخدم تشفير آمن مع دعم Sodium أولاً، وOpenSSL (AES-256-CBC) كخيار بديل،
 * أو تشفير HMAC-CTR محلي مدمج في حال غياب مكتبات التشفير الخارجية،
 * لضمان عدم حدوث Fatal error في أي بيئة استضافة.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class Encryption {

	/**
	 * طول مفتاح التشفير الافتراضي (32 بايت = 256 بت).
	 */
	private const KEY_LENGTH = 32;

	/**
	 * اسم الثابت الاختياري في wp-config.php.
	 */
	private const CONFIG_CONSTANT = 'USE_ILYES_ENCRYPTION_KEY';

	/**
	 * اسم ملف المفتاح السري.
	 */
	private const KEY_FILENAME = 'use-ilyes-secret.key';

	/**
	 * المفتاح المخزن في الذاكرة المؤقتة أثناء التنفيذ.
	 */
	private static ?string $cached_key = null;

	/**
	 * تشفير نص.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plaintext النص المراد تشفيره.
	 *
	 * @return string النص المشفر بصيغة base64 مع المعرف وموجه التهيئة (IV/Nonce).
	 *
	 * @throws \RuntimeException إذا تعذر التشفير.
	 */
	public static function encrypt(string $plaintext): string {
		if ('' === $plaintext) {
			return '';
		}

		$key = self::get_key();

		// 1. استخدام Sodium إن كان متوفراً
		if (function_exists('sodium_crypto_secretbox') && defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')) {
			$nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
			$ciphertext = sodium_crypto_secretbox($plaintext, $nonce, $key);
			return 'sod:' . base64_encode($nonce . $ciphertext); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		// 2. استخدام OpenSSL إن كان متوفراً
		if (function_exists('openssl_encrypt')) {
			$iv_length = openssl_cipher_iv_length('aes-256-cbc');
			$iv = random_bytes($iv_length);
			$ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
			if (false !== $ciphertext) {
				return 'ssl:' . base64_encode($iv . $ciphertext); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
		}

		// 3. بديل مدمج آمن يعتمد على HMAC-SHA256 (CTR mode)
		$iv = random_bytes(16);
		$ciphertext = self::hmac_ctr_crypt($plaintext, $key, $iv);
		$mac = hash_hmac('sha256', $iv . $ciphertext, $key, true);

		return 'raw:' . base64_encode($iv . $mac . $ciphertext); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * فك تشفير نص.
	 *
	 * @since 1.0.0
	 *
	 * @param string $encrypted النص المشفر.
	 *
	 * @return string النص الأصلي بعد فك التشفير.
	 *
	 * @throws \RuntimeException إذا فشل فك التشفير أو كانت البيانات تالفة.
	 */
	public static function decrypt(string $encrypted): string {
		if ('' === $encrypted) {
			return '';
		}

		$driver = 'sod';
		$payload = $encrypted;

		// التحقق من البادئة
		if (str_starts_with($encrypted, 'sod:')) {
			$driver = 'sod';
			$payload = substr($encrypted, 4);
		} elseif (str_starts_with($encrypted, 'ssl:')) {
			$driver = 'ssl';
			$payload = substr($encrypted, 4);
		} elseif (str_starts_with($encrypted, 'raw:')) {
			$driver = 'raw';
			$payload = substr($encrypted, 4);
		}

		$decoded = base64_decode($payload, true); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if (false === $decoded) {
			throw new \RuntimeException(__('فشل فك ترميز base64 للبيانات المشفرة.', 'use-ilyes'));
		}

		$key = self::get_key();

		if ('sod' === $driver && function_exists('sodium_crypto_secretbox_open') && defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')) {
			$nonce_length = \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
			if (strlen($decoded) < $nonce_length) {
				throw new \RuntimeException(__('البيانات المشفرة أقصر من المتوقع.', 'use-ilyes'));
			}
			$nonce = substr($decoded, 0, $nonce_length);
			$ciphertext = substr($decoded, $nonce_length);
			$plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
			if (false === $plaintext) {
				throw new \RuntimeException(__('فشل فك التشفير بواسطة Sodium.', 'use-ilyes'));
			}
			return $plaintext;
		}

		if ('ssl' === $driver && function_exists('openssl_decrypt')) {
			$iv_length = openssl_cipher_iv_length('aes-256-cbc');
			if (strlen($decoded) < $iv_length) {
				throw new \RuntimeException(__('البيانات المشفرة أقصر من المتوقع.', 'use-ilyes'));
			}
			$iv = substr($decoded, 0, $iv_length);
			$ciphertext = substr($decoded, $iv_length);
			$plaintext = openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
			if (false === $plaintext) {
				throw new \RuntimeException(__('فشل فك التشفير بواسطة OpenSSL.', 'use-ilyes'));
			}
			return $plaintext;
		}

		if ('raw' === $driver) {
			if (strlen($decoded) < 48) { // 16 bytes IV + 32 bytes MAC
				throw new \RuntimeException(__('البيانات المشفرة تالفة أو ناقصة.', 'use-ilyes'));
			}
			$iv = substr($decoded, 0, 16);
			$mac = substr($decoded, 16, 32);
			$ciphertext = substr($decoded, 48);

			$calculated_mac = hash_hmac('sha256', $iv . $ciphertext, $key, true);
			if (!hash_equals($mac, $calculated_mac)) {
				throw new \RuntimeException(__('فشل التحقق من سلامة البيانات المشفرة (MAC Mismatch).', 'use-ilyes'));
			}

			return self::hmac_ctr_crypt($ciphertext, $key, $iv);
		}

		// إذا كانت مشفرة بـ sod لكن الدالة غير موجودة في بيئة الاختبار الحالية
		throw new \RuntimeException(__('لا تتوفر وسيلة فك التشفير المناسبة لهذه البيانات.', 'use-ilyes'));
	}

	/**
	 * تشفير/فك تشفير دافق باستخدام HMAC-SHA256 CTR Mode.
	 */
	private static function hmac_ctr_crypt(string $data, string $key, string $iv): string {
		$len = strlen($data);
		$output = '';
		$counter = 0;

		for ($i = 0; $i < $len; $i += 32) {
			$block = hash_hmac('sha256', $iv . pack('N', $counter++), $key, true);
			$chunk = substr($data, $i, 32);
			$output .= $chunk ^ substr($block, 0, strlen($chunk));
		}

		return $output;
	}

	/**
	 * الحصول على مفتاح التشفير.
	 */
	private static function get_key(): string {
		if (null !== self::$cached_key) {
			return self::$cached_key;
		}

		if (defined(self::CONFIG_CONSTANT)) {
			$key = self::normalize_key((string) constant(self::CONFIG_CONSTANT));
			self::$cached_key = $key;
			return $key;
		}

		$key = self::load_key_from_file();
		if (null !== $key) {
			self::$cached_key = $key;
			return $key;
		}

		$key = self::generate_and_store_key();
		self::$cached_key = $key;
		return $key;
	}

	/**
	 * توحيد طول المفتاح إلى 32 بايت.
	 */
	private static function normalize_key(string $raw_key): string {
		if ('' === $raw_key) {
			throw new \RuntimeException(__('ثابت USE_ILYES_ENCRYPTION_KEY فارغ.', 'use-ilyes'));
		}
		if (strlen($raw_key) === self::KEY_LENGTH) {
			return $raw_key;
		}
		return hash('sha256', $raw_key, true);
	}

	/**
	 * تحميل المفتاح من الملف.
	 */
	private static function load_key_from_file(): ?string {
		foreach (self::get_key_file_paths() as $path) {
			if (file_exists($path) && is_readable($path)) {
				$content = file_get_contents($path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				if (false !== $content && strlen($content) === self::KEY_LENGTH) {
					return $content;
				}
			}
		}
		return null;
	}

	/**
	 * توليد مفتاح جديد وحفظه.
	 */
	private static function generate_and_store_key(): string {
		$key = random_bytes(self::KEY_LENGTH);

		foreach (self::get_key_file_paths() as $path) {
			$dir = dirname($path);
			if (!is_dir($dir) || !is_writable($dir)) {
				continue;
			}

			$result = file_put_contents($path, $key, LOCK_EX); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			if (false !== $result) {
				chmod($path, 0600); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
				self::protect_key_file($dir);
				return $key;
			}
		}

		if (function_exists('update_option')) {
			update_option('use_ilyes_encryption_key', base64_encode($key), false); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		return $key;
	}

	/**
	 * مسارات ملف المفتاح.
	 */
	private static function get_key_file_paths(): array {
		$paths = [];
		if (defined('ABSPATH')) {
			$above_root = dirname(ABSPATH) . '/' . self::KEY_FILENAME;
			if (dirname(ABSPATH) !== ABSPATH) {
				$paths[] = $above_root;
			}
		}
		if (defined('WP_CONTENT_DIR')) {
			$paths[] = WP_CONTENT_DIR . '/' . self::KEY_FILENAME;
		}
		return $paths;
	}

	/**
	 * حماية ملف المفتاح بملف htaccess إن أمكن.
	 */
	private static function protect_key_file(string $dir): void {
		$htaccess = $dir . '/.htaccess';
		if (file_exists($htaccess)) {
			return;
		}

		$key_filename = self::KEY_FILENAME;
		if (str_contains($dir, 'wp-content')) {
			$content = "<Files \"{$key_filename}\">\n  Require all denied\n</Files>\n";
			file_put_contents($htaccess, $content); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * إخفاء جزء من النص السري.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function mask(string $text): string {
		if (strlen($text) <= 3) {
			return str_repeat('●', strlen($text));
		}
		$visible = substr($text, -3);
		$hidden  = str_repeat('●', min(strlen($text) - 3, 20));
		return $hidden . $visible;
	}

	/**
	 * مسح كاش المفتاح في الذاكرة.
	 */
	public static function clear_cache(): void {
		self::$cached_key = null;
	}
}
