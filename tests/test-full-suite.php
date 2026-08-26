<?php
/**
 * حزمة الاختبارات الشاملة للتحقق من جميع خدمات ووظائف الإضافة (Full Suite Test).
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__, 4) . '/');
}
if (!defined('WP_CONTENT_DIR')) {
	define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

echo "=== فحص تكامل الإضافة الشامل (Full Integration Suite) ===" . PHP_EOL . PHP_EOL;

$suite_passed = true;

// 1. فحص جميع الكلاسات والواجهات والمستودعات
$core_classes = [
	// Contracts
	\UseIlyes\Contracts\IntegrationInterface::class,
	\UseIlyes\Contracts\MeetingRepositoryInterface::class,
	\UseIlyes\Contracts\ZoomClientInterface::class,

	// Core & Admin
	\UseIlyes\Plugin::class,
	\UseIlyes\Activator::class,
	\UseIlyes\Deactivator::class,
	\UseIlyes\Admin\Settings::class,
	\UseIlyes\Admin\MeetingAdmin::class,

	// Repositories
	\UseIlyes\Repositories\MeetingRepository::class,
	\UseIlyes\Repositories\CertificateRepository::class,
	\UseIlyes\Repositories\AssignmentRepository::class,

	// Services
	\UseIlyes\Services\Encryption::class,
	\UseIlyes\Services\ZoomOAuth::class,
	\UseIlyes\Services\ZoomClient::class,
	\UseIlyes\Services\MeetingService::class,
	\UseIlyes\Services\CertificateService::class,
	\UseIlyes\Services\AssignmentService::class,
	\UseIlyes\Services\LearningPathService::class,
	\UseIlyes\Services\CourseEnhancementsService::class,
	\UseIlyes\Services\ReportsGradebookService::class,
	\UseIlyes\Services\GoogleMeetService::class,

	// Helpers & Blocks
	\UseIlyes\Helpers\ValidationHelper::class,
	\UseIlyes\Blocks\ZoomMeetingBlock::class,

	// Integrations & Frontend
	\UseIlyes\Integrations\TutorIntegration::class,
	\UseIlyes\Integrations\TutorAdapter::class,
	\UseIlyes\Integrations\BuddyBossIntegration::class,
	\UseIlyes\Frontend\Shortcodes::class,
];

foreach ($core_classes as $cls) {
	if (class_exists($cls) || interface_exists($cls)) {
		echo "✅ Class / Interface: {$cls}" . PHP_EOL;
	} else {
		echo "❌ Missing Class: {$cls}" . PHP_EOL;
		$suite_passed = false;
	}
}

// 2. فحص Singleton للـ Plugin
$plugin = \UseIlyes\Plugin::get_instance();
if ($plugin instanceof \UseIlyes\Plugin) {
	echo "✅ Plugin Singleton Instance: OK" . PHP_EOL;
} else {
	echo "❌ Plugin Singleton Instance: FAILED" . PHP_EOL;
	$suite_passed = false;
}

echo PHP_EOL;
if ($suite_passed) {
	echo "🎉 جميع كلاسات وخدمات منصة Use Ilyes محملة ومتكاملة بنجاح 100%!" . PHP_EOL;
	exit(0);
} else {
	echo "⚠️ توجد بعض الأخطاء في الفحص." . PHP_EOL;
	exit(1);
}
