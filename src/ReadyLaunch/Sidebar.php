<?php
/**
 * إدارة السايدبار والشريط الجانبي لـ ReadyLaunch في صفحات Tutor LMS.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class Sidebar {

	/**
	 * تسجيل فلاتر وهوكات الشريط الجانبي.
	 */
	public function register(): void {
		add_filter('bb_readylaunch_courses_sidebar_is_active', [$this, 'filter_sidebar_active']);
		add_filter('bb_readylaunch_lms_sidebar_enabled', [$this, 'filter_lms_sidebar_enabled']);
	}

	/**
	 * تفعيل السايدبار في صفحات دورات Tutor LMS.
	 *
	 * هذا الفلتر يُمكّن ظهور تبويب Courses في خيارات مظهر ReadyLaunch بلوحة الإدارة.
	 *
	 * @param bool $is_active الحالة الحالية.
	 * @return bool
	 */
	public function filter_sidebar_active(bool $is_active): bool {
		if (!Config::is_feature_enabled('sidebar')) {
			return $is_active;
		}

		return true;
	}

	/**
	 * تحديد تفعيل السايدبار للدورات الحالية.
	 *
	 * @param bool $enabled الحالة الحالية.
	 * @return bool
	 */
	public function filter_lms_sidebar_enabled(bool $enabled): bool {
		if (!Config::is_feature_enabled('sidebar')) {
			return $enabled;
		}

		if (PageDetector::is_course_archive() || PageDetector::is_single_course()) {
			return true;
		}

		return $enabled;
	}
}
