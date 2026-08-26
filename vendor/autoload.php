<?php
/**
 * PSR-4 Autoloader for UseIlyes namespace.
 *
 * يحل محل Composer autoloader عندما لا يكون Composer متاحًا.
 * يتوافق مع PSR-4 standard.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

spl_autoload_register(static function (string $class): void {
	// Namespace prefix.
	$prefix = 'UseIlyes\\';

	// Base directory for the namespace.
	$base_dir = dirname(__DIR__) . '/src/';

	// Check if the class uses the namespace prefix.
	$len = strlen($prefix);
	if (strncmp($prefix, $class, $len) !== 0) {
		return;
	}

	// Get the relative class name.
	$relative_class = substr($class, $len);

	// Replace namespace separators with directory separators and append .php.
	$file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

	// If the file exists, require it.
	if (file_exists($file)) {
		require_once $file;
	}
});
