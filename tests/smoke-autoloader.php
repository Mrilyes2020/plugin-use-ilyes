<?php
/**
 * Smoke test for autoloader.
 *
 * Run: php tests/smoke-autoloader.php
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

$classes = [
	'UseIlyes\\Contracts\\IntegrationInterface',
	'UseIlyes\\Integrations\\TutorIntegration',
	'UseIlyes\\Integrations\\BuddyBossIntegration',
	'UseIlyes\\Activator',
	'UseIlyes\\Deactivator',
	'UseIlyes\\Plugin',
];

$ok = true;
foreach ($classes as $class) {
	if (interface_exists($class) || class_exists($class)) {
		echo "OK: {$class}" . PHP_EOL;
	} else {
		echo "FAIL: {$class}" . PHP_EOL;
		$ok = false;
	}
}

echo PHP_EOL . ($ok ? '✅ ALL CLASSES LOADED SUCCESSFULLY' : '❌ SOME CLASSES FAILED') . PHP_EOL;
exit($ok ? 0 : 1);
